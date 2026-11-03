import logging
import ollama
import os
import io
import time
import threading
import base64
import qrcode
import re
from flask import Flask, render_template, jsonify, request
from neonize.client import NewClient
from neonize.events import MessageEv, PairStatusEv, ConnectedEv
from neonize.utils import log

# Configure logging
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(name)s - %(levelname)s - %(message)s')
logger = logging.getLogger(__name__)

# ─── Configuration ────────────────────────────────────────────────────────────
ADMIN_PASSWORD = os.environ.get("ADMIN_PASSWORD", "change-me")
OLLAMA_TEXT_MODEL = os.environ.get("OLLAMA_TEXT_MODEL", "gemma4")
OLLAMA_VISION_MODEL = os.environ.get("OLLAMA_VISION_MODEL", "llava")
OLLAMA_AUDIO_MODEL = os.environ.get("OLLAMA_AUDIO_MODEL", "qwen2-audio")
FLASK_PORT = int(os.environ.get("FLASK_PORT", 5000))

# ─── Shared Application State ────────────────────────────────────────────────
app_state = {
    "qr_codes": [],
    "is_connected": False,
    "start_time": time.time(),
    "active_users": set(),
    "client_thread": None,
    "pair_status": None,
}

# ─── Neonize Client ──────────────────────────────────────────────────────────
client = NewClient("neonize.db")

ACTIVE_USERS = app_state["active_users"]


def query_ollama(prompt, model=OLLAMA_TEXT_MODEL, images=None):
    """
    Sends the user's message to the local Ollama instance using the ollama library.
    Optionally includes media configuration (like images or audio) if supported.
    """
    try:
        msg = {'role': 'user', 'content': prompt}
        if images:
            msg['images'] = images

        response = ollama.chat(model=model, messages=[msg])
        return response.get('message', {}).get('content', "I'm sorry, I couldn't process that.")
    except Exception as e:
        logger.error(f"Error communicating with Ollama: {e}")
        return "Sorry, I'm having trouble connecting to my brain right now."


def format_for_whatsapp(text: str) -> str:
    """Formats markdown text to WhatsApp supported formatting."""
    if not text:
        return text
    
    # Bold **text** -> *text*
    text = re.sub(r'\*\*(.*?)\*\*', r'*\1*', text)
    # Bold __text__ -> *text*
    text = re.sub(r'__(.*?)__', r'*\1*', text)
    
    # Headers ### Header -> *Header*
    text = re.sub(r'^#+\s+(.*?)$', r'*\1*', text, flags=re.MULTILINE)
    
    # Links [Text](URL) -> Text (URL)
    text = re.sub(r'\[(.*?)\]\((.*?)\)', r'\1 (\2)', text)
    
    # Math $$...$$ or $...$ -> remove $
    text = re.sub(r'\$\$(.*?)\$\$', r'\1', text)
    text = re.sub(r'\$(.*?)\$', r'\1', text)
    
    # LaTeX text blocks \text{...}
    text = re.sub(r'\\text\{(.*?)\}', r'\1', text)
    
    # LaTeX superscripts and subscripts
    text = re.sub(r'\^\{(.*?)\}', r'^\1', text)
    text = re.sub(r'_\{(.*?)\}', r'_\1', text)
    
    # LaTeX symbols
    text = text.replace(r'\times', 'x')
    text = text.replace(r'\approx', '≈')
    text = text.replace(r'\odot', 'solar')
    
    # Clean up table separators
    text = re.sub(r'^\s*\|?\s*:?-+:?\s*\|.*$', '', text, flags=re.MULTILINE)
    
    # Multiple newlines
    text = re.sub(r'\n{3,}', '\n\n', text)
    
    return text.strip()


# ─── Neonize Event Handlers ──────────────────────────────────────────────────

