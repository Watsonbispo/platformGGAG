# Setup Diário - Cold Blood System

## Iniciar o Projeto

```bash
cd /home/watson/cold_blood_system
docker compose up -d
sleep 5
docker compose exec -T app rm -rf /var/www/html/storage/cache/twig/*
docker compose exec -T app supervisorctl restart websocket
docker compose ps
```

## Verificar Status

```bash
docker compose ps
docker compose logs --tail=50 app
docker compose exec -T app supervisorctl status websocket
```

## Versionamento Git

```bash
git status
git add .
git commit -m "Descrição das mudanças"
git log --oneline -10
```
