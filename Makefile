.PHONY: up down build migrate seed fresh test artisan

up:        ; docker compose up -d
down:      ; docker compose down
build:     ; docker compose build
migrate:   ; docker compose exec backend php artisan migrate
seed:      ; docker compose exec backend php artisan db:seed
fresh:     ; docker compose exec backend php artisan migrate:fresh --seed
artisan:   ; docker compose exec backend php artisan $(ARGS)
test:      ; docker compose exec backend php artisan test && docker compose exec frontend npm test
