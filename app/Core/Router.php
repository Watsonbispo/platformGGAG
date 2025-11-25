<?php

namespace App\Core;

use FastRoute\RouteCollector;
use FastRoute\Dispatcher;
use function FastRoute\simpleDispatcher;
use App\Core\Config;

/**
 * Classe de Roteamento
 */
class Router
{
    private Dispatcher $dispatcher;
    private array $routes = [];

    public function __construct()
    {
        // Dispatcher será criado após adicionar rotas
        $this->dispatcher = simpleDispatcher(function (RouteCollector $r) {
            // Vazio inicialmente
        });
    }

    /**
     * Adiciona uma rota
     */
    public function addRoute(string $method, string $path, callable|string $handler): void
    {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
        ];
    }

    /**
     * Prepara o dispatcher com todas as rotas
     */
    public function prepareDispatcher(): void
    {
        $this->dispatcher = simpleDispatcher(function (RouteCollector $r) {
            foreach ($this->routes as $route) {
                $r->addRoute($route['method'], $route['path'], $route['handler']);
            }
        });
        
        // Debug: log do total de rotas registradas
        if (Config::get('app.debug')) {
            error_log("📋 Total de rotas registradas: " . count($this->routes));
        }
    }

    /**
     * Despacha a requisição
     */
    public function dispatch(): void
    {
        // Prepara o dispatcher antes de despachar
        $this->prepareDispatcher();

        $httpMethod = $_SERVER['REQUEST_METHOD'];
        $uri = $_SERVER['REQUEST_URI'];
        $originalUri = $uri;

        // Remove query string
        if (($pos = strpos($uri, '?')) !== false) {
            $uri = substr($uri, 0, $pos);
        }

        // Remove barra final (exceto se for apenas /)
        $uri = rtrim($uri, '/') ?: '/';
        
        // Debug: log da URI sendo processada
        error_log("🔍 Processando rota: {$httpMethod} | Original: {$originalUri} | Processada: {$uri}");

        $routeInfo = $this->dispatcher->dispatch($httpMethod, $uri);

        switch ($routeInfo[0]) {
            case Dispatcher::NOT_FOUND:
                http_response_code(404);
                error_log("❌ Rota não encontrada: {$httpMethod} {$uri}");
                // Mostra informações de debug em desenvolvimento
                if (Config::get('app.debug')) {
                    echo "404 - Página não encontrada<br>";
                    echo "Método: {$httpMethod}<br>";
                    echo "URI: {$uri}<br>";
                    echo "<small>Verifique os logs para mais detalhes</small>";
                } else {
                    echo "404 - Página não encontrada";
                }
                break;

            case Dispatcher::METHOD_NOT_ALLOWED:
                http_response_code(405);
                error_log("❌ Método não permitido: {$httpMethod} {$uri}");
                echo "405 - Método não permitido";
                break;

            case Dispatcher::FOUND:
                $handler = $routeInfo[1];
                $vars = $routeInfo[2];
                error_log("✅ Rota encontrada: {$httpMethod} {$uri} -> " . (is_string($handler) ? $handler : 'callable') . " | Vars: " . json_encode($vars));

                // Converte chaves com hífen para camelCase
                $convertedVars = [];
                foreach ($vars as $key => $value) {
                    $camelKey = str_replace(' ', '', ucwords(str_replace('-', ' ', $key)));
                    $camelKey = lcfirst($camelKey);
                    $convertedVars[$camelKey] = $value;
                }
                error_log("📝 Variáveis convertidas: " . json_encode($convertedVars));

                if (is_string($handler)) {
                    // Formato: Controller@method
                    [$controller, $method] = explode('@', $handler);
                    $controllerClass = "App\\Controllers\\{$controller}";
                    
                    if (class_exists($controllerClass)) {
                        $controllerInstance = new $controllerClass();
                        if (method_exists($controllerInstance, $method)) {
                            // Usa ReflectionMethod para passar parâmetros corretamente
                            $reflection = new \ReflectionMethod($controllerInstance, $method);
                            $params = [];
                            foreach ($reflection->getParameters() as $param) {
                                $paramName = $param->getName();
                                if (isset($convertedVars[$paramName])) {
                                    $params[] = $convertedVars[$paramName];
                                } elseif ($param->isDefaultValueAvailable()) {
                                    $params[] = $param->getDefaultValue();
                                } else {
                                    error_log("⚠️ Parâmetro '{$paramName}' não encontrado nas variáveis convertidas. Disponíveis: " . implode(', ', array_keys($convertedVars)));
                                    $params[] = null;
                                }
                            }
                            error_log("🚀 Chamando: {$controllerClass}::{$method}(" . implode(', ', array_map(function($p) { return is_string($p) ? "'{$p}'" : (is_null($p) ? 'null' : $p); }, $params)) . ")");
                            call_user_func_array([$controllerInstance, $method], $params);
                            return;
                        } else {
                            error_log("❌ Método não existe: {$controllerClass}::{$method}");
                        }
                    } else {
                        error_log("❌ Classe não existe: {$controllerClass}");
                    }
                } elseif (is_callable($handler)) {
                    call_user_func_array($handler, array_values($convertedVars));
                    return;
                }

                http_response_code(500);
                echo "500 - Erro interno do servidor";
                break;
        }
    }
}

