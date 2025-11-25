<?php

namespace App\Controllers;

use App\Core\View;
use App\Core\Database;
use App\Core\Config;

class LineController
{
    /**
     * Retorna as cores das patentes
     */
    public static function getRankColors(): array
    {
        return [
            'ferro' => '#C0C0C0', // Prata fosca
            'bronze' => '#CD7F32', // Prateado bronze
            'prata' => '#E8E8E8', // Prata brilhante
            'ouro' => '#FFD700', // Gold amarelado
            'ouro_diamante' => '#FFA500', // Ouro cravejado de diamante (dourado com detalhes roxos)
            'diamante_forja' => '#9370DB', // Roxo não tão forte
            'diamante' => '#8B00FF', // Roxo forte
            'esmeralda' => '#50C878', // Verde esmeralda
        ];
    }

    /**
     * Retorna o nome da patente
     */
    public static function getRankName(string $rank): string
    {
        $names = [
            'ferro' => 'Ferro',
            'bronze' => 'Bronze',
            'prata' => 'Prata',
            'ouro' => 'Ouro',
            'ouro_diamante' => 'Ouro Diamante',
            'diamante_forja' => 'Diamante em Forja',
            'diamante' => 'Diamante',
            'esmeralda' => 'Esmeralda do Orgulho',
        ];
        return $names[$rank] ?? 'Ferro';
    }

    /**
     * Calcula a patente baseada na pontuação
     */
    public static function calculateRank(int $points): string
    {
        if ($points >= 10000) return 'esmeralda';
        if ($points >= 7500) return 'diamante';
        if ($points >= 5000) return 'diamante_forja';
        if ($points >= 3000) return 'ouro_diamante';
        if ($points >= 1500) return 'ouro';
        if ($points >= 750) return 'prata';
        if ($points >= 250) return 'bronze';
        return 'ferro';
    }

    /**
     * Cria uma nova line
     */
    public function createLine(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/dashboard/my-line');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se o usuário já tem uma line
        $stmt = $db->prepare("SELECT line_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && $user['line_id']) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Você já possui uma line');
            exit;
        }

        // Verifica se está em cooldown
        $stmt = $db->prepare("SELECT * FROM line_cooldowns WHERE user_id = ? AND guild_id = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id'], $guild['id']]);
        $cooldown = $stmt->fetch();
        if ($cooldown) {
            $daysRemaining = ceil((strtotime($cooldown['expires_at']) - time()) / 86400);
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Você está em período de cooldown. Aguarde ' . $daysRemaining . ' dia(s) antes de entrar em outra line.');
            exit;
        }

        $lineName = trim($_POST['line_name'] ?? '');
        $lineDescription = trim($_POST['line_description'] ?? '');

        if (empty($lineName)) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Nome da line é obrigatório');
            exit;
        }

        // Verifica se já existe uma line com esse nome na guilda
        $stmt = $db->prepare("SELECT id FROM `lines` WHERE guild_id = ? AND name = ?");
        $stmt->execute([$guild['id'], $lineName]);
        if ($stmt->fetch()) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Já existe uma line com esse nome');
            exit;
        }

        // Verifica se o campo rank existe na tabela e adiciona se não existir
        try {
            $checkRank = $db->query("SHOW COLUMNS FROM `lines` LIKE 'rank'");
            if (!$checkRank->fetch()) {
                // Adiciona o campo rank se não existir
                $db->exec("ALTER TABLE `lines` ADD COLUMN `rank` ENUM('ferro', 'bronze', 'prata', 'ouro', 'ouro_diamante', 'diamante_forja', 'diamante', 'esmeralda') DEFAULT 'ferro' AFTER color");
            }
        } catch (\Exception $e) {
            // Ignora erro se o campo já existir ou se houver outro problema
            error_log("Erro ao verificar/adicionar campo rank: " . $e->getMessage());
        }

        // Cria a line
        $stmt = $db->prepare("INSERT INTO `lines` (guild_id, name, description, created_by, `rank`, points, victories, trophies) VALUES (?, ?, ?, ?, 'ferro', 0, 0, 0)");
        $result = $stmt->execute([$guild['id'], $lineName, $lineDescription ?: null, $_SESSION['user_id']]);

