# PLANEJAMENTO COMPLETO - COLD BLOOD SYSTEM

## VISÃO GERAL DO PROJETO

Plataforma híbrida com 2 serviços independentes mas integrados:

- **Serviço 1**: Sistema de Gerenciamento de Guildas (SaaS para clãs)
- **Serviço 2**: Marketplace de Apostas/Desafios para Free Fire (futuro)

---

## SERVIÇO 1 - GESTÃO DE GUILDAS

### FUNCIONALIDADES DETALHADAS

#### 1. Painel do Admin da Guilda

**Personalização Visual da Guilda:**
- Upload de logo
- Seleção de cores (primária, secundária, fundo)
- Upload de brasão
- Gerenciamento de banners/slides (carrossel)
- Nome da guilda
- Slogan/descrição

**Gerenciamento de Membros:**
- Lista de membros com:
  - Nome do membro
  - Nick no jogo
  - Patente/Rank
  - Pontos acumulados
  - Status (ativo, suspenso, banido)
  - Data de entrada
  - Observações privadas (visível só para admin)
- Ações disponíveis:
  - Editar nick
  - Alterar patente
  - Adicionar/editar pontos
  - Adicionar observação
  - Enviar notificação individual
  - Aplicar punição
  - Remover membro

**Sistema de Notificações:**
- Notificação para todos os membros
- Notificação individual
- Tipos de notificação:
  - Informativa (azul)
  - Alerta de regra (amarelo)
  - Punição (vermelho)
  - Evento (verde)
- Notificações em tempo real (disparadas mediante ações no web app)
- Notificações também enviadas por email

**Mural de Avisos:**
- Tipos de avisos:
  - Mudanças de regras
  - Eventos da guilda
  - Anúncios gerais
  - Novos membros
  - Promoções de patente
  - Comunicados importantes
- Recursos do mural:
  - Editor de texto rico (negrito, itálico, listas)
  - Upload de imagens
  - Anexar links
  - Fixar aviso no topo
  - Programar publicação
  - Arquivar avisos antigos

**Sistema de Eventos da Guilda (Gratuito para membros):**
- Criação de evento:
  - Tipo de evento:
    - Camp 4v4
    - Camp Mapa Aberto (Battle Royale)
    - Treino interno
    - Torneio interno
    - Guerra entre guildas
  - Configurações:
    - Data e horário
    - Modo de jogo
    - Mapa (se aplicável)
    - Regras específicas
    - Número de vagas
    - Formato (MD1, MD3, etc)
    - Premiação (se houver)
  - Inscrições:
    - Formulário com nicks dos participantes
    - Limite de vagas
    - Lista de inscritos
    - Confirmação de presença
    - Lista de espera

**Sistema de Pontos e Patentes:**
- Patentes customizáveis:
  - Nome da patente (ex: Recruta, Soldado, Capitão)
  - Nível hierárquico
  - Pontos necessários
  - Cor distintiva
  - Ícone/badge
  - Permissões associadas
- Distribuição de pontos:
  - Manual (admin atribui)
  - Por participação em eventos
  - Por vitórias
  - Histórico de pontuação

#### 2. Sistema de Rankings

**Ranking de Guerra de Guilda:**
- Evento semanal (todo domingo)
- Admin cadastra manualmente a pontuação de cada membro
- Interface para agilizar cadastro de pontuações
- Ranking semanal registrado todo domingo
- Pontuação de domingo e pontuação geral do mês
- Top 3 rankings registrados

**Ranking de Camps:**
- Membros cadastram vitórias de camps com:
  - Print confirmando a vitória
  - Número do organizador (para verificação)
- Líder verifica e cadastra pontuação
- Ranking mensal contabilizando pontuação de camps
- Separação entre camps diários e camps grandes

**Ranking por Patente (Pontuação):**
- Ao final de cada temporada, membros enviam foto da pontuação alcançada
- Líder cadastra pontos através de interface
- Ranking gerado por temporada
- Temporada definida segundo o tempo do jogo
- Líder realiza criação e verificação dos ranks no último dia da temporada