@client.qr
def on_qr(client_instance, qr_data: bytes):
    """Capture QR code for web display instead of terminal."""
    qr_string = qr_data.decode("utf-8") if isinstance(qr_data, bytes) else str(qr_data)
    app_state["qr_codes"] = [qr_string]
    app_state["is_connected"] = False
    
    # Print QR to terminal
    print("\n" + "="*50)
    print(" SCAN THIS QR CODE TO LOG IN TO WHATSAPP")
    print("="*50 + "\n")
    try:
        import sys
        import io
        import os
        
        # Force terminal to UTF-8 on Windows
        if sys.platform == "win32":
            os.system("chcp 65001 > nul")
            
        if isinstance(sys.stdout, io.TextIOWrapper):
            sys.stdout.reconfigure(encoding='utf-8')
            
        import segno
        segno.make_qr(qr_string).terminal(compact=True)
    except Exception as e:
        logger.error(f"Failed to print QR to terminal: {e}")
    print("\n" + "="*50 + "\n")
    
    logger.info(f"QR code received. Scan via dashboard at http://localhost:{FLASK_PORT} or terminal.")


@client.event(ConnectedEv)
def on_connected(client_instance, event: ConnectedEv):
    app_state["is_connected"] = True
    app_state["qr_codes"] = []  # Clear QR codes once connected
    logger.info("Connected to WhatsApp!")


@client.event(PairStatusEv)
def on_pair_status(client_instance, event: PairStatusEv):
    app_state["pair_status"] = str(event)
    logger.info(f"Pair Status: {event}")


@client.event(MessageEv)
def on_message(client_instance, message: MessageEv):
    """Handles incoming messages."""
    global ACTIVE_USERS

    is_from_me = message.Info.MessageSource.IsFromMe
    sender_device = message.Info.MessageSource.Sender.Device

    logger.info(f"DEBUG: IsFromMe={is_from_me}, SenderDevice={sender_device}")

    if is_from_me:
        if sender_device == 0:
            logger.info("Processing message from user's primary device.")
        else:
            logger.info(f"Ignoring message from self (Device {sender_device}).")
            return

    # Check if the message is a text message, image, or audio
    text_content = ""
    media_data = None
    media_type = None

    if message.Message.conversation:
        text_content = message.Message.conversation
    elif message.Message.extendedTextMessage:
        text_content = message.Message.extendedTextMessage.text
    elif message.Message.imageMessage:
        media_type = "image"
        text_content = message.Message.imageMessage.caption or ""
        media_data = client_instance.download_any(message.Message)
    elif message.Message.audioMessage:
        media_type = "audio"
        text_content = ""
        media_data = client_instance.download_any(message.Message)

    # Extract sender JID and normalize user ID
    sender_jid = message.Info.MessageSource.Sender
    user_id = getattr(sender_jid, 'User', str(sender_jid))

    # Check for activation/deactivation commands
    cmd = text_content.strip().lower()

    if cmd == "destruction":
        ACTIVE_USERS.add(user_id)
        logger.info(f"Bot Activated for user {user_id}.")
        client_instance.send_message(sender_jid, "Bot Activated. Stand by for relay.")
        return
    elif cmd == "bellion":
        ACTIVE_USERS.discard(user_id)
        logger.info(f"Bot Deactivated for user {user_id}.")
        client_instance.send_message(sender_jid, "Bot Deactivated. Relay stopped.")
        return

    if user_id not in ACTIVE_USERS:
        logger.info(f"Bot is inactive for user {user_id}. Ignoring message.")
        return

    # Fallback prompts for media if no text was provided
    if media_type == "image" and not text_content:
        text_content = "Describe this image."
    elif media_type == "audio" and not text_content:
        text_content = "Please transcribe or process this audio."

    if not text_content and not media_data:
        return

    # Choose model based on media type
    if media_type == "image":
        model_to_use = OLLAMA_VISION_MODEL
    elif media_type == "audio":
        model_to_use = OLLAMA_AUDIO_MODEL
    else:
        model_to_use = OLLAMA_TEXT_MODEL

    # Generate response using Ollama
    images_list = [media_data] if media_data else None
    raw_response = query_ollama(text_content, model=model_to_use, images=images_list)
    
    response_text = format_for_whatsapp(raw_response)

    logger.info(f"Sending response: {response_text}")

    sender_jid = message.Info.MessageSource.Sender

    try:
        client_instance.send_message(sender_jid, response_text)
    except Exception as e:
        logger.error(f"Failed to send message: {e}")


