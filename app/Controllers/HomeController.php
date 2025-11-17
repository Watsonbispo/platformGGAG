<?php

namespace App\Controllers;

use App\Core\View;

/**
 * Controller da Página Inicial
 */
class HomeController
{
    /**
     * Exibe a landing page
     */
    public function index(): void
    {
        View::render('home/index.twig', [
            'title' => 'Cold Blood System - Sistema de Gerenciamento de Guildas',
        ]);
    }
    
    /**
     * Debug: Verifica notificações no banco
     */
    public function debug(): void
    {
        header('Content-Type: text/html; charset=utf-8');
        try {
            $db = \App\Core\Database::getConnection();
            
            echo "<h1>Debug - Notificações no Banco</h1>";
            
            // Verifica se a tabela existe
            $stmt = $db->query("SHOW TABLES LIKE 'guild_messages'");
            if (!$stmt->fetch()) {
                echo "<p style='color:red'>❌ Tabela guild_messages NÃO existe!</p>";
                return;
            }
            echo "<p style='color:green'>✅ Tabela guild_messages existe</p>";
            
            // TESTE: Tenta criar uma notificação de teste
            echo "<h2>Teste de Inserção:</h2>";
            try {
                $stmt = $db->prepare("INSERT INTO guild_messages (guild_id, user_id, type, title, message, is_read) VALUES (1, 1, 'test', 'Teste', 'Mensagem de teste', 0)");
                $result = $stmt->execute();
                if ($result) {
                    $testId = $db->lastInsertId();
                    echo "<p style='color:green'>✅ Teste inserido com sucesso! ID: {$testId}</p>";
                    
                    // Remove o teste
                    $db->prepare("DELETE FROM guild_messages WHERE id = ?")->execute([$testId]);
                    echo "<p>Teste removido.</p>";
                } else {
                    $errorInfo = $stmt->errorInfo();
                    echo "<p style='color:red'>❌ Erro ao inserir teste: " . print_r($errorInfo, true) . "</p>";
                }
            } catch (\Exception $e) {
                echo "<p style='color:red'>❌ Exception ao inserir teste: " . htmlspecialchars($e->getMessage()) . "</p>";
            }
            
            // Conta todas as notificações
            $stmt = $db->query("SELECT COUNT(*) as total FROM guild_messages");
            $total = $stmt->fetch()['total'];
            echo "<p>Total de notificações: <strong>{$total}</strong></p>";
            
            // Lista todas
            $stmt = $db->query("SELECT * FROM guild_messages ORDER BY created_at DESC LIMIT 10");
            $notifications = $stmt->fetchAll();
            
            echo "<h2>Últimas 10 notificações:</h2>";
            if (count($notifications) == 0) {
                echo "<p style='color:orange'>⚠️ Nenhuma notificação encontrada</p>";
            } else {
                echo "<table border='1' cellpadding='5'>";
                echo "<tr><th>ID</th><th>Guild ID</th><th>User ID</th><th>Type</th><th>Title</th><th>Is Read</th><th>Created</th></tr>";
                foreach ($notifications as $notif) {
                    echo "<tr>";
                    echo "<td>{$notif['id']}</td>";
                    echo "<td>{$notif['guild_id']}</td>";
                    echo "<td>{$notif['user_id']}</td>";
                    echo "<td>{$notif['type']}</td>";
                    echo "<td>" . htmlspecialchars(substr($notif['title'], 0, 50)) . "</td>";
                    echo "<td>" . ($notif['is_read'] ? 'Sim' : 'NÃO') . "</td>";
                    echo "<td>{$notif['created_at']}</td>";
                    echo "</tr>";
                }
                echo "</table>";
            }
            
        } catch (\Exception $e) {
            echo "<p style='color:red'>Erro: " . htmlspecialchars($e->getMessage()) . "</p>";
            echo "<pre>" . htmlspecialchars($e->getTraceAsString()) . "</pre>";
        }
    }
}

