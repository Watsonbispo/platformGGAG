<?php

namespace App\Services;

use Ratchet\MessageComponentInterface;
use Ratchet\ConnectionInterface;
use App\Core\Database;
use App\Core\Config;

class WebSocketServer implements MessageComponentInterface
{
    protected $clients;
    protected $users; // user_id => connection
    protected $guilds; // guild_id => [user_id => connection]
    protected $loop;
    protected $timer;

    public function __construct()
    {
        $this->clients = new \SplObjectStorage;
        $this->users = [];
        $this->guilds = [];
    }

    public function setLoop($loop)
    {
        $this->loop = $loop;
        // Processa fila de mensagens a cada 1 segundo
        if ($this->loop) {
            $this->timer = $this->loop->addPeriodicTimer(1, [$this, 'processMessageQueue']);
        }
    }

    public function onOpen(ConnectionInterface $conn)
    {
        $this->clients->attach($conn);
        $conn->user_id = null;
        $conn->guild_id = null;
        error_log("Nova conexão WebSocket: {$conn->resourceId}");
    }

    public function onMessage(ConnectionInterface $from, $msg)
    {
        try {
            $data = json_decode($msg, true);
            
            if (!$data || !isset($data['type'])) {
                return;
            }

            switch ($data['type']) {
                case 'auth':
                    $this->handleAuth($from, $data);
                    break;
                
                case 'ping':
                    $from->send(json_encode(['type' => 'pong']));
                    break;
                
                case 'status_update':
                    if (isset($from->user_id) && isset($from->guild_id) && isset($data['status'])) {
                        $this->broadcastToGuild($from->guild_id, [
                            'type' => 'user_status',
                            'user_id' => $from->user_id,
                            'status' => $data['status']
                        ], $from);
                    }
                    break;
                
                default:
                    error_log("Tipo de mensagem desconhecido: " . $data['type']);
            }
        } catch (\Exception $e) {
            error_log("Erro ao processar mensagem WebSocket: " . $e->getMessage());
        }
    }

    public function onClose(ConnectionInterface $conn)
    {
        $this->clients->detach($conn);
        
        if (isset($conn->user_id) && isset($conn->guild_id)) {
            unset($this->users[$conn->user_id]);
            if (isset($this->guilds[$conn->guild_id][$conn->user_id])) {
                unset($this->guilds[$conn->guild_id][$conn->user_id]);
            }
            
            // Notifica outros membros da guilda que o usuário ficou offline
            $this->broadcastToGuild($conn->guild_id, [
                'type' => 'user_status',
                'user_id' => $conn->user_id,
                'status' => 'offline'
            ], $conn);
        }
        
        error_log("Conexão fechada: {$conn->resourceId}");
    }

    public function onError(ConnectionInterface $conn, \Exception $e)
    {
        error_log("Erro WebSocket: {$e->getMessage()}");
        $conn->close();
    }

    protected function handleAuth(ConnectionInterface $conn, array $data)
    {
        if (!isset($data['user_id']) || !isset($data['guild_id']) || !isset($data['token'])) {
            $conn->send(json_encode([
                'type' => 'auth_error',
                'message' => 'Dados de autenticação inválidos'
            ]));
            return;
        }

        // Valida token (simplificado - em produção usar JWT ou similar)
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, guild_id FROM users WHERE id = ? AND status = 'active'");
        $stmt->execute([$data['user_id']]);
        $user = $stmt->fetch();

        if (!$user || $user['guild_id'] != $data['guild_id']) {
            $conn->send(json_encode([
                'type' => 'auth_error',
                'message' => 'Usuário inválido'
            ]));
            return;
        }

        $conn->user_id = $data['user_id'];
        $conn->guild_id = $data['guild_id'];

        // Registra conexão
        $this->users[$data['user_id']] = $conn;
        if (!isset($this->guilds[$data['guild_id']])) {
            $this->guilds[$data['guild_id']] = [];
        }
        $this->guilds[$data['guild_id']][$data['user_id']] = $conn;

        // Confirma autenticação
        $conn->send(json_encode([
            'type' => 'auth_success',
            'user_id' => $data['user_id'],
            'guild_id' => $data['guild_id']
        ]));

        // Notifica outros membros que o usuário ficou online
        $this->broadcastToGuild($data['guild_id'], [
            'type' => 'user_status',
            'user_id' => $data['user_id'],
            'status' => 'online'
        ], $conn);

        error_log("Usuário autenticado: user_id={$data['user_id']}, guild_id={$data['guild_id']}");
    }

