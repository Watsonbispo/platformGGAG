<?php

/**
 * Entry Point da Aplicação
 * Cold Blood System - Sistema de Gerenciamento de Guildas
 */

// Define o diretório raiz
define('ROOT_PATH', dirname(__DIR__));

// Carrega o autoloader do Composer
require_once ROOT_PATH . '/vendor/autoload.php';

// Configura timezone
date_default_timezone_set('America/Sao_Paulo');

// Carrega variáveis de ambiente
$dotenv = Dotenv\Dotenv::createImmutable(ROOT_PATH);
if (file_exists(ROOT_PATH . '/.env')) {
    $dotenv->load();
}

// Habilita exibição de erros em desenvolvimento
if (($_ENV['APP_ENV'] ?? 'development') === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
    ini_set('error_log', ROOT_PATH . '/storage/logs/error.log');
}

// Inicia a sessão com configurações seguras
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_secure', ($_ENV['APP_ENV'] ?? 'development') === 'production' ? '1' : '0');
    ini_set('session.cookie_samesite', 'Strict');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', $_ENV['SESSION_LIFETIME'] ?? 7200);
    ini_set('session.save_path', ROOT_PATH . '/storage/sessions');
    
    session_start();
}

// Carrega a aplicação
require_once ROOT_PATH . '/bootstrap/app.php';