        if ($result) {
            $lineId = $db->lastInsertId();
            
            // Atualiza o usuário para ter essa line
            $stmt = $db->prepare("UPDATE users SET line_id = ? WHERE id = ?");
            $stmt->execute([$lineId, $_SESSION['user_id']]);

            // Adiciona o próprio usuário como primeiro membro
            $stmt = $db->prepare("SELECT game_nick FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $userData = $stmt->fetch();
            
            $stmt = $db->prepare("INSERT INTO line_members (line_id, user_id, game_nick, position_order, added_by) VALUES (?, ?, ?, 0, ?)");
            $stmt->execute([$lineId, $_SESSION['user_id'], $userData['game_nick'], $_SESSION['user_id']]);

            header('Location: /' . $guildSlug . '/dashboard/my-line?success=Line criada com sucesso!');
        } else {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Erro ao criar line');
        }
        exit;
    }

    /**
     * Exibe a página "Minha Line" no dashboard
     */
    public function myLine(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Verifica se a tabela lines existe e se tem os campos necessários
        $hasLinesTable = false;
        $hasLineFields = false;
        try {
            $checkTable = $db->query("SHOW TABLES LIKE 'lines'");
            if ($checkTable->fetch()) {
                $hasLinesTable = true;
                $checkRank = $db->query("SHOW COLUMNS FROM `lines` LIKE 'rank'");
                if ($checkRank->fetch()) {
                    $hasLineFields = true;
                }
            }
        } catch (\Exception $e) {
            $hasLinesTable = false;
            $hasLineFields = false;
        }

        // Busca o usuário e sua line
        if ($hasLinesTable && $hasLineFields) {
            $stmt = $db->prepare("SELECT u.*, l.id as line_id, l.name as line_name, l.description as line_description, l.logo_path as line_logo, l.color as line_color, l.rank as line_rank, l.points as line_points, l.victories as line_victories, l.trophies as line_trophies, l.created_by as line_created_by FROM users u LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ?");
        } elseif ($hasLinesTable) {
            $stmt = $db->prepare("SELECT u.*, l.id as line_id, l.name as line_name, l.description as line_description, l.logo_path as line_logo, l.color as line_color, NULL as line_rank, NULL as line_points, NULL as line_victories, NULL as line_trophies, l.created_by as line_created_by FROM users u LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ?");
        } else {
            $stmt = $db->prepare("SELECT u.*, NULL as line_id, NULL as line_name, NULL as line_description, NULL as line_logo, NULL as line_color, NULL as line_rank, NULL as line_points, NULL as line_victories, NULL as line_trophies, NULL as line_created_by FROM users u WHERE u.id = ?");
        }
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        // Verifica se o usuário é capitão da line (primeiro membro ou criador)
        $isCaptain = false;
        if ($user['line_id']) {
            // Verifica se é o criador
            if ($user['line_created_by'] == $_SESSION['user_id']) {
                $isCaptain = true;
            } else {
                // Verifica se é o primeiro membro (menor position_order)
                $stmt = $db->prepare("SELECT user_id, position_order FROM line_members WHERE line_id = ? ORDER BY position_order ASC, created_at ASC LIMIT 1");
                $stmt->execute([$user['line_id']]);
                $firstMember = $stmt->fetch();
                if ($firstMember && $firstMember['user_id'] == $_SESSION['user_id']) {
                    $isCaptain = true;
                }
            }
        }

        // Busca membros da line se existir
        $lineMembers = [];
        if ($user['line_id']) {
            $stmt = $db->prepare("
                SELECT lm.*, u.username, u.game_nick, u.avatar_path 
                FROM line_members lm 
                LEFT JOIN users u ON lm.user_id = u.id 
                WHERE lm.line_id = ? 
                ORDER BY lm.position_order ASC, lm.created_at ASC
            ");
            $stmt->execute([$user['line_id']]);
            $lineMembers = $stmt->fetchAll();
        }

        // Busca vitórias da line
        $victories = [];
        if ($user['line_id']) {
            $stmt = $db->prepare("
                SELECT lv.*, e.title as event_title, e.event_date, u.username as awarded_by_name
                FROM line_victories lv
                LEFT JOIN events e ON lv.event_id = e.id
                LEFT JOIN users u ON lv.awarded_by = u.id
                WHERE lv.line_id = ?
                ORDER BY lv.awarded_at DESC
                LIMIT 10
            ");
            $stmt->execute([$user['line_id']]);
            $victories = $stmt->fetchAll();
        }

        $success = isset($_GET['success']) ? urldecode($_GET['success']) : null;
        $error = isset($_GET['error']) ? urldecode($_GET['error']) : null;

        // Processa o nome da patente para a view
        if (isset($user['line_rank']) && $user['line_rank']) {
            $user['line_rank_name'] = self::getRankName($user['line_rank']);
        } else {
            $user['line_rank_name'] = 'Ferro';
        }

        // Verifica cooldown ao sair de line
        $cooldownInfo = null;
        if (!$user['line_id']) {
            $stmt = $db->prepare("SELECT * FROM line_cooldowns WHERE user_id = ? AND guild_id = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
            $stmt->execute([$_SESSION['user_id'], $guild['id']]);
            $cooldown = $stmt->fetch();
            if ($cooldown) {
                $cooldownInfo = [
                    'expires_at' => $cooldown['expires_at'],
                    'days_remaining' => ceil((strtotime($cooldown['expires_at']) - time()) / 86400)
                ];
            }
        }

        View::render('dashboard/my_line.twig', [
            'title' => 'Minha Line - ' . $guild['name'],
            'guild' => $guild,
            'user' => $user,
            'lineMembers' => $lineMembers,
            'victories' => $victories,
            'rankColors' => self::getRankColors(),
            'success' => $success,
            'error' => $error,
            'isCaptain' => $isCaptain,
            'cooldownInfo' => $cooldownInfo,
        ]);
    }

    /**
     * Busca players da guilda para convite (API)
     */
    public function getGuildMembers(string $guildSlug): void
    {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            http_response_code(401);
            echo json_encode(['error' => 'Não autenticado']);
            exit;
        }

        $db = Database::getConnection();
        
        // Busca a guilda
        $stmt = $db->prepare("SELECT id FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            echo json_encode(['error' => 'Guilda não encontrada']);
            exit;
        }

        // Busca o usuário e sua line
        $stmt = $db->prepare("SELECT line_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || !$user['line_id']) {
            http_response_code(400);
            echo json_encode(['error' => 'Você não possui uma line']);
            exit;
        }

        // Busca membros ativos da guilda que não estão em nenhuma line e não estão em cooldown
        $stmt = $db->prepare("
            SELECT u.id, u.username, u.game_nick, u.avatar_path, u.line_id,
                   (SELECT COUNT(*) FROM line_invitations li 
                    WHERE li.invited_user_id = u.id 
                    AND li.line_id = ? 
                    AND li.status = 'pending') as has_pending_invitation
            FROM users u
            WHERE u.guild_id = ? 
            AND u.status = 'active'
            AND u.id != ?
            AND u.line_id IS NULL
            AND NOT EXISTS (
                SELECT 1 FROM line_cooldowns lc 
                WHERE lc.user_id = u.id 
                AND lc.guild_id = ? 
                AND lc.expires_at > NOW()
            )
            ORDER BY u.username ASC
        ");
        $stmt->execute([$user['line_id'], $guild['id'], $_SESSION['user_id'], $guild['id']]);
        $members = $stmt->fetchAll();

        echo json_encode(['members' => $members]);
        exit;
    }

    /**
     * Envia convite para adicionar membro à line
     */
    public function inviteMember(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/dashboard/my-line');
            exit;
        }

        $db = Database::getConnection();
        
        // Busca o usuário e sua line
        $stmt = $db->prepare("SELECT u.*, l.id as line_id, l.name as line_name, l.created_by as line_created_by FROM users u LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user['line_id']) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Você não possui uma line');
            exit;
        }

        // Verifica se é capitão
        $isCaptain = false;
        if ($user['line_created_by'] == $_SESSION['user_id']) {
            $isCaptain = true;
        } else {
            $stmt = $db->prepare("SELECT user_id FROM line_members WHERE line_id = ? ORDER BY position_order ASC, created_at ASC LIMIT 1");
            $stmt->execute([$user['line_id']]);
            $firstMember = $stmt->fetch();
            if ($firstMember && $firstMember['user_id'] == $_SESSION['user_id']) {
                $isCaptain = true;
            }
        }

        if (!$isCaptain) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Apenas o capitão pode convidar membros');
            exit;
        }

        $invitedUserId = (int)($_POST['user_id'] ?? 0);
        if ($invitedUserId <= 0) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Usuário inválido');
            exit;
        }

        // Verifica se já tem 5 membros (máximo)
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM line_members WHERE line_id = ?");
        $stmt->execute([$user['line_id']]);
        $count = $stmt->fetch()['count'];
        
        if ($count >= 5) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Limite de 5 membros atingido');
            exit;
        }