---

## ARQUITETURA E DECISÕES TÉCNICAS

### Stack Tecnológico

**Backend:**
- **Linguagem**: PHP 8.2+
- **Template Engine**: Twig 3.x
- **Roteamento**: Simple Route (via Composer)
- **Banco de Dados**: MySQL 8.0+ (ou MariaDB 10.6+)
- **ORM/Query Builder**: PDO nativo (sem ORM pesado, queries diretas para performance)
- **Autenticação**: Sessões PHP nativas com cookies seguros (HttpOnly, Secure, SameSite)
- **Validação**: Validação server-side com filtros PHP e sanitização
- **Hash de Senhas**: `password_hash()` com algoritmo `PASSWORD_ARGON2ID` (PHP 8.2+)
- **Gerenciamento de Dependências**: Composer
- **Estrutura**: MVC (Model-View-Controller) customizado
- **Autoloader**: PSR-4 via Composer

**Front-End:**
- **CSS Framework**: Tailwind CSS 3.x (via CDN ou build process)
- **JavaScript**: Alpine.js 3.x (leve, reativo, sem necessidade de build)
- **Componentes**: Componentes Twig reutilizáveis
- **Responsividade**: Mobile-first design (breakpoints: sm:640px, md:768px, lg:1024px, xl:1280px)
- **Tema**: Tema escuro padrão com toggle para tema claro (armazenado em localStorage)
- **Ícones**: Heroicons ou Lucide Icons (SVG inline)
- **Animações**: Transições CSS nativas + Alpine.js para interatividade

**Ferramentas para Criar Esboços Visuais (Wireframes/Mockups):**

1. **Figma** (Recomendado - Gratuito)
   - https://www.figma.com
   - Ferramenta web, não precisa instalar
   - Colaboração em tempo real
   - Componentes reutilizáveis
   - Exportação de CSS e assets
   - Templates prontos para dashboards

2. **Adobe XD** (Gratuito com limitações)
   - https://www.adobe.com/products/xd.html
   - Prototipagem interativa
   - Animações e transições
   - Integração com Adobe Creative Cloud

3. **Framer** (Plano gratuito disponível)
   - https://www.framer.com
   - Prototipagem avançada
   - Animações complexas
   - Componentes interativos

4. **Penpot** (Open Source - Gratuito)
   - https://penpot.app
   - Alternativa open source ao Figma
   - Sem necessidade de conta para uso básico
   - Interface similar ao Figma

5. **Whimsical** (Plano gratuito disponível)
   - https://whimsical.com
   - Wireframes rápidos
   - Fluxogramas e diagramas
   - Interface simples e intuitiva

6. **Balsamiq** (Pago, mas tem trial)
   - https://balsamiq.com
   - Foco em wireframes de baixa fidelidade
   - Interface estilo esboço à mão
   - Rápido para prototipar ideias

7. **Draw.io / Diagrams.net** (Gratuito)
   - https://app.diagrams.net
   - Ferramenta web gratuita
   - Boa para wireframes simples
   - Exportação em vários formatos

**Recomendação para o Projeto:**
- **Figma** é a melhor opção para criar mockups completos e profissionais
- Permite criar design system completo
- Facilita a comunicação visual com o desenvolvedor
- Exportação direta de assets e estilos

**Páginas Principais para Prototipar:**
1. Landing Page Inicial
2. Página de Login (Admin)
3. Página Pública da Guilda (visualização membros)
4. Painel de Controle (Dashboard Admin)
5. Página de Gerenciamento de Membros
6. Página de Eventos
7. Página de Avisos/Mural
8. Página de Rankings
9. Página de Configurações/Personalização

**Diretrizes de Design:**
- Interface moderna e limpa
- Cores escuras (tema gaming) com opção de tema claro
- Tipografia legível e hierarquia clara
- Cards e componentes visuais para rankings e eventos
- Animações sutis para melhorar UX
- Feedback visual em todas as ações (loading, sucesso, erro)

### Estrutura de Acesso

