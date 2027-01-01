APP_CONTAINER ?= tasks_app

DOCKER_COMPOSE ?= docker compose --env-file .env

# ---------------------------------------------------------
# Docker targets
# ---------------------------------------------------------
up:
	$(DOCKER_COMPOSE) up -d

down:
	$(DOCKER_COMPOSE) down

restart:
	$(DOCKER_COMPOSE) down && $(DOCKER_COMPOSE) up -d

logs:
	$(DOCKER_COMPOSE) logs -f

ps:
	$(DOCKER_COMPOSE) ps

fresh:
	$(DOCKER_COMPOSE) down -v
	$(DOCKER_COMPOSE) up -d --build

# ---------------------------------------------------------
# App Container Targets
# ---------------------------------------------------------

sh:
	docker exec -it $(APP_CONTAINER) sh

tinker:
	docker exec -it $(APP_CONTAINER) php artisan tinker

migrate:
	docker exec -it $(APP_CONTAINER) php artisan migrate

ide-helper:
	docker exec -it $(APP_CONTAINER) php artisan ide-helper:models -n -M
