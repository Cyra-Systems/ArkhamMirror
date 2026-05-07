.PHONY: help up down build logs migrate install test lint stan psalm shell tinker shard-list dusk shell-postgres shell-redis ci-local fmt fmt-check seed clean

COMPOSE = docker compose -f docker-compose.laravel.yml
DEV = $(COMPOSE) -f docker-compose.laravel.override.yml

help:
	@echo "Shattered (Laravel) — make targets"
	@echo ""
	@echo "  make up                 Start the production-like stack"
	@echo "  make dev                Start the dev stack (source-mounted)"
	@echo "  make down               Stop and remove containers"
	@echo "  make build              Rebuild images"
	@echo "  make logs               Tail combined logs"
	@echo "  make migrate            php artisan migrate (in container)"
	@echo "  make install            php artisan shard:install --all"
	@echo "  make test               Run Pest suite"
	@echo "  make lint               Pint --test"
	@echo "  make fmt                Pint (write)"
	@echo "  make stan               Larastan / PHPStan analyse"
	@echo "  make ci-local           Replicate the CI pipeline locally"
	@echo "  make shard-list         php artisan shard:list"
	@echo "  make shell              Bash inside the app container"
	@echo "  make shell-postgres     psql shell"
	@echo "  make shell-redis        redis-cli shell"

up:
	$(COMPOSE) up -d --build

dev:
	$(DEV) up -d --build

down:
	$(COMPOSE) down

build:
	$(COMPOSE) build

logs:
	$(COMPOSE) logs -f --tail=200

migrate:
	$(COMPOSE) exec app php artisan migrate --force

install:
	$(COMPOSE) exec app php artisan shard:install --all

test:
	cd laravel && ./vendor/bin/pest --parallel --colors=never

lint:
	cd laravel && ./vendor/bin/pint --test

fmt:
	cd laravel && ./vendor/bin/pint

fmt-check:
	cd laravel && ./vendor/bin/pint --test

stan:
	cd laravel && ./vendor/bin/phpstan analyse --no-progress --memory-limit=2G

ci-local: fmt-check stan test

shard-list:
	$(COMPOSE) exec app php artisan shard:list

shell:
	$(COMPOSE) exec app bash

tinker:
	$(COMPOSE) exec app php artisan tinker

shell-postgres:
	$(COMPOSE) exec postgres psql -U arkham -d arkhamdb

shell-redis:
	$(COMPOSE) exec redis redis-cli

dusk:
	$(COMPOSE) exec app php artisan dusk

seed:
	$(COMPOSE) exec app php artisan db:seed --force

clean:
	$(COMPOSE) down -v
	rm -rf laravel/storage/framework/cache/* laravel/storage/framework/views/* laravel/storage/logs/*