**Landing Page Inicial:**
- Opções de acesso:
  - **Admin**: Direcionado para página de login onde digita o nome da guilda exatamente como cadastrado
    - Nome da guilda usado na URL
    - Login com usuário admin e senha
    - Acesso ao painel de controle da guilda específica
  - **Membro**: Acesso à página da guilda com recursos limitados para usuários

**Páginas da Guilda:**
- **Página Pública da Guilda**: Acessível por membros autorizados
  - Visualização de lista de membros (sem edição)
  - Visualização de eventos
  - Visualização de avisos
  - Visualização de rankings
- **Painel de Controle**: Acessível apenas por líderes/admins
  - Gerenciamento completo de membros
  - Criação e edição de eventos
  - Criação e edição de avisos
  - Gerenciamento de rankings
  - Personalização visual

### Sistema de Autenticação e Permissões

**Tecnologia: Sessões PHP Nativas**
- **Método**: `$_SESSION` do PHP com cookies seguros
- **Configuração de Sessão**:
  - `session.cookie_httponly = 1` (proteção XSS)
  - `session.cookie_secure = 1` (apenas HTTPS em produção)
  - `session.cookie_samesite = "Strict"` (proteção CSRF)
  - `session.use_strict_mode = 1` (prevenção de fixação de sessão)
- **Armazenamento**: Sessões em arquivo ou Redis (escalabilidade futura)

**Estrutura de Sessão:**
```php
$_SESSION['user_id'] = int
$_SESSION['guild_id'] = int
$_SESSION['guild_slug'] = string
$_SESSION['role'] = 'admin' | 'member'
$_SESSION['username'] = string
$_SESSION['last_activity'] = timestamp
```

**Regras de Acesso:**
- Um usuário pode ser membro de apenas uma guilda por vez
- Sessão isolada por guilda (verificação de `guild_id` em todas as requisições)
- Timeout de sessão: 2 horas de inatividade
- Regeneração de ID de sessão após login (prevenção de hijacking)

**Níveis de Permissão:**
- **Admin/Líder**: Acesso total ao painel administrativo
- **Membro**: Acesso somente à visualização e ações permitidas (inscrições, etc)

**Middleware de Segurança:**
- Verificação de autenticação em todas as rotas protegidas
- Verificação de permissão (admin vs member) nas rotas administrativas
- Verificação de `guild_id` na sessão vs `guild_slug` na URL
- CSRF token em todos os formulários (POST, PUT, DELETE)
- Rate limiting em endpoints de login (5 tentativas por IP a cada 15 minutos)

**Processo de Cadastro de Membros:**
1. Líder acessa `/admin/membros` e clica em "Adicionar Membro"
2. Líder preenche: nome, nick no jogo, email (opcional)
3. Sistema gera link de ativação único (token válido por 7 dias)
4. Líder envia link para o membro (via email ou manualmente)
5. Membro acessa link e define username e senha
6. Membro recebe acesso automático à guilda

### URLs e Roteamento

**Estrutura de URLs - DECISÃO: Usar Slugs**
- **Formato**: `/{guild-slug}/` para páginas públicas e `/{guild-slug}/admin/` para painel
- **Slug da Guilda**: Baseado no nome da guilda, sanitizado e único
  - Conversão: lowercase, espaços viram hífens, caracteres especiais removidos
  - Exemplo: "Cold Blood" → "cold-blood"
  - Validação: apenas letras, números e hífens, 3-50 caracteres
- **Vantagens**: SEO-friendly, URLs amigáveis, mais seguro (não expõe IDs)

**Rotas Definidas:**

**Públicas (sem autenticação):**
- `GET /` - Landing page inicial
- `GET /create-guild` - Página de criação de guilda
- `POST /create-guild` - Processar criação de guilda
- `GET /{guild-slug}/` - Página pública da guilda
- `GET /{guild-slug}/login` - Página de login (admin e membro)
- `POST /{guild-slug}/login` - Processar login
- `GET /{guild-slug}/activate/{token}` - Ativação de conta de membro
- `POST /{guild-slug}/activate/{token}` - Processar ativação e definir senha