        // Verifica se o usuário já está na line
        $stmt = $db->prepare("SELECT id FROM line_members WHERE line_id = ? AND user_id = ?");
        $stmt->execute([$user['line_id'], $invitedUserId]);
        if ($stmt->fetch()) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Este usuário já está na line');
            exit;
        }

        // Verifica se já existe convite pendente
        $stmt = $db->prepare("SELECT id FROM line_invitations WHERE line_id = ? AND invited_user_id = ? AND status = 'pending'");
        $stmt->execute([$user['line_id'], $invitedUserId]);
        if ($stmt->fetch()) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Já existe um convite pendente para este usuário');
            exit;
        }

        // Busca informações do usuário convidado
        $stmt = $db->prepare("SELECT username, game_nick FROM users WHERE id = ? AND guild_id = (SELECT id FROM guilds WHERE slug = ?)");
        $stmt->execute([$invitedUserId, $guildSlug]);
        $invitedUser = $stmt->fetch();

        if (!$invitedUser) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Usuário não encontrado');
            exit;
        }

        // Cria o convite (expira em 7 dias)
        $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
        $stmt = $db->prepare("INSERT INTO line_invitations (line_id, invited_user_id, invited_by, status, expires_at) VALUES (?, ?, ?, 'pending', ?)");
        $result = $stmt->execute([$user['line_id'], $invitedUserId, $_SESSION['user_id'], $expiresAt]);

        if ($result) {
            // Cria notificação para o usuário convidado
            $stmt = $db->prepare("SELECT id FROM guilds WHERE slug = ?");
            $stmt->execute([$guildSlug]);
            $guild = $stmt->fetch();
            
            $stmt = $db->prepare("INSERT INTO notifications (guild_id, user_id, type, title, message, action_url, is_read) VALUES (?, ?, 'info', ?, ?, ?, 0)");
            $inviteUrl = '/' . $guildSlug . '/dashboard/my-line/invitations';
            $message = "Você recebeu um convite para entrar na line '{$user['line_name']}' de {$invitedUser['username']}.";
            $stmt->execute([$guild['id'], $invitedUserId, 'Convite para Line', $message, $inviteUrl]);

            header('Location: /' . $guildSlug . '/dashboard/my-line?success=Convite enviado com sucesso!');
        } else {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Erro ao enviar convite');
        }
        exit;
    }

    /**
     * Remove membro da line
     */
    public function removeMember(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/dashboard/my-line');
            exit;
        }

        $db = Database::getConnection();
        
        $memberId = (int)($_POST['member_id'] ?? 0);
        if ($memberId <= 0) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=ID inválido');
            exit;
        }

        // Busca informações da line e do membro
        $stmt = $db->prepare("
            SELECT lm.*, l.id as line_id, l.created_by as line_created_by, l.guild_id, u.id as user_id
            FROM line_members lm
            INNER JOIN `lines` l ON lm.line_id = l.id
            INNER JOIN users u ON u.line_id = l.id
            WHERE lm.id = ? AND u.id = ?
        ");
        $stmt->execute([$memberId, $_SESSION['user_id']]);
        $member = $stmt->fetch();

        if (!$member) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Membro não encontrado');
            exit;
        }

        // Verifica se é capitão
        $isCaptain = false;
        if ($member['line_created_by'] == $_SESSION['user_id']) {
            $isCaptain = true;
        } else {
            $stmt = $db->prepare("SELECT user_id FROM line_members WHERE line_id = ? ORDER BY position_order ASC, created_at ASC LIMIT 1");
            $stmt->execute([$member['line_id']]);
            $firstMember = $stmt->fetch();
            if ($firstMember && $firstMember['user_id'] == $_SESSION['user_id']) {
                $isCaptain = true;
            }
        }

        if (!$isCaptain) {
            header('Location: /' . $guildSlug . '/dashboard/my-line?error=Apenas o capitão pode remover membros');
            exit;
        }

        // Se está removendo a si mesmo, aplica cooldown de 7 dias
        if ($member['user_id'] == $_SESSION['user_id']) {
            // Remove da line
            $stmt = $db->prepare("DELETE FROM line_members WHERE id = ?");
            $stmt->execute([$memberId]);
            
            // Remove line_id do usuário
            $stmt = $db->prepare("UPDATE users SET line_id = NULL WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            
            // Cria cooldown de 7 dias
            $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
            $stmt = $db->prepare("INSERT INTO line_cooldowns (user_id, guild_id, line_id, expires_at) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $member['guild_id'], $member['line_id'], $expiresAt]);
            
            header('Location: /' . $guildSlug . '/dashboard/my-line?success=Você saiu da line. Você terá que esperar 7 dias antes de entrar em outra line.');
        } else {
            // Remove o membro
            $stmt = $db->prepare("DELETE FROM line_members WHERE id = ?");
            $result = $stmt->execute([$memberId]);
            
            // Remove line_id do usuário removido
            $stmt = $db->prepare("UPDATE users SET line_id = NULL WHERE id = ?");
            $stmt->execute([$member['user_id']]);
            
            // Cria cooldown de 7 dias para o membro removido
            $expiresAt = date('Y-m-d H:i:s', strtotime('+7 days'));
            $stmt = $db->prepare("INSERT INTO line_cooldowns (user_id, guild_id, line_id, expires_at) VALUES (?, ?, ?, ?)");
            $stmt->execute([$member['user_id'], $member['guild_id'], $member['line_id'], $expiresAt]);

            if ($result) {
                header('Location: /' . $guildSlug . '/dashboard/my-line?success=Membro removido com sucesso');
            } else {
                header('Location: /' . $guildSlug . '/dashboard/my-line?error=Erro ao remover membro');
            }
        }
        exit;
    }

    /**
     * Lista convites recebidos pelo usuário
     */
    public function invitations(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        // Busca convites pendentes do usuário
        $stmt = $db->prepare("
            SELECT li.*, l.name as line_name, l.description as line_description, 
                   u.username as inviter_username, u.game_nick as inviter_nick
            FROM line_invitations li
            INNER JOIN `lines` l ON li.line_id = l.id
            INNER JOIN users u ON li.invited_by = u.id
            WHERE li.invited_user_id = ? 
            AND li.status = 'pending'
            AND (li.expires_at IS NULL OR li.expires_at > NOW())
            ORDER BY li.created_at DESC
        ");
        $stmt->execute([$_SESSION['user_id']]);
        $invitations = $stmt->fetchAll();

        $success = isset($_GET['success']) ? urldecode($_GET['success']) : null;
        $error = isset($_GET['error']) ? urldecode($_GET['error']) : null;

        View::render('dashboard/line_invitations.twig', [
            'title' => 'Convites de Line - ' . $guild['name'],
            'guild' => $guild,
            'invitations' => $invitations,
            'success' => $success,
            'error' => $error,
        ]);
    }

    /**
     * Aceita um convite de line
     */
    public function acceptInvitation(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations');
            exit;
        }

        $db = Database::getConnection();
        
        $invitationId = (int)($_POST['invitation_id'] ?? 0);
        if ($invitationId <= 0) {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=Convite inválido');
            exit;
        }

        // Busca o convite
        $stmt = $db->prepare("
            SELECT li.*, l.id as line_id, l.name as line_name, l.guild_id
            FROM line_invitations li
            INNER JOIN `lines` l ON li.line_id = l.id
            WHERE li.id = ? 
            AND li.invited_user_id = ?
            AND li.status = 'pending'
            AND (li.expires_at IS NULL OR li.expires_at > NOW())
        ");
        $stmt->execute([$invitationId, $_SESSION['user_id']]);
        $invitation = $stmt->fetch();

        if (!$invitation) {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=Convite não encontrado ou expirado');
            exit;
        }

        // Verifica se o usuário já está em uma line
        $stmt = $db->prepare("SELECT line_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if ($user && $user['line_id']) {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=Você já está em uma line');
            exit;
        }

        // Verifica cooldown
        $stmt = $db->prepare("SELECT * FROM line_cooldowns WHERE user_id = ? AND guild_id = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id'], $invitation['guild_id']]);
        $cooldown = $stmt->fetch();
        if ($cooldown) {
            $daysRemaining = ceil((strtotime($cooldown['expires_at']) - time()) / 86400);
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=Você está em período de cooldown. Aguarde ' . $daysRemaining . ' dia(s).');
            exit;
        }

        // Verifica se a line ainda tem espaço (máximo 5 membros)
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM line_members WHERE line_id = ?");
        $stmt->execute([$invitation['line_id']]);
        $count = $stmt->fetch()['count'];
        
        if ($count >= 5) {
            // Marca convite como rejeitado automaticamente
            $stmt = $db->prepare("UPDATE line_invitations SET status = 'rejected' WHERE id = ?");
            $stmt->execute([$invitationId]);
            
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=A line já atingiu o limite de membros');
            exit;
        }

        $db->beginTransaction();
        try {
            // Atualiza o convite como aceito
            $stmt = $db->prepare("UPDATE line_invitations SET status = 'accepted' WHERE id = ?");
            $stmt->execute([$invitationId]);

            // Adiciona o usuário à line
            $stmt = $db->prepare("UPDATE users SET line_id = ? WHERE id = ?");
            $stmt->execute([$invitation['line_id'], $_SESSION['user_id']]);

            // Busca o game_nick do usuário
            $stmt = $db->prepare("SELECT game_nick FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $userData = $stmt->fetch();

            // Adiciona como membro da line
            $stmt = $db->prepare("INSERT INTO line_members (line_id, user_id, game_nick, position_order, added_by) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$invitation['line_id'], $_SESSION['user_id'], $userData['game_nick'], $count, $invitation['invited_by']]);

            // Rejeita outros convites pendentes do usuário
            $stmt = $db->prepare("UPDATE line_invitations SET status = 'rejected' WHERE invited_user_id = ? AND status = 'pending' AND id != ?");
            $stmt->execute([$_SESSION['user_id'], $invitationId]);

            $db->commit();
            header('Location: /' . $guildSlug . '/dashboard/my-line?success=Você entrou na line ' . $invitation['line_name'] . ' com sucesso!');
        } catch (\Exception $e) {
            $db->rollBack();
            error_log("Erro ao aceitar convite: " . $e->getMessage());
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=Erro ao aceitar convite');
        }
        exit;
    }

    /**
     * Rejeita um convite de line
     */
    public function rejectInvitation(string $guildSlug): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations');
            exit;
        }

        $db = Database::getConnection();
        
        $invitationId = (int)($_POST['invitation_id'] ?? 0);
        if ($invitationId <= 0) {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=Convite inválido');
            exit;
        }

        // Busca e atualiza o convite
        $stmt = $db->prepare("
            UPDATE line_invitations 
            SET status = 'rejected' 
            WHERE id = ? 
            AND invited_user_id = ?
            AND status = 'pending'
        ");
        $result = $stmt->execute([$invitationId, $_SESSION['user_id']]);

        if ($result) {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?success=Convite rejeitado');
        } else {
            header('Location: /' . $guildSlug . '/dashboard/my-line/invitations?error=Erro ao rejeitar convite');
        }
        exit;
    }
}

