#!/bin/bash
echo "🚀 Iniciando Cold Blood System..."
cd /var/www/html
docker compose down 2>/dev/null || true
docker compose up -d
sleep 5
docker compose exec -T db mysql -uroot -proot -e "SELECT 1" > /dev/null 2>&1 && echo "✅ Banco OK" || echo "⚠️ Banco não respondeu"
docker compose exec -T app rm -rf /var/www/html/storage/cache/twig/* 2>/dev/null || true
docker compose exec -T app supervisorctl restart websocket 2>/dev/null || true
echo "✅ Pronto! Acesse: http://localhost:8000"