**Membro Autenticado:**
- `GET /{guild-slug}/dashboard` - Dashboard do membro
- `GET /{guild-slug}/eventos` - Lista de eventos
- `GET /{guild-slug}/eventos/{id}` - Detalhes do evento
- `POST /{guild-slug}/eventos/{id}/inscrever` - Inscrever-se em evento
- `GET /{guild-slug}/avisos` - Mural de avisos
- `GET /{guild-slug}/rankings` - Visualizar rankings
- `GET /{guild-slug}/membros` - Lista de membros (somente visualização)
- `POST /{guild-slug}/camps/vitoria` - Cadastrar vitória de camp
- `POST /{guild-slug}/temporada/pontuacao` - Enviar foto de pontuação
- `GET /{guild-slug}/notificacoes` - Lista de notificações
- `POST /{guild-slug}/logout` - Logout

**Admin/Líder:**
- `GET /{guild-slug}/admin` - Dashboard admin
- `GET /{guild-slug}/admin/membros` - Gerenciar membros
- `POST /{guild-slug}/admin/membros` - Criar membro
- `PUT /{guild-slug}/admin/membros/{id}` - Editar membro
- `DELETE /{guild-slug}/admin/membros/{id}` - Remover/banir membro
- `GET /{guild-slug}/admin/eventos` - Gerenciar eventos
- `POST /{guild-slug}/admin/eventos` - Criar evento
- `PUT /{guild-slug}/admin/eventos/{id}` - Editar evento
- `DELETE /{guild-slug}/admin/eventos/{id}` - Deletar evento
- `GET /{guild-slug}/admin/avisos` - Gerenciar avisos
- `POST /{guild-slug}/admin/avisos` - Criar aviso
- `PUT /{guild-slug}/admin/avisos/{id}` - Editar aviso
- `DELETE /{guild-slug}/admin/avisos/{id}` - Deletar aviso
- `GET /{guild-slug}/admin/rankings` - Gerenciar rankings
- `POST /{guild-slug}/admin/rankings/guerra` - Cadastrar pontuação guerra
- `POST /{guild-slug}/admin/rankings/camps/validar` - Validar vitória camp
- `POST /{guild-slug}/admin/rankings/temporada/cadastrar` - Cadastrar pontuação temporada
- `GET /{guild-slug}/admin/configuracoes` - Configurações da guilda
- `PUT /{guild-slug}/admin/configuracoes` - Atualizar configurações
- `POST /{guild-slug}/admin/notificacoes` - Enviar notificação
- `GET /{guild-slug}/admin/patentes` - Gerenciar patentes
- `POST /{guild-slug}/admin/patentes` - Criar patente
- `PUT /{guild-slug}/admin/patentes/{id}` - Editar patente

### Armazenamento de Arquivos

**Solução: Armazenamento Local + CDN Futuro**
- **Fase 1**: Armazenamento local no servidor (estrutura organizada)
- **Fase 2**: Migração futura para AWS S3 ou Cloudflare R2 (quando necessário)
- **Estrutura de Pastas**: `/uploads/guilds/{guild_id}/{tipo}/`
  - `logos/` - Logo da guilda
  - `emblems/` - Brasão
  - `banners/` - Banners/slides do carrossel
  - `announcements/` - Imagens de avisos
  - `camps/` - Prints de vitórias de camps
  - `seasons/` - Fotos de pontuação de temporada

**Limites e Formatos Definidos:**

**Logo da Guilda:**
- Formatos: JPG, PNG, WebP
- Tamanho máximo: 2MB
- Dimensões recomendadas: 512x512px (quadrado)
- Processamento: Redimensionamento automático se necessário

**Brasão:**
- Formatos: JPG, PNG, WebP
- Tamanho máximo: 1MB
- Dimensões recomendadas: 256x256px (quadrado)

