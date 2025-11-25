<?php

namespace App\Controllers;

use App\Core\View;
use App\Core\Database;
use App\Core\Config;

class ProfileController
{
    public function edit(string $guildSlug): void
    {
        if (!isset($_SESSION["user_id"]) || !isset($_SESSION["guild_slug"]) || $_SESSION["guild_slug"] !== $guildSlug) {
            header("Location: /" . $guildSlug . "/login");
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render("errors/404.twig", ["title" => "Guilda não encontrada"]);
            return;
        }

        // Verifica se a tabela lines existe e se tem os campos necessários
        $hasLinesTable = false;
        $hasLineFields = false;
        try {
            $checkTable = $db->query("SHOW TABLES LIKE 'lines'");
            if ($checkTable->fetch()) {
                $hasLinesTable = true;
                // Verifica se o campo rank existe
                $checkRank = $db->query("SHOW COLUMNS FROM `lines` LIKE 'rank'");
                if ($checkRank->fetch()) {
                    $hasLineFields = true;
                }
            }
        } catch (\Exception $e) {
            $hasLinesTable = false;
            $hasLineFields = false;
        }
        
        if ($hasLinesTable && $hasLineFields) {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, l.name as line_name, l.logo_path as line_logo, l.color as line_color, l.rank as line_rank, l.points as line_points, l.victories as line_victories, l.trophies as line_trophies FROM users u LEFT JOIN ranks r ON u.rank_id = r.id LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ?");
        } elseif ($hasLinesTable) {
            // Tabela existe mas não tem os campos novos - usa apenas campos antigos
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, l.name as line_name, l.logo_path as line_logo, l.color as line_color, NULL as line_rank, NULL as line_points, NULL as line_victories, NULL as line_trophies FROM users u LEFT JOIN ranks r ON u.rank_id = r.id LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ?");
        } else {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, NULL as line_name, NULL as line_logo, NULL as line_color, NULL as line_rank, NULL as line_points, NULL as line_victories, NULL as line_trophies FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        }
        $stmt->execute([$_SESSION["user_id"]]);
        $user = $stmt->fetch();

        // Verifica se está banido
        if ($user && $user['status'] === 'banned') {
            session_destroy();
            header("Location: /" . $guildSlug . "/login?banned=1&reason=" . urlencode($user['ban_reason'] ?? 'Motivo não especificado'));
            exit;
        }

        if (!$user) {
            http_response_code(404);
            View::render("errors/404.twig", ["title" => "Usuário não encontrado"]);
            return;
        }

        // Verifica se há solicitação pendente
        $stmt = $db->prepare("SELECT id, requested_nick, created_at FROM nickname_change_requests WHERE user_id = ? AND status = 'pending' ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$_SESSION["user_id"]]);
        $pendingRequest = $stmt->fetch();

        View::render("profile/edit.twig", [
            "title" => "Editar Perfil - " . $guild["name"],
            "guild" => $guild,
            "user" => $user,
            "guildSlug" => $guildSlug,
            "pendingRequest" => $pendingRequest,
            "nicknameRequested" => isset($_GET["nickname_requested"]) && $_GET["nickname_requested"] == "1",
        ]);
    }

    public function update(string $guildSlug): void
    {
        try {
            if (!isset($_SESSION["user_id"]) || !isset($_SESSION["guild_slug"]) || $_SESSION["guild_slug"] !== $guildSlug) {
                header("Location: /" . $guildSlug . "/login");
                exit;
            }

            if ($_SERVER["REQUEST_METHOD"] !== "POST") {
                header("Location: /" . $guildSlug . "/profile/edit");
                exit;
            }

            $db = Database::getConnection();
            
            $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
            $stmt->execute([$guildSlug]);
            $guild = $stmt->fetch();

            if (!$guild) {
                http_response_code(404);
                View::render("errors/404.twig", ["title" => "Guilda não encontrada"]);
                return;
            }

            $username = trim($_POST["username"] ?? "");
            $statusMessage = trim($_POST["status_message"] ?? "");
            $class = trim($_POST["class"] ?? "");
            $userStatus = trim($_POST["user_status"] ?? "disponivel");
            $avatarPath = null;
            
            // Valida classe se fornecida
            $validClasses = ['rusher', 'support', 'grenadier', 'capitao'];
            if (!empty($class) && !in_array($class, $validClasses)) {
                $class = null;
            } else if (empty($class)) {
                $class = null;
            }

            // Valida user_status
            $validStatuses = ['online', 'disponivel', 'ocupado', 'em_reuniao'];
            if (!in_array($userStatus, $validStatuses)) {
                $userStatus = 'disponivel';
            }

            if (empty($username)) {
                $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
                $stmt->execute([$_SESSION["user_id"]]);
                $user = $stmt->fetch();

                View::render("profile/edit.twig", [
                    "title" => "Editar Perfil - " . $guild["name"],
                    "guild" => $guild,
                    "user" => $user,
                    "guildSlug" => $guildSlug,
                    "error" => "O nome de usuário é obrigatório",
                ]);
                return;
            }

            $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND guild_id = ? AND id != ?");
            $stmt->execute([$username, $guild["id"], $_SESSION["user_id"]]);
            if ($stmt->fetch()) {
                $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
                $stmt->execute([$_SESSION["user_id"]]);
                $user = $stmt->fetch();

                View::render("profile/edit.twig", [
                    "title" => "Editar Perfil - " . $guild["name"],
                    "guild" => $guild,
                    "user" => $user,
                    "guildSlug" => $guildSlug,
                    "error" => "Este nome de usuário já está em uso",
                ]);
                return;
            }

            // Processa avatar: primeiro tenta base64 (do crop), depois arquivo direto
            $rootPath = defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2);
            $uploadDir = $rootPath . "/public/uploads/avatars/";
            
            try {
                // Verifica se há imagem em base64 (do crop)
                if (isset($_POST["avatar"]) && !empty(trim($_POST["avatar"]))) {
                    $base64Data = $_POST["avatar"];
                    
                    // Valida formato base64 (data:image/...;base64,...)
                    if (preg_match('/^data:image\/(\w+);base64,(.+)$/', $base64Data, $matches)) {
                        $imageType = strtolower($matches[1]);
                        $imageData = base64_decode($matches[2]);
                        
                        if ($imageData === false) {
                            throw new \Exception("Erro ao decodificar imagem base64");
                        }
                        
                        // Valida tipos permitidos
                        $allowedTypes = ["jpeg", "jpg", "png", "gif", "webp"];
                        if (!in_array($imageType, $allowedTypes)) {
                            throw new \Exception("Tipo de imagem não permitido: " . $imageType);
                        }
                        
                        // Normaliza extensão
                        if ($imageType === "jpg") {
                            $imageType = "jpeg";
                        }
                        
                        // Valida tamanho (máximo 5MB)
                        $maxSize = 5 * 1024 * 1024;
                        if (strlen($imageData) > $maxSize) {
                            throw new \Exception("Imagem muito grande. Tamanho máximo: 5MB");
                        }
                        
                        // Cria diretório se não existir
                        if (!is_dir($uploadDir)) {
                            if (!mkdir($uploadDir, 0755, true)) {
                                throw new \Exception("Não foi possível criar o diretório de upload");
                            }
                            chmod($uploadDir, 0755);
                        }
                        
                        // Gera nome do arquivo
                        $extension = $imageType === "jpeg" ? "jpg" : $imageType;
                        $fileName = "avatar_" . $_SESSION["user_id"] . "_" . time() . "." . $extension;
                        $filePath = $uploadDir . $fileName;
                        
                        // Salva arquivo
                        if (file_put_contents($filePath, $imageData) === false) {
                            throw new \Exception("Erro ao salvar arquivo de imagem");
                        }
                        
                        // Define permissões
                        chmod($filePath, 0644);
                        
                        $avatarPath = "/uploads/avatars/" . $fileName;
                        
                        // Remove avatar antigo se existir
                        $stmt = $db->prepare("SELECT avatar_path FROM users WHERE id = ?");
                        $stmt->execute([$_SESSION["user_id"]]);
                        $oldUser = $stmt->fetch();
                        if ($oldUser && $oldUser["avatar_path"]) {
                            $oldPath = $rootPath . "/public" . $oldUser["avatar_path"];
                            if (file_exists($oldPath) && is_file($oldPath)) {
                                unlink($oldPath);
                            }
                        }
                    } else {
                        throw new \Exception("Formato de imagem base64 inválido");
                    }
                } 
                // Se não houver base64, tenta upload de arquivo direto (fallback)
                else if (isset($_FILES["avatar"]) && !empty($_FILES["avatar"]["name"]) && $_FILES["avatar"]["error"] === UPLOAD_ERR_OK) {
                    // Cria diretório se não existir
                    if (!is_dir($uploadDir)) {
                        if (!mkdir($uploadDir, 0755, true)) {
                            throw new \Exception("Não foi possível criar o diretório de upload");
                        }
                        chmod($uploadDir, 0755);
                    }

                    $file = $_FILES["avatar"];
                    $allowedExtensions = ["jpg", "jpeg", "png", "gif", "webp"];
                    $maxSize = 5 * 1024 * 1024;

                    // Obtém extensão
                    $extension = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));

                    // Valida extensão
                    if (!in_array($extension, $allowedExtensions)) {
                        throw new \Exception("Tipo de arquivo não permitido. Use JPG, PNG, GIF ou WEBP. Extensão recebida: " . $extension);
                    }

                    // Valida tamanho
                    if ($file["size"] > $maxSize) {
                        throw new \Exception("Arquivo muito grande. Tamanho máximo: 5MB. Tamanho recebido: " . round($file["size"] / 1024 / 1024, 2) . "MB");
                    }

                    // Verifica se o arquivo temporário existe
                    if (!file_exists($file["tmp_name"])) {
                        throw new \Exception("Arquivo temporário não encontrado");
                    }

                    // Verifica se é realmente um arquivo enviado
                    if (!is_uploaded_file($file["tmp_name"])) {
                        throw new \Exception("Arquivo inválido ou não foi enviado via POST");
                    }

                    $fileName = "avatar_" . $_SESSION["user_id"] . "_" . time() . "." . $extension;
                    $filePath = $uploadDir . $fileName;

                    // Move o arquivo
                    if (!move_uploaded_file($file["tmp_name"], $filePath)) {
                        $errorMsg = "Erro ao mover arquivo. ";
                        $errorMsg .= "Temp: " . $file["tmp_name"] . ", ";
                        $errorMsg .= "Destino: " . $filePath . ", ";
                        $errorMsg .= "Writable: " . (is_writable($uploadDir) ? "SIM" : "NÃO");
                        throw new \Exception($errorMsg);
                    }

                    // Define permissões do arquivo
                    chmod($filePath, 0644);

                    $avatarPath = "/uploads/avatars/" . $fileName;

                    // Remove avatar antigo se existir
                    $stmt = $db->prepare("SELECT avatar_path FROM users WHERE id = ?");
                    $stmt->execute([$_SESSION["user_id"]]);
                    $oldUser = $stmt->fetch();
                    if ($oldUser && $oldUser["avatar_path"]) {
                        $oldPath = $rootPath . "/public" . $oldUser["avatar_path"];
                        if (file_exists($oldPath) && is_file($oldPath)) {
                            unlink($oldPath);
                        }
                    }
                }
            } catch (\Exception $uploadError) {
                error_log("Erro no processamento de avatar: " . $uploadError->getMessage());
                error_log("Stack trace: " . $uploadError->getTraceAsString());
                
                $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
                $stmt->execute([$_SESSION["user_id"]]);
                $user = $stmt->fetch();

                View::render("profile/edit.twig", [
                    "title" => "Editar Perfil - " . $guild["name"],
                    "guild" => $guild,
                    "user" => $user,
                    "guildSlug" => $guildSlug,
                    "error" => Config::get("app.debug", false) ? "Erro no processamento da imagem: " . $uploadError->getMessage() : "Erro ao processar a imagem. Tente novamente.",
                ]);
                return;
            }

