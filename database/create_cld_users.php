<?php
require_once __DIR__ . "/../vendor/autoload.php";
use App\Core\Database;
use App\Core\Config;

Config::load();
Database::connect();
$db = Database::getConnection();

try {
    $db->beginTransaction();
    
    $stmt = $db->prepare("SELECT id FROM guilds WHERE slug = \"cold-blood-elite\"");
    $stmt->execute();
    $guild = $stmt->fetch();

    if (!$guild) {
        echo "❌ Guilda não encontrada!\n";
        exit(1);
    }

    $guildId = $guild["id"];

    $stmt = $db->prepare("SELECT id FROM ranks WHERE guild_id = ? AND name = \"Recruta\"");
    $stmt->execute([$guildId]);
    $rank = $stmt->fetch();
    $rankId = $rank ? $rank["id"] : null;

    $password = "senha123";
    $passwordHash = password_hash($password, PASSWORD_ARGON2ID);
    
    $users = [
        ["username" => "cld_player1", "email" => "cld1@coldblood.com", "full_name" => "CLD Player 1", "game_nick" => "CLDPlayer1", "role" => "member"],
        ["username" => "cld_player2", "email" => "cld2@coldblood.com", "full_name" => "CLD Player 2", "game_nick" => "CLDPlayer2", "role" => "member"],
        ["username" => "cld_player3", "email" => "cld3@coldblood.com", "full_name" => "CLD Player 3", "game_nick" => "CLDPlayer3", "role" => "member"],
        ["username" => "cld_player4", "email" => "cld4@coldblood.com", "full_name" => "CLD Player 4", "game_nick" => "CLDPlayer4", "role" => "member"],
        ["username" => "cld_player5", "email" => "cld5@coldblood.com", "full_name" => "CLD Player 5", "game_nick" => "CLDPlayer5", "role" => "member"],
    ];

    echo "Criando 5 usuários com nicks CLD...\n\n";

    foreach ($users as $user) {
        $stmt = $db->prepare("SELECT id FROM users WHERE guild_id = ? AND username = ?");
        $stmt->execute([$guildId, $user["username"]]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            $stmt = $db->prepare("UPDATE users SET password_hash = ?, game_nick = ? WHERE id = ?");
            $stmt->execute([$passwordHash, $user["game_nick"], $existing["id"]]);
            echo "✓ Usuário \"{$user["username"]}\" atualizado\n";
        } else {
            $stmt = $db->prepare("INSERT INTO users (guild_id, username, email, password_hash, full_name, game_nick, role, rank_id, status, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?, \"active\", ?)");
            $stmt->execute([$guildId, $user["username"], $user["email"], $passwordHash, $user["full_name"], $user["game_nick"], $user["role"], $rankId, 0]);
            echo "✓ Usuário \"{$user["username"]}\" criado\n";
        }
    }

    $db->commit();
    echo "\n✅ 5 usuários CLD criados com sucesso!\n\n";
    echo "═══════════════════════════════════════════════════════\n";
    echo "CREDENCIAIS DE LOGIN:\n";
    echo "═══════════════════════════════════════════════════════\n";
    echo "Guilda: Cold Blood Elite\n";
    echo "Senha para todos: senha123\n\n";
    
    foreach ($users as $user) {
        echo "Usuário: {$user["username"]}\n";
        echo "  Nick: {$user["game_nick"]}\n";
        echo "  Email: {$user["email"]}\n";
        echo "  Role: {$user["role"]}\n";
        echo "\n";
    }
    
    echo "═══════════════════════════════════════════════════════\n";
} catch (\Exception $e) {
    $db->rollBack();
    echo "❌ Erro: " . $e->getMessage() . "\n";
    exit(1);
}