**Banners/Slides:**
- Formatos: JPG, PNG, WebP
- Tamanho máximo: 3MB por imagem
- Dimensões recomendadas: 1920x600px (16:5)
- Limite: Máximo 5 banners por guilda

**Imagens de Avisos:**
- Formatos: JPG, PNG, WebP
- Tamanho máximo: 2MB por imagem
- Limite: Máximo 5 imagens por aviso

**Prints de Camps:**
- Formatos: JPG, PNG, WebP
- Tamanho máximo: 5MB
- Dimensões: Qualquer (será redimensionado para max 1920px de largura)

**Fotos de Pontuação:**
- Formatos: JPG, PNG, WebP
- Tamanho máximo: 5MB
- Dimensões: Qualquer (será redimensionado para max 1920px de largura)

**Segurança:**
- Validação de tipo MIME (não apenas extensão)
- Sanitização de nomes de arquivo
- Proteção contra upload de arquivos executáveis
- Quota por guilda: 100MB total (expansível)

**Personalização Avançada:**
- Líder pode personalizar logo, banner e anúncios
- Edições personalizadas avançadas requerem contato com suporte
- Aviso: edições personalizadas demoram a ser atendidas e podem gerar cobrança

### Sistema de Notificações

**Tecnologia:**
- **In-App**: Polling via Fetch API (AJAX moderno) a cada 30 segundos quando página está ativa
- **Email**: PHPMailer 6.x com SMTP (SendGrid recomendado para produção)
- **Futuro**: WebSockets (Ratchet ou ReactPHP) para notificações em tempo real (quando necessário)
- **Polling Otimizado**: Apenas quando usuário está na página (detecta visibilidade da aba)

**Estrutura de Notificações:**
- Armazenadas no banco de dados (tabela `notifications`)
- Status: `is_read` (boolean) - false = não lida, true = lida
- Tipo: `info`, `warning`, `error`, `success`, `event` (ENUM)
- Limpeza automática: Notificações lidas com mais de 30 dias são arquivadas automaticamente

**Ações que Geram Notificações:**
- Novo evento criado (todos os membros)
- Evento cancelado (membros inscritos)
- Novo aviso publicado (todos os membros)
- Status de membro alterado (membro afetado)
- Banimento de membro (membro banido + todos os membros)
- Promoção de patente (membro promovido)
- Pontos adicionados (membro afetado)
- Ranking atualizado (todos os membros)
- Notificação manual do líder (individual ou todos)

**Email:**
- Template HTML responsivo
- Assunto personalizado por tipo
- Link direto para ação relacionada
- Opção de desativar emails por tipo (preferências do usuário)

**Membros Banidos:**
- Não aparecem na visualização de tela da guilda
- Usuários recebem notificação quando membro é banido
- Quadro de justificativa obrigatório para banimento

---

## ESTRUTURA DO BANCO DE DADOS

### Tabelas Principais

**guilds** (Guildas)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `name` VARCHAR(100) UNIQUE NOT NULL
- `slug` VARCHAR(100) UNIQUE NOT NULL
- `description` TEXT
- `logo_path` VARCHAR(255)
- `emblem_path` VARCHAR(255)
- `color_primary` VARCHAR(7) DEFAULT '#3B82F6'
- `color_secondary` VARCHAR(7) DEFAULT '#1E40AF'
- `color_background` VARCHAR(7) DEFAULT '#0F172A'
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- INDEX `idx_slug` (slug)

