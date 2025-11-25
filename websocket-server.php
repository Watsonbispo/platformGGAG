<?php

/**
 * Servidor WebSocket para notificações em tempo real
 * 
 * Uso: php websocket-server.php
 * 
 * Para produção, configure no supervisor para rodar automaticamente
 */

require __DIR__ . '/vendor/autoload.php';

use Ratchet\App;
use App\Services\WebSocketServer;
use App\Core\Config;
use App\Core\Database;

// Carrega configurações
Config::load();
Database::connect();

$host = Config::get('websocket.host', '0.0.0.0');
$port = Config::get('websocket.port', 8080);

$app = new App($host, $port, '0.0.0.0');
$server = new WebSocketServer();
$server->setLoop($app->loop);

$app->route('/ws', $server, ['*']);

error_log("🚀 Servidor WebSocket iniciado em ws://{$host}:{$port}/ws");

$app->run();

