# Developer Guide

Welcome to the Developer Guide for the WhatsApp Llama3 Chatbot project. This document covers the architecture, the developer dashboard, local development, and Docker deployment.
For an overarching functional and technical description, please refer to the [Project Details](PROJECT_DETAILS.md).

## Project Structure

- **`main.py`**: Core entry point — runs the neonize WhatsApp client and the Flask developer dashboard side by side via threading.
- **`templates/dashboard.html`**: Single-page developer dashboard UI (dark theme, auto-refreshing).
- **`requirements.txt`**: Python dependencies (`neonize`, `requests`, `ollama`, `flask`, `qrcode[pil]`, `gunicorn`).
- **`neonize.db`**: SQLite database auto-created by neonize to store WhatsApp session data.
- **`debug_proto.py`**: Utility to inspect neonize Protobuf event structures.
- **`ffmpeg/`**: FFmpeg binaries for media processing (local dev only — Docker installs via apt).
- **`Dockerfile`**: Container image definition (python:3.11-slim + gunicorn).
- **`docker-compose.yml`**: Docker Compose service definition with volume mounts and env vars.
- **`.dockerignore`**: Excludes unnecessary files from the Docker build context.

## Core Architecture (`main.py`)

The application runs two systems in parallel:

1. **Neonize WhatsApp client** — runs in a daemon thread, handles message events
2. **Flask/gunicorn web server** — serves the developer dashboard and REST API

### Shared State

A global `app_state` dict is shared between both systems:
```python
app_state = {
    "qr_codes": [],         # Latest QR strings from QREv
    "is_connected": False,  # Set by ConnectedEv
    "active_users": set(),  # Users who sent "destruction"
    "start_time": time.time(),
}
```

### Event Handlers

| Event | Handler | Description |
|---|---|---|
| `QREv` | `on_qr` | Captures QR code strings for web display |
| `ConnectedEv` | `on_connected` | Marks connection as active, clears QR |
| `PairStatusEv` | `on_pair_status` | Logs device pairing status |
| `MessageEv` | `on_message` | Handles incoming messages, activation commands, Ollama queries. Also applies WhatsApp formatting to AI responses before sending. |

### API Endpoints

| Endpoint | Method | Description |
|---|---|---|
| `/` | GET | Dashboard HTML page |
| `/api/status` | GET | JSON: connection state, uptime, active users, model config |
| `/api/qr` | GET | Base64-encoded QR code PNG (or null if connected) |
| `/api/delete-db` | POST | Password-protected database deletion + client restart |

---

## Local Development

### Prerequisites
- Python 3.8+
- [Ollama](https://ollama.com/) installed and running locally
- Required models pulled: `ollama pull gemma4`, `ollama pull llava`, `ollama pull qwen2-audio`

### Setup
```bash
pip install -r requirements.txt
python main.py
```

Open `http://localhost:5000` to access the developer dashboard. Scan the QR code shown on the page with WhatsApp → **Linked Devices → Link a Device**.

---

## Docker Deployment

### Quick Start (Docker Compose)
```bash
# Build and start the container
docker-compose up --build -d

# View logs
docker-compose logs -f chatbot

# Stop the container
docker-compose down
```

Open `http://localhost:5000` (or your server's IP) to access the dashboard.

### Building the Docker Image Manually
```bash
# Build the image
docker build -t whatsapp-bot .

# Create the session file first, or Docker makes a folder with that name
touch neonize.db

# Run the container
docker run -d \
  --name whatsapp-bot \
  -p 5000:5000 \
  -v ./neonize.db:/app/neonize.db \
  -e ADMIN_PASSWORD="change-me" \
  -e OLLAMA_HOST="http://host.docker.internal:11434" \
  --add-host=host.docker.internal:host-gateway \
  whatsapp-bot
```

### Exporting the Docker Image as a File

To share the container image without a registry:

```bash
# Save the image to a .tar file
docker save -o whatsapp-bot.tar whatsapp-bot

# Load it on another machine
docker load -i whatsapp-bot.tar
```

### Pushing to Docker Hub (Share via Link)

```bash
# Tag the image
docker tag whatsapp-bot yourusername/whatsapp-bot:latest

# Log in to Docker Hub
docker login

# Push the image
docker push yourusername/whatsapp-bot:latest
```

Others can then pull and run it:
```bash
docker pull yourusername/whatsapp-bot:latest
docker run -d -p 5000:5000 --name whatsapp-bot yourusername/whatsapp-bot:latest
```

### Essential Docker Commands

| Command | Description |
|---|---|
| `docker-compose up --build -d` | Build image and start container in background |
| `docker-compose down` | Stop and remove the container |
| `docker-compose logs -f chatbot` | Follow live container logs |
| `docker ps` | List running containers |
| `docker exec -it whatsapp-bot bash` | Open a shell inside the container |
| `docker restart whatsapp-bot` | Restart the container |
| `docker stop whatsapp-bot` | Stop the container |
| `docker rm whatsapp-bot` | Remove a stopped container |
| `docker images` | List all local images |
| `docker rmi whatsapp-bot` | Delete the image |
| `docker save -o file.tar whatsapp-bot` | Export image to a file |
| `docker load -i file.tar` | Import image from a file |

### Environment Variables

| Variable | Default | Description |
|---|---|---|
| `ADMIN_PASSWORD` | `change-me` | Password for deleting `neonize.db` from the dashboard |
| `OLLAMA_TEXT_MODEL` | `gemma4` | Model for text messages |
| `OLLAMA_VISION_MODEL` | `llava` | Model for image processing |
| `OLLAMA_AUDIO_MODEL` | `qwen2-audio` | Model for audio processing |
| `FLASK_PORT` | `5000` | Dashboard port |
| `OLLAMA_HOST` | (Ollama default) | URL of the Ollama server (set to `http://host.docker.internal:11434` in Docker) |

### Creating a New Container from Scratch

1. **Clone the repository**:
   ```bash
   git clone <your-repo-url>
   cd message_based_chatbot
   ```

2. **Make sure Docker and Ollama are running** on the host machine.

3. **Build and start**:
   ```bash
   docker-compose up --build -d
   ```

4. **Open the dashboard** at `http://localhost:5000` and scan the QR code.

5. **Test the bot**: Send `destruction` to the WhatsApp number linked to the bot to activate it, then send a message.

---

## Making Modifications

### Changing the AI Models
Configure models via environment variables or at the top of `main.py`:
```python
OLLAMA_TEXT_MODEL = os.environ.get("OLLAMA_TEXT_MODEL", "gemma4")
OLLAMA_VISION_MODEL = os.environ.get("OLLAMA_VISION_MODEL", "llava")
OLLAMA_AUDIO_MODEL = os.environ.get("OLLAMA_AUDIO_MODEL", "qwen2-audio")
```

### Adding New Commands
Extend the conditional checks in the `on_message` function:
```python
cmd = text_content.strip().lower()

if cmd == "status":
    client_instance.send_message(sender_jid, "Systems operational. Ollama AI is online.")
    return
```

### Customizing the System Prompt
Add a system prompt to `query_ollama`:
```python
response = ollama.chat(model=model, messages=[
    {'role': 'system', 'content': 'You are a sarcastic but helpful assistant.'},
    {'role': 'user', 'content': prompt},
])
```

## Debugging

- Run `python debug_proto.py` to explore neonize Protobuf fields.
- Check container logs: `docker-compose logs -f chatbot`
- Check the dashboard at `http://localhost:5000/api/status` for JSON system state.
