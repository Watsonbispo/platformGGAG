<?php

/**
 * Bootstrap da Aplicação
 */

use App\Core\Router;
use App\Core\Config;
use App\Core\Database;

// Carrega configurações
Config::load();

// Inicializa conexão com banco de dados
Database::connect();

// Inicializa o roteador
$router = new Router();

// Carrega as rotas
require_once ROOT_PATH . '/config/routes.php';

// Despacha a requisição
$router->dispatch();

