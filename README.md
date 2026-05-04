# Voicra — AI Memorial Platform

<p align="center">
  <img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="300" alt="Laravel Logo">
</p>

**Voicra** is a deeply personal AI platform designed to help people reconnect with loved ones who have passed away. By combining modern AI technologies like Retrieval-Augmented Generation (RAG), voice synthesis, and automated transcription, Voicra creates a digital memorial where you can engage in meaningful conversations with the essence of a person.

---

## 🌟 Key Features

- **🧠 Memory Building (RAG)**: Upload documents, chat exports (WhatsApp/Messenger), or personal stories. Voicra uses vector embeddings to retrieve relevant memories during conversations.
- **🎙️ Voice Cloning**: Clone a loved one's voice using as little as 30 seconds of audio, enabling them to "speak" back to you in a natural, familiar tone.
- **💬 AI Conversations**: Engage in text or voice-based chats powered by Anthropic's Claude or OpenAI's GPT models, tailored by the uploaded memories.
- **🔒 Privacy & Ethics**: Built-in consent verification and ethical safeguards to ensure the platform is used with respect and honor.
- **📊 Subscription Tiers**: Scalable architecture supporting Free, Premium, and Legacy tiers with different memory limits.

---

## 🛠️ Technology Stack

- **Backend**: [Laravel 11](https://laravel.com), PHP 8.3
- **Frontend**: [Livewire 3](https://livewire.laravel.com), [Alpine.js](https://alpinejs.dev), [Tailwind CSS 4](https://tailwindcss.com)
- **Database**: [PostgreSQL 16](https://www.postgresql.org) with [pgvector](https://github.com/pgvector/pgvector)
- **Real-time**: [Redis](https://redis.io), [Laravel Horizon](https://laravel.com/docs/horizon)
- **Storage**: [MinIO](https://min.io) (S3-compatible local storage)
- **AI Services**: 
  - **LLM**: Anthropic Claude / OpenAI GPT
  - **Voice**: [ElevenLabs](https://elevenlabs.io)
  - **Transcription**: [OpenAI Whisper](https://github.com/openai/whisper) (Self-hosted via Docker)

---

## 🚀 Installation (Step by Step)

Voicra is fully containerized with Docker. Follow these steps to get started:

### 1. Prerequisites
Ensure you have the following installed on your machine:
- [Docker & Docker Compose](https://www.docker.com/products/docker-desktop)
- [Make](https://www.gnu.org/software/make/) (Standard on Linux/Mac, can be installed via [Chocolatey](https://chocolatey.org/) on Windows)

### 2. Clone the Repository
```bash
git clone https://github.com/Voicra/Voicra.git
cd Voicra
```

### 3. Configure Environment Variables
Copy the example environment file:
```bash
cp src/.env.example src/.env
```
Open `src/.env` and provide your API keys for the AI services:
- `ANTHROPIC_API_KEY` or `OPENAI_API_KEY`
- `ELEVENLABS_API_KEY`

### 4. Automated Setup
Run the setup command. This will build the containers, install dependencies, run migrations, and compile assets:
```bash
make setup
```

### 5. Access the Platform
Once complete, you can access Voicra at:
- **Web App**: [http://localhost](http://localhost)
- **MinIO Console**: [http://localhost:9001](http://localhost:9001) (Access: `voicra` / `voicrasecret`)

---

## 📖 Development Commands

Use the following `make` commands to manage your environment:

- `make dev`: Start containers and watch logs.
- `make down`: Stop all services.
- `make fresh`: Reset the database and re-run migrations.
- `make logs`: View real-time logs.
- `make test`: Run the PHPUnit test suite.
- `make destroy`: **Danger!** Deletes all volumes, databases, and media.

---

## 📂 Project Structure

- `src/`: The Laravel application source code.
- `docker/`: Dockerfiles and configuration for PHP, Nginx, PostgreSQL, and Whisper.
- `Makefile`: Shorthand commands for common tasks.
- `backups/`: Default directory for database and media backups.

---

## 🛡️ Ethics & Safety

Voicra is designed for memorialization and healing. We strictly prohibit the use of this platform for malicious impersonation or any non-consensual use of a person's likeness or voice.

---

## 📄 License

The Voicra platform is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).