# Cold Blood System - Documentação Técnica Completa

**Versão**: 1.0  
**Data**: 16 de Novembro de 2025  
**Última Atualização**: 16/11/2025

## 📋 Informações Gerais

**Nome do Projeto**: Cold Blood System  
**Descrição**: Sistema de Gerenciamento de Guildas para Free Fire  
**Status**: Em Desenvolvimento Ativo  
**Data de Criação**: Novembro 2024

---

## 📚 Índice da Documentação

1. [Containers Docker](#containers-docker)
2. [Acessos e URLs](#acessos-e-urls)
3. [Banco de Dados](#banco-de-dados)
4. [Tecnologias Utilizadas](#tecnologias-utilizadas)
5. [Sistema de Autenticação](#sistema-de-autenticação)
6. [Sistema de Rotas](#sistema-de-rotas)
7. [Controllers Implementados](#controllers-implementados)
8. [Sistema de Perfil](#sistema-de-perfil)
9. [Sistema de Notificações](#sistema-de-notificações)
10. [Sistema de Solicitação de Nickname](#sistema-de-solicitação-de-nickname)
11. [Status Atual](#status-atual)

---

## 🐳 Containers Docker

### Container 1: cold_blood_app
**Serviço**: app  
**Status**: ✅ Em execução  
**Imagem**: Construída a partir do Dockerfile

**Portas Expostas**:
- 8000:80 - Aplicação web (HTTP)
  - **Acesso**: http://localhost:8000

**Variáveis de Ambiente**:
- DB_HOST=db
- DB_NAME=cold_blood_system
- DB_USER=root
- DB_PASS=root
- APP_ENV=development
- APP_URL=http://localhost:8000

**Serviços Internos**:
- PHP-FPM (porta 9000 interno)
- Nginx (porta 80 interno)
- Supervisor (gerencia ambos)

---

### Container 2: cold_blood_db
**Serviço**: db  
**Status**: ✅ Em execução  
**Imagem**: mysql:8.0

**Portas Expostas**:
- 3307:3306 - MySQL
  - **Acesso externo**: localhost:3307

**Variáveis de Ambiente**:
- MYSQL_DATABASE=cold_blood_system
- MYSQL_ROOT_PASSWORD=root

**Credenciais**:
- **Host**: localhost (externo) ou db (interno)
- **Porta**: 3307 (externo) ou 3306 (interno)
- **Database**: cold_blood_system
- **Usuário**: root
- **Senha**: root

---

### Container 3: cold_blood_phpmyadmin
**Serviço**: phpmyadmin  
**Status**: ✅ Em execução  
**Imagem**: phpmyadmin/phpmyadmin

**Portas Expostas**:
- 8080:80 - phpMyAdmin (HTTP)
  - **Acesso**: http://localhost:8080

**Credenciais de Acesso**:
- **Usuário**: root
- **Senha**: root

---

## 🌐 Acessos e URLs

### Aplicação Web
- **URL**: http://localhost:8000
- **Status**: ✅ Funcionando

### phpMyAdmin
- **URL**: http://localhost:8080
- **Status**: ✅ Funcionando

### Banco de Dados MySQL
- **Host**: localhost
- **Porta**: 3307
- **Database**: cold_blood_system
- **Usuário**: root
- **Senha**: root

---

## 🗄️ Banco de Dados

### Tabelas Criadas

1. **guilds** - Informações das guildas
2. **ranks** - Patentes/ranks das guildas
3. **users** - Usuários do sistema
   - Campos adicionados: `avatar_path`, `status_message`
4. **events** - Eventos das guildas
5. **event_registrations** - Inscrições em eventos
6. **announcements** - Avisos das guildas
7. **notifications** - ⭐ Sistema de notificações
   - Suporta notificações gerais (`user_id = NULL`) e específicas
   - Tipos: info, success, warning, error, event
8. **nickname_change_requests** - ⭐ Solicitações de alteração de nickname
   - Estados: pending, approved, rejected

### Dados de Teste

#### Guilda
- **Nome**: Cold Blood Elite
- **Slug**: cold-blood-elite

#### Usuários Criados

**Administrador**:
- **Username**: admin
- **Senha**: senha123
- **Role**: admin
- **Nick**: AdminCB

**Usuários Comuns (5 usuários CLD)**:
1. **Username**: cld_player1 | **Senha**: senha123 | **Nick**: CLDPlayer1
2. **Username**: cld_player2 | **Senha**: senha123 | **Nick**: CLDPlayer2
3. **Username**: cld_player3 | **Senha**: senha123 | **Nick**: CLDPlayer3
4. **Username**: cld_player4 | **Senha**: senha123 | **Nick**: CLDPlayer4
5. **Username**: cld_player5 | **Senha**: senha123 | **Nick**: CLDPlayer5

**Outros Usuários**:
- **Username**: teste | **Senha**: senha123 | **Role**: admin | **Nick**: TesteAdmin
- **Username**: capitao | **Senha**: senha123 | **Role**: member | **Nick**: CapSilva
- **Username**: soldado | **Senha**: senha123 | **Role**: member | **Nick**: SoldSantos
- **Username**: recruta | **Senha**: senha123 | **Role**: member | **Nick**: RecOliveira

---

## 🛠️ Tecnologias Utilizadas

### Backend
- PHP: 8.2
- Framework: Custom MVC
- Template Engine: Twig 3.x
- Router: FastRoute
- Database: MySQL 8.0 (PDO)

### Frontend
- CSS Framework: Tailwind CSS (via CDN)
- JavaScript: Alpine.js 3.x (via CDN)

### Infraestrutura
- Containerização: Docker + Docker Compose
- Web Server: Nginx
- Process Manager: Supervisor
- Database Admin: phpMyAdmin

---

## 🔐 Sistema de Autenticação

### Funcionalidades Implementadas

1. **Página de Acesso** (/access)
   - Dois modos de acesso: "Entrar como Membro" e "Entrar como Admin"
   - Busca de guilda por nome
   - Formulários separados com visual diferenciado

2. **Sistema de Login**
   - Rota: /{guild-slug}/login
   - Mesmo formulário para membros e admin
   - Validação de credenciais
   - Verificação de permissões (admin só pode fazer login como admin)
   - Redirecionamento baseado no tipo de acesso:
     - Admin: /{guild-slug}/admin
     - Membro: /{guild-slug}/dashboard

---

## 📊 Status Atual

### ✅ Implementado e Funcionando

#### Infraestrutura
- [x] Infraestrutura Docker completa (3 containers)
- [x] Estrutura MVC customizada
- [x] Sistema de rotas (FastRoute)
- [x] Sistema de views (Twig 3.x)
- [x] Conexão com banco de dados (PDO)
- [x] Schema completo do banco de dados (8 tabelas)
- [x] Configuração Nginx, PHP, Supervisor

#### Autenticação
- [x] Página de acesso (/access)
- [x] Busca de guilda (membro e admin)
- [x] Sistema de login unificado
- [x] Validação de permissões (role admin)
- [x] Redirecionamento baseado em tipo de acesso
- [x] Sessões seguras configuradas
- [x] Logout funcional

#### Dashboard
- [x] Dashboard de membros completo
  - Lista de membros ativos
  - Eventos agendados
  - Anúncios da guilda
  - Camps internos
  - Contador de notificações
- [x] Painel administrativo completo
  - Estatísticas da guilda
  - Membros recentes
  - Ações rápidas
  - Contador de notificações

#### Sistema de Perfil
- [x] Edição de perfil
- [x] Upload de avatar com recorte (Cropper.js)
- [x] Status message personalizado
- [x] Visualização de perfil de outros usuários
- [x] Processamento de imagens base64

#### Sistema de Notificações ⭐
- [x] Criação de notificações (gerais e específicas)
- [x] Listagem de notificações (membro e admin)
- [x] Marcação como lida
- [x] Exclusão de notificações
- [x] Contador global automático
- [x] Badge no menu de navegação
- [x] Tipos: info, success, warning, error, event
- [x] Links de ação (action_url)

#### Sistema de Solicitação de Nickname ⭐
- [x] Criação de solicitação (membro)
- [x] Listagem de solicitações (admin)
- [x] Aprovação de solicitação
- [x] Rejeição de solicitação (com motivo)
- [x] Notificações automáticas para admins
- [x] Notificações de aprovação/rejeição para usuário
- [x] Histórico de solicitações (pending, approved, rejected)

### 🚧 Em Desenvolvimento / Pendente
- [ ] Criação de eventos
- [ ] Inscrição em eventos
- [ ] Gerenciamento de anúncios
- [ ] Sistema de ranks completo
- [ ] Sistema de pontos
- [ ] Notificações em tempo real (WebSockets)

---

## 🔄 Sistema de Rotas

### Rotas Públicas
- `GET /` → HomeController@index
- `GET /access` → AuthController@access
- `POST /find-guild` → AuthController@findGuild
- `POST /find-guild-admin` → AuthController@findGuildAdmin

### Rotas de Autenticação
- `GET /{guild-slug}/login` → AuthController@loginForm
- `POST /{guild-slug}/login` → AuthController@login
- `POST /{guild-slug}/logout` → AuthController@logout

### Rotas do Dashboard (Membros)
- `GET /{guild-slug}/dashboard` → DashboardController@index
- `GET /{guild-slug}/dashboard/notifications` → DashboardController@notifications
- `POST /{guild-slug}/dashboard/notifications/read` → DashboardController@markNotificationRead
- `POST /{guild-slug}/dashboard/notifications/delete` → DashboardController@deleteNotification

### Rotas de Perfil
- `GET /{guild-slug}/profile/edit` → ProfileController@edit
- `POST /{guild-slug}/profile/update` → ProfileController@update
- `GET /{guild-slug}/profile/{user-id}` → ProfileController@view

### Rotas do Painel Admin
- `GET /{guild-slug}/admin` → AdminController@index
- `GET /{guild-slug}/admin/notifications` → AdminController@notifications
- `POST /{guild-slug}/admin/notifications/read` → AdminController@markNotificationRead
- `POST /{guild-slug}/admin/notifications/delete` → AdminController@deleteNotification

### Rotas de Solicitação de Nickname
- `POST /{guild-slug}/nickname/request` → NicknameController@request
- `GET /{guild-slug}/admin/nickname-requests` → NicknameController@listRequests
- `POST /{guild-slug}/admin/nickname/approve` → NicknameController@approve
- `POST /{guild-slug}/admin/nickname/reject` → NicknameController@reject

---

## 🎮 Controllers Implementados

### 1. HomeController
- `index()`: Landing page

### 2. AuthController
- `access()`: Página de busca de guilda
- `findGuild()`: Busca guilda (membro)
- `findGuildAdmin()`: Busca guilda (admin)
- `loginForm($guildSlug)`: Formulário de login
- `login($guildSlug)`: Processa autenticação
- `logout($guildSlug)`: Processa logout

### 3. DashboardController
- `index($guildSlug)`: Dashboard principal
- `notifications($guildSlug)`: Lista de notificações
- `markNotificationRead($guildSlug)`: Marca como lida
- `deleteNotification($guildSlug)`: Exclui notificação

### 4. AdminController
- `index($guildSlug)`: Painel administrativo
- `notifications($guildSlug)`: Lista de notificações
- `markNotificationRead($guildSlug)`: Marca como lida
- `deleteNotification($guildSlug)`: Exclui notificação

### 5. ProfileController
- `edit($guildSlug)`: Formulário de edição
- `update($guildSlug)`: Processa atualização (com upload de avatar)
- `view($guildSlug, $userId)`: Visualiza perfil

### 6. NicknameController
- `request($guildSlug)`: Cria solicitação
- `listRequests($guildSlug)`: Lista solicitações (admin)
- `approve($guildSlug)`: Aprova solicitação
- `reject($guildSlug)`: Rejeita solicitação

---

## 📝 Sistema de Perfil

### Funcionalidades
- ✅ Edição de username
- ✅ Upload de avatar com recorte circular (Cropper.js)
- ✅ Status message personalizado
- ✅ Visualização de perfil de outros usuários
- ✅ Solicitação de alteração de nickname

### Upload de Avatar
- **Tecnologia**: Cropper.js
- **Processamento**: Base64 ou upload direto
- **Validações**: Tipo MIME, tamanho (máx 5MB)
- **Armazenamento**: `/public/uploads/avatars/avatar_{user_id}_{timestamp}.{ext}`

---

## 🔔 Sistema de Notificações

### Características
- ✅ Notificações gerais (`user_id = NULL`)
- ✅ Notificações específicas (`user_id = {id}`)
- ✅ Notificações de admin (apenas para admins)
- ✅ Tipos: info, success, warning, error, event
- ✅ Links de ação (action_url)
- ✅ Contador global automático
- ✅ Badge no menu
- ✅ Marcação como lida
- ✅ Exclusão de notificações

### Fluxo de Criação
1. Sistema cria notificação no banco
2. Contador global atualizado automaticamente
3. Badge aparece no menu
4. Usuário clica e vê notificação
5. Pode marcar como lida ou excluir

---

## 🎯 Sistema de Solicitação de Nickname

### Fluxo Completo
1. **Membro** cria solicitação em `/profile/edit`
2. **Sistema** cria registro em `nickname_change_requests`
3. **Sistema** cria notificações para todos os admins
4. **Admin** recebe notificação e acessa `/admin/nickname-requests`
5. **Admin** aprova ou rejeita
6. **Sistema** atualiza `game_nick` (se aprovado) e notifica usuário

### Estados
- `pending`: Aguardando revisão
- `approved`: Aprovada (nickname alterado)
- `rejected`: Rejeitada (com motivo)

---

## 🗄️ Estrutura de Banco de Dados

### Tabelas Principais

1. **guilds**: Informações das guildas
2. **ranks**: Patentes/hierarquias
3. **users**: Usuários/membros
   - Campos adicionados: `avatar_path`, `status_message`
4. **events**: Eventos da guilda
5. **event_registrations**: Inscrições em eventos
6. **announcements**: Anúncios da guilda
7. **notifications**: ⭐ Sistema de notificações
8. **nickname_change_requests**: ⭐ Solicitações de alteração de nickname

### Relacionamentos
- `guilds` 1:N `users`, `ranks`, `events`, `announcements`, `notifications`, `nickname_change_requests`
- `users` N:1 `ranks`
- `users` 1:N `event_registrations`, `notifications`, `nickname_change_requests`

---

## 🔒 Segurança Implementada

- ✅ Senhas hasheadas (PASSWORD_ARGON2ID)
- ✅ Prepared statements (PDO)
- ✅ Validação de sessão em todas as rotas protegidas
- ✅ Validação de role para acesso admin
- ✅ Validação de propriedade (notificações, perfil)
- ✅ Sessões seguras (HttpOnly, Secure, SameSite)
- ✅ Validação de uploads (tipo, tamanho)

---

## 📋 Próximas Implementações

### Funcionalidades Pendentes
- [ ] Criação e gerenciamento de eventos
- [ ] Sistema de inscrição em eventos
- [ ] Criação e edição de anúncios
- [ ] Sistema de ranks completo
- [ ] Sistema de pontos e ranking
- [ ] Notificações em tempo real (WebSockets)
- [ ] CSRF tokens
- [ ] Rate limiting

---

## 📄 Licença

Protótipo - Uso interno

---

**Documentação mantida por**: Equipe de Desenvolvimento Cold Blood System  
**Última revisão**: 16 de Novembro de 2025
