<?php
require_once __DIR__.'/database.php';


function not_found() {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Imagem não encontrada';
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$userId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$tipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';

try {
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT mime, dados FROM imagens WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row || empty($row['dados'])) not_found();
        $mime = $row['mime'] ?: 'application/octet-stream';
        header('Content-Type: '.$mime);
        header('Cache-Control: public, max-age=86400');
        echo $row['dados'];
        exit;
    }
    if ($userId > 0 && $tipo !== '') {
        $stmt = $pdo->prepare('SELECT mime, dados FROM imagens WHERE user_id=? AND tipo=? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$userId, $tipo]);
        $row = $stmt->fetch();
        if (!$row || empty($row['dados'])) not_found();
        $mime = $row['mime'] ?: 'application/octet-stream';
        header('Content-Type: '.$mime);
        header('Cache-Control: public, max-age=86400');
        echo $row['dados'];
        exit;
    }
} catch (Throwable $e) {
    not_found();
}

not_found();
?>
