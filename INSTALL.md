# Guia de Instalação - Cold Blood System

## Pré-requisitos

- Docker 20.10 ou superior
- Docker Compose 2.0 ou superior
- Git

## Passo a Passo

### 1. Clone o repositório

```bash
git clone <url-do-repositorio>
cd cold_blood_system
```

### 2. Configure o ambiente

Crie um arquivo `.env` na raiz do projeto:

```bash
cp .env.example .env
```

Ou crie manualmente com o seguinte conteúdo:

```env
DB_HOST=db
DB_NAME=cold_blood_system
DB_USER=root
DB_PASS=root

APP_ENV=development
APP_URL=http://localhost:8000
APP_DEBUG=true

SESSION_LIFETIME=7200
UPLOAD_MAX_SIZE=5242880
UPLOAD_PATH=public/uploads
```

### 3. Inicie os containers

```bash
docker-compose up -d --build
```

Este comando irá:
- Construir a imagem da aplicação
- Baixar as imagens do MySQL e phpMyAdmin
- Iniciar todos os serviços

### 4. Aguarde a inicialização

Aguarde alguns segundos para o banco de dados estar pronto. Você pode verificar os logs:

```bash
docker-compose logs -f app
```

### 5. Crie as tabelas do banco de dados

Execute o script SQL para criar as tabelas:

```bash
docker-compose exec db mysql -u root -proot cold_blood_system < database/schema.sql
```

Ou acesse o phpMyAdmin em http://localhost:8080 e execute o arquivo `database/schema.sql` manualmente.

### 6. Acesse a aplicação

- **Aplicação**: http://localhost:8000
- **phpMyAdmin**: http://localhost:8080
  - Usuário: `root`
  - Senha: `root`

## Verificação

Se tudo estiver funcionando, você verá a página inicial do Cold Blood System em http://localhost:8000

## Problemas Comuns

### Erro de permissão

Se houver erros de permissão, execute:

```bash
docker-compose exec app chmod -R 755 storage public/uploads
docker-compose exec app chown -R www-data:www-data storage public/uploads
```

### Container não inicia

Verifique os logs:

```bash
docker-compose logs app
docker-compose logs db
```

### Porta já em uso

Se a porta 8000 ou 3306 estiver em uso, edite o `docker-compose.yml` e altere as portas:

```yaml
ports:
  - "8001:80"  # Altere 8000 para 8001
```

### Banco de dados não conecta

Verifique se o container do banco está rodando:

```bash
docker-compose ps
```

Se não estiver, reinicie:

```bash
docker-compose restart db
```

## Próximos Passos

Após a instalação, você pode:

1. Criar sua primeira guilda
2. Configurar o sistema
3. Começar a desenvolver novas funcionalidades

