<?php
namespace App\Controllers;
use App\Core\View;
use App\Core\Database;
use App\Core\Config;

class AdminController
{
    public function index(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/dashboard');
            exit;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        $stmt = $db->prepare("SELECT COUNT(*) as total FROM users WHERE guild_id = ? AND status = 'active'");
        $stmt->execute([$guild['id']]);
        $totalMembers = $stmt->fetch()['total'];

        $stmt = $db->prepare("SELECT COUNT(*) as total FROM events WHERE guild_id = ? AND status IN ('scheduled', 'open')");
        $stmt->execute([$guild['id']]);
        $activeEvents = $stmt->fetch()['total'];

        $stmt = $db->prepare("SELECT COUNT(*) as total FROM announcements WHERE guild_id = ?");
        $stmt->execute([$guild['id']]);
        $totalAnnouncements = $stmt->fetch()['total'];

        // Busca notificações não lidas do admin atual
        $stmt = $db->prepare("SELECT COUNT(*) as total FROM notifications WHERE guild_id = ? AND user_id = ? AND is_read = 0");
        $stmt->execute([$guild['id'], $_SESSION['user_id']]);
        $unreadNotifications = $stmt->fetch()['total'];

        // Busca cards de planejamento não publicados (apenas para o líder)
        $stmt = $db->prepare("SELECT pc.*, u.username as creator_name FROM planning_cards pc LEFT JOIN users u ON pc.created_by = u.id WHERE pc.guild_id = ? AND pc.is_published = FALSE ORDER BY pc.event_date ASC, pc.position_order ASC, pc.created_at ASC");
        $stmt->execute([$guild['id']]);
        $planningCards = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        View::render('admin/index.twig', [
            'title' => 'Painel Admin - ' . $guild['name'],
            'guild' => $guild,
            'user' => $user,
            'username' => $_SESSION['username'],
            'totalMembers' => $totalMembers,
            'activeEvents' => $activeEvents,
            'totalAnnouncements' => $totalAnnouncements,
            'unreadNotifications' => $unreadNotifications,
            'planningCards' => $planningCards,
        ]);
    }

