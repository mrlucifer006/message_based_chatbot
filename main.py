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

OLLAMA_MODEL = "llama3"

def query_ollama(prompt):
    """
    Sends the user's message to the local Ollama instance using the ollama library.
    """
    try:
        response = ollama.chat(model=OLLAMA_MODEL, messages=[
            {'role': 'user', 'content': prompt},
        ])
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

    # Check if the message is a text message
    text_content = ""
    if message.Message.conversation:
        text_content = message.Message.conversation
    elif message.Message.extendedTextMessage:
        text_content = message.Message.extendedTextMessage.text
    
    if not text_content:
        return

    logger.info(f"Received message: {text_content}")

    # Check for activation/deactivation commands
    # Normalized to lowercase for easier matching
    cmd = text_content.strip().lower()
    
    # Get the sender's JID to reply privately to them only
    sender_jid = message.Info.MessageSource.Sender
    
    # Use the 'User' attribute of the JID as a unique identifier for the chat
    user_id = getattr(sender_jid, 'User', str(sender_jid))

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

    # Generate response using Ollama
    response_text = query_ollama(text_content)
    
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
