<?php

namespace App\Core;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\Extension\DebugExtension;
use App\Core\Database;

/**
 * Classe de Renderização de Views
 */
class View
{
    private static ?Environment $twig = null;

    /**
     * Inicializa o Twig
     */
    private static function init(): void
    {
        if (self::$twig !== null) {
            return;
        }

        $rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
        $loader = new FilesystemLoader($rootPath . '/resources/views');
        
        $options = [
            'cache' => Config::get('app.debug') ? false : $rootPath . '/storage/cache/twig',
            'debug' => Config::get('app.debug'),
        ];

        self::$twig = new Environment($loader, $options);

        if (Config::get('app.debug')) {
            self::$twig->addExtension(new DebugExtension());
        }

        // Adiciona variáveis globais
        self::$twig->addGlobal('app_url', Config::get('app.url'));
        self::$twig->addGlobal('session_id', session_id() ?: '');
        
        // Adiciona unreadNotifications global se estiver na sessão
        $unreadCount = 0;
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user_id']) && isset($_SESSION['guild_slug'])) {
            try {
                $db = Database::getConnection();
                $stmt = $db->prepare("SELECT id FROM guilds WHERE slug = ?");
                $stmt->execute([$_SESSION['guild_slug']]);
                $guild = $stmt->fetch();
                
                if ($guild) {
                    $unreadCount = 0;
                    // Para admin, busca guild_messages (notificações da guilda) + notificações pessoais
                    if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
                        // Conta guild_messages não lidas
                        $stmt = $db->prepare("SELECT COUNT(*) as count FROM guild_messages WHERE guild_id = ? AND is_read = 0");
                        $stmt->execute([$guild['id']]);
                        $result = $stmt->fetch();
                        $unreadCount += $result ? (int)$result['count'] : 0;
                        
                        // Conta notificações pessoais não lidas
                        $stmt = $db->prepare("SELECT COUNT(*) as count FROM notifications WHERE guild_id = ? AND user_id = ? AND is_read = 0");
                        $stmt->execute([$guild['id'], $_SESSION['user_id']]);
                        $result = $stmt->fetch();
                        $unreadCount += $result ? (int)$result['count'] : 0;
                    } else {
                        // Para membro, busca notificações pessoais + globais (user_id IS NULL)
                        $stmt = $db->prepare("
                            SELECT COUNT(*) as count 
                            FROM notifications 
                            WHERE guild_id = ? 
                            AND (user_id = ? OR user_id IS NULL) 
                            AND is_read = 0
                        ");
                        $stmt->execute([$guild['id'], $_SESSION['user_id']]);
                        $result = $stmt->fetch();
                        $unreadCount = $result ? (int)$result['count'] : 0;
                    }
                }
            } catch (\Exception $e) {
                // Silenciosamente ignora erros
                $unreadCount = 0;
            }
        }
        self::$twig->addGlobal('unreadNotifications', $unreadCount);
    }

    /**
     * Renderiza uma view
     */
    public static function render(string $template, array $data = []): void
    {
        try {
            self::init();
            echo self::$twig->render($template, $data);
        } catch (\Throwable $e) {
            error_log("Erro ao renderizar view '{$template}': " . $e->getMessage());
            error_log("Arquivo: " . $e->getFile() . ":" . $e->getLine());
            error_log("Stack trace: " . $e->getTraceAsString());
            http_response_code(500);
            if (Config::get('app.debug')) {
                die("Erro ao renderizar view: " . $e->getMessage() . "<br>Arquivo: " . $e->getFile() . ":" . $e->getLine() . "<br><pre>" . $e->getTraceAsString() . "</pre>");
            }
            die("Erro ao carregar página.");
        }
    }

    /**
     * Retorna o conteúdo renderizado (sem exibir)
     */
    public static function renderString(string $template, array $data = []): string
    {
        self::init();
        return self::$twig->render($template, $data);
    }
}

