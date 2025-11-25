<?php

namespace App\Core;

/**
 * Classe de Configuração
 */
class Config
{
    private static array $config = [];

    /**
     * Carrega configurações do ambiente
     */
    public static function load(): void
    {
        self::$config = [
            'db' => [
                'host' => $_ENV['DB_HOST'] ?? 'localhost',
                'name' => $_ENV['DB_NAME'] ?? 'cold_blood_system',
                'user' => $_ENV['DB_USER'] ?? 'root',
                'pass' => $_ENV['DB_PASS'] ?? '',
            ],
            'app' => [
                'env' => $_ENV['APP_ENV'] ?? 'development',
                'url' => $_ENV['APP_URL'] ?? 'http://localhost:8000',
                'debug' => ($_ENV['APP_DEBUG'] ?? 'true') === 'true',
            ],
            'session' => [
                'lifetime' => (int)($_ENV['SESSION_LIFETIME'] ?? 7200),
            ],
            'upload' => [
                'max_size' => (int)($_ENV['UPLOAD_MAX_SIZE'] ?? 5242880),
                'path' => $_ENV['UPLOAD_PATH'] ?? 'public/uploads',
            ],
            'websocket' => [
                'host' => $_ENV['WEBSOCKET_HOST'] ?? '0.0.0.0',
                'port' => (int)($_ENV['WEBSOCKET_PORT'] ?? 8080),
                'url' => $_ENV['WEBSOCKET_URL'] ?? 'ws://localhost:8080',
            ],
        ];
    }

    /**
     * Retorna uma configuração
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $keys = explode('.', $key);
        $value = self::$config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    /**
     * Retorna todas as configurações
     */
    public static function all(): array
    {
        return self::$config;
    }
}

