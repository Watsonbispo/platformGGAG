<?php

namespace App\Controllers;

use App\Core\View;
use App\Core\Database;
use App\Core\Config;

class NicknameController
{
    public function request(string $guildSlug): void
    {
        error_log("NicknameController@request chamado para guild: " . $guildSlug);
        error_log("REQUEST_METHOD: " . ($_SERVER["REQUEST_METHOD"] ?? "N/A"));
        error_log("POST data: " . print_r($_POST, true));
        
        if (!isset($_SESSION["user_id"]) || !isset($_SESSION["guild_slug"]) || $_SESSION["guild_slug"] !== $guildSlug) {
            error_log("Sessão inválida - redirecionando para login");
            header("Location: /" . $guildSlug . "/login");
            exit;
        }

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            error_log("Método não é POST - redirecionando");
            header("Location: /" . $guildSlug . "/profile/edit");
            exit;
        }

        try {
            $db = Database::getConnection();
            error_log("Conexão com banco estabelecida");
            
            $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
            $stmt->execute([$guildSlug]);
            $guild = $stmt->fetch();

            if (!$guild) {
                http_response_code(404);
                View::render("errors/404.twig", ["title" => "Guilda não encontrada"]);
                return;
            }

            $requestedNick = trim($_POST["requested_nick"] ?? "");
            $justification = trim($_POST["justification"] ?? "");

            if (empty($requestedNick)) {
                $this->renderError($guildSlug, $guild, "O nickname do jogo é obrigatório");
                return;
            }

            if (empty($justification)) {
                $this->renderError($guildSlug, $guild, "A justificativa é obrigatória");
                return;
            }

            // Busca o nickname atual do usuário
            $stmt = $db->prepare("SELECT game_nick, username FROM users WHERE id = ?");
            $stmt->execute([$_SESSION["user_id"]]);
            $currentUser = $stmt->fetch();

            if (!$currentUser) {
                http_response_code(404);
                View::render("errors/404.twig", ["title" => "Usuário não encontrado"]);
                return;
            }

            $currentNick = $currentUser["game_nick"];
            $requestingUsername = $currentUser["username"];

            if ($requestedNick === $currentNick) {
                $this->renderError($guildSlug, $guild, "O novo nickname deve ser diferente do atual");
                return;
            }

            // Tabelas são criadas automaticamente na conexão do banco

            // Verifica se já existe solicitação pendente
            $stmt = $db->prepare("SELECT id FROM nickname_change_requests WHERE user_id = ? AND status = 'pending'");
            $stmt->execute([$_SESSION["user_id"]]);
            if ($stmt->fetch()) {
                $this->renderError($guildSlug, $guild, "Você já possui uma solicitação pendente. Aguarde a aprovação do líder.");
                return;
            }

            // Cria a solicitação
            error_log("Criando solicitação de nickname: {$currentNick} -> {$requestedNick}");
            
            // Garante que a tabela existe
            try {
                $db->exec("CREATE TABLE IF NOT EXISTS nickname_change_requests (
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
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            } catch (\Exception $e) {
                // Ignora se já existe
            }
            
            $stmt = $db->prepare("INSERT INTO nickname_change_requests (guild_id, user_id, current_nick, requested_nick, justification, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $result = $stmt->execute([$guild["id"], $_SESSION["user_id"], $currentNick, $requestedNick, $justification]);
            
            if (!$result) {
                $errorInfo = $stmt->errorInfo();
                error_log("Erro ao criar solicitação: " . print_r($errorInfo, true));
                throw new \Exception("Erro ao criar solicitação no banco de dados: " . implode(", ", $errorInfo));
            }
            
            $requestId = $db->lastInsertId();
            error_log("Solicitação criada com ID: {$requestId}");

            // Cria notificação na tabela guild_messages (visível para todos os admins)
            // NÃO precisa de líder específico - a notificação é para TODOS os admins
            $title = "Solicitação de Alteração de Nickname";
            $message = "O membro {$requestingUsername} solicitou alteração de nickname de \"{$currentNick}\" para \"{$requestedNick}\". Justificativa: {$justification}";
            
            error_log("=== CRIANDO NOTIFICAÇÃO NA GUILD_MESSAGES ===");
            error_log("Guild ID: {$guild['id']}");
            error_log("User ID: {$_SESSION['user_id']}");
            error_log("Request ID: {$requestId}");
            error_log("Title: {$title}");
            error_log("Message: {$message}");
            
            // Cria notificação na guild_messages - FORÇA A CRIAÇÃO
            $metadataArray = [
                'request_id' => (int)$requestId,
                'user_id' => (int)$_SESSION["user_id"],
                'username' => $requestingUsername,
                'current_nick' => $currentNick,
                'requested_nick' => $requestedNick,
                'justification' => $justification
            ];
            $metadataJson = json_encode($metadataArray, JSON_UNESCAPED_UNICODE);
            
            $messageId = null;
            $inserted = false;
            
            // Tenta inserir com metadata
            try {
                $stmt = $db->prepare("INSERT INTO guild_messages (guild_id, user_id, type, title, message, metadata, is_read) VALUES (?, ?, 'nickname_request', ?, ?, ?, 0)");
                $result = $stmt->execute([$guild["id"], $_SESSION["user_id"], $title, $message, $metadataJson]);
                
                if ($result) {
                    $messageId = $db->lastInsertId();
                    $inserted = true;
                    error_log("✅ Notificação criada COM metadata! ID: {$messageId}");
                } else {
                    $errorInfo = $stmt->errorInfo();
                    error_log("⚠️ Erro ao inserir com metadata: " . print_r($errorInfo, true));
                }
            } catch (\PDOException $e) {
                error_log("⚠️ PDOException ao inserir com metadata: " . $e->getMessage());
            }
            
            // Se falhou, tenta sem metadata
            if (!$inserted) {
                try {
                    $stmt = $db->prepare("INSERT INTO guild_messages (guild_id, user_id, type, title, message, is_read) VALUES (?, ?, 'nickname_request', ?, ?, 0)");
                    $result = $stmt->execute([$guild["id"], $_SESSION["user_id"], $title, $message]);
                    
                    if ($result) {
                        $messageId = $db->lastInsertId();
                        $inserted = true;
                        error_log("✅ Notificação criada SEM metadata! ID: {$messageId}");
                        
                        // Tenta adicionar metadata depois
                        if ($messageId) {
                            try {
                                $stmt2 = $db->prepare("UPDATE guild_messages SET metadata = ? WHERE id = ?");
                                $stmt2->execute([$metadataJson, $messageId]);
                                error_log("✅ Metadata adicionado depois! ID: {$messageId}");
                            } catch (\Exception $e) {
                                error_log("⚠️ Não conseguiu adicionar metadata: " . $e->getMessage());
                            }
                        }
                    } else {
                        $errorInfo = $stmt->errorInfo();
                        error_log("❌ FALHA ao inserir sem metadata: " . print_r($errorInfo, true));
                    }
                } catch (\PDOException $e) {
                    error_log("❌ PDOException ao inserir sem metadata: " . $e->getMessage());
                }
            }
            
            if (!$inserted) {
                error_log("❌❌❌ FALHA TOTAL - Notificação NÃO foi criada!");
                // Não lança exceção para não quebrar o fluxo, mas loga o erro
            }

            // Verifica se a solicitação foi criada com sucesso
            if (!isset($requestId) || $requestId <= 0) {
                throw new \Exception("Falha ao obter ID da solicitação criada");
            }
            
            error_log("✅ PROCESSO COMPLETO: Solicitação ID {$requestId} criada com sucesso!");
            header("Location: /" . $guildSlug . "/profile/edit?nickname_requested=1&success=1");
            exit;
        } catch (\Exception $e) {
            error_log("❌ ERRO ao criar solicitação de nickname: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            $errorMessage = "Erro ao processar solicitação: " . $e->getMessage();
            // Se for erro de tabela, mostra mensagem mais amigável
            if (strpos($e->getMessage(), "doesn't exist") !== false || strpos($e->getMessage(), "Table") !== false) {
                $errorMessage = "Erro: Tabela não encontrada. Execute o script SQL em database/create_tables.sql no banco de dados.";
            }
            $this->renderError($guildSlug, $guild ?? null, $errorMessage);
        }
    }

    public function listRequests(string $guildSlug): void
    {
        if (!isset($_SESSION["user_id"]) || !isset($_SESSION["guild_slug"]) || $_SESSION["guild_slug"] !== $guildSlug) {
            header("Location: /" . $guildSlug . "/login");
            exit;
        }

        if ($_SESSION["role"] !== "admin") {
            header("Location: /" . $guildSlug . "/dashboard");
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render("errors/404.twig", ["title" => "Guilda não encontrada"]);
            return;
        }

        // Busca todas as solicitações pendentes
        $stmt = $db->prepare("
            SELECT r.*, u.username, u.avatar_path 
            FROM nickname_change_requests r 
            INNER JOIN users u ON r.user_id = u.id 
            WHERE r.guild_id = ? AND r.status = 'pending' 
            ORDER BY r.created_at DESC
        ");
        $stmt->execute([$guild["id"]]);
        $requests = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        $stmt->execute([$_SESSION["user_id"]]);
        $user = $stmt->fetch();

        View::render("admin/nickname-requests.twig", [
            "title" => "Solicitações de Alteração de Nickname - " . $guild["name"],
            "guild" => $guild,
            "user" => $user,
            "requests" => $requests,
        ]);
    }

    public function approve(string $guildSlug): void
    {
        if (!isset($_SESSION["user_id"]) || !isset($_SESSION["guild_slug"]) || $_SESSION["guild_slug"] !== $guildSlug) {
            header("Location: /" . $guildSlug . "/login");
            exit;
        }

        if ($_SESSION["role"] !== "admin") {
            header("Location: /" . $guildSlug . "/dashboard");
            exit;
        }

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: /" . $guildSlug . "/admin/nickname-requests");
            exit;
        }

        try {
            $db = Database::getConnection();
            
            $requestId = (int) ($_POST["request_id"] ?? 0);

            if ($requestId <= 0) {
                header("Location: /" . $guildSlug . "/admin/nickname-requests?error=invalid_request");
                exit;
            }

            // Busca a solicitação
            $stmt = $db->prepare("
                SELECT r.*, u.username, g.slug as guild_slug 
                FROM nickname_change_requests r 
                INNER JOIN users u ON r.user_id = u.id 
                INNER JOIN guilds g ON r.guild_id = g.id 
                WHERE r.id = ? AND r.status = 'pending'
            ");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                header("Location: /" . $guildSlug . "/admin/nickname-requests?error=request_not_found");
                exit;
            }

            // Atualiza o nickname do usuário
            $stmt = $db->prepare("UPDATE users SET game_nick = ? WHERE id = ?");
            $stmt->execute([$request["requested_nick"], $request["user_id"]]);

            // Marca a solicitação como aprovada
            $stmt = $db->prepare("UPDATE nickname_change_requests SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION["user_id"], $requestId]);

            // Cria notificação para o usuário
            $stmt = $db->prepare("INSERT INTO notifications (guild_id, user_id, type, title, message, action_url, is_read) VALUES (?, ?, 'success', ?, ?, ?, 0)");
            $title = "Alteração de Nickname Aprovada";
            $message = "Sua solicitação de alteração de nickname foi aprovada. Seu nickname agora é: \"{$request["requested_nick"]}\"";
            $actionUrl = "/" . $guildSlug . "/profile/edit";
            $stmt->execute([$request["guild_id"], $request["user_id"], $title, $message, $actionUrl]);

            header("Location: /" . $guildSlug . "/admin/nickname-requests?approved=1");
            exit;
        } catch (\Exception $e) {
            error_log("Erro ao aprovar solicitação: " . $e->getMessage());
            header("Location: /" . $guildSlug . "/admin/nickname-requests?error=approval_failed");
            exit;
        }
    }

    public function reject(string $guildSlug): void
    {
        if (!isset($_SESSION["user_id"]) || !isset($_SESSION["guild_slug"]) || $_SESSION["guild_slug"] !== $guildSlug) {
            header("Location: /" . $guildSlug . "/login");
            exit;
        }

        if ($_SESSION["role"] !== "admin") {
            header("Location: /" . $guildSlug . "/dashboard");
            exit;
        }

        if ($_SERVER["REQUEST_METHOD"] !== "POST") {
            header("Location: /" . $guildSlug . "/admin/nickname-requests");
            exit;
        }

        try {
            $db = Database::getConnection();
            
            $requestId = (int) ($_POST["request_id"] ?? 0);
            $rejectionReason = trim($_POST["rejection_reason"] ?? "");

            if ($requestId <= 0) {
                header("Location: /" . $guildSlug . "/admin/nickname-requests?error=invalid_request");
                exit;
            }

            // Busca a solicitação
            $stmt = $db->prepare("
                SELECT r.*, u.username, g.slug as guild_slug 
                FROM nickname_change_requests r 
                INNER JOIN users u ON r.user_id = u.id 
                INNER JOIN guilds g ON r.guild_id = g.id 
                WHERE r.id = ? AND r.status = 'pending'
            ");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                header("Location: /" . $guildSlug . "/admin/nickname-requests?error=request_not_found");
                exit;
            }

            // Marca a solicitação como rejeitada
            $stmt = $db->prepare("UPDATE nickname_change_requests SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), rejection_reason = ? WHERE id = ?");
            $stmt->execute([$_SESSION["user_id"], $rejectionReason ?: "Solicitação rejeitada pelo líder", $requestId]);

            // Cria notificação para o usuário
            $stmt = $db->prepare("INSERT INTO notifications (guild_id, user_id, type, title, message, action_url, is_read) VALUES (?, ?, 'error', ?, ?, ?, 0)");
            $title = "Alteração de Nickname Rejeitada";
            $reason = $rejectionReason ?: "Solicitação rejeitada pelo líder";
            $message = "Sua solicitação de alteração de nickname foi rejeitada. Motivo: {$reason}";
            $actionUrl = "/" . $guildSlug . "/profile/edit";
            $stmt->execute([$request["guild_id"], $request["user_id"], $title, $message, $actionUrl]);

            header("Location: /" . $guildSlug . "/admin/nickname-requests?rejected=1");
            exit;
        } catch (\Exception $e) {
            error_log("Erro ao rejeitar solicitação: " . $e->getMessage());
            header("Location: /" . $guildSlug . "/admin/nickname-requests?error=rejection_failed");
            exit;
        }
    }

    private function renderError(string $guildSlug, ?array $guild, string $error): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        $stmt->execute([$_SESSION["user_id"]]);
        $user = $stmt->fetch();

        // Verifica se há solicitação pendente
        $stmt = $db->prepare("SELECT id, requested_nick, created_at FROM nickname_change_requests WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$_SESSION["user_id"]]);
        $pendingRequest = $stmt->fetch();

        View::render("profile/edit.twig", [
            "title" => "Editar Perfil - " . ($guild["name"] ?? ""),
            "guild" => $guild ?? [],
            "user" => $user,
            "guildSlug" => $guildSlug,
            "error" => $error,
            "pendingRequest" => $pendingRequest,
        ]);
    }
}
