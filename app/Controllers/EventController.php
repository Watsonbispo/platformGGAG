<?php

namespace App\Controllers;

use App\Core\View;
use App\Core\Database;
use App\Core\Config;

class EventController
{
    /**
     * Busca os membros da line do usuário logado
     */
    public function getLineMembers(string $guildSlug): void
    {
        header('Content-Type: application/json');
        
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            http_response_code(401);
            echo json_encode(['error' => 'Não autenticado']);
            exit;
        }

        $db = Database::getConnection();
        
        // Busca a line do usuário
        $stmt = $db->prepare("SELECT line_id FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();

        if (!$user || !$user['line_id']) {
            echo json_encode(['hasLine' => false, 'members' => []]);
            exit;
        }

        // Busca informações da line (nome e se o usuário é capitão)
        $stmt = $db->prepare("
            SELECT l.name as line_name, l.created_by, 
                   (SELECT user_id FROM line_members WHERE line_id = l.id ORDER BY position_order ASC, created_at ASC LIMIT 1) as first_member_id
            FROM `lines` l
            WHERE l.id = ?
        ");
        $stmt->execute([$user['line_id']]);
        $lineInfo = $stmt->fetch();

        // Verifica se é capitão (criador ou primeiro membro)
        $isCaptain = false;
        if ($lineInfo) {
            if ($lineInfo['created_by'] == $_SESSION['user_id']) {
                $isCaptain = true;
            } else {
                if ($lineInfo['first_member_id'] == $_SESSION['user_id']) {
                    $isCaptain = true;
                }
            }
        }

        // Busca os membros da line da tabela line_members (máximo 6 para preencher 4 principais + 2 reservas)
        $stmt = $db->prepare("
            SELECT lm.game_nick, u.id, u.username, u.avatar_path 
            FROM line_members lm
            LEFT JOIN users u ON lm.user_id = u.id
            WHERE lm.line_id = ? 
            ORDER BY lm.position_order ASC, lm.created_at ASC
            LIMIT 6
        ");
        $stmt->execute([$user['line_id']]);
        $members = $stmt->fetchAll();

        echo json_encode([
            'hasLine' => true,
            'lineName' => $lineInfo['line_name'] ?? '',
            'isCaptain' => $isCaptain,
            'members' => $members
        ]);
        exit;
    }

    /**
     * Registra participação em um camp
     */
    public function registerCamp(string $guildSlug, string $eventId): void
    {
        if (!isset($_SESSION['user_id']) || !isset($_SESSION['guild_slug']) || $_SESSION['guild_slug'] !== $guildSlug) {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/dashboard');
            exit;
        }

        $db = Database::getConnection();
        
        // Verifica se a guilda existe
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        $eventIdInt = (int) $eventId;

        // Verifica se o evento existe e é um camp
        $stmt = $db->prepare("SELECT * FROM events WHERE id = ? AND guild_id = ? AND type IN ('camp_4v4', 'camp_battle_royale')");
        $stmt->execute([$eventIdInt, $guild['id']]);
        $event = $stmt->fetch();

        if (!$event) {
            header('Location: /' . $guildSlug . '/dashboard?error=Evento não encontrado ou não é um camp');
            exit;
        }

        // Verifica se o evento está aberto para inscrições
        if (!in_array($event['status'], ['scheduled', 'open'])) {
            header('Location: /' . $guildSlug . '/dashboard?error=Este evento não está aberto para inscrições');
            exit;
        }

        // Verifica se o evento ainda não passou
        if ($event['event_date']) {
            $eventDate = new \DateTime($event['event_date']);
            $now = new \DateTime();
            if ($eventDate <= $now) {
                header('Location: /' . $guildSlug . '/dashboard?error=Este evento já aconteceu e não aceita mais inscrições');
                exit;
            }
        }

        // Valida e coleta os dados dos players
        $player1 = trim($_POST['player1'] ?? '');
        $player2 = trim($_POST['player2'] ?? '');
        $player3 = trim($_POST['player3'] ?? '');
        $player4 = trim($_POST['player4'] ?? '');
        $reserve1 = trim($_POST['reserve1'] ?? '');
        $reserve2 = trim($_POST['reserve2'] ?? '');

        // Valida players principais (obrigatórios)
        if (empty($player1) || empty($player2) || empty($player3) || empty($player4)) {
            header('Location: /' . $guildSlug . '/dashboard?error=Todos os 4 players principais são obrigatórios');
            exit;
        }

        // Verifica se já existe uma inscrição deste usuário para este evento
        $stmt = $db->prepare("SELECT id FROM event_registrations WHERE event_id = ? AND user_id = ?");
        $stmt->execute([$eventIdInt, $_SESSION['user_id']]);
        if ($stmt->fetch()) {
            header('Location: /' . $guildSlug . '/dashboard?error=Você já está inscrito neste evento');
            exit;
        }

        // Prepara dados dos players em JSON
        $playersData = [
            'player1' => $player1,
            'player2' => $player2,
            'player3' => $player3,
            'player4' => $player4,
        ];

        if (!empty($reserve1)) {
            $playersData['reserve1'] = $reserve1;
        }
        if (!empty($reserve2)) {
            $playersData['reserve2'] = $reserve2;
        }

        // Verifica se a tabela event_registrations tem campo para armazenar players
        // Se não tiver, vamos adicionar
        try {
            $stmt = $db->query("SHOW COLUMNS FROM event_registrations LIKE 'players_data'");
            if (!$stmt->fetch()) {
                $db->exec("ALTER TABLE event_registrations ADD COLUMN players_data JSON NULL AFTER status");
                error_log("✅ Campo players_data adicionado à tabela event_registrations");
            }
        } catch (\Exception $e) {
            error_log("Erro ao verificar/adicionar campo players_data: " . $e->getMessage());
        }

        // Insere a inscrição
        try {
            $stmt = $db->prepare("INSERT INTO event_registrations (event_id, user_id, status, players_data) VALUES (?, ?, 'registered', ?)");
            $result = $stmt->execute([$eventIdInt, $_SESSION['user_id'], json_encode($playersData)]);

            if ($result) {
                header('Location: /' . $guildSlug . '/dashboard?success=Inscrição realizada com sucesso!');
            } else {
                header('Location: /' . $guildSlug . '/dashboard?error=Erro ao realizar inscrição');
            }
        } catch (\Exception $e) {
            error_log("Erro ao registrar participação: " . $e->getMessage());
            header('Location: /' . $guildSlug . '/dashboard?error=Erro ao realizar inscrição');
        }
        exit;
    }
}

