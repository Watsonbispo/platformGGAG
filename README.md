# Cold Blood System

Sistema de Gerenciamento de Guildas para jogos online.

## 🚀 Tecnologias

- **PHP 8.2** - Backend
- **MySQL 8.0** - Banco de dados
- **Twig 3.x** - Template engine
- **Tailwind CSS** - Framework CSS
- **Alpine.js** - Framework JavaScript
- **Docker & Docker Compose** - Containerização

## 📋 Requisitos

- Docker e Docker Compose
- PHP 8.2+ (se executar localmente)
- MySQL 8.0+ (se executar localmente)
- Composer

## 🛠️ Instalação

1. Clone o repositório:
```bash
git clone <seu-repositorio>
cd cold_blood_system
```

2. Configure as variáveis de ambiente:
```bash
cp .env.example .env
# Edite o arquivo .env com suas configurações
```

3. Inicie os containers Docker:
```bash
docker-compose up -d
```

4. Acesse a aplicação:
- Frontend: http://localhost:8080
- phpMyAdmin: http://localhost:8081

## 📁 Estrutura do Projeto

```
cold_blood_system/
├── app/
│   ├── Controllers/     # Controladores da aplicação
│   ├── Core/            # Classes core (Database, Router, View, etc.)
│   ├── Middleware/      # Middlewares
│   ├── Models/          # Models
│   ├── Services/        # Serviços
│   └── Utils/           # Utilitários
├── bootstrap/           # Arquivos de inicialização
├── config/              # Arquivos de configuração
├── database/            # Scripts SQL e migrações
├── docker/              # Configurações Docker
├── public/              # Arquivos públicos (index.php, uploads)
├── resources/           # Views (Twig templates)
└── storage/             # Sessões, cache, logs
```

## 🌿 Branches

- **main** - Branch principal (produção)
- **1.0** - Versão 1.0 do sistema (release)
- **desenvolvimento** - Branch de desenvolvimento ativa (branch de trabalho)

## 🔓 Correção de Permissões e Backup

Se você ver um cadeado laranja na pasta, execute:

```bash
# Execute o script de backup e correção
/home/watson/backup_e_corrigir_projeto.sh
```

Ou manualmente:

```bash
# 1. Criar backup
cp -r /home/watson/cold_blood_system /home/watson/backup_cold_blood_$(date +%Y%m%d)

# 2. Corrigir permissões
sudo chown -R watson:watson /home/watson/cold_blood_system
```

## 📦 Configuração do Git

### 1. Remover .git se existir:
```bash
cd /home/watson/cold_blood_system
sudo rm -rf .git
```

### 2. Inicializar Git:
```bash
git init
git config user.name "Watson"
git config user.email "seu.email@example.com"
git add .
git commit -m "Initial commit - Versão 1.0"
```

### 3. Criar branches:
```bash
git branch -M main
git checkout -b 1.0
git checkout main
git checkout -b desenvolvimento
```

### 4. Após criar repositório no GitHub:
```bash
git remote add origin https://github.com/SEU_USUARIO/cold_blood_system.git
git checkout main && git push -u origin main
git checkout 1.0 && git push -u origin 1.0
git checkout desenvolvimento && git push -u origin desenvolvimento
```

## 📝 Funcionalidades

- ✅ Sistema de autenticação
- ✅ Gerenciamento de membros
- ✅ Sistema de patentes/ranks
- ✅ Sistema de classes (Rusher, Support, Grenadier, Capitão)
- ✅ Sistema de banimento com justificativa
- ✅ Quadro de planejamento (mural do líder)
- ✅ Sistema de eventos
- ✅ Sistema de avisos
- ✅ Sistema de notificações
- ✅ Upload de avatar com crop
- ✅ Upload de brasão da guilda
- ✅ Sistema de solicitação de mudança de nickname
- ✅ Sistema de lines (times)

## 📄 Licença

Este projeto é privado e de uso exclusivo.
