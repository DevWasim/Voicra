"""
Voicra Whisper Transcription Service
Flask HTTP wrapper around OpenAI Whisper for containerized audio transcription.
Listens on port 9000 for multipart audio uploads.
"""

import os
import tempfile
import logging
from flask import Flask, request, jsonify
import whisper

app = Flask(__name__)
logging.basicConfig(level=logging.INFO)
logger = logging.getLogger("voicra-whisper")

# Load model on startup (cached in /root/.cache/whisper volume)
MODEL_NAME = os.environ.get("WHISPER_MODEL", "base.en")
logger.info(f"Loading Whisper model: {MODEL_NAME}")
model = whisper.load_model(MODEL_NAME)
logger.info(f"Whisper model '{MODEL_NAME}' loaded successfully")


@app.route("/health", methods=["GET"])
def health():
    """Health check endpoint for Docker."""
    return jsonify({"status": "healthy", "model": MODEL_NAME}), 200


@app.route("/transcribe", methods=["POST"])
def transcribe():
    """
    Transcribe audio file using Whisper.
    
    Expects multipart/form-data with:
        - file: audio file (MP3, M4A, WAV, OGG, OPUS, etc.)
        - model: (optional) whisper model override
    
    Returns:
        {
            "text": "full transcription",
            "confidence": 0.85,
            "duration": 125.4,
            "segments": [
                {
                    "start": 0.0,
                    "end": 5.2,
                    "text": "segment text",
                    "avg_logprob": -0.23
                }
            ],
            "language": "en"
        }
    """
    if "file" not in request.files:
        return jsonify({"error": "No audio file provided. Send as 'file' in multipart/form-data."}), 400

    audio_file = request.files["file"]
    
    if audio_file.filename == "":
        return jsonify({"error": "Empty filename."}), 400

    # Save to temp file (Whisper needs a file path)
    suffix = os.path.splitext(audio_file.filename)[1] or ".wav"
    with tempfile.NamedTemporaryFile(suffix=suffix, delete=False) as tmp:
        audio_file.save(tmp.name)
        tmp_path = tmp.name

    try:
        logger.info(f"Transcribing: {audio_file.filename} ({suffix})")
        
        # Run Whisper transcription
        result = model.transcribe(
            tmp_path,
            language="en",
            verbose=False
        )

        # Calculate confidence from average log probabilities
        segments = result.get("segments", [])
        if segments:
            avg_logprobs = [s.get("avg_logprob", -1.0) for s in segments]
            # Convert log probability to a 0-1 confidence score
            # avg_logprob typically ranges from -1.0 (low) to 0.0 (high)
            raw_confidence = sum(avg_logprobs) / len(avg_logprobs)
            confidence = max(0.0, min(1.0, 1.0 + raw_confidence))
        else:
            confidence = 0.0

        # Calculate total duration
        duration = 0.0
        if segments:
            duration = segments[-1].get("end", 0.0)

        # Build response
        response = {
            "text": result.get("text", "").strip(),
            "confidence": round(confidence, 4),
            "duration": round(duration, 2),
            "language": result.get("language", "en"),
            "segments": [
                {
                    "start": round(s.get("start", 0.0), 2),
                    "end": round(s.get("end", 0.0), 2),
                    "text": s.get("text", "").strip(),
                    "avg_logprob": round(s.get("avg_logprob", 0.0), 4),
                }
                for s in segments
            ],
        }

        logger.info(
            f"Transcription complete: {len(result.get('text', ''))} chars, "
            f"confidence={confidence:.2f}, duration={duration:.1f}s"
        )

        return jsonify(response), 200

    except Exception as e:
        logger.error(f"Transcription failed: {str(e)}")
        return jsonify({"error": f"Transcription failed: {str(e)}"}), 500

    finally:
        # Cleanup temp file
        if os.path.exists(tmp_path):
            os.unlink(tmp_path)


if __name__ == "__main__":
    app.run(host="0.0.0.0", port=9000, debug=False)
