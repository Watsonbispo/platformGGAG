-- Schema inicial do banco de dados
-- Cold Blood System

USE cold_blood_system;

-- Tabela de Guildas
CREATE TABLE IF NOT EXISTS guilds (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) UNIQUE NOT NULL,
    slug VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    logo_path VARCHAR(255),
    emblem_path VARCHAR(255),
    color_primary VARCHAR(7) DEFAULT '#3B82F6',
    color_secondary VARCHAR(7) DEFAULT '#1E40AF',
    color_background VARCHAR(7) DEFAULT '#0F172A',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Patentes
CREATE TABLE IF NOT EXISTS ranks (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guild_id INT NOT NULL,
    name VARCHAR(50) NOT NULL,
    level INT NOT NULL,
    points_required INT DEFAULT 0,
    color VARCHAR(7) DEFAULT '#FFFFFF',
    icon VARCHAR(50),
    permissions JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY fk_rank_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
    INDEX idx_guild_level (guild_id, level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Usuários
CREATE TABLE IF NOT EXISTS users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guild_id INT NOT NULL,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(255),
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    game_nick VARCHAR(50) NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',
    status ENUM('active', 'suspended', 'banned') DEFAULT 'active',
    ban_reason TEXT NULL,
    points INT DEFAULT 0,
    rank_id INT,
    class ENUM('rusher', 'support', 'grenadier', 'capitao') NULL,
    activation_token VARCHAR(64),
    activation_expires TIMESTAMP,
    last_login TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY fk_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
    FOREIGN KEY fk_user_rank (rank_id) REFERENCES ranks(id) ON DELETE SET NULL,
    INDEX idx_guild_username (guild_id, username),
    INDEX idx_activation_token (activation_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Eventos
CREATE TABLE IF NOT EXISTS events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guild_id INT NOT NULL,
    type ENUM('camp_4v4', 'camp_battle_royale', 'treino', 'torneio', 'guerra') NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_date DATETIME NOT NULL,
    game_mode VARCHAR(50),
    map VARCHAR(100),
    rules TEXT,
    max_participants INT DEFAULT 0,
    format VARCHAR(20),
    prize TEXT,
    status ENUM('scheduled', 'open', 'closed', 'finished', 'cancelled') DEFAULT 'scheduled',
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY fk_event_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
    FOREIGN KEY fk_event_creator (created_by) REFERENCES users(id),
    INDEX idx_guild_date (guild_id, event_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Inscrições em Eventos
CREATE TABLE IF NOT EXISTS event_registrations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT NOT NULL,
    user_id INT NOT NULL,
    status ENUM('registered', 'confirmed', 'waitlist', 'cancelled') DEFAULT 'registered',
    registered_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY fk_reg_event (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY fk_reg_user (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_registration (event_id, user_id),
    INDEX idx_event_status (event_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Avisos
CREATE TABLE IF NOT EXISTS announcements (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guild_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    type ENUM('rule_change', 'event', 'general', 'new_member', 'promotion', 'important') DEFAULT 'general',
    is_pinned BOOLEAN DEFAULT FALSE,
    publish_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY fk_announcement_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
    FOREIGN KEY fk_announcement_creator (created_by) REFERENCES users(id),
    INDEX idx_guild_pinned (guild_id, is_pinned, publish_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Notificações
CREATE TABLE IF NOT EXISTS notifications (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guild_id INT NOT NULL,
    user_id INT NULL,
    type ENUM('info', 'warning', 'error', 'success', 'event') DEFAULT 'info',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    action_url VARCHAR(255),
    is_read BOOLEAN DEFAULT FALSE,
    email_sent BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY fk_notif_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
    FOREIGN KEY fk_notif_user (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_unread (user_id, is_read, created_at),
    INDEX idx_guild_created (guild_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Mensagens da Guilda (notificações para admins)
CREATE TABLE IF NOT EXISTS guild_messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guild_id INT NOT NULL,
    user_id INT NOT NULL,
    type VARCHAR(50) DEFAULT 'general',
    title VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    metadata JSON,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY fk_guild_message_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
    FOREIGN KEY fk_guild_message_user (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_guild_unread (guild_id, is_read, created_at),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabela de Solicitações de Alteração de Nickname
CREATE TABLE IF NOT EXISTS nickname_change_requests (
    id INT PRIMARY KEY AUTO_INCREMENT,
    guild_id INT NOT NULL,
    user_id INT NOT NULL,
    current_nick VARCHAR(50) NOT NULL,
    requested_nick VARCHAR(50) NOT NULL,
    justification TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    reviewed_by INT NULL,
    reviewed_at TIMESTAMP NULL,
    rejection_reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY fk_nickname_request_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
    FOREIGN KEY fk_nickname_request_user (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY fk_nickname_request_reviewer (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_guild_status (guild_id, status),
    INDEX idx_user_status (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

