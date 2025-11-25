# ✅ Correção de Permissões de Sessões

## Problema
```
Warning: session_start(): open(/var/www/html/storage/sessions/sess_xxx, O_RDWR) failed: Permission denied (13)
```

## Solução Aplicada

### 1. Permissões Corrigidas no Container
```bash
docker exec cold_blood_app chown -R www-data:www-data /var/www/html/storage
docker exec cold_blood_app chmod -R 775 /var/www/html/storage
docker exec cold_blood_app chmod -R 775 /var/www/html/storage/sessions
```

### 2. Entrypoint Atualizado
O arquivo `docker/entrypoint.sh` foi atualizado para garantir que as permissões sejam configuradas automaticamente na inicialização do container:

```bash
# Garante que a pasta de sessões existe e tem permissões corretas
mkdir -p /var/www/html/storage/sessions
chown -R www-data:www-data /var/www/html/storage/sessions
chmod -R 775 /var/www/html/storage/sessions
```

### 3. Configuração do PHP
O PHP está configurado para usar:
- **session.save_path**: `/var/www/html/storage/sessions`
- **Permissões**: `775` (rwxrwxr-x)
- **Proprietário**: `www-data:www-data`

## Verificação

Para verificar se está funcionando:
```bash
# Verificar permissões
docker exec cold_blood_app ls -la /var/www/html/storage/sessions

# Testar escrita
docker exec cold_blood_app touch /var/www/html/storage/sessions/test.txt
docker exec cold_blood_app rm /var/www/html/storage/sessions/test.txt
```

## Se o Problema Persistir

Se ainda houver problemas após reiniciar o container:

1. **Reconstruir o container**:
```bash
docker-compose down
docker-compose up -d --build
```

2. **Ou corrigir manualmente**:
```bash
docker exec cold_blood_app chown -R www-data:www-data /var/www/html/storage
docker exec cold_blood_app chmod -R 775 /var/www/html/storage
```

## Nota
As permissões `775` permitem que:
- O proprietário (`www-data`) leia, escreva e execute
- O grupo (`www-data`) leia, escreva e execute
- Outros leiam e executem

Isso garante que o PHP-FPM (rodando como `www-data`) possa criar e escrever arquivos de sessão.