**users** (Usuários)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `username` VARCHAR(50) NOT NULL
- `email` VARCHAR(255)
- `password_hash` VARCHAR(255) NOT NULL
- `full_name` VARCHAR(100)
- `game_nick` VARCHAR(50) NOT NULL
- `role` ENUM('admin', 'member') DEFAULT 'member'
- `status` ENUM('active', 'suspended', 'banned') DEFAULT 'active'
- `points` INT DEFAULT 0
- `rank_id` INT
- `activation_token` VARCHAR(64)
- `activation_expires` TIMESTAMP
- `last_login` TIMESTAMP
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- FOREIGN KEY `fk_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- INDEX `idx_guild_username` (guild_id, username)
- INDEX `idx_activation_token` (activation_token)

**ranks** (Patentes)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `name` VARCHAR(50) NOT NULL
- `level` INT NOT NULL
- `points_required` INT DEFAULT 0
- `color` VARCHAR(7) DEFAULT '#FFFFFF'
- `icon` VARCHAR(50)
- `permissions` JSON
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_rank_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- INDEX `idx_guild_level` (guild_id, level)

**events** (Eventos)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `type` ENUM('camp_4v4', 'camp_battle_royale', 'treino', 'torneio', 'guerra') NOT NULL
- `title` VARCHAR(200) NOT NULL
- `description` TEXT
- `event_date` DATETIME NOT NULL
- `game_mode` VARCHAR(50)
- `map` VARCHAR(100)
- `rules` TEXT
- `max_participants` INT DEFAULT 0
- `format` VARCHAR(20)
- `prize` TEXT
- `status` ENUM('scheduled', 'open', 'closed', 'finished', 'cancelled') DEFAULT 'scheduled'
- `created_by` INT NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- FOREIGN KEY `fk_event_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- FOREIGN KEY `fk_event_creator` (created_by) REFERENCES users(id)
- INDEX `idx_guild_date` (guild_id, event_date)

**event_registrations** (Inscrições em Eventos)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `event_id` INT NOT NULL
- `user_id` INT NOT NULL
- `status` ENUM('registered', 'confirmed', 'waitlist', 'cancelled') DEFAULT 'registered'
- `registered_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_reg_event` (event_id) REFERENCES events(id) ON DELETE CASCADE
- FOREIGN KEY `fk_reg_user` (user_id) REFERENCES users(id) ON DELETE CASCADE
- UNIQUE KEY `unique_registration` (event_id, user_id)
- INDEX `idx_event_status` (event_id, status)

**announcements** (Avisos)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `title` VARCHAR(200) NOT NULL
- `content` TEXT NOT NULL
- `type` ENUM('rule_change', 'event', 'general', 'new_member', 'promotion', 'important') DEFAULT 'general'
- `is_pinned` BOOLEAN DEFAULT FALSE
- `publish_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `created_by` INT NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
- FOREIGN KEY `fk_announcement_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- FOREIGN KEY `fk_announcement_creator` (created_by) REFERENCES users(id)
- INDEX `idx_guild_pinned` (guild_id, is_pinned, publish_at)

