<?php

$DB_HOST = 'localhost';
$DB_NAME = 'rede_social';
$DB_USER = 'root';
$DB_PASS = '';
$DB_PORT = '';

$isRemote = ($DB_HOST !== 'localhost' && $DB_HOST !== '127.0.0.1');

try {
    $portsToTry = [$DB_PORT];
    if (!$isRemote) {
        $portsToTry = [3306, 3307];
    }

    $pdo = null;
    $lastErr = null;
    foreach ($portsToTry as $port) {
        try {
            if ($isRemote) {
                $dsn = "mysql:host=$DB_HOST;port=$port;dbname=$DB_NAME;charset=utf8mb4";
            } else {
                $dsn = "mysql:host=$DB_HOST;port=$port;charset=utf8mb4";
            }
            
            $pdo = new PDO($dsn, $DB_USER, $DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            
            if (!$isRemote) {
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `$DB_NAME`");
            }
            break;
        } catch (PDOException $e) {
            $lastErr = $e;
            $pdo = null;
        }
    }
    
    if (!$pdo) {
        $msg = 'Não foi possível conectar ao MySQL';
        $msg .= ' em ' . $DB_HOST . ' nas portas ' . implode('/', $portsToTry);
        $msg .= '. Erro: ' . ($lastErr ? $lastErr->getMessage() : 'desconhecido');
        throw new PDOException($msg);
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS usuarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nome VARCHAR(255) NOT NULL,
        usuario VARCHAR(64) NOT NULL UNIQUE,
        email VARCHAR(255) NOT NULL UNIQUE,
        senha VARCHAR(255) NOT NULL,
        nascimento DATE NULL,
        sexo VARCHAR(10) NULL,
        foto VARCHAR(255) NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS seguidores (
        follower_id INT UNSIGNED NOT NULL,
        followed_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_follow (follower_id, followed_id),
        CONSTRAINT fk_seguidores_follower FOREIGN KEY (follower_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        CONSTRAINT fk_seguidores_followed FOREIGN KEY (followed_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS posts (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        conteudo TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS likes (
        user_id INT UNSIGNED NOT NULL,
        post_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_like (user_id, post_id),
        CONSTRAINT fk_likes_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        CONSTRAINT fk_likes_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS comentarios (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        post_id INT UNSIGNED NOT NULL,
        user_id INT UNSIGNED NOT NULL,
        texto TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_comentarios_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
        CONSTRAINT fk_comentarios_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $colCheck = $pdo->prepare("SELECT COUNT(*) AS c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'comentarios' AND COLUMN_NAME = 'parent_id'");
    $colCheck->execute();
    if ((int)$colCheck->fetch()['c'] === 0) {
        $pdo->exec("ALTER TABLE comentarios ADD COLUMN parent_id INT UNSIGNED NULL");
        try { $pdo->exec("ALTER TABLE comentarios ADD CONSTRAINT fk_comentarios_parent FOREIGN KEY (parent_id) REFERENCES comentarios(id) ON DELETE CASCADE"); } catch (PDOException $e) { }
    }

    $pdo->exec("CREATE TABLE IF NOT EXISTS comentario_likes (
        user_id INT UNSIGNED NOT NULL,
        comentario_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_com_like (user_id, comentario_id),
        CONSTRAINT fk_com_like_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        CONSTRAINT fk_com_like_com FOREIGN KEY (comentario_id) REFERENCES comentarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS reposts (
        user_id INT UNSIGNED NOT NULL,
        post_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_repost (user_id, post_id),
        CONSTRAINT fk_reposts_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        CONSTRAINT fk_reposts_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS comentario_reposts (
        user_id INT UNSIGNED NOT NULL,
        comentario_id INT UNSIGNED NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uniq_com_repost (user_id, comentario_id),
        CONSTRAINT fk_com_repost_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        CONSTRAINT fk_com_repost_com FOREIGN KEY (comentario_id) REFERENCES comentarios(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS mensagens (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        remetente_id INT UNSIGNED NOT NULL,
        destinatario_id INT UNSIGNED NOT NULL,
        conteudo TEXT NOT NULL,
        lida TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_msg_remetente FOREIGN KEY (remetente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        CONSTRAINT fk_msg_destinatario FOREIGN KEY (destinatario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        INDEX idx_msg_users (remetente_id, destinatario_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS imagens (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NULL,
        post_id INT UNSIGNED NULL,
        comentario_id INT UNSIGNED NULL,
        mensagem_id INT UNSIGNED NULL,
        tipo VARCHAR(32) NULL,
        path VARCHAR(255) NULL,
        mime VARCHAR(64) NULL,
        dados LONGBLOB NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_img_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE SET NULL,
        CONSTRAINT fk_img_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE SET NULL,
        CONSTRAINT fk_img_com FOREIGN KEY (comentario_id) REFERENCES comentarios(id) ON DELETE SET NULL,
        CONSTRAINT fk_img_msg FOREIGN KEY (mensagem_id) REFERENCES mensagens(id) ON DELETE SET NULL,
        INDEX idx_img_user (user_id),
        INDEX idx_img_post (post_id),
        INDEX idx_img_com (comentario_id),
        INDEX idx_img_msg (mensagem_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $pdo->exec("CREATE TABLE IF NOT EXISTS tarefas (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id INT UNSIGNED NOT NULL,
        titulo VARCHAR(255) NOT NULL,
        descricao TEXT NULL,
        status VARCHAR(20) NOT NULL DEFAULT 'Pendente',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP NULL DEFAULT NULL,
        CONSTRAINT fk_tarefas_user FOREIGN KEY (user_id) REFERENCES usuarios(id) ON DELETE CASCADE,
        INDEX idx_tarefas_user (user_id),
        INDEX idx_tarefas_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
} catch (PDOException $e) {
    die('Erro ao conectar com MySQL: ' . $e->getMessage());
}
?>
