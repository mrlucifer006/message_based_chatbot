import logging
import ollama
import os
from neonize.client import NewClient
from neonize.events import MessageEv, PairStatusEv, ConnectedEv
from neonize.utils import log
from datetime import timedelta

# Configure logging
logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(name)s - %(levelname)s - %(message)s')
logger = logging.getLogger(__name__)

# Initialize the client with the database file
client = NewClient("neonize.db")

OLLAMA_TEXT_MODEL = "llama3"
OLLAMA_VISION_MODEL = "llava"          # Example vision model
OLLAMA_AUDIO_MODEL = "qwen2-audio"     # Example audio model (if supported by your Ollama setup)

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

@client.event(ConnectedEv)
def on_connected(client, event: ConnectedEv):
    logger.info("Connected to WhatsApp!")

@client.event(PairStatusEv)
def on_pair_status(client, event: PairStatusEv):
    logger.info(f"Pair Status: {event}")

# Set to keep track of active state per user
ACTIVE_USERS = set()

@client.event(MessageEv)
def on_message(client, message: MessageEv):
    """
    Handles incoming messages.
    """
    global ACTIVE_USERS
    
    # Filter out messages sent by the bot itself (Device > 0 usually)
    # The user's phone is usually Device 0.
    # We want to allow the user to talk to the bot (IsFromMe=True, Device=0)
    # But prevent the bot from replying to itself (IsFromMe=True, Device=BotDeviceID)
    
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
        media_data = client.download_any(message.Message)
    elif message.Message.audioMessage:
        media_type = "audio"
        text_content = "" # Audio messages typically do not have captions
        media_data = client.download_any(message.Message)
    
    # Extract sender JID and normalize user ID
    sender_jid = message.Info.MessageSource.Sender
    user_id = getattr(sender_jid, 'User', str(sender_jid))

    # Check for activation/deactivation commands
    cmd = text_content.strip().lower()

    if cmd == "destruction":
        ACTIVE_USERS.add(user_id)
        logger.info(f"Bot Activated for user {user_id}.")
        client.send_message(sender_jid, "Bot Activated. Stand by for relay.")
        return
    elif cmd == "bellion":
        ACTIVE_USERS.discard(user_id)
        logger.info(f"Bot Deactivated for user {user_id}.")
        client.send_message(sender_jid, "Bot Deactivated. Relay stopped.")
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
    response_text = query_ollama(text_content, model=model_to_use, images=images_list)
    
    logger.info(f"Sending response: {response_text}")

    # Get the sender's JID to reply privately to them only
    sender_jid = message.Info.MessageSource.Sender

    try:
        client.send_message(sender_jid, response_text)
    except Exception as e:
        logger.error(f"Failed to send message: {e}")


if __name__ == "__main__":
    try:
        client.connect()
    except KeyboardInterrupt:
        logger.info("Bot stopped by user.")
    except Exception as e:
        logger.error(f"An error occurred: {e}")
