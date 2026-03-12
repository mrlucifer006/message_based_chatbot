# Developer Guide

Welcome to the Developer Guide for the WhatsApp Llama3 Chatbot project. This document offers insight into the architecture, the main components of the codebase, and how you can extend or debug the bot.

## Project Structure

- **`main.py`**: The core entry point of the bot. Handles WhatsApp event listening, state tracking, and Ollama queries.
- **`requirements.txt`**: Contains the necessary Python dependencies (`neonize`, `requests`, `ollama`).
- **`neonize.db`**: An SQLite database automatically created by `neonize` to securely store WhatsApp session data and login tokens across restarts.
- **`sample.py`**: A small script demonstrating how to directly instantiate the `ollama` python client and test the Llama3 model outside of WhatsApp.
- **`debug_proto.py`**: A utility script used to inspect and dump the Protobuf (`MessageEv`, `MessageInfo`, etc.) definitions inside `neonize`. Very helpful when you need to understand the nested structure of incoming events.
- **`ffmpeg/`**: Contains binaries for FFmpeg, which is required by `neonize` to process and encode media assets (audio, video, images) sent via WhatsApp.

## Core Architecture (`main.py`)

The application revolves around the `NewClient` instance from `neonize`.

1. **Initialization**: The client hooks into WhatsApp using the `neonize.db` for session recovery.
2. **Event Handlers**:
   - `@client.event(ConnectedEv)`: Logs successful connection.
   - `@client.event(PairStatusEv)`: Logs device pairing status.
   - `@client.event(MessageEv)`: The main logic handler for incoming messages.
3. **Message Filtering (`on_message`)**:
   - The handler ignores messages sent by the bot's own auxiliary clients (`sender_device != 0`) to prevent loopbacks.
   - Extracts `conversation` or `extendedTextMessage.text` to fetch the actual string content sent.
4. **State Management (`ACTIVE_USERS`)**:
   - Maintains a set of user JIDs (WhatsApp user identifiers).
   - Looks for `destruction` to add a user to the active set, and `bellion` to remove them.
   - If a user is not in `ACTIVE_USERS`, incoming messages are simply dropped/ignored.
5. **Media Handling & Routing**:
   - Downloads media payloads (images or audio) using `client.download_any(message.Message)`.
   - Based on the media type, dynamically selects the target Ollama model (`OLLAMA_VISION_MODEL` or `OLLAMA_AUDIO_MODEL`) instead of the default text model.
6. **Ollama Integration (`query_ollama`)**:
   - Invokes `ollama.chat()` asynchronously. Sets the `'role'` to `'user'` and passes the message content.
   - For multimodal inputs, it injects the downloaded raw byte data directly into the `images` parameter of Ollama API.

## Making Modifications

### Changing the AI Models
You can configure which models are utilized for different types of data at the top of `main.py`:
```python
OLLAMA_TEXT_MODEL = "llama3"
OLLAMA_VISION_MODEL = "llava"          # Used for image processing
OLLAMA_AUDIO_MODEL = "qwen2-audio"     # Used for audio transcription/processing
```
Ensure that you have pulled the new model locally using the command `ollama pull <model_name>`.

### Customizing the System Prompt
By default, the script only passes the user's message. If you want the bot to have a specific persona, modify the `messages` list within `query_ollama`:
```python
response = ollama.chat(model=OLLAMA_MODEL, messages=[
    {'role': 'system', 'content': 'You are a sarcastic but helpful assistant.'},
    {'role': 'user', 'content': prompt},
])
```

### Adding New Commands
You can add more commands by extending the conditional checks in the `on_message` function:
```python
cmd = text_content.strip().lower()

if cmd == "status":
    client.send_message(sender_jid, "Systems operational. Ollama AI is online.")
    return
```

## Debugging

If you are dealing with new WhatsApp message types (e.g., image attachments, location pins):
1. Run `python debug_proto.py` to explore the Protobuf fields available in the `neonize` objects.
2. Inspect the raw `MessageEv` structure logged in your console to find where the payload data sits.