    /**
     * Envia mensagem para todos os membros de uma guilda (exceto o remetente)
     */
    public function broadcastToGuild(int $guildId, array $message, ?ConnectionInterface $exclude = null)
    {
        if (!isset($this->guilds[$guildId])) {
            return;
        }

        $msg = json_encode($message);
        foreach ($this->guilds[$guildId] as $userId => $conn) {
            if ($conn !== $exclude && $conn->user_id) {
                try {
                    $conn->send($msg);
                } catch (\Exception $e) {
                    error_log("Erro ao enviar mensagem para user_id={$userId}: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Envia mensagem para um usuário específico
     */
    public function sendToUser(int $userId, array $message)
    {
        if (isset($this->users[$userId])) {
            try {
                $this->users[$userId]->send(json_encode($message));
            } catch (\Exception $e) {
                error_log("Erro ao enviar mensagem para user_id={$userId}: " . $e->getMessage());
            }
        }
    }

    /**
     * Envia notificação para todos os membros de uma guilda
     */
    public function notifyGuild(int $guildId, array $notification, ?int $excludeUserId = null)
    {
        if (!isset($this->guilds[$guildId])) {
            return;
        }

        $msg = json_encode([
            'type' => 'notification',
            'data' => $notification
        ]);

        foreach ($this->guilds[$guildId] as $userId => $conn) {
            if ($userId !== $excludeUserId && $conn->user_id) {
                try {
                    $conn->send($msg);
                } catch (\Exception $e) {
                    error_log("Erro ao enviar notificação para user_id={$userId}: " . $e->getMessage());
                }
            }
        }
    }

    /**
     * Processa a fila de mensagens do arquivo
     */
    public function processMessageQueue()
    {
        $queueFile = defined('ROOT_PATH') ? ROOT_PATH . '/storage/websocket_queue.json' : __DIR__ . '/../../storage/websocket_queue.json';
        
        if (!file_exists($queueFile)) {
            return;
        }

        $content = file_get_contents($queueFile);
        $queue = json_decode($content, true);

        if (!is_array($queue) || empty($queue)) {
            return;
        }

        $processed = [];
        foreach ($queue as $item) {
            if (!isset($item['message']) || !isset($item['timestamp'])) {
                continue;
            }

            // Processa apenas mensagens dos últimos 60 segundos
            if (time() - $item['timestamp'] > 60) {
                continue;
            }

            $message = $item['message'];
            
            switch ($message['type']) {
                case 'notify_guild':
                    if (isset($message['guild_id']) && isset($message['notification'])) {
                        $this->notifyGuild($message['guild_id'], $message['notification']);
                    }
                    break;

                case 'notify_user':
                    if (isset($message['user_id']) && isset($message['message'])) {
                        $this->sendToUser($message['user_id'], $message['message']);
                    }
                    break;

                case 'user_status':
                    if (isset($message['guild_id']) && isset($message['user_id']) && isset($message['status'])) {
                        $this->broadcastToGuild($message['guild_id'], [
                            'type' => 'user_status',
                            'user_id' => $message['user_id'],
                            'status' => $message['status']
                        ]);
                    }
                    break;
            }

            $processed[] = $item['timestamp'];
        }

        // Remove mensagens processadas
        $queue = array_filter($queue, function($item) use ($processed) {
            return !in_array($item['timestamp'], $processed);
        });

        // Salva fila atualizada
        file_put_contents($queueFile, json_encode(array_values($queue), JSON_PRETTY_PRINT));
    }
}

