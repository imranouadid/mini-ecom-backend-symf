MAKEFLAGS += --no-print-directory

ifneq ("$(wildcard app/.env.local)","")
    include app/.env.local
    include .env.local
    ENV_FILE := .env.local
else
    include app/.env
    include .env
    ENV_FILE := .env
endif
export

COMPOSE = docker-compose --env-file $(ENV_FILE)
PHP_CONTAINER := $(PHP_CONTAINER_NAME)
NGINX_CONTAINER := $(NGINX_CONTAINER_NAME)
POSTGRES_CONTAINER := $(POSTGRES_CONTAINER_NAME)

default: help


build: ## Build images stack
	@$(COMPOSE) build

up: ## Start stack
	@echo "🔧 Using $(ENV_FILE) with APP_ENV=$(APP_ENV)"
	@$(COMPOSE) up -d

down: ## Drop the containers stack
	@$(COMPOSE) down --remove-orphans

setup: ## Setup the stack
	@$(COMPOSE) build
	@make up
	@make install
	@make db-create
	@make db-migrate
	@make cache-clear

stop: ## Stop stack
	@$(COMPOSE) stop

restart: ## Restart stack
	@make stop
	@make up

install:  ## Install dependencies
	@make app-exec-cmd OPT="composer install --no-interaction"

logs: ## Show containers logs
	@$(COMPOSE) logs

app-exec-cmd: ## Execute commands in PHP container
	@docker exec $(PHP_CONTAINER) bash -c "${OPT}"

nginx-exec-cmd:	## Execute commands in Nginx container
	@docker exec $(NGINX_CONTAINER) sh -c "${OPT}"

db-exec-cmd: ## Execute commands in DB application container
	@docker exec $(POSTGRES_CONTAINER) sh -c "${OPT}"

sh-app:  ## Connect to PHP container
	@docker exec -it $(PHP_CONTAINER) bash

sh-nginx:  ## Connect to Nginx container
	@docker exec -it $(NGINX_CONTAINER) sh

sh-db:  ## Connect to database container
	@docker exec -it $(POSTGRES_CONTAINER) bash

create-admin-account:  ## Create new admin account
	docker exec -it $(PHP_CONTAINER) php bin/console app:create-admin-account

cache-clear: ## Clear cache
	@make app-exec-cmd OPT="php bin/console cache:clear --env=$(APP_ENV) && php bin/console cache:warmup --env=$(APP_ENV)"

db-migrate:  ## Run migrations
	@make app-exec-cmd OPT="php bin/console doctrine:migrations:migrate --no-interaction"

db-create:  ## Create database
	@make app-exec-cmd OPT="php bin/console doctrine:database:create --if-not-exists"

db-remove: ## Remove database
	@if [ "$(APP_ENV)" = "prod" ]; then \
		echo "ERROR: Refusing to drop DB in production!"; \
		exit 0; \
	fi; \
	read -p "Type 'yes' to drop the database: " ans; \
	[ "$$ans" = "yes" ] && \
		make app-exec-cmd OPT="php bin/console doctrine:database:drop --if-exists --force" || \
		echo "Aborted."

help: ## This help dialog.
	@awk -F ':|##' '/^[^\t].+?:.*?##/ {printf "\033[36m%-30s\033[0m %s\n", $$1, $$NF}' $(MAKEFILE_LIST)
