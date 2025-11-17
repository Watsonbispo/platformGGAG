<?php

namespace App\Controllers;

use App\Core\View;
use App\Core\Database;

class AuthController
{
    public function access(): void
    {
        View::render('auth/access.twig', [
            'title' => 'Acesso - Cold Blood System',
        ]);
    }

    public function findGuild(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /access');
            exit;
        }

        $guildName = trim($_POST['guild_name'] ?? '');
        $accessType = $_POST['access_type'] ?? 'member';

        if (empty($guildName)) {
            View::render('auth/access.twig', [
                'title' => 'Acesso - Cold Blood System',
                'error' => 'Digite o nome da guilda',
                'is_admin' => $accessType === 'admin',
            ]);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, name, slug FROM guilds WHERE name = ? OR slug = ?");
        $slug = strtolower(str_replace(' ', '-', $guildName));
        $stmt->execute([$guildName, $slug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            View::render('auth/access.twig', [
                'title' => 'Acesso - Cold Blood System',
                'error' => 'Guilda não encontrada. Verifique o nome e tente novamente.',
                'is_admin' => $accessType === 'admin',
            ]);
            return;
        }

        header('Location: /' . $guild['slug'] . '/login?type=' . $accessType);
        exit;
    }

    public function findGuildAdmin(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /access');
            exit;
        }

        $guildName = trim($_POST['guild_name'] ?? '');

        if (empty($guildName)) {
            View::render('auth/access.twig', [
                'title' => 'Acesso - Cold Blood System',
                'error' => 'Digite o nome da guilda',
                'is_admin' => true,
            ]);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, name, slug FROM guilds WHERE name = ? OR slug = ?");
        $slug = strtolower(str_replace(' ', '-', $guildName));
        $stmt->execute([$guildName, $slug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            View::render('auth/access.twig', [
                'title' => 'Acesso - Cold Blood System',
                'error' => 'Guilda não encontrada. Verifique o nome e tente novamente.',
                'is_admin' => true,
            ]);
            return;
        }

        header('Location: /' . $guild['slug'] . '/login?type=admin');
        exit;
    }

    public function loginForm(string $guildSlug): void
    {
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT id, name, slug FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        $accessType = $_GET['type'] ?? 'member';
        $isAdmin = $accessType === 'admin';
        $banned = isset($_GET['banned']) && $_GET['banned'] == '1';
        $banReason = $_GET['reason'] ?? '';

        View::render('auth/login.twig', [
            'title' => ($isAdmin ? 'Login Admin - ' : 'Login - ') . $guild['name'],
            'guild' => $guild,
            'guildSlug' => $guildSlug,
            'accessType' => $accessType,
            'isAdmin' => $isAdmin,
            'banned' => $banned,
            'ban_reason' => $banReason,
        ]);
    }

    public function login(string $guildSlug): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: /' . $guildSlug . '/login');
            exit;
        }

        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $accessType = $_POST['access_type'] ?? 'member';

        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT id, name FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render('errors/404.twig', ['title' => 'Guilda não encontrada']);
            return;
        }

        $stmt = $db->prepare("SELECT id, username, password_hash, role, status, ban_reason FROM users WHERE guild_id = ? AND username = ?");
        $stmt->execute([$guild['id'], $username]);
        $user = $stmt->fetch();

        $isAdmin = $accessType === 'admin';

        if (!$user || !password_verify($password, $user['password_hash'])) {
            View::render('auth/login.twig', [
                'title' => ($isAdmin ? 'Login Admin - ' : 'Login - ') . $guild['name'],
                'guild' => $guild,
                'guildSlug' => $guildSlug,
                'accessType' => $accessType,
                'isAdmin' => $isAdmin,
                'error' => 'Usuário ou senha inválidos',
            ]);
            return;
        }

        // Verifica se está banido
        if ($user['status'] === 'banned') {
            View::render('auth/login.twig', [
                'title' => ($isAdmin ? 'Login Admin - ' : 'Login - ') . $guild['name'],
                'guild' => $guild,
                'guildSlug' => $guildSlug,
                'accessType' => $accessType,
                'isAdmin' => $isAdmin,
                'banned' => true,
                'ban_reason' => $user['ban_reason'] ?? 'Motivo não especificado',
            ]);
            return;
        }

        if ($user['status'] !== 'active') {
            View::render('auth/login.twig', [
                'title' => ($isAdmin ? 'Login Admin - ' : 'Login - ') . $guild['name'],
                'guild' => $guild,
                'guildSlug' => $guildSlug,
                'accessType' => $accessType,
                'isAdmin' => $isAdmin,
                'error' => 'Sua conta está inativa.',
            ]);
            return;
        }

        // Se tentou entrar como admin, verifica se o usuário realmente é admin
        if ($isAdmin && $user['role'] !== 'admin') {
            View::render('auth/login.twig', [
                'title' => 'Login Admin - ' . $guild['name'],
                'guild' => $guild,
                'guildSlug' => $guildSlug,
                'accessType' => $accessType,
                'isAdmin' => $isAdmin,
                'error' => 'Você não tem permissão de administrador. Use o login de membro.',
            ]);
            return;
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['guild_id'] = $guild['id'];
        $_SESSION['guild_slug'] = $guildSlug;
        $_SESSION['role'] = $user['role'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['last_activity'] = time();

        $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$user['id']]);

        // Redireciona baseado no tipo de acesso escolhido
        if ($accessType === 'admin') {
            header('Location: /' . $guildSlug . '/admin');
        } else {
            header('Location: /' . $guildSlug . '/dashboard');
        }
        exit;
    }


    public function logout(string $guildSlug): void
    {
        session_destroy();
        header('Location: /access');
        exit;
    }
}
