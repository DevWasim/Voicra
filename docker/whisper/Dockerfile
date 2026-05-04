FROM python:3.11-slim

# System dependencies for audio processing
RUN apt-get update && apt-get install -y \
    ffmpeg \
    curl \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Install Python dependencies
RUN pip install --no-cache-dir --upgrade pip setuptools wheel
RUN pip install --no-cache-dir \
    flask==3.0.* \
    gunicorn==21.2.* \
    openai-whisper \
    torch --extra-index-url https://download.pytorch.org/whl/cpu

WORKDIR /app
COPY server.py /app/server.py

EXPOSE 9000

CMD ["gunicorn", "--bind", "0.0.0.0:9000", "--timeout", "300", "--workers", "2", "server:app"]
