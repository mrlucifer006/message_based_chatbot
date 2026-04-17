# Project Details: WhatsApp Llama3 Chatbot

This document provides a thorough explanation of the project's logic, technical stack, and data flow.

## 1. Overview

The **WhatsApp Llama3 Chatbot** bridges the capabilities of a modern open-source LLM (Llama 3 and other models) with an accessible and widely-used messaging interface: WhatsApp. 
By hosting everything locally, the chatbot avoids paid cloud APIs and ensures total data privacy.

The application acts as a middleman that:
1. Simulates a WhatsApp Web device via `neonize`.
2. Reads incoming messages.
3. Prompts the local `Ollama` models.
4. Replies directly back into the WhatsApp conversation.

## 2. Component Design

The project consists of three main components:

### 2.1 WhatsApp Client (`neonize`)
We utilize `neonize`, a Python binding for the popular Go `whatsmeow` library. `neonize` handles the intricacies of the WhatsApp Multi-Device protocol using WebSockets. 
- **Session Data**: The WhatsApp device credentials, message history keys, and contact caches are stored securely in `neonize.db`.
- **Media Decoding**: Media items like audio notes and images are downloaded locally by hooking into `neonize`'s media classes and then processed.

### 2.2 Local Inference (`Ollama`)
Instead of hitting an external API, the bot hits a local API bound at `http://localhost:11434` (standard Ollama port).
- `llama3`: Handles standard text inputs.
- `llava`: A vision-augmented model that handles image attachments.
- `qwen2-audio`: Specialized for recognizing and answering prompts based on audio recordings (e.g., WhatsApp voice notes).

### 2.3 Dashboard interface (`Flask`)
To make managing the WhatsApp session easy (viewing the QR code, monitoring activity, wiping connection state), the application spins up a local Flask server (`http://localhost:5000`). It shares the memory state (`app_state` map) with the neonize thread.

## 3. Communication Workflow

1. **Initialization:**
   - On startup, the Neonize thread begins connecting to the WhatsApp servers.
   - If no valid session (`neonize.db`) exists, Neonize fires a `QREv` event.
   - The Flask server catches this string and serves it out as an image via `/api/qr`, to be scanned by the user.

2. **Ingestion:**
   - Incoming messages trigger the `MessageEv` listener.
   - The bot first checks whether the sender is itself to prevent infinite message loops. 
   - It looks at the user’s activation state. By default, incoming messages are ignored until the user specifically sends `destruction` to turn the bot "on" for that conversation.

3. **Processing:**
   - The type of the incoming payload is checked. Text, voice, and image payloads extract the relevant bytes and captions.
   - A synchronous call is made to the local `ollama` model depending on the payload format.
   
4. **Broadcast:**
   - The LLM's streaming response is captured completely.
   - The string is emitted as an outgoing text message to the original sender's JID via `client_instance.send_message`.

## 4. Container Layout (Docker)

To simplify the deployment puzzle, especially concerning media decoding (`ffmpeg`) and python bindings, a `Dockerfile` is provided that:
- Pins the image to `python:3.11-slim`.
- Installs `ffmpeg` via package manager.
- Installs Python requirements.
- Uses `gunicorn` coupled with event threads for the Flask server deployment.

A `docker-compose.yml` ensures that the `neonize.db` stays persistent on the host disk even when the image cycles, and binds internal docker routing (`host.docker.internal`) so the dockerized bot can "see" the host’s Ollama inference server.

## 5. Security & Privacy Considerations

- **Opt-In Mechanics**: The logic ensures no one gets unprompted automated replies, limiting context window thrashing. Users must intentionally activate the bot.
- **Admin Password**: The web admin panel uses a password-protected endpoint to manipulate `neonize.db`, preventing unauthorized session revocation.
- **Air Gapped LLM**: Because responses are fetched from the local machine loopback interface to Ollama, nothing conversational ever goes to an external provider (like OpenAI or AWS).
