<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Classe de Conexão com Banco de Dados
 */
class Database
{
    private static ?PDO $connection = null;

    /**
     * Conecta ao banco de dados
     */
    public static function connect(): void
    {
        if (self::$connection !== null) {
            return;
        }

        try {
            $config = Config::get('db');
            
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=utf8mb4',
                $config['host'],
                $config['name']
            );

            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            
            // Para MySQL 5.7.8+, JSON é retornado como string, precisa converter
            // Adiciona opção para converter JSON automaticamente (se disponível)
            if (defined('PDO::MYSQL_ATTR_INIT_COMMAND')) {
                $options[PDO::MYSQL_ATTR_INIT_COMMAND] = "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci";
            }

            self::$connection = new PDO(
                $dsn,
                $config['user'],
                $config['pass'],
                $options
            );
            
            // Cria tabelas necessárias automaticamente
            self::ensureTablesExist();
        } catch (PDOException $e) {
            if (Config::get('app.debug')) {
                die('Erro de conexão: ' . $e->getMessage());
            }
            die('Erro ao conectar ao banco de dados.');
        }
    }
    

    /**
     * Garante que as tabelas necessárias existem
     */
    private static function ensureTablesExist(): void
    {
        try {
            self::createNicknameChangeRequestsTable();
            self::createGuildMessagesTable();
            self::createRequestsTable();
            self::addClassFieldToUsers();
            self::addBanReasonFieldToUsers();
            self::addUserStatusFieldToUsers();
            self::createPlanningCardsTable();
            self::createLinesTable();
            self::addLineIdFieldToUsers();
            self::addLineFields();
            self::createLineMembersTable();
            self::createLineVictoriesTable();
            self::createLineCooldownsTable();
            self::createLineInvitationsTable();
        } catch (\Exception $e) {
            error_log("Erro ao verificar/criar tabelas: " . $e->getMessage());
        }
    }
    
    /**
     * Cria a tabela requests se não existir
     */
    private static function createRequestsTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'requests'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE requests (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                title VARCHAR(200) NOT NULL,
                description TEXT NOT NULL,
                status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
                admin_id INT NULL,
                admin_comment TEXT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY fk_request_user (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY fk_request_admin (admin_id) REFERENCES users(id) ON DELETE SET NULL,
                INDEX idx_user_status (user_id, status),
                INDEX idx_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela requests criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar requests: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Cria a tabela nickname_change_requests se não existir
     */
    private static function createNicknameChangeRequestsTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'nickname_change_requests'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE nickname_change_requests (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela nickname_change_requests criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar nickname_change_requests: " . $e->getMessage());
            }
        }
    }
    
    /**
     * Cria a tabela guild_messages se não existir
     */
    private static function createGuildMessagesTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'guild_messages'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE guild_messages (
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
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela guild_messages criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar guild_messages: " . $e->getMessage());
            }
        }
    }

    /**
     * Adiciona o campo class na tabela users se não existir
     */
    private static function addClassFieldToUsers(): void
    {
        try {
            // Verifica se a coluna já existe
            $stmt = self::$connection->query("SHOW COLUMNS FROM users LIKE 'class'");
            if ($stmt->fetch()) {
                return; // Coluna já existe
            }
            
            // Adiciona a coluna class
            $sql = "ALTER TABLE users ADD COLUMN class ENUM('rusher', 'support', 'grenadier', 'capitao') NULL AFTER rank_id";
            self::$connection->exec($sql);
            error_log("✅ Campo class adicionado à tabela users");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                error_log("Erro ao adicionar campo class: " . $e->getMessage());
            }
        }
    }

    /**
     * Adiciona o campo ban_reason na tabela users se não existir
     */
    private static function addBanReasonFieldToUsers(): void
    {
        try {
            // Verifica se a coluna já existe
            $stmt = self::$connection->query("SHOW COLUMNS FROM users LIKE 'ban_reason'");
            if ($stmt->fetch()) {
                return; // Coluna já existe
            }
            
            // Adiciona a coluna ban_reason
            $sql = "ALTER TABLE users ADD COLUMN ban_reason TEXT NULL AFTER status";
            self::$connection->exec($sql);
            error_log("✅ Campo ban_reason adicionado à tabela users");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                error_log("Erro ao adicionar campo ban_reason: " . $e->getMessage());
            }
        }
    }

    /**
     * Adiciona o campo user_status na tabela users se não existir
     */
    private static function addUserStatusFieldToUsers(): void
    {
        try {
            // Verifica se a coluna já existe
            $stmt = self::$connection->query("SHOW COLUMNS FROM users LIKE 'user_status'");
            if ($stmt->fetch()) {
                return; // Coluna já existe
            }
            
            // Adiciona a coluna user_status
            $sql = "ALTER TABLE users ADD COLUMN user_status ENUM('online', 'disponivel', 'ocupado', 'em_reuniao') NULL DEFAULT 'disponivel' AFTER status_message";
            self::$connection->exec($sql);
            error_log("✅ Campo user_status adicionado à tabela users");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                error_log("Erro ao adicionar campo user_status: " . $e->getMessage());
            }
        }
    }

    /**
     * Retorna a conexão PDO
     */
    public static function getConnection(): PDO
    {
        if (self::$connection === null) {
            self::connect();
        }
        
        // Garante que a tabela lines existe (fallback)
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'lines'");
            if (!$stmt->fetch()) {
                self::createLinesTable();
            }
        } catch (\Exception $e) {
            // Ignora erro silenciosamente
        }
        
        return self::$connection;
    }

    /**
     * Executa uma query
     */
    public static function query(string $sql, array $params = []): \PDOStatement
    {
        $stmt = self::getConnection()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /**
     * Retorna o último ID inserido
     */
    public static function lastInsertId(): string
    {
        return self::getConnection()->lastInsertId();
    }

    /**
     * Cria a tabela planning_cards se não existir
     */
    private static function createPlanningCardsTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'planning_cards'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE planning_cards (
                id INT PRIMARY KEY AUTO_INCREMENT,
                guild_id INT NOT NULL,
                title VARCHAR(200) NOT NULL,
                description TEXT,
                event_type ENUM('camp_4v4', 'camp_battle_royale', 'treino', 'torneio', 'guerra', 'reuniao', 'outro') DEFAULT 'outro',
                event_date DATE NOT NULL,
                event_time TIME NULL,
                color VARCHAR(7) DEFAULT '#3B82F6',
                position_order INT DEFAULT 0,
                is_published BOOLEAN DEFAULT FALSE,
                created_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY fk_planning_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
                FOREIGN KEY fk_planning_creator (created_by) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_guild_date (guild_id, event_date),
                INDEX idx_guild_order (guild_id, position_order),
                INDEX idx_guild_published (guild_id, is_published)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela planning_cards criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar planning_cards: " . $e->getMessage());
            }
        }
        
        // Adiciona campo is_published se a tabela já existir
        try {
            $stmt = self::$connection->query("SHOW COLUMNS FROM planning_cards LIKE 'is_published'");
            if (!$stmt->fetch()) {
                $sql = "ALTER TABLE planning_cards ADD COLUMN is_published BOOLEAN DEFAULT FALSE AFTER position_order";
                self::$connection->exec($sql);
                $sql = "ALTER TABLE planning_cards ADD INDEX idx_guild_published (guild_id, is_published)";
                self::$connection->exec($sql);
                error_log("✅ Campo is_published adicionado à tabela planning_cards");
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao adicionar campo is_published: " . $e->getMessage());
            }
        }
    }

    /**
     * Cria a tabela lines se não existir
     */
    private static function createLinesTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'lines'");
            if ($stmt->fetch()) {
                error_log("✅ Tabela lines já existe");
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE `lines` (
                id INT PRIMARY KEY AUTO_INCREMENT,
                guild_id INT NOT NULL,
                name VARCHAR(100) NOT NULL,
                description TEXT,
                logo_path VARCHAR(255),
                color VARCHAR(7) DEFAULT '#3B82F6',
                rank ENUM('ferro', 'bronze', 'prata', 'ouro', 'ouro_diamante', 'diamante_forja', 'diamante', 'esmeralda') DEFAULT 'ferro',
                points INT DEFAULT 0,
                victories INT DEFAULT 0,
                trophies INT DEFAULT 0,
                created_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY fk_line_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
                FOREIGN KEY fk_line_creator (created_by) REFERENCES users(id) ON DELETE CASCADE,
                INDEX idx_guild (guild_id),
                INDEX idx_rank (rank),
                INDEX idx_points (points)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela lines criada com sucesso");
        } catch (PDOException $e) {
            error_log("❌ Erro ao criar tabela lines: " . $e->getMessage());
            error_log("SQL: " . ($sql ?? 'N/A'));
            // Não relança a exceção para não quebrar a aplicação
        }
    }

    /**
     * Adiciona o campo line_id na tabela users se não existir
     */
    private static function addLineIdFieldToUsers(): void
    {
        try {
            $stmt = self::$connection->query("SHOW COLUMNS FROM users LIKE 'line_id'");
            if ($stmt->fetch()) {
                return;
            }
            $sql = "ALTER TABLE users ADD COLUMN line_id INT NULL AFTER rank_id";
            self::$connection->exec($sql);
            $sql = "ALTER TABLE users ADD FOREIGN KEY fk_user_line (line_id) REFERENCES `lines`(id) ON DELETE SET NULL";
            try {
                self::$connection->exec($sql);
            } catch (PDOException $e) {
                // Ignora se a foreign key já existir
            }
            error_log("✅ Campo line_id adicionado à tabela users");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false) {
                error_log("Erro ao adicionar campo line_id: " . $e->getMessage());
            }
        }
    }

    /**
     * Adiciona campos de patente, pontos, vitórias e troféus na tabela lines se não existirem
     */
    private static function addLineFields(): void
    {
        // Verifica se a tabela lines existe
        try {
            $checkTable = self::$connection->query("SHOW TABLES LIKE 'lines'");
            if (!$checkTable->fetch()) {
                return; // Tabela não existe, não precisa adicionar campos
            }
        } catch (\Exception $e) {
            return; // Erro ao verificar, não tenta adicionar
        }

        try {
            // Adiciona campo rank
            $stmt = self::$connection->query("SHOW COLUMNS FROM `lines` LIKE 'rank'");
            if (!$stmt->fetch()) {
                $sql = "ALTER TABLE `lines` ADD COLUMN rank ENUM('ferro', 'bronze', 'prata', 'ouro', 'ouro_diamante', 'diamante_forja', 'diamante', 'esmeralda') DEFAULT 'ferro' AFTER color";
                self::$connection->exec($sql);
                error_log("✅ Campo rank adicionado à tabela lines");
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
                error_log("Erro ao adicionar campo rank: " . $e->getMessage());
            }
        }

        try {
            // Adiciona campo points
            $stmt = self::$connection->query("SHOW COLUMNS FROM `lines` LIKE 'points'");
            if (!$stmt->fetch()) {
                // Verifica se rank existe para usar como referência, senão usa color
                $checkRank = self::$connection->query("SHOW COLUMNS FROM `lines` LIKE 'rank'");
                $afterColumn = $checkRank->fetch() ? 'rank' : 'color';
                $sql = "ALTER TABLE `lines` ADD COLUMN points INT DEFAULT 0 AFTER {$afterColumn}";
                self::$connection->exec($sql);
                error_log("✅ Campo points adicionado à tabela lines");
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
                error_log("Erro ao adicionar campo points: " . $e->getMessage());
            }
        }

        try {
            // Adiciona campo victories
            $stmt = self::$connection->query("SHOW COLUMNS FROM `lines` LIKE 'victories'");
            if (!$stmt->fetch()) {
                $sql = "ALTER TABLE `lines` ADD COLUMN victories INT DEFAULT 0 AFTER points";
                self::$connection->exec($sql);
                error_log("✅ Campo victories adicionado à tabela lines");
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
                error_log("Erro ao adicionar campo victories: " . $e->getMessage());
            }
        }

        try {
            // Adiciona campo trophies
            $stmt = self::$connection->query("SHOW COLUMNS FROM `lines` LIKE 'trophies'");
            if (!$stmt->fetch()) {
                $sql = "ALTER TABLE `lines` ADD COLUMN trophies INT DEFAULT 0 AFTER victories";
                self::$connection->exec($sql);
                error_log("✅ Campo trophies adicionado à tabela lines");
            }
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'Duplicate column') === false && strpos($e->getMessage(), 'already exists') === false) {
                error_log("Erro ao adicionar campo trophies: " . $e->getMessage());
            }
        }
    }

    /**
     * Cria a tabela line_members se não existir
     */
    private static function createLineMembersTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'line_members'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE line_members (
                id INT PRIMARY KEY AUTO_INCREMENT,
                line_id INT NOT NULL,
                user_id INT NOT NULL,
                game_nick VARCHAR(50) NOT NULL,
                position_order INT DEFAULT 0,
                added_by INT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY fk_line_member_line (line_id) REFERENCES `lines`(id) ON DELETE CASCADE,
                FOREIGN KEY fk_line_member_user (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY fk_line_member_adder (added_by) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_line_user (line_id, user_id),
                INDEX idx_line_order (line_id, position_order)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela line_members criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar line_members: " . $e->getMessage());
            }
        }
    }

    /**
     * Cria a tabela line_victories se não existir
     */
    private static function createLineVictoriesTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'line_victories'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE line_victories (
                id INT PRIMARY KEY AUTO_INCREMENT,
                line_id INT NOT NULL,
                event_id INT NOT NULL,
                points_awarded INT DEFAULT 0,
                awarded_by INT NOT NULL,
                awarded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY fk_victory_line (line_id) REFERENCES `lines`(id) ON DELETE CASCADE,
                FOREIGN KEY fk_victory_event (event_id) REFERENCES events(id) ON DELETE CASCADE,
                FOREIGN KEY fk_victory_awarder (awarded_by) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_line_event (line_id, event_id),
                INDEX idx_line (line_id),
                INDEX idx_event (event_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela line_victories criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar line_victories: " . $e->getMessage());
            }
        }
    }

    /**
     * Cria a tabela line_cooldowns se não existir
     */
    private static function createLineCooldownsTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'line_cooldowns'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE line_cooldowns (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                guild_id INT NOT NULL,
                line_id INT NULL,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY fk_cooldown_user (user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY fk_cooldown_guild (guild_id) REFERENCES guilds(id) ON DELETE CASCADE,
                FOREIGN KEY fk_cooldown_line (line_id) REFERENCES `lines`(id) ON DELETE SET NULL,
                INDEX idx_user_guild (user_id, guild_id),
                INDEX idx_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela line_cooldowns criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar line_cooldowns: " . $e->getMessage());
            }
        }
    }

    /**
     * Cria a tabela line_invitations se não existir
     */
    private static function createLineInvitationsTable(): void
    {
        try {
            $stmt = self::$connection->query("SHOW TABLES LIKE 'line_invitations'");
            if ($stmt->fetch()) {
                return; // Tabela já existe
            }
            
            $sql = "CREATE TABLE line_invitations (
                id INT PRIMARY KEY AUTO_INCREMENT,
                line_id INT NOT NULL,
                invited_user_id INT NOT NULL,
                invited_by INT NOT NULL,
                status ENUM('pending', 'accepted', 'rejected', 'expired') DEFAULT 'pending',
                expires_at TIMESTAMP NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                FOREIGN KEY fk_invitation_line (line_id) REFERENCES `lines`(id) ON DELETE CASCADE,
                FOREIGN KEY fk_invitation_user (invited_user_id) REFERENCES users(id) ON DELETE CASCADE,
                FOREIGN KEY fk_invitation_inviter (invited_by) REFERENCES users(id) ON DELETE CASCADE,
                UNIQUE KEY unique_pending_invitation (line_id, invited_user_id, status),
                INDEX idx_user_status (invited_user_id, status),
                INDEX idx_line_status (line_id, status),
                INDEX idx_expires (expires_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
            
            self::$connection->exec($sql);
            error_log("✅ Tabela line_invitations criada");
        } catch (PDOException $e) {
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                error_log("Erro ao criar line_invitations: " . $e->getMessage());
            }
        }
    }
}

