<?php

namespace App\Services;

use App\Core\Config;

/**
 * Cliente WebSocket para enviar mensagens do servidor PHP para o servidor WebSocket
 * Usa sistema de fila baseado em arquivo para comunicação assíncrona
 */
class WebSocketClient
{
    private static $instance = null;

    private function __construct()
    {
        Config::load();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Envia notificação para uma guilda
     */
    public function notifyGuild(int $guildId, array $notification): void
    {
        // Em produção, isso seria feito via Redis pub/sub ou similar
        // Por enquanto, vamos usar um arquivo de mensagens ou banco de dados
        // O servidor WebSocket vai ler essas mensagens periodicamente
        $this->queueMessage([
            'type' => 'notify_guild',
            'guild_id' => $guildId,
            'notification' => $notification
        ]);
    }

    /**
     * Envia mensagem para um usuário específico
     */
    public function notifyUser(int $userId, array $message): void
    {
        $this->queueMessage([
            'type' => 'notify_user',
            'user_id' => $userId,
            'message' => $message
        ]);
    }

    /**
     * Atualiza status de usuário
     */
    public function updateUserStatus(int $guildId, int $userId, string $status): void
    {
        $this->queueMessage([
            'type' => 'user_status',
            'guild_id' => $guildId,
            'user_id' => $userId,
            'status' => $status
        ]);
    }

    /**
     * Enfileira mensagem para processamento pelo servidor WebSocket
     */
    private function queueMessage(array $message): void
    {
        $queueFile = defined('ROOT_PATH') ? ROOT_PATH . '/storage/websocket_queue.json' : __DIR__ . '/../../storage/websocket_queue.json';
        $queueDir = dirname($queueFile);
        
        if (!is_dir($queueDir)) {
            mkdir($queueDir, 0755, true);
        }

        $queue = [];
        if (file_exists($queueFile)) {
            $content = file_get_contents($queueFile);
            $queue = json_decode($content, true) ?: [];
        }

        $queue[] = [
            'timestamp' => time(),
            'message' => $message
        ];

        // Mantém apenas as últimas 1000 mensagens
        if (count($queue) > 1000) {
            $queue = array_slice($queue, -1000);
        }

        file_put_contents($queueFile, json_encode($queue, JSON_PRETTY_PRINT));
    }
}

