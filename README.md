# WhatsApp Gemma4 Chatbot

A Python-based WhatsApp chatbot powered by the [Ollama](https://ollama.com/) local AI model runner and the `neonize` library. 

This bot listens to your WhatsApp messages, triggers activation or deactivation via special keywords, and uses the `gemma4` model locally to generate conversational responses to user messages.

## Features

- **WhatsApp Integration**: Hooks into WhatsApp Web using the `neonize` library.
- **Multimodal AI Processing**: Queries a locally running Ollama instance to handle text (`gemma4`), images (`llava`), and audio (`qwen2-audio`).
- **Activation/Deactivation Toggle**: Users can turn the bot on (`destruction`) and off (`bellion`) per-chat using specific keywords.
- **Self-Message Filtering**: Ignores messages sent from other devices to avoid infinite loops or the bot replying to itself.
- **Developer Dashboard**: A built-in web interface at `http://localhost:5000` to monitor status, view pairing QR codes, and manage the database.

## Prerequisites

1. **Python 3.8+**
2. **Ollama**: You must have [Ollama](https://ollama.com/) installed and running locally on your machine.
3. **Llama Models**: Pull the required models via Ollama.
   - Text Model: `ollama run gemma4`
   - Vision Model (for images): `ollama run llava`
   - Audio Model (for audio): `ollama run qwen2-audio` (or your preferred compatible audio model).
4. **FFmpeg**: Required by `neonize` for handling media. Make sure FFmpeg is installed and added to your system's PATH, or use the pre-packaged FFmpeg directory.

## Installation

1. Clone or download this project.
2. Install the required Python dependencies:
   ```bash
   pip install -r requirements.txt
   ```
   *(This will install `neonize`, `requests`, and `ollama`.)*

## Usage

1. **Start the Bot**: Run the main script.
   ```bash
   python main.py
   ```
2. **Scan the QR Code**: Open the dashboard at `http://localhost:5000`. The first time you run the bot, a QR code will be displayed here. Scan it using your WhatsApp app to pair the device.
3. **Bot State Commands**: In any WhatsApp conversation with the number hosting the bot, use the following commands:
   - `destruction`: Activates the bot for that specific user "chat". The bot will reply with "Bot Activated. Stand by for relay."
   - `bellion`: Deactivates the bot. The bot will stop routing messages to Gemma4 and reply with "Bot Deactivated. Relay stopped."

Once activated via the `destruction` command, any subsequent text messages sent by the user will be routed to the local Ollama instance, and the bot will reply with the generated response.

## Documentation

- **[Developer Guide](DEVELOPER_GUIDE.md)**: Instructions on local development, Docker deployment, and extending the codebase.
- **[Project Details](PROJECT_DETAILS.md)**: An in-depth overview of the application components and data flows.

## Notes

- Session data is saved locally to `neonize.db`. If you need to re-authenticate or reset the connection, you can delete this file and restart the script.
- The bot handles exceptions to ensure graceful degradation if the Ollama service is not running or unreachable.
