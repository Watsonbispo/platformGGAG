# Detalhes dos Containers Docker

## 📦 Containers em Execução

### 1. Container: `cold_blood_app`
**Serviço**: `app`

**Descrição**: Aplicação PHP com Nginx

**Imagem**: Construída a partir do `Dockerfile`

**Portas Expostas**:
- `8000:80` - Aplicação web (HTTP)
  - Acesso: http://localhost:8000

**Variáveis de Ambiente**:
```env
DB_HOST=db
DB_NAME=cold_blood_system
DB_USER=root
DB_PASS=root
APP_ENV=development
APP_URL=http://localhost:8000
```

**Volumes Montados**:
- `./:/var/www/html` - Código fonte (bind mount)
- `./docker/php/php.ini:/usr/local/etc/php/php.ini` - Configuração PHP
- `./docker/nginx/nginx.conf:/etc/nginx/nginx.conf` - Configuração Nginx
- `./docker/supervisor/supervisord.conf:/etc/supervisor/conf.d/supervisord.conf` - Supervisor

**Serviços Internos**:
- PHP-FPM (porta 9000 interno)
- Nginx (porta 80 interno)
- Supervisor (gerencia ambos)

**Comandos Úteis**:
```bash
# Ver logs
docker-compose logs -f app

# Acessar shell do container
docker-compose exec app sh

# Reiniciar container
docker-compose restart app

# Ver processos
docker-compose exec app ps aux
```

---

### 2. Container: `cold_blood_db`
**Serviço**: `db`

**Descrição**: Banco de dados MySQL 8.0

**Imagem**: `mysql:8.0`

**Portas Expostas**:
- `3307:3306` - MySQL (porta externa 3307 para evitar conflito)
  - Acesso externo: `localhost:3307`

**Variáveis de Ambiente**:
```env
MYSQL_DATABASE=cold_blood_system
MYSQL_ROOT_PASSWORD=root
MYSQL_USER=root
MYSQL_PASSWORD=root
```

**Volumes Montados**:
- `db_data:/var/lib/mysql` - Dados persistentes do MySQL
- `./docker/mysql/init.sql:/docker-entrypoint-initdb.d/init.sql` - Script de inicialização

**Comandos Úteis**:
```bash
# Ver logs
docker-compose logs -f db

# Acessar MySQL via CLI
docker-compose exec db mysql -u root -proot

# Acessar shell do container
docker-compose exec db sh

# Backup do banco
docker-compose exec db mysqldump -u root -proot cold_blood_system > backup.sql

# Restaurar backup
docker-compose exec -T db mysql -u root -proot cold_blood_system < backup.sql
```

---

### 3. Container: `cold_blood_phpmyadmin`
**Serviço**: `phpmyadmin`

**Descrição**: Interface web para gerenciar MySQL

**Imagem**: `phpmyadmin/phpmyadmin`

**Portas Expostas**:
- `8080:80` - phpMyAdmin (HTTP)
  - Acesso: http://localhost:8080

**Variáveis de Ambiente**:
```env
PMA_HOST=db
PMA_PORT=3306
PMA_USER=root
PMA_PASSWORD=root
```

**Comandos Úteis**:
```bash
# Ver logs
docker-compose logs -f phpmyadmin

# Reiniciar
docker-compose restart phpmyadmin
```

---

## 🔌 Conexão com DBeaver

### Dados de Conexão MySQL

**Tipo de Conexão**: MySQL 8+

**Configurações**:

| Campo | Valor |
|-------|-------|
| **Host** | `localhost` ou `127.0.0.1` |
| **Porta** | `3307` |
| **Database** | `cold_blood_system` |
| **Usuário** | `root` |
| **Senha** | `root` |
| **Driver** | MySQL 8+ |

### Passo a Passo no DBeaver

1. **Abrir DBeaver**

2. **Criar Nova Conexão**
   - Clique em "Nova Conexão" (ícone de plug)
   - Ou: Database → New Database Connection

3. **Selecionar MySQL**
   - Procure por "MySQL" na lista
   - Selecione "MySQL 8+"

4. **Preencher Dados**:
   ```
   Host: localhost
   Port: 3306
   Database: cold_blood_system
   Username: root
   Password: root
   ```

5. **Testar Conexão**
   - Clique em "Test Connection"
   - Se pedir para baixar driver, clique em "Download"
   - Deve aparecer "Connected"

6. **Salvar e Conectar**
   - Clique em "Finish"
   - A conexão aparecerá no painel esquerdo