            // Normaliza status_message (NULL se vazio)
            $statusMessageFinal = !empty($statusMessage) ? $statusMessage : null;

            if ($avatarPath) {
                $stmt = $db->prepare("UPDATE users SET username = ?, status_message = ?, class = ?, user_status = ?, avatar_path = ? WHERE id = ?");
                $result = $stmt->execute([$username, $statusMessageFinal, $class, $userStatus, $avatarPath, $_SESSION["user_id"]]);
            } else {
                $stmt = $db->prepare("UPDATE users SET username = ?, status_message = ?, class = ?, user_status = ? WHERE id = ?");
                $result = $stmt->execute([$username, $statusMessageFinal, $class, $userStatus, $_SESSION["user_id"]]);
            }

            if (!$result) {
                throw new \Exception("Erro ao atualizar banco de dados: " . implode(", ", $stmt->errorInfo()));
            }

            $_SESSION["username"] = $username;

            header("Location: /" . $guildSlug . "/dashboard?profile_updated=1");
            exit;
        } catch (\Exception $e) {
            $errorMsg = "Erro ao salvar perfil: " . $e->getMessage();
            error_log($errorMsg);
            error_log("Stack trace: " . $e->getTraceAsString());
            
            $isDebug = Config::get("app.debug", false);
            
            try {
                $db = Database::getConnection();
                $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
                $stmt->execute([$guildSlug]);
                $guild = $stmt->fetch();
                
                $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
                $stmt->execute([$_SESSION["user_id"]]);
                $user = $stmt->fetch();

                View::render("profile/edit.twig", [
                    "title" => "Editar Perfil - " . $guild["name"],
                    "guild" => $guild,
                    "user" => $user,
                    "guildSlug" => $guildSlug,
                    "error" => $isDebug ? $errorMsg : "Erro ao salvar perfil. Tente novamente.",
                ]);
            } catch (\Exception $renderError) {
                http_response_code(500);
                echo "Erro interno: " . ($isDebug ? $errorMsg . " - Render Error: " . $renderError->getMessage() : "Erro ao processar requisição");
                exit;
            }
        }
    }

    public function view(string $guildSlug, string $userId): void
    {
        if (!isset($_SESSION["user_id"]) || !isset($_SESSION["guild_slug"]) || $_SESSION["guild_slug"] !== $guildSlug) {
            header("Location: /" . $guildSlug . "/login");
            exit;
        }

        $db = Database::getConnection();
        
        $stmt = $db->prepare("SELECT * FROM guilds WHERE slug = ?");
        $stmt->execute([$guildSlug]);
        $guild = $stmt->fetch();

        if (!$guild) {
            http_response_code(404);
            View::render("errors/404.twig", ["title" => "Guilda não encontrada"]);
            return;
        }

        $userIdInt = (int) $userId;
        
        // Verifica se a tabela lines existe e se tem os campos necessários
        $hasLinesTable = false;
        $hasLineFields = false;
        try {
            $checkTable = $db->query("SHOW TABLES LIKE 'lines'");
            if ($checkTable->fetch()) {
                $hasLinesTable = true;
                // Verifica se o campo rank existe
                $checkRank = $db->query("SHOW COLUMNS FROM `lines` LIKE 'rank'");
                if ($checkRank->fetch()) {
                    $hasLineFields = true;
                }
            }
        } catch (\Exception $e) {
            $hasLinesTable = false;
            $hasLineFields = false;
        }
        
        if ($hasLinesTable && $hasLineFields) {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, l.name as line_name, l.logo_path as line_logo, l.color as line_color, l.rank as line_rank, l.points as line_points, l.victories as line_victories, l.trophies as line_trophies FROM users u LEFT JOIN ranks r ON u.rank_id = r.id LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ? AND u.guild_id = ?");
        } elseif ($hasLinesTable) {
            // Tabela existe mas não tem os campos novos - usa apenas campos antigos
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, l.name as line_name, l.logo_path as line_logo, l.color as line_color, NULL as line_rank, NULL as line_points, NULL as line_victories, NULL as line_trophies FROM users u LEFT JOIN ranks r ON u.rank_id = r.id LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ? AND u.guild_id = ?");
        } else {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, NULL as line_name, NULL as line_logo, NULL as line_color, NULL as line_rank, NULL as line_points, NULL as line_victories, NULL as line_trophies FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ? AND u.guild_id = ?");
        }
        $stmt->execute([$userIdInt, $guild["id"]]);
        $profileUser = $stmt->fetch();

        if (!$profileUser) {
            http_response_code(404);
            View::render("errors/404.twig", ["title" => "Usuário não encontrado"]);
            return;
        }

        if ($hasLinesTable) {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, l.name as line_name, l.logo_path as line_logo, l.color as line_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id LEFT JOIN `lines` l ON u.line_id = l.id WHERE u.id = ?");
        } else {
            $stmt = $db->prepare("SELECT u.*, r.name as rank_name, r.color as rank_color, NULL as line_name, NULL as line_logo, NULL as line_color FROM users u LEFT JOIN ranks r ON u.rank_id = r.id WHERE u.id = ?");
        }
        $stmt->execute([$_SESSION["user_id"]]);
        $currentUser = $stmt->fetch();

        View::render("profile/view.twig", [
            "title" => $profileUser["username"] . " - " . $guild["name"],
            "guild" => $guild,
            "user" => $currentUser,
            "profileUser" => $profileUser,
        ]);
    }
}
