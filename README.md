# WhatsApp Chatbot with Local AI

A WhatsApp bot that answers messages using models running on your own computer through [Ollama](https://ollama.com/). A small Flask dashboard shows the pairing QR code and connection status.

**Dashboard demo:** https://mrlucifer006.github.io/message_based_chatbot/ (simulated, not connected to a bot)

## Features

- Sends text to `gemma4`, images to `llava` and audio to `qwen2-audio`; audio support is experimental
- Each sender turns the bot on with `destruction` and off with `bellion`
- Converts Markdown replies to WhatsApp formatting
- Dashboard with QR pairing, live status and a password-protected session reset

## Tech stack

Python, Flask, neonize (WhatsApp client), Ollama, Docker

## How to run

1. Install Ollama and pull the models you want:

   ```bash
   ollama pull gemma4
   ollama pull llava
   ollama pull qwen2-audio
   ```

2. Set your own `ADMIN_PASSWORD` environment variable, then start the bot:

   ```bash
   pip install -r requirements.txt
   python main.py
   ```

3. Open http://localhost:5000 and scan the QR code with WhatsApp.

The model names can be changed with `OLLAMA_TEXT_MODEL`, `OLLAMA_VISION_MODEL` and `OLLAMA_AUDIO_MODEL`.

## Notes

- Student project. `AI summit/` holds the presentation files.
- Pairing creates `neonize.db`, which gives access to the linked WhatsApp account. Keep it private and never commit it.
- Which senders have the bot switched on is kept in memory and resets on restart.
- The Docker files are a starting point: the container still needs a route to Ollama on the host and a volume for the session.
- More detail: [developer guide](DEVELOPER_GUIDE.md), [project details](PROJECT_DETAILS.md) (parts of both are out of date).
