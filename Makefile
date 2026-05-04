.PHONY: setup dev down import-whatsapp backup destroy logs fresh test

# ─── Colors ──────────────────────────────────────────────
CYAN := \033[36m
GREEN := \033[32m
RED := \033[31m
RESET := \033[0m

# ─── Setup (First time) ─────────────────────────────────
setup:
	@echo "$(CYAN)╔══════════════════════════════════════╗$(RESET)"
	@echo "$(CYAN)║     Voicra — Setting Up Environment  ║$(RESET)"
	@echo "$(CYAN)╚══════════════════════════════════════╝$(RESET)"
	@if [ ! -f src/.env ]; then cp src/.env.example src/.env; echo "$(GREEN)✓ .env created$(RESET)"; fi
	docker compose build --no-cache
	docker compose up -d
	@echo "$(CYAN)⏳ Waiting for services to be healthy...$(RESET)"
	@sleep 15
	docker compose exec app composer install
	docker compose exec app php artisan key:generate
	docker compose exec app php artisan migrate --force
	docker compose exec app php artisan storage:link
	docker compose exec app npm install
	docker compose exec app npm run build
	@echo ""
	@echo "$(GREEN)╔══════════════════════════════════════╗$(RESET)"
	@echo "$(GREEN)║     Voicra is ready at localhost:80   ║$(RESET)"
	@echo "$(GREEN)║     MinIO Console: localhost:9001     ║$(RESET)"
	@echo "$(GREEN)╚══════════════════════════════════════╝$(RESET)"

# ─── Development (Start with logs) ──────────────────────
dev:
	@echo "$(CYAN)▶ Starting Voicra development environment...$(RESET)"
	docker compose up -d
	docker compose logs -f --tail=50

# ─── Stop all containers ────────────────────────────────
down:
	docker compose down

# ─── Import WhatsApp Export ─────────────────────────────
# Usage: make import-whatsapp PERSONA_ID=xxx FILE=chat.txt
import-whatsapp:
	@if [ -z "$(PERSONA_ID)" ] || [ -z "$(FILE)" ]; then \
		echo "$(RED)✗ Usage: make import-whatsapp PERSONA_ID=<uuid> FILE=<path>$(RESET)"; \
		exit 1; \
	fi
	docker compose exec app php artisan voicra:import-whatsapp $(PERSONA_ID) $(FILE)

# ─── Backup ─────────────────────────────────────────────
backup:
	@echo "$(CYAN)📦 Creating Voicra backup...$(RESET)"
	@mkdir -p backups
	@TIMESTAMP=$$(date +%Y%m%d_%H%M%S); \
	docker compose exec -T postgres pg_dump -U voicra voicra > backups/voicra_db_$$TIMESTAMP.sql; \
	echo "$(GREEN)✓ Database dumped to backups/voicra_db_$$TIMESTAMP.sql$(RESET)"; \
	docker compose exec -T minio mc mirror /data backups/minio_$$TIMESTAMP 2>/dev/null || true; \
	echo "$(GREEN)✓ Backup complete$(RESET)"

# ─── Fresh (Reset everything) ───────────────────────────
fresh:
	docker compose exec app php artisan migrate:fresh --force
	@echo "$(GREEN)✓ Database reset$(RESET)"

# ─── Run Tests ──────────────────────────────────────────
test:
	docker compose exec app php artisan test

# ─── View Logs ──────────────────────────────────────────
logs:
	docker compose logs -f --tail=100

# ─── Destroy (Full teardown) ────────────────────────────
destroy:
	@echo "$(RED)⚠  This will destroy ALL Voicra data including database, uploads, and volumes.$(RESET)"
	@read -p "Type 'DESTROY' to confirm: " confirm; \
	if [ "$$confirm" = "DESTROY" ]; then \
		docker compose down -v --remove-orphans; \
		docker system prune -f; \
		echo "$(RED)✗ Voicra destroyed$(RESET)"; \
	else \
		echo "$(GREEN)✓ Aborted$(RESET)"; \
	fi