# ─── Neonize Client Thread ───────────────────────────────────────────────────

def start_neonize_client():
    """Run the neonize client in a background thread."""
    try:
        client.connect()
    except Exception as e:
        logger.error(f"Neonize client error: {e}")
        app_state["is_connected"] = False


def launch_client_thread():
    """Launch the neonize client in a daemon thread."""
    t = threading.Thread(target=start_neonize_client, daemon=True)
    t.start()
    app_state["client_thread"] = t
    logger.info("Neonize client thread started.")
    return t


# ─── Flask Application ───────────────────────────────────────────────────────

app = Flask(__name__)


@app.route("/")
def dashboard():
    """Serve the developer dashboard."""
    return render_template("dashboard.html")


@app.route("/api/status")
def api_status():
    """Return system status as JSON."""
    uptime_seconds = int(time.time() - app_state["start_time"])
    hours, remainder = divmod(uptime_seconds, 3600)
    minutes, seconds = divmod(remainder, 60)

    return jsonify({
        "is_connected": app_state["is_connected"],
        "uptime": f"{hours}h {minutes}m {seconds}s",
        "uptime_seconds": uptime_seconds,
        "active_users": list(app_state["active_users"]),
        "active_users_count": len(app_state["active_users"]),
        "has_qr": len(app_state["qr_codes"]) > 0,
        "pair_status": app_state["pair_status"],
        "models": {
            "text": OLLAMA_TEXT_MODEL,
            "vision": OLLAMA_VISION_MODEL,
            "audio": OLLAMA_AUDIO_MODEL,
        }
    })


@app.route("/api/qr")
def api_qr():
    """Return the latest QR code as a base64-encoded PNG image."""
    if not app_state["qr_codes"]:
        return jsonify({"qr": None, "message": "No QR code available"})

    # Use the first QR code string
    qr_data = app_state["qr_codes"][0]

    # Generate QR code image
    qr = qrcode.QRCode(version=1, box_size=10, border=4)
    qr.add_data(qr_data)
    qr.make(fit=True)
    img = qr.make_image(fill_color="black", back_color="white")

    # Convert to base64
    buffer = io.BytesIO()
    img.save(buffer, format="PNG")
    buffer.seek(0)
    b64_image = base64.b64encode(buffer.getvalue()).decode("utf-8")

    return jsonify({
        "qr": f"data:image/png;base64,{b64_image}",
        "codes_count": len(app_state["qr_codes"]),
    })


@app.route("/api/delete-db", methods=["POST"])
def api_delete_db():
    """Password-protected endpoint to delete neonize.db and restart the client."""
    data = request.get_json() or {}
    password = data.get("password", "")

    if password != ADMIN_PASSWORD:
        return jsonify({"success": False, "error": "Invalid password"}), 403

    db_path = "neonize.db"
    try:
        # Reset state
        app_state["is_connected"] = False
        app_state["qr_codes"] = []
        app_state["active_users"].clear()

        # Delete the database file
        if os.path.exists(db_path):
            os.remove(db_path)
            logger.info("neonize.db deleted successfully.")
        else:
            logger.info("neonize.db not found — nothing to delete.")

        # Restart the client in a new thread
        launch_client_thread()

        return jsonify({"success": True, "message": "Database deleted. Reconnecting... Scan the new QR code."})
    except Exception as e:
        logger.error(f"Error deleting database: {e}")
        return jsonify({"success": False, "error": str(e)}), 500


# ─── Entry Point ──────────────────────────────────────────────────────────────

# Start neonize client at import time so it works with both:
#   - `python main.py` (dev)
#   - gunicorn `--preload main:app` (production/Docker)
launch_client_thread()

if __name__ == "__main__":
    # Dev server — use gunicorn in production
    app.run(host="0.0.0.0", port=FLASK_PORT, debug=False)