### URL de Conexão JDBC

```
jdbc:mysql://localhost:3307/cold_blood_system?useSSL=false&serverTimezone=UTC
```

### Configurações Avançadas (Opcional)

**SSL**: Desabilitado (desenvolvimento local)
```
useSSL=false
```

**Timezone**: UTC
```
serverTimezone=UTC
```

**Charset**: utf8mb4
```
characterEncoding=utf8mb4
```

**Allow Public Key Retrieval** (se necessário):
```
allowPublicKeyRetrieval=true
```

---

## 🌐 Rede Docker

**Nome da Rede**: `cold_blood_network`

**Tipo**: Bridge

**Containers Conectados**:
- `cold_blood_app`
- `cold_blood_db`
- `cold_blood_phpmyadmin`

**Comunicação Interna**:
- Os containers se comunicam pelo nome do serviço
- Exemplo: `app` acessa `db` usando o hostname `db`
- Porta interna do MySQL: `3306` (sem exposição necessária entre containers)

---

## 📊 Status dos Containers

### Verificar Status

```bash
# Listar containers
docker-compose ps

# Status detalhado
docker ps

# Ver uso de recursos
docker stats
```

### Informações dos Containers

```bash
# Informações do container app
docker inspect cold_blood_app

# Informações do container db
docker inspect cold_blood_db

# Informações do container phpmyadmin
docker inspect cold_blood_phpmyadmin
```

---

## 🔧 Comandos de Gerenciamento

### Iniciar Todos os Containers
```bash
docker-compose up -d
```

### Parar Todos os Containers
```bash
docker-compose down
```

### Parar e Remover Volumes (⚠️ Apaga dados)
```bash
docker-compose down -v
```

### Reconstruir Containers
```bash
docker-compose up -d --build
```

### Ver Logs em Tempo Real
```bash
# Todos os containers
docker-compose logs -f

# Container específico
docker-compose logs -f app
docker-compose logs -f db
docker-compose logs -f phpmyadmin
```

### Executar Comandos nos Containers

```bash
# No container app
docker-compose exec app sh
docker-compose exec app php -v
docker-compose exec app composer install

# No container db
docker-compose exec db mysql -u root -proot
docker-compose exec db mysql -u root -proot cold_blood_system -e "SHOW TABLES;"
```

---

## 💾 Volumes Docker

### Volume: `db_data`
**Tipo**: Volume nomeado
**Localização**: Gerenciado pelo Docker
**Conteúdo**: Dados persistentes do MySQL

**Comandos**:
```bash
# Listar volumes
docker volume ls

# Inspecionar volume
docker volume inspect cold_blood_system_db_data

# Backup do volume
docker run --rm -v cold_blood_system_db_data:/data -v $(pwd):/backup alpine tar czf /backup/db_backup.tar.gz /data

# Remover volume (⚠️ Apaga dados)
docker volume rm cold_blood_system_db_data
```

---

## 🔐 Segurança

### Desenvolvimento Local
- Senhas padrão: `root`
- Sem SSL/TLS
- Portas expostas localmente

### Produção
⚠️ **IMPORTANTE**: Altere todas as senhas antes de fazer deploy!

```env
# .env para produção
DB_PASS=senha_forte_aqui
MYSQL_ROOT_PASSWORD=senha_forte_aqui
MYSQL_PASSWORD=senha_forte_aqui
```

---

## 🐛 Troubleshooting

### Container não inicia
```bash
# Ver logs de erro
docker-compose logs app
docker-compose logs db

# Verificar se porta está em uso
netstat -an | grep 3306
netstat -an | grep 8000
```

### Não consegue conectar no banco
```bash
# Verificar se container está rodando
docker-compose ps

# Testar conexão do container app
docker-compose exec app php -r "new PDO('mysql:host=db;dbname=cold_blood_system', 'root', 'root');"

# Verificar logs do MySQL
docker-compose logs db | grep ERROR
```

### Erro de permissão
```bash
# Corrigir permissões
docker-compose exec app chmod -R 755 storage public/uploads
docker-compose exec app chown -R www-data:www-data storage public/uploads
```

---

## 📝 Resumo Rápido

**Acesso à Aplicação**: http://localhost:8000
**Acesso ao phpMyAdmin**: http://localhost:8080
**Acesso ao MySQL (DBeaver)**:
   - Host: `localhost`
   - Porta: `3307`
- Database: `cold_blood_system`
- User: `root`
- Password: `root`

