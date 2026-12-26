#!/usr/bin/env bash
# Sobe o site na porta 8000. No Codespaces, o endereÃ§o pÃºblico muda a cada ambiente.
set -e
url=""
[ -n "$CODESPACE_NAME" ] && url="https://${CODESPACE_NAME}-8000.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN:-app.github.dev}"
sed -i "s|^AVA_URL_PUBLICA=.*|AVA_URL_PUBLICA=${url}|" .env
export PHP_CLI_SERVER_WORKERS=4
setsid nohup php artisan serve --host=0.0.0.0 --port=8000 --no-reload > storage/logs/demonstracao.log 2>&1 &
# Espera o site responder, para a aba não abrir antes da hora.
for _ in $(seq 60); do curl -sf -o /dev/null http://localhost:8000/up && exit 0; sleep 1; done
echo "O AVA não respondeu. Veja storage/logs/demonstracao.log"; exit 1
