<?php
namespace App\Controllers;
use App\Core\View;
use App\Core\Database;
use App\Core\Config;

class DashboardController
{
    public function index(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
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

        // Verifica se a tabela lines existe antes de fazer o JOIN
        try {
            $checkTable = $db->query("SHOW TABLES LIKE 'lines'");
            $hasLinesTable = $checkTable->fetch() !== false;
        } catch (\Exception $e) {
            $hasLinesTable = false;
        }
        
        if ($hasLinesTable) {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, l.name as line_name, l.logo_path as line_logo, l.color as line_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ?");
        } else {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, NULL as line_name, NULL as line_logo, NULL as line_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        }
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        // Verifica se está banido
        if ($user && $user['status'] === 'banned') {
            session_destroy();
            header('Location: /' . $guildSlug . '/login?banned=1&reason=' . urlencode($user['ban_reason'] ?? 'Motivo não especificado'));
            exit;
        }

        $stmt = $db->prepare("SELECT u.id, u.username, u.game_nick, u.points, u.status, u.avatar_path, u.status_message, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.guild_id = ? AND u.status = 'active' ORDER BY r.level DESC, u.points DESC");
        $stmt->execute([$guild['id']]);
        $members = $stmt->fetchAll();

        // Busca eventos (incluindo camps)
        $stmt = $db->prepare("SELECT * FROM events WHERE guild_id = ? AND status IN ('scheduled', 'open') ORDER BY event_date ASC LIMIT 10");
        $stmt->execute([$guild['id']]);
        $events = $stmt->fetchAll();

        // Busca todos os avisos (quadro de avisos completo)
        $stmt = $db->prepare("SELECT a.*, u.username as created_by_name FROM announcements a LEFT JOIN users u ON a.created_by = u.id WHERE a.guild_id = ? ORDER BY a.is_pinned DESC, a.publish_at DESC");
        $stmt->execute([$guild['id']]);
        $announcements = $stmt->fetchAll();

        // Busca camps internos (eventos do tipo camp)
        $stmt = $db->prepare("SELECT * FROM events WHERE guild_id = ? AND type IN ('camp_4v4', 'camp_battle_royale') AND status IN ('scheduled', 'open') ORDER BY event_date ASC");
        $stmt->execute([$guild['id']]);
        $camps = $stmt->fetchAll();

        $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE guild_id = ? AND (user_id = ? OR user_id IS NULL) AND is_read = 0");
        $stmt->execute([$guild['id'], $_SESSION['user_id']]);
        $unreadNotifications = $stmt->fetch()['count'];

        $profileUpdated = isset($_GET['profile_updated']) && $_GET['profile_updated'] == '1';

        View::render('dashboard/index.twig', [
            'title' => $guild['name'] . ' - Página da Guilda',
            'guild' => $guild,
            'user' => $user,
            'members' => $members,
            'events' => $events,
            'announcements' => $announcements,
            'camps' => $camps,
            'unreadNotifications' => $unreadNotifications,
            'profile_updated' => $profileUpdated,
        ]);
    }

    public function notifications(string $guildSlug): void
    {
        try {
            if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
                header('Location: /' . $guildSlug . '/login');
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

            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch();

            if (!$user) {
                error_log("Usuário não encontrado: user_id = " . $_SESSION['user_id']);
                header('Location: /' . $guildSlug . '/login');
                exit;
            }

            // Busca todas as notificações do usuário
            $stmt = $db->prepare("
                SELECT * FROM notifications 
                WHERE guild_id = ? AND (user_id = ? OR user_id IS NULL) 
                ORDER BY created_at DESC 
                LIMIT 50
            ");
            $stmt->execute([$guild['id'], $_SESSION['user_id']]);
            $notifications = $stmt->fetchAll();

            // Conta notificações não lidas
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE guild_id = ? AND (user_id = ? OR user_id IS NULL) AND is_read = 0");
            $stmt->execute([$guild['id'], $_SESSION['user_id']]);
            $countResult = $stmt->fetch();
            $unreadNotifications = $countResult ? (int)$countResult['count'] : 0;

            $error = isset($_GET['error']) ? $_GET['error'] : null;

            View::render('dashboard/notifications.twig', [
                'title' => 'Notificações - ' . $guild['name'],
                'guild' => $guild,
                'user' => $user,
                'notifications' => $notifications,
                'unreadNotifications' => $unreadNotifications,
                'error' => $error,
            ]);
        } catch (\Exception $e) {
            error_log("Erro em DashboardController@notifications: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            http_response_code(500);
            if (Config::get('app.debug')) {
                die("Erro: " . $e->getMessage() . "<br><pre>" . $e->getTraceAsString() . "</pre>");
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

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/dashboard/notifications');
            exit;
        }

        $db = Database::getConnection();
        $notificationId = (int) ($_POST['notification_id'] ?? 0);

        if ($notificationId > 0) {
            $stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND (user_id = ? OR user_id IS NULL)");
            $stmt->execute([$notificationId, $_SESSION['user_id']]);
        }

        $redirectUrl = $_POST['redirect_url'] ?? '/' . $guildSlug . '/dashboard/notifications';
        header('Location: ' . $redirectUrl);
        exit;
    }

    public function deleteNotification(string $guildSlug): void
    {
        try {
            error_log("deleteNotification chamado para guild: " . $guildSlug);
            error_log("SESSION user_id: " . ($_SESSION['user_id'] ?? 'N/A'));
            error_log("SESSION guild_slug: " . ($_SESSION['guild_slug'] ?? 'N/A'));
            error_log("REQUEST_METHOD: " . ($_SERVER['REQUEST_METHOD'] ?? 'N/A'));
            error_log("POST data: " . print_r($_POST, true));

            if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
                error_log("Sessão inválida - redirecionando");
                header('Location: /' . $guildSlug . '/login');
                exit;
            }

            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                error_log("Método não é POST - redirecionando");
                header('Location: /' . $guildSlug . '/dashboard/notifications');
                exit;
            }

            $db = Database::getConnection();
            $notificationId = (int) ($_POST['notification_id'] ?? 0);
            error_log("Notification ID: " . $notificationId);

            if ($notificationId > 0) {
                // Primeiro verifica se a notificação pertence ao usuário
                $stmt = $db->prepare("SELECT id FROM notifications WHERE id = ? AND (user_id = ? OR user_id IS NULL)");
                $stmt->execute([$notificationId, $_SESSION['user_id']]);
                $notification = $stmt->fetch();
                error_log("Notificação encontrada: " . ($notification ? 'SIM' : 'NÃO'));

                if ($notification) {
                    $stmt = $db->prepare("DELETE FROM notifications WHERE id = ?");
                    $stmt->execute([$notificationId]);
                    error_log("Notificação excluída com sucesso");
                } else {
                    error_log("Notificação não pertence ao usuário ou não existe");
                }
            } else {
                error_log("Notification ID inválido: " . $notificationId);
            }

            $redirectUrl = $_POST['redirect_url'] ?? '/' . $guildSlug . '/dashboard/notifications';
            error_log("Redirecionando para: " . $redirectUrl);
            header('Location: ' . $redirectUrl);
            exit;
        } catch (\Exception $e) {
            error_log("Erro ao excluir notificação: " . $e->getMessage());
            error_log("Stack trace: " . $e->getTraceAsString());
            header('Location: /' . $guildSlug . '/dashboard/notifications?error=delete_failed');
            exit;
        }
    }
}
