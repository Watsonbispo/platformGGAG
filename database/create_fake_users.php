<?php
require_once __DIR__ . '/../vendor/autoload.php';
use App\Core\Database;
use App\Core\Config;

Config::load();
Database::connect();
$db = Database::getConnection();

try {
    $db->beginTransaction();
    $stmt = $db->prepare("SELECT id FROM guilds WHERE slug = 'cold-blood-elite'");
    $stmt->execute();
    $guild = $stmt->fetch();

    if (!$guild) {
        $stmt = $db->prepare("INSERT INTO guilds (name, slug, description, color_primary, color_secondary, color_background) VALUES ('Cold Blood Elite', 'cold-blood-elite', 'Guilda de elite para jogadores profissionais', '#DC2626', '#991B1B', '#0F172A')");
        $stmt->execute();
        $guildId = $db->lastInsertId();
    } else {
        $guildId = $guild['id'];
    }

    $ranks = [['Líder', 100, 0, '#FFD700'], ['Recruta', 1, 0, '#808080'], ['Soldado', 2, 100, '#4169E1'], ['Capitão', 3, 500, '#FF6347']];
    $rankIds = [];
    foreach ($ranks as $rank) {
        $stmt = $db->prepare("SELECT id FROM ranks WHERE guild_id = ? AND name = ?");
        $stmt->execute([$guildId, $rank[0]]);
        $existing = $stmt->fetch();
        if (!$existing) {
            $stmt = $db->prepare("INSERT INTO ranks (guild_id, name, level, points_required, color) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$guildId, $rank[0], $rank[1], $rank[2], $rank[3]]);
            $rankIds[$rank[0]] = $db->lastInsertId();
        } else {
            $rankIds[$rank[0]] = $existing['id'];
        }
    }

    $password = 'senha123';
    $passwordHash = password_hash($password, PASSWORD_ARGON2ID);
    $users = [
        ['username' => 'admin', 'email' => 'admin@coldblood.com', 'full_name' => 'Administrador', 'game_nick' => 'AdminCB', 'role' => 'admin', 'rank' => 'Líder', 'points' => 1000],
        ['username' => 'capitao', 'email' => 'capitao@coldblood.com', 'full_name' => 'Capitão Silva', 'game_nick' => 'CapSilva', 'role' => 'member', 'rank' => 'Capitão', 'points' => 600],
        ['username' => 'soldado', 'email' => 'soldado@coldblood.com', 'full_name' => 'Soldado Santos', 'game_nick' => 'SoldSantos', 'role' => 'member', 'rank' => 'Soldado', 'points' => 150],
        ['username' => 'recruta', 'email' => 'recruta@coldblood.com', 'full_name' => 'Recruta Oliveira', 'game_nick' => 'RecOliveira', 'role' => 'member', 'rank' => 'Recruta', 'points' => 50],
    ];

    foreach ($users as $user) {
        $stmt = $db->prepare("SELECT id FROM users WHERE guild_id = ? AND username = ?");
        $stmt->execute([$guildId, $user['username']]);
        $existing = $stmt->fetch();
        if ($existing) {
            $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
            $stmt->execute([$passwordHash, $existing['id']]);
            echo "✓ Usuário '{$user['username']}' atualizado\n";
        } else {
            $stmt = $db->prepare("INSERT INTO users (guild_id, username, email, password_hash, full_name, game_nick, role, rank_id, status, points) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)");
            $stmt->execute([$guildId, $user['username'], $user['email'], $passwordHash, $user['full_name'], $user['game_nick'], $user['role'], $rankIds[$user['rank']], $user['points']]);
            echo "✓ Usuário '{$user['username']}' criado\n";
        }
    }

    $db->commit();
    echo "\n✅ Dados fictícios criados com sucesso!\n\nCredenciais:\nGuilda: Cold Blood Elite\n";
    foreach ($users as $user) {
        echo "  - {$user['username']} (senha: senha123) - {$user['role']}\n";
    }
    echo "\nAcesse: http://localhost:8000/access\n";
} catch (\Exception $e) {
    $db->rollBack();
    echo "❌ Erro: " . $e->getMessage() . "\n";
    exit(1);
}