    public function notifications(string $guildSlug): void
    {
        error_log("=== AdminController@notifications INICIADO ===");
        error_log("guildSlug: " . $guildSlug);
        error_log("SESSION: " . print_r($_SESSION, true));
        
        try {
            if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
                error_log("Sessão inválida - redirecionando");
                header('Location: /' . $guildSlug . '/login');
                exit;
            }

            if ($_SESSION['role'] !== 'admin') {
                error_log("Usuário não é admin - redirecionando");
                header('Location: /' . $guildSlug . '/dashboard');
                exit;
            }

            error_log("Buscando guilda...");
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
            $stmt->execute([$guildSlug]);
            $guild = $stmt->fetch();

            if (!$guild) {
                error_log("Guilda não encontrada");
                http_response_code(404);
                View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
                return;
            }

            error_log("Guilda encontrada: " . $guild['name']);
            error_log("Buscando usuário...");
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();

            if (!$user) {
                error_log("Usuário admin não encontrado: user_id = " . $_SESSION['user_id']);
                header('Location: /' . $guildSlug . '/login');
                exit;
            }

            // Garante que o role está definido
            if (!isset($user['role'])) {
                $user['role'] = $_SESSION['role'] ?? 'admin';
            }

            error_log("Usuário encontrado: " . $user['username']);
            error_log("Buscando notificações...");
            
            // Busca mensagens da guilda (guild_messages) - visíveis para todos os admins
            $stmt = $db->prepare("
                SELECT gm.*, u.username as sender_username, u.avatar_path as sender_avatar
                FROM guild_messages gm
                LEFT JOIN users u ON gm.user_id = u.id
                WHERE gm.guild_id = ? 
                ORDER BY gm.created_at DESC 
                LIMIT 50
            ");
            $stmt->execute([$guild['id']]);
            $guildMessages = $stmt->fetchAll();
            
            error_log("Admin notifications: Encontradas " . count($guildMessages) . " mensagens para guilda ID: " . $guild['id']);
            
            // Processa mensagens da guilda
            foreach ($guildMessages as &$msg) {
                // Adiciona campo 'type' se não existir (para compatibilidade)
                if (!isset($msg['type']) || empty($msg['type'])) {
                    $msg['type'] = 'general';
                }
                // MySQL JSON retorna como string ou array, normaliza
                if (isset($msg['metadata']) && $msg['metadata'] !== null) {
                    if (is_string($msg['metadata'])) {
                        $decoded = json_decode($msg['metadata'], true);
                        $msg['metadata'] = $decoded !== null ? $decoded : null;
                    }
                    // Se já for array, mantém
                } else {
                    $msg['metadata'] = null;
                }
            }
            
            // Busca também notificações pessoais do admin
            $stmt = $db->prepare("
                SELECT * FROM notifications 
                WHERE guild_id = ? AND user_id = ? 
                ORDER BY created_at DESC 
                LIMIT 50
            ");
            $stmt->execute([$guild['id'], $_SESSION['user_id']]);
            $personalNotifications = $stmt->fetchAll();
            
            // Processa notificações pessoais
            foreach ($personalNotifications as &$notif) {
                // Garante que tem type
                if (!isset($notif['type'])) {
                    $notif['type'] = 'info';
                }
                // Notificações pessoais não têm metadata
                $notif['metadata'] = null;
            }
            
            // Combina e ordena todas as notificações
            $allNotifications = array_merge($guildMessages, $personalNotifications);
            usort($allNotifications, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
            $notifications = array_slice($allNotifications, 0, 50);
            
            error_log("Notificações encontradas: " . count($notifications));

            // Conta notificações não lidas (guild_messages + notifications pessoais)
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM guild_messages WHERE guild_id = ? AND is_read = 0");
            $stmt->execute([$guild['id']]);
            $guildUnread = $stmt->fetch()['count'] ?? 0;
            
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE guild_id = ? AND user_id = ? AND is_read = 0");
            $stmt->execute([$guild['id'], $_SESSION['user_id']]);
            $personalUnread = $stmt->fetch()['count'] ?? 0;
            
            $unreadNotifications = (int)$guildUnread + (int)$personalUnread;
            error_log("Notificações não lidas: " . $unreadNotifications);

            $error = isset($_GET['error']) ? $_GET['error'] : null;

            error_log("Renderizando view...");
            // Garante que todas as variáveis necessárias para o layout estão presentes
            View::render('admin/notifications.twig', [
                'title' => 'Notificações - ' . $guild['name'],
                'guild' => $guild,
                'user' => $user,
                'notifications' => $notifications,
                'unreadNotifications' => $unreadNotifications,
                'error' => $error,
                'username' => $user['username'] ?? '',
            ]);
            error_log("=== AdminController@notifications CONCLUÍDO COM SUCESSO ===");
        } catch (\Throwable $e) {
            error_log("=== ERRO EM AdminController@notifications ===");
            error_log("Mensagem: " . $e->getMessage());
            error_log("Arquivo: " . $e->getFile() . ":" . $e->getLine());
            error_log("Stack trace: " . $e->getTraceAsString());
            http_response_code(500);
            if (Config::get('app.debug')) {
                die("Erro: " . $e->getMessage() . "<br>Arquivo: " . $e->getFile() . ":" . $e->getLine() . "<br><pre>" . $e->getTraceAsString() . "</pre>");
            }
            View::render('errors/404.twig', ['title' => 'Erro ao carregar notificações']);
        }
    }

    public function markNotificationRead(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/dashboard');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/admin/notifications');
            exit;
        }

        $db = Database::getConnection();
        $notificationId = (int) ($_POST['notification_id'] ?? 0);

        if ($notificationId > 0) {
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
            $stmt->execute([$notificationId, $_SESSION['user_id']]);
        }

        $redirectUrl = $_POST['redirect_url'] ?? '/' . $guildSlug . '/admin/notifications';
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function deleteNotification(string $guildSlug): void
    {
        try {
            error_log("deleteNotification (admin) chamado para guild: " . $guildSlug);
            error_log("SESSION user_id: " . ($_SESSION['user_id'] ?? 'N/A'));
            error_log("SESSION guild_slug: " . ($_SESSION['guild_slug'] ?? 'N/A'));
            error_log("SESSION role: " . ($_SESSION['role'] ?? 'N/A'));
            error_log("REQUEST_METHOD: " . ($_SERVER['REQUEST_METHOD'] ?? 'N/A'));
            error_log("POST data: " . print_r($_POST, true));

            if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
                error_log("Sessão inválida - redirecionando");
                header('Location: /' . $guildSlug . '/login');
                exit;
            }

            if ($_SESSION['role'] !== 'admin') {
                error_log("Usuário não é admin - redirecionando");
                header('Location: /' . $guildSlug . '/dashboard');
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                error_log("Método não é POST - redirecionando");
                header('Location: /' . $guildSlug . '/admin/notifications');
                exit;
            }

            $db = Database::getConnection();
            $notificationId = (int) ($_POST['notification_id'] ?? 0);
            error_log("Notification ID: " . $notificationId);

            if ($notificationId > 0) {
                // Primeiro verifica se é uma guild_message (admin pode deletar)
                $stmt = $db->prepare("SELECT gm.id FROM guild_messages gm INNER JOIN guilds g ON gm.guild_id = g.id WHERE gm.id = ? AND g.id IN (SELECT guild_id FROM users WHERE id = ? AND role = 'admin')");
                $stmt->execute([$notificationId, $_SESSION['user_id']]);
                $guildMessage = $stmt->fetch();
                
                if ($guildMessage) {
                    // É uma guild_message - admin pode deletar
                    $stmt = $db->prepare("DELETE FROM guild_messages WHERE id = ?");
                    $stmt->execute([$notificationId]);
                    error_log("Guild message excluída com sucesso");
                } else {
                    // Tenta deletar de notifications pessoais
                    $stmt = $db->prepare("SELECT id FROM notifications WHERE id = ? AND user_id = ?");
                    $stmt->execute([$notificationId, $_SESSION['user_id']]);
                    $notification = $stmt->fetch();
                    error_log("Notificação pessoal encontrada: " . ($notification ? 'SIM' : 'NÃO'));

                    if ($notification) {
                        $stmt = $db->prepare("DELETE FROM notifications WHERE id = ?");
                        $stmt->execute([$notificationId]);
                        error_log("Notificação pessoal excluída com sucesso");
                    } else {
                        error_log("Notificação não encontrada ou não pertence ao admin");
                    }
                }
            } else {
                error_log("Notification ID inválido: " . $notificationId);
            }

            $redirectUrl = $_POST['redirect_url'] ?? '/' . $guildSlug . '/admin/notifications';
            error_log("Redirecionando para: " . $redirectUrl);
            header('Location: ' . $redirectUrl);
            exit;
        } catch (\Exception $e) {
            error_log("Erro ao excluir notificação: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            header('Location: /' . $guildSlug . '/admin/notifications?error=delete_failed');
            exit;
        }
    }

    /**
     * Endpoint API para polling de notificações (busca novas notificações)
     */
    public function getNotifications(string $guildSlug): void
    {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            http_response_code(401);
            echo json_encode(['error' => 'Não autorizado']);
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Acesso negado']);
            exit;
        }

        try {
            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
            $stmt->execute([$guildSlug]);
            $guild = $stmt->fetch();

            if (!$guild) {
                http_response_code(404);
                echo json_encode(['error' => 'Guilda não encontrada']);
                exit;
            }

            // Busca mensagens da guilda NÃO LIDAS para o polling
            $stmt = $db->prepare("
                SELECT gm.*, u.username as sender_username, u.avatar_path as sender_avatar
                FROM guild_messages gm
                LEFT JOIN users u ON gm.user_id = u.id
                WHERE gm.guild_id = ? AND gm.is_read = 0
                ORDER BY gm.created_at DESC
                LIMIT 50
            ");
            $stmt->execute([$guild['id']]);
            $guildMessages = $stmt->fetchAll();
            
            error_log("API getNotifications: Encontradas " . count($guildMessages) . " mensagens não lidas para guilda ID: " . $guild['id']);
            
            // Processa mensagens da guilda
            foreach ($guildMessages as &$msg) {
                if (!isset($msg['type'])) {
                    $msg['type'] = 'general';
                }
                // MySQL JSON retorna como string JSON válida
                if (isset($msg['metadata']) && $msg['metadata'] !== null) {
                    // Se for string, já está no formato correto (JSON string)
                    // Mantém como string para o frontend fazer o parse
                    if (!is_string($msg['metadata'])) {
                        // Se não for string, converte para JSON string
                        $msg['metadata'] = json_encode($msg['metadata']);
                    }
                    // Não precisa fazer decode/encode - já está correto como string JSON
                } else {
                    $msg['metadata'] = null;
                }
            }

            // Busca notificações pessoais não lidas
            $stmt = $db->prepare("
                SELECT * FROM notifications 
                WHERE guild_id = ? AND user_id = ? AND is_read = 0
                ORDER BY created_at DESC
            ");
            $stmt->execute([$guild['id'], $_SESSION['user_id']]);
            $personalNotifications = $stmt->fetchAll();
            
            // Processa notificações pessoais
            foreach ($personalNotifications as &$notif) {
                if (!isset($notif['type'])) {
                    $notif['type'] = 'info';
                }
                $notif['metadata'] = null;
            }

            // Combina e ordena
            $allNotifications = array_merge($guildMessages, $personalNotifications);
            usort($allNotifications, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });

            // Conta total de não lidas
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM guild_messages WHERE guild_id = ? AND is_read = 0");
            $stmt->execute([$guild['id']]);
            $guildUnread = $stmt->fetch()['count'] ?? 0;
            
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE guild_id = ? AND user_id = ? AND is_read = 0");
            $stmt->execute([$guild['id'], $_SESSION['user_id']]);
            $personalUnread = $stmt->fetch()['count'] ?? 0;
            
            $totalUnread = (int)$guildUnread + (int)$personalUnread;
            
            error_log("API getNotifications: Retornando " . count($allNotifications) . " notificações, " . $totalUnread . " não lidas");

            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'notifications' => $allNotifications,
                'unread_count' => $totalUnread
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Exception $e) {
            error_log("Erro ao buscar notificações: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao buscar notificações']);
        }
    }

    /**
     * Endpoint para aceitar solicitação de nickname diretamente da tela de notificações
     */
    public function approveNicknameFromNotification(string $guildSlug): void
    {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            http_response_code(401);
            echo json_encode(['error' => 'Não autorizado']);
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Acesso negado']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
            exit;
        }

        try {
            $db = Database::getConnection();
            $messageId = (int) ($_POST['message_id'] ?? 0);

            if ($messageId <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'ID de mensagem inválido']);
                exit;
            }

            // Busca a mensagem
            $stmt = $db->prepare("SELECT * FROM guild_messages WHERE id = ? AND type = 'nickname_request'");
            $stmt->execute([$messageId]);
            $message = $stmt->fetch();

            if (!$message) {
                http_response_code(404);
                echo json_encode(['error' => 'Mensagem não encontrada']);
                exit;
            }

            // MySQL JSON pode vir como array ou string, normaliza
            $metadata = $message['metadata'];
            if (is_string($metadata)) {
                $metadata = json_decode($metadata, true);
            }
            if (!is_array($metadata)) {
                $metadata = [];
            }
            $requestId = $metadata['request_id'] ?? 0;

            if ($requestId <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'ID de solicitação inválido']);
                exit;
            }

            // Busca a solicitação
            $stmt = $db->prepare("SELECT * FROM nickname_change_requests WHERE id = ? AND status = 'pending'");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                http_response_code(404);
                echo json_encode(['error' => 'Solicitação não encontrada ou já processada']);
                exit;
            }

            // Atualiza o nickname do usuário
            $stmt = $db->prepare("UPDATE users SET game_nick = ? WHERE id = ?");
            $stmt->execute([$request['requested_nick'], $request['user_id']]);

            // Marca a solicitação como aprovada
            $stmt = $db->prepare("UPDATE nickname_change_requests SET status = 'approved', reviewed_by = ?, reviewed_at = NOW() WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $requestId]);

            // Marca a mensagem como lida
            $stmt = $db->prepare("UPDATE guild_messages SET is_read = 1 WHERE id = ?");
            $stmt->execute([$messageId]);

            // Cria notificação para o usuário
            $stmt = $db->prepare("INSERT INTO notifications (guild_id, user_id, type, title, message, action_url, is_read) VALUES (?, ?, 'success', ?, ?, ?, 0)");
            $title = "Alteração de Nickname Aprovada";
            $message = "Sua solicitação de alteração de nickname foi aprovada. Seu nickname agora é: \"{$request['requested_nick']}\"";
            $actionUrl = "/" . $guildSlug . "/profile/edit";
            $stmt->execute([$request['guild_id'], $request['user_id'], $title, $message, $actionUrl]);

            echo json_encode([
                'success' => true,
                'message' => 'Solicitação aprovada com sucesso'
            ]);
        } catch (\Exception $e) {
            error_log("Erro ao aprovar solicitação: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao processar solicitação']);
        }
    }

    /**
     * Endpoint para rejeitar solicitação de nickname diretamente da tela de notificações
     */
    public function rejectNicknameFromNotification(string $guildSlug): void
    {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            http_response_code(401);
            echo json_encode(['error' => 'Não autorizado']);
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Acesso negado']);
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
            exit;
        }

        try {
            $db = Database::getConnection();
            $messageId = (int) ($_POST['message_id'] ?? 0);
            $rejectionReason = trim($_POST['rejection_reason'] ?? '');

            if ($messageId <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'ID de mensagem inválido']);
                exit;
            }

            // Busca a mensagem
            $stmt = $db->prepare("SELECT * FROM guild_messages WHERE id = ? AND type = 'nickname_request'");
            $stmt->execute([$messageId]);
            $message = $stmt->fetch();

            if (!$message) {
                http_response_code(404);
                echo json_encode(['error' => 'Mensagem não encontrada']);
                exit;
            }

            // MySQL JSON pode vir como array ou string, normaliza
            $metadata = $message['metadata'];
            if (is_string($metadata)) {
                $metadata = json_decode($metadata, true);
            }
            if (!is_array($metadata)) {
                $metadata = [];
            }
            $requestId = $metadata['request_id'] ?? 0;

            if ($requestId <= 0) {
                http_response_code(400);
                echo json_encode(['error' => 'ID de solicitação inválido']);
                exit;
            }

            // Busca a solicitação
            $stmt = $db->prepare("SELECT * FROM nickname_change_requests WHERE id = ? AND status = 'pending'");
            $stmt->execute([$requestId]);
            $request = $stmt->fetch();

            if (!$request) {
                http_response_code(404);
                echo json_encode(['error' => 'Solicitação não encontrada ou já processada']);
                exit;
            }

            // Marca a solicitação como rejeitada
            $stmt = $db->prepare("UPDATE nickname_change_requests SET status = 'rejected', reviewed_by = ?, reviewed_at = NOW(), rejection_reason = ? WHERE id = ?");
            $stmt->execute([$_SESSION['user_id'], $rejectionReason ?: "Solicitação rejeitada pelo líder", $requestId]);

            // Marca a mensagem como lida
            $stmt = $db->prepare("UPDATE guild_messages SET is_read = 1 WHERE id = ?");
            $stmt->execute([$messageId]);

            // Cria notificação para o usuário
            $stmt = $db->prepare("INSERT INTO notifications (guild_id, user_id, type, title, message, action_url, is_read) VALUES (?, ?, 'error', ?, ?, ?, 0)");
            $title = "Alteração de Nickname Rejeitada";
            $reason = $rejectionReason ?: "Solicitação rejeitada pelo líder";
            $message = "Sua solicitação de alteração de nickname foi rejeitada. Motivo: {$reason}";
            $actionUrl = "/" . $guildSlug . "/profile/edit";
            $stmt->execute([$request['guild_id'], $request['user_id'], $title, $message, $actionUrl]);

            echo json_encode([
                'success' => true,
                'message' => 'Solicitação rejeitada com sucesso'
            ]);
        } catch (\Exception $e) {
            error_log("Erro ao rejeitar solicitação: " . $e->getMessage());
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao processar solicitação']);
        }
    }

    /**
     * Lista todos os membros da guilda
     */
    public function members(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/dashboard');
            exit;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Busca todos os membros com suas patentes
        $stmt = $db->prepare("
            SELECT u.*, r.name as rank_name, r.color as rank_color, r.level as rank_level
            FROM users u
            LEFT JOIN ranks r ON u.rank_id = r.id
            WHERE u.guild_id = ?
            ORDER BY 
                CASE u.status
                    WHEN 'active' THEN 1
                    WHEN 'suspended' THEN 2
                    WHEN 'banned' THEN 3
                END,
                r.level DESC,
                u.username ASC
        ");
        $stmt->execute([$guild['id']]);
        $members = $stmt->fetchAll();

        // Busca todas as patentes da guilda
        $stmt = $db->prepare("SELECT * FROM ranks WHERE guild_id = ? ORDER BY level ASC");
        $stmt->execute([$guild['id']]);
        $ranks = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        View::render('admin/members.twig', [
            'title' => 'Gerenciar Membros - ' . $guild['name'],
            'guild' => $guild,
            'user' => $user,
            'username' => $_SESSION['username'],
            'members' => $members,
            'ranks' => $ranks,
            'success' => $_GET['success'] ?? null,
            'error' => $_GET['error'] ?? null
        ]);
    }

    /**
     * Lista todos os avisos da guilda
     */
    public function announcements(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/dashboard');
            exit;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Busca todos os avisos
        $stmt = $db->prepare("
            SELECT a.*, u.username as creator_username
            FROM announcements a
            INNER JOIN users u ON a.created_by = u.id
            WHERE a.guild_id = ?
            ORDER BY a.is_pinned DESC, a.publish_at DESC
        ");
        $stmt->execute([$guild['id']]);
        $announcements = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        View::render('admin/announcements.twig', [
            'title' => 'Gerenciar Avisos - ' . $guild['name'],
            'guild' => $guild,
            'user' => $user,
            'username' => $_SESSION['username'],
            'announcements' => $announcements,
            'success' => $_GET['success'] ?? null,
            'error' => $_GET['error'] ?? null
        ]);
    }

    /**
     * Bane um membro da guilda
     */
    public function ban(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/admin/membros');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se é admin
        $stmt = $db->prepare("SELECT role FROM users WHERE id = ? AND guild_id = ?");
        $stmt->execute([$_SESSION['user_id'], $guild['id']]);
        $adminUser = $stmt->fetch();

        if (!$adminUser || $adminUser['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/admin/membros?error=Sem permissão');
            exit;
        }

        $userId = (int)($_POST['user_id'] ?? 0);
        $banReason = trim($_POST['ban_reason'] ?? '');

        if ($userId <= 0) {
            header('Location: /' . $guildSlug . '/admin/membros?error=Usuário inválido');
            exit;
        }

        if (empty($banReason)) {
            header('Location: /' . $guildSlug . '/admin/membros?error=Justificativa é obrigatória');
            exit;
        }

        // Verifica se o usuário existe e pertence à guilda
        $stmt = $db->prepare("SELECT id, username, role FROM users WHERE id = ? AND guild_id = ?");
        $stmt->execute([$userId, $guild['id']]);
        $targetUser = $stmt->fetch();

        if (!$targetUser) {
            header('Location: /' . $guildSlug . '/admin/membros?error=Usuário não encontrado');
            exit;
        }

        // Não permite banir outro admin
        if ($targetUser['role'] === 'admin') {
            header('Location: /' . $guildSlug . '/admin/membros?error=Não é possível banir outro administrador');
            exit;
        }

        // Bane o usuário
        $stmt = $db->prepare("UPDATE users SET status = 'banned', ban_reason = ? WHERE id = ? AND guild_id = ?");
        $result = $stmt->execute([$banReason, $userId, $guild['id']]);

        if ($result) {
            header('Location: /' . $guildSlug . '/admin/membros?success=Usuário ' . htmlspecialchars($targetUser['username']) . ' foi banido com sucesso');
        } else {
            header('Location: /' . $guildSlug . '/admin/membros?error=Erro ao banir usuário');
        }
        exit;
    }

    /**
     * Atualiza o brasão da guilda
     */
    public function updateEmblem(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/admin');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se é admin
        $stmt = $db->prepare("SELECT role FROM users WHERE id = ? AND guild_id = ?");
        $stmt->execute([$_SESSION['user_id'], $guild['id']]);
        $adminUser = $stmt->fetch();

        if (!$adminUser || $adminUser['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/admin?error=Sem permissão');
            exit;
        }

        $rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        $uploadDir = $rootPath . "/public/uploads/emblems/";
        $emblemPath = null;

        try {
            // Verifica se há imagem em base64 (do crop)
            if (isset($_POST["emblem"]) && !empty(trim($_POST["emblem"]))) {
                $base64Data = $_POST["emblem"];
                
                // Valida formato base64 (data:image/...;base64,...)
                if (preg_match('/^data:image\/(\w+);base64,(.+)$/', $base64Data, $matches)) {
                    $imageType = strtolower($matches[1]);
                    $imageData = base64_decode($matches[2]);
                    
                    if ($imageData === false) {
                        throw new \Exception("Erro ao decodificar imagem base64");
                    }
                    
                    // Valida tipos permitidos
                    $allowedTypes = ["jpeg", "jpg", "png", "gif", "webp"];
                    if (!in_array($imageType, $allowedTypes)) {
                        throw new \Exception("Tipo de imagem não permitido: " . $imageType);
                    }
                    
                    // Normaliza extensão
                    if ($imageType === "jpg") {
                        $imageType = "jpeg";
                    }
                    
                    // Valida tamanho (máximo 5MB)
                    $maxSize = 5 * 1024 * 1024;
                    if (strlen($imageData) > $maxSize) {
                        throw new \Exception("Imagem muito grande. Tamanho máximo: 5MB");
                    }
                    
                    // Cria diretório se não existir
                    if (!is_dir($uploadDir)) {
                        if (!mkdir($uploadDir, 0755, true)) {
                            throw new \Exception("Não foi possível criar o diretório de upload");
                        }
                        chmod($uploadDir, 0755);
                    }
                    
                    // Gera nome do arquivo
                    $extension = $imageType === "jpeg" ? "jpg" : $imageType;
                    $fileName = "emblem_" . $guild['id'] . "_" . time() . "." . $extension;
                    $filePath = $uploadDir . $fileName;
                    
                    // Salva arquivo
                    if (file_put_contents($filePath, $imageData) === false) {
                        throw new \Exception("Erro ao salvar arquivo de imagem");
                    }
                    
                    // Define permissões
                    chmod($filePath, 0644);
                    
                    $emblemPath = "/uploads/emblems/" . $fileName;
                    
                    // Remove brasão antigo se existir
                    if ($guild['emblem_path']) {
                        $oldPath = $rootPath . "/public" . $guild['emblem_path'];
                        if (file_exists($oldPath) && is_file($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                } else {
                    throw new \Exception("Formato de imagem base64 inválido");
                }
            } 
            // Se não houver base64, tenta upload de arquivo direto
            else if ((isset($_FILES["emblem"]) && !empty($_FILES["emblem"]["name"]) && $_FILES["emblem"]["error"] === UPLOAD_ERR_OK) ||
                     (isset($_FILES["emblem_file"]) && !empty($_FILES["emblem_file"]["name"]) && $_FILES["emblem_file"]["error"] === UPLOAD_ERR_OK)) {
                // Cria diretório se não existir
                if (!is_dir($uploadDir)) {
                    if (!mkdir($uploadDir, 0755, true)) {
                        throw new \Exception("Não foi possível criar o diretório de upload");
                    }
                    chmod($uploadDir, 0755);
                }

                // Tenta primeiro emblem_file, depois emblem
                $file = isset($_FILES["emblem_file"]) && !empty($_FILES["emblem_file"]["name"]) ? $_FILES["emblem_file"] : $_FILES["emblem"];
                $allowedExtensions = ["jpg", "jpeg", "png", "gif", "webp"];
                $maxSize = 5 * 1024 * 1024;

                // Obtém extensão
                $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

                // Valida extensão
                if (!in_array($extension, $allowedExtensions)) {
                    throw new \Exception("Tipo de arquivo não permitido. Use JPG, PNG, GIF ou WEBP.");
                }

                // Valida tamanho
                if ($file["size"] > $maxSize) {
                    throw new \Exception("Arquivo muito grande. Tamanho máximo: 5MB");
                }

                // Verifica se o arquivo temporário existe
                if (!file_exists($file["tmp_name"])) {
                    throw new \Exception("Arquivo temporário não encontrado");
                }

                // Verifica se é realmente um arquivo enviado
                if (!is_uploaded_file($file["tmp_name"])) {
                    throw new \Exception("Arquivo inválido ou não foi enviado via POST");
                }

                $fileName = "emblem_" . $guild['id'] . "_" . time() . "." . $extension;
                $filePath = $uploadDir . $fileName;

                // Move o arquivo
                if (!move_uploaded_file($file["tmp_name"], $filePath)) {
                    throw new \Exception("Erro ao mover arquivo");
                }

                // Define permissões do arquivo
                chmod($filePath, 0644);

                $emblemPath = "/uploads/emblems/" . $fileName;

                // Remove brasão antigo se existir
                if ($guild['emblem_path']) {
                    $oldPath = $rootPath . "/public" . $guild['emblem_path'];
                    if (file_exists($oldPath) && is_file($oldPath)) {
                        unlink($oldPath);
                    }
                }
            }

            if ($emblemPath) {
                $stmt = $db->prepare("UPDATE guilds SET emblem_path = ? WHERE id = ?");
                $result = $stmt->execute([$emblemPath, $guild['id']]);

                if ($result) {
                    header('Location: /' . $guildSlug . '/admin?success=Brasão atualizado com sucesso');
                } else {
                    header('Location: /' . $guildSlug . '/admin?error=Erro ao atualizar brasão');
                }
            } else {
                header('Location: /' . $guildSlug . '/admin?error=Nenhuma imagem foi enviada');
            }
            exit;
        } catch (\Exception $e) {
            error_log("Erro no upload de brasão: " . $e->getMessage());
            header('Location: /' . $guildSlug . '/admin?error=' . urlencode($e->getMessage()));
            exit;
        }
    }

    /**
     * Cria um novo card de planejamento
     */
    public function createPlanningCard(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/admin');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se é admin
        $stmt = $db->prepare("SELECT role FROM users WHERE id = ? AND guild_id = ?");
        $stmt->execute([$_SESSION['user_id'], $guild['id']]);
        $adminUser = $stmt->fetch();

        if (!$adminUser || $adminUser['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/admin?error=Sem permissão');
            exit;
        }

        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $eventType = trim($_POST['event_type'] ?? 'outro');
        $eventDate = trim($_POST['event_date'] ?? '');
        $eventTime = trim($_POST['event_time'] ?? '');
        $color = trim($_POST['color'] ?? '#3B82F6');

        if (empty($title) || empty($eventDate)) {
            header('Location: /' . $guildSlug . '/admin?error=Título e data são obrigatórios');
            exit;
        }

        $validTypes = ['camp_4v4', 'camp_battle_royale', 'treino', 'torneio', 'guerra', 'reuniao', 'outro'];
        if (!in_array($eventType, $validTypes)) {
            $eventType = 'outro';
        }

        // Valida cor hexadecimal
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#3B82F6';
        }

        $eventTime = !empty($eventTime) ? $eventTime : null;

        // Busca a maior posição atual
        $stmt = $db->prepare("SELECT MAX(position_order) as max_order FROM planning_cards WHERE guild_id = ?");
        $stmt->execute([$guild['id']]);
        $result = $stmt->fetch();
        $positionOrder = ($result['max_order'] ?? 0) + 1;

        $stmt = $db->prepare("INSERT INTO planning_cards (guild_id, title, description, event_type, event_date, event_time, color, position_order, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $result = $stmt->execute([$guild['id'], $title, $description, $eventType, $eventDate, $eventTime, $color, $positionOrder, $_SESSION['user_id']]);

        if ($result) {
            header('Location: /' . $guildSlug . '/admin?success=Card de planejamento criado com sucesso');
        } else {
            header('Location: /' . $guildSlug . '/admin?error=Erro ao criar card de planejamento');
        }
        exit;
    }

    /**
     * Atualiza um card de planejamento
     */
    public function updatePlanningCard(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/admin');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se é admin
        $stmt = $db->prepare("SELECT role FROM users WHERE id = ? AND guild_id = ?");
        $stmt->execute([$_SESSION['user_id'], $guild['id']]);
        $adminUser = $stmt->fetch();

        if (!$adminUser || $adminUser['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/admin?error=Sem permissão');
            exit;
        }

        $cardId = (int)($_POST['card_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $eventType = trim($_POST['event_type'] ?? 'outro');
        $eventDate = trim($_POST['event_date'] ?? '');
        $eventTime = trim($_POST['event_time'] ?? '');
        $color = trim($_POST['color'] ?? '#3B82F6');

        if ($cardId <= 0 || empty($title) || empty($eventDate)) {
            header('Location: /' . $guildSlug . '/admin?error=Dados inválidos');
            exit;
        }

        // Verifica se o card pertence à guilda
        $stmt = $db->prepare("SELECT id FROM planning_cards WHERE id = ? AND guild_id = ?");
        $stmt->execute([$cardId, $guild['id']]);
        if (!$stmt->fetch()) {
            header('Location: /' . $guildSlug . '/admin?error=Card não encontrado');
            exit;
        }

        $validTypes = ['camp_4v4', 'camp_battle_royale', 'treino', 'torneio', 'guerra', 'reuniao', 'outro'];
        if (!in_array($eventType, $validTypes)) {
            $eventType = 'outro';
        }

        // Valida cor hexadecimal
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = '#3B82F6';
        }

        $eventTime = !empty($eventTime) ? $eventTime : null;

        $stmt = $db->prepare("UPDATE planning_cards SET title = ?, description = ?, event_type = ?, event_date = ?, event_time = ?, color = ? WHERE id = ? AND guild_id = ?");
        $result = $stmt->execute([$title, $description, $eventType, $eventDate, $eventTime, $color, $cardId, $guild['id']]);

        if ($result) {
            header('Location: /' . $guildSlug . '/admin?success=Card atualizado com sucesso');
        } else {
            header('Location: /' . $guildSlug . '/admin?error=Erro ao atualizar card');
        }
        exit;
    }

    /**
     * Publica um card de planejamento (cria evento na tabela events)
     */
    public function publishPlanningCard(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/admin');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se é admin
        $stmt = $db->prepare("SELECT role FROM users WHERE id = ? AND guild_id = ?");
        $stmt->execute([$_SESSION['user_id'], $guild['id']]);
        $adminUser = $stmt->fetch();

        if (!$adminUser || $adminUser['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/admin?error=Sem permissão');
            exit;
        }

        $cardId = (int)($_POST['card_id'] ?? 0);

        if ($cardId <= 0) {
            header('Location: /' . $guildSlug . '/admin?error=Card inválido');
            exit;
        }

        // Busca o card
        $stmt = $db->prepare("SELECT * FROM planning_cards WHERE id = ? AND guild_id = ? AND is_published = FALSE");
        $stmt->execute([$cardId, $guild['id']]);
        $card = $stmt->fetch();

        if (!$card) {
            header('Location: /' . $guildSlug . '/admin?error=Card não encontrado ou já publicado');
            exit;
        }

        // Mapeia tipos de evento (planning_cards tem mais tipos que events)
        $eventTypeMap = [
            'camp_4v4' => 'camp_4v4',
            'camp_battle_royale' => 'camp_battle_royale',
            'treino' => 'treino',
            'torneio' => 'torneio',
            'guerra' => 'guerra',
            'reuniao' => 'treino', // Reunião vira treino
            'outro' => 'treino' // Outro vira treino
        ];

        $eventType = $eventTypeMap[$card['event_type']] ?? 'treino';

        // Combina data e hora para criar DATETIME
        $eventDateTime = $card['event_date'];
        if ($card['event_time']) {
            $eventDateTime .= ' ' . $card['event_time'];
        } else {
            $eventDateTime .= ' 20:00:00'; // Hora padrão se não especificada
        }

        // Cria o evento na tabela events
        $stmt = $db->prepare("INSERT INTO events (guild_id, type, title, description, event_date, status, created_by) VALUES (?, ?, ?, ?, ?, 'scheduled', ?)");
        $result = $stmt->execute([
            $guild['id'],
            $eventType,
            $card['title'],
            $card['description'],
            $eventDateTime,
            $_SESSION['user_id']
        ]);

        if ($result) {
            // Marca o card como publicado
            $stmt = $db->prepare("UPDATE planning_cards SET is_published = TRUE WHERE id = ? AND guild_id = ?");
            $stmt->execute([$cardId, $guild['id']]);
            
            header('Location: /' . $guildSlug . '/admin?success=Card publicado com sucesso! O evento foi criado.');
        } else {
            header('Location: /' . $guildSlug . '/admin?error=Erro ao publicar card');
        }
        exit;
    }

    /**
     * Deleta um card de planejamento
     */
    public function deletePlanningCard(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/admin');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se é admin
        $stmt = $db->prepare("SELECT role FROM users WHERE id = ? AND guild_id = ?");
        $stmt->execute([$_SESSION['user_id'], $guild['id']]);
        $adminUser = $stmt->fetch();

        if (!$adminUser || $adminUser['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/admin?error=Sem permissão');
            exit;
        }

        $cardId = (int)($_POST['card_id'] ?? 0);

        if ($cardId <= 0) {
            header('Location: /' . $guildSlug . '/admin?error=Card inválido');
            exit;
        }

        $stmt = $db->prepare("DELETE FROM planning_cards WHERE id = ? AND guild_id = ?");
        $result = $stmt->execute([$cardId, $guild['id']]);

        if ($result) {
            header('Location: /' . $guildSlug . '/admin?success=Card deletado com sucesso');
        } else {
            header('Location: /' . $guildSlug . '/admin?error=Erro ao deletar card');
        }
        exit;
    }

    /**
     * Lista todos os eventos da guilda
     */
    public function events(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SESSION['role'] !== 'admin') {
            header('Location: /' . $guildSlug . '/dashboard');
            exit;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Busca todos os eventos
        $stmt = $db->prepare("
            SELECT e.*, u.username as creator_username,
                   (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id AND status IN ('registered', 'confirmed')) as total_registrations
            FROM events e
            INNER JOIN users u ON e.created_by = u.id
            WHERE e.guild_id = ?
            ORDER BY e.event_date ASC
        ");
        $stmt->execute([$guild['id']]);
        $events = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        View::render('admin/events.twig', [
            'title' => 'Gerenciar Eventos - ' . $guild['name'],
            'guild' => $guild,
            'user' => $user,
            'username' => $_SESSION['username'],
            'events' => $events,
            'success' => $_GET['success'] ?? null,
            'error' => $_GET['error'] ?? null
        ]);
    }
}
