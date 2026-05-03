# ─── Build Stage ──────────────────────────────────────────────────────────────
FROM python:3.11-slim AS base

# System dependencies required by neonize and Pillow (for QR code generation)
RUN apt-get update && apt-get install -y --no-install-recommends \
    gcc \
    libc6-dev \
    libmagic1 \
    ffmpeg \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Install Python dependencies
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Copy application code
COPY main.py .
COPY templates/ templates/

# ─── Runtime Configuration ────────────────────────────────────────────────────
ENV ADMIN_PASSWORD="change-me"
ENV OLLAMA_TEXT_MODEL="llama3"
ENV OLLAMA_VISION_MODEL="llava"
ENV OLLAMA_AUDIO_MODEL="qwen2-audio"
ENV FLASK_PORT=5000

# Expose the dashboard port
EXPOSE 5000

# Use gunicorn as the production WSGI server
# - Preload the app so the neonize client thread starts once
# - 1 worker because neonize uses a single shared client instance
# - Increase timeout for the long-running neonize startup
CMD ["gunicorn", \
     "--bind", "0.0.0.0:5000", \
     "--workers", "1", \
     "--threads", "4", \
     "--timeout", "120", \
     "--preload", \
     "main:app"]