**announcement_images** (Imagens de Avisos)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `announcement_id` INT NOT NULL
- `image_path` VARCHAR(255) NOT NULL
- `order` INT DEFAULT 0
- FOREIGN KEY `fk_ann_image` (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE

**guild_banners** (Banners da Guilda)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `image_path` VARCHAR(255) NOT NULL
- `order` INT DEFAULT 0
- `is_active` BOOLEAN DEFAULT TRUE
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_banner_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- INDEX `idx_guild_active` (guild_id, is_active, order)

**notifications** (Notificações)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `user_id` INT NULL (NULL = todos os membros)
- `type` ENUM('info', 'warning', 'error', 'success', 'event') DEFAULT 'info'
- `title` VARCHAR(200) NOT NULL
- `message` TEXT NOT NULL
- `action_url` VARCHAR(255)
- `is_read` BOOLEAN DEFAULT FALSE
- `email_sent` BOOLEAN DEFAULT FALSE
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_notif_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- FOREIGN KEY `fk_notif_user` (user_id) REFERENCES users(id) ON DELETE CASCADE
- INDEX `idx_user_unread` (user_id, is_read, created_at)
- INDEX `idx_guild_created` (guild_id, created_at)

**guild_war_scores** (Pontuações Guerra de Guilda)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `user_id` INT NOT NULL
- `week_date` DATE NOT NULL
- `score` INT NOT NULL
- `month` INT NOT NULL
- `year` INT NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_war_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- FOREIGN KEY `fk_war_user` (user_id) REFERENCES users(id) ON DELETE CASCADE
- UNIQUE KEY `unique_war_score` (guild_id, user_id, week_date)
- INDEX `idx_guild_week` (guild_id, week_date)
- INDEX `idx_guild_month` (guild_id, year, month)

**camp_victories** (Vitórias de Camps)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `user_id` INT NOT NULL
- `image_path` VARCHAR(255) NOT NULL
- `organizer_number` VARCHAR(50)
- `camp_type` ENUM('daily', 'major') DEFAULT 'daily'
- `points` INT DEFAULT 0
- `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'
- `verified_by` INT NULL
- `verified_at` TIMESTAMP NULL
- `month` INT NOT NULL
- `year` INT NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_camp_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- FOREIGN KEY `fk_camp_user` (user_id) REFERENCES users(id) ON DELETE CASCADE
- FOREIGN KEY `fk_camp_verifier` (verified_by) REFERENCES users(id)
- INDEX `idx_guild_month` (guild_id, year, month, status)

**season_scores** (Pontuações de Temporada)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `user_id` INT NOT NULL
- `season_id` INT NOT NULL
- `image_path` VARCHAR(255) NOT NULL
- `points` INT NOT NULL
- `status` ENUM('pending', 'approved', 'rejected') DEFAULT 'pending'
- `verified_by` INT NULL
- `verified_at` TIMESTAMP NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_season_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- FOREIGN KEY `fk_season_user` (user_id) REFERENCES users(id) ON DELETE CASCADE
- FOREIGN KEY `fk_season_verifier` (verified_by) REFERENCES users(id)
- UNIQUE KEY `unique_season_score` (guild_id, user_id, season_id)
- INDEX `idx_season` (guild_id, season_id, points)

**seasons** (Temporadas)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `guild_id` INT NOT NULL
- `name` VARCHAR(100) NOT NULL
- `start_date` DATE NOT NULL
- `end_date` DATE NOT NULL
- `status` ENUM('upcoming', 'active', 'finished') DEFAULT 'upcoming'
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_season_guild` (guild_id) REFERENCES guilds(id) ON DELETE CASCADE
- INDEX `idx_guild_status` (guild_id, status)

**user_notes** (Observações Privadas)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `user_id` INT NOT NULL
- `note` TEXT NOT NULL
- `created_by` INT NOT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_note_user` (user_id) REFERENCES users(id) ON DELETE CASCADE
- FOREIGN KEY `fk_note_creator` (created_by) REFERENCES users(id)
- INDEX `idx_user` (user_id)

**point_history** (Histórico de Pontos)
- `id` INT PRIMARY KEY AUTO_INCREMENT
- `user_id` INT NOT NULL
- `points` INT NOT NULL
- `reason` VARCHAR(255)
- `source` ENUM('manual', 'event', 'victory', 'camp', 'season') DEFAULT 'manual'
- `source_id` INT NULL
- `created_by` INT NULL
- `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
- FOREIGN KEY `fk_point_user` (user_id) REFERENCES users(id) ON DELETE CASCADE
- FOREIGN KEY `fk_point_creator` (created_by) REFERENCES users(id)
- INDEX `idx_user_created` (user_id, created_at)

---

## FLUXO DE CRIAÇÃO DE GUILDA

**Processo Definido:**

1. **Acesso à Criação:**
   - Qualquer usuário pode criar uma guilda (sem restrições iniciais)
   - Formulário em `/create-guild` (página pública)

2. **Formulário de Criação:**
   - Nome da guilda (obrigatório, 3-100 caracteres)
   - Slug será gerado automaticamente (editável)
   - Email do líder (obrigatório)
   - Nome completo do líder
   - Nick no jogo do líder
   - Senha para conta admin
   - Confirmação de senha

3. **Validações:**
   - Nome da guilda único
   - Slug único
   - Email válido e único (se já existe usuário com esse email, erro)
   - Senha: mínimo 8 caracteres, pelo menos 1 letra e 1 número

4. **Criação Automática:**
   - Guilda criada com status `active`
   - Usuário líder criado com `role = 'admin'`
   - Patente padrão "Líder" criada automaticamente
   - Patentes padrão criadas: "Recruta" (0 pontos), "Soldado" (100 pontos), "Capitão" (500 pontos)
   - Primeira temporada criada (se necessário)

5. **Pós-Criação:**
   - Líder é logado automaticamente
   - Redirecionado para `/admin` (painel de controle)
   - Tutorial/onboarding opcional

---

## PRÓXIMOS PASSOS DE IMPLEMENTAÇÃO

1. **Design e Prototipagem Visual**
   - Criar wireframes/mockups das páginas principais no Figma
   - Definir paleta de cores e tema visual
   - Criar design system (botões, cards, inputs, etc)
   - Prototipar fluxos de navegação principais

2. **Estrutura de Pastas do Projeto**
   - Definir estrutura MVC ou similar
   - Organizar controllers, models, views
   - Configurar autoloader (Composer)

3. **Configuração Inicial**
   - Setup do ambiente de desenvolvimento
   - Configuração do banco de dados
   - Configuração do Twig
   - Configuração do Simple Route
   - Setup do Tailwind CSS

4. **Implementação por Módulos**
   - Módulo 1: Autenticação e criação de guilda
   - Módulo 2: Painel admin básico
   - Módulo 3: Gerenciamento de membros
   - Módulo 4: Sistema de eventos
   - Módulo 5: Sistema de avisos
   - Módulo 6: Sistema de rankings
   - Módulo 7: Notificações
   - Módulo 8: Personalização visual

5. **Integração Futura com Serviço 2 (Marketplace)**
   - API REST para comunicação entre serviços
   - Autenticação compartilhada via JWT tokens
   - Compartilhamento de dados de usuários (com permissão)

---

## CONFIGURAÇÕES DE AMBIENTE

### Variáveis de Ambiente (.env)
- `DB_HOST` - Host do banco de dados
- `DB_NAME` - Nome do banco de dados
- `DB_USER` - Usuário do banco
- `DB_PASS` - Senha do banco
- `APP_ENV` - `development` ou `production`
- `APP_URL` - URL base da aplicação
- `SESSION_LIFETIME` - Tempo de vida da sessão (padrão: 7200 segundos)
- `UPLOAD_MAX_SIZE` - Tamanho máximo de upload (padrão: 5MB)
- `SMTP_HOST` - Host SMTP para emails
- `SMTP_USER` - Usuário SMTP
- `SMTP_PASS` - Senha SMTP
- `SMTP_PORT` - Porta SMTP (padrão: 587)
- `SMTP_FROM_EMAIL` - Email remetente
- `SMTP_FROM_NAME` - Nome remetente

### Estrutura de Pastas do Projeto
```
/
├── app/
│   ├── Controllers/
│   ├── Models/
│   ├── Middleware/
│   ├── Services/
│   └── Utils/
├── config/
│   ├── database.php
│   ├── routes.php
│   └── app.php
├── public/
│   ├── index.php (entry point)
│   ├── assets/
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   └── uploads/
├── resources/
│   ├── views/ (templates Twig)
│   └── lang/ (traduções futuras)
├── storage/
│   ├── sessions/
│   └── cache/
├── vendor/ (Composer)
├── .env
├── .env.example
├── composer.json
└── README.md
```

### Requisitos do Servidor
- PHP 8.2 ou superior
- MySQL 8.0+ ou MariaDB 10.6+
- Extensões PHP: PDO, PDO_MySQL, GD ou Imagick (processamento de imagens), mbstring, openssl
- Mod_rewrite habilitado (Apache) ou configuração Nginx equivalente
- HTTPS obrigatório em produção

---

## OBSERVAÇÕES

- Todas as decisões técnicas foram definidas de forma profissional e pronta para implementação
- Estrutura de pastas definida seguindo padrões MVC
- Sistema será expandido com mais eventos conforme desenvolvimento
- Prioridade máxima na segurança e isolamento de dados entre guildas
- Código seguirá PSR-12 (coding standards PHP)
- Versionamento: Git com commits semânticos
