<?php
require_once __DIR__.'/database.php';
session_start();
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
if (!isset($_SESSION['usuario']['id'])) {
    header('Location: index.php'); exit;
}

$id = $_SESSION['usuario']['id'];
$stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

function ui_avatar($name, $size) {
    return 'https://ui-avatars.com/api/?name='.urlencode($name).'&background=0b3866&color=fff&size='.$size;
}
function photo_or_avatar($path, $name, $size) {
    $p = trim((string)$path);
    if ($p !== '') {
        if (preg_match('#^https?://#', $p) || preg_match('#^(imagem\.php|/imagem\.php)#', $p)) return $p;
        $abs = __DIR__.'/'.$p;
        if (file_exists($abs)) return $p;
    }
    return ui_avatar($name, $size);
}

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_dados'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $novoNome = trim($_POST['nome'] ?? '');
    $novoUser = trim($_POST['usuario'] ?? '');
    if ($novoNome === '' || $novoUser === '') {
        $msg = 'Preencha nome e usuário.';
        } else {
        $check = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = ? AND id <> ?');
        $check->execute([$novoUser, $id]);
        if ($check->fetch()) {
            $msg = 'Nome de usuário já em uso.';
        } else {
            $upd = $pdo->prepare('UPDATE usuarios SET nome = ?, usuario = ? WHERE id = ?');
            $upd->execute([$novoNome, $novoUser, $id]);
            $_SESSION['usuario']['nome'] = $novoNome;
            $_SESSION['usuario']['usuario'] = $novoUser;
            header('Location: perfil.php'); exit;
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['foto'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    if ($_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['foto']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png'], true)) {
            $blob = @file_get_contents($tmp);
            $mime = $ext === 'png' ? 'image/png' : 'image/jpeg';
            try {
                $pdo->prepare('INSERT INTO imagens (user_id, tipo, path, mime, dados) VALUES (?,?,?,?,?)')
                    ->execute([$id, 'perfil', '', $mime, $blob]);
                $imgId = (int)$pdo->lastInsertId();
                $endpoint = 'imagem.php?id='.$imgId;
                $pdo->prepare('UPDATE usuarios SET foto = ? WHERE id = ?')->execute([$endpoint, $id]);
                $_SESSION['usuario']['foto'] = $endpoint;
                header('Location: perfil.php'); exit;
            } catch (Throwable $e) { }
        }
    }
    $msg = 'Imagem inválida.';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Meu perfil</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media (max-width: 767px) { 
            aside { display:none; } 
            .container { padding-left: 10px; padding-right: 10px; }
        }
        .sidebar-card { background: #0b3866; color: #fff; }
        .sidebar-card .form-control { background-color: #fff; color: #000; }
        .sidebar-card .btn-light, .sidebar-card .btn-outline-light { color: #0b3866; background-color: #fff; border-color: #fff; }
        .sidebar-card .text-white-50 { color: rgba(255,255,255,.6)!important; }
        @media (max-width: 576px) {
            .navbar-brand { font-size: 1rem; }
            .navbar-brand img { width: 24px !important; height: 24px !important; }
            .card-body { padding: 0.75rem; }
        }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1 d-flex align-items-center">
            <img src="<?= htmlspecialchars($_SESSION['usuario']['foto'] ?: ('https://ui-avatars.com/api/?name='.urlencode($_SESSION['usuario']['nome']).'&background=0b3866&color=fff&size=32')) ?>" alt="Logo" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
            <span class="d-none d-sm-inline">MINHA REDE SOCIAL</span>
            <span class="d-sm-none">REDE SOCIAL</span>
        </span>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a class="btn btn-sm btn-light" href="feed.php">Feed</a>
            <a class="btn btn-sm btn-light d-none d-md-inline" href="pesquisa.php">Pesquisar</a>
            <a class="btn btn-sm btn-outline-danger" href="logout.php">Sair</a>
        </div>
    </div>
</nav>
<div class="container py-4">
    <div class="row justify-content-start">
        <aside class="col-12 col-md-4 col-lg-3 mb-3 px-0">
            <div class="card sidebar-card shadow-sm text-white">
                <div class="card-body text-center">
                    <img src="<?= htmlspecialchars($_SESSION['usuario']['foto'] ?: ('https://ui-avatars.com/api/?name='.urlencode($_SESSION['usuario']['nome']).'&background=0b3866&color=fff&size=72')) ?>" class="rounded-circle mb-2" width="72" height="72" style="object-fit: cover;">
                    <h6 class="mb-0"><?= htmlspecialchars($_SESSION['usuario']['nome']) ?></h6>
                    <small class="text-white-50">@<?= htmlspecialchars($_SESSION['usuario']['usuario']) ?></small>
                    <div class="d-grid gap-2 mt-3">
                        <a class="btn btn-sm btn-light" href="feed.php">Feed</a>
                        <a class="btn btn-sm btn-light" href="pesquisa.php">Pesquisar</a>
                        <a class="btn btn-sm btn-light" href="logout.php">Sair</a>
                    </div>
                </div>
            </div>
        </aside>
        <main class="col-12 col-md-8 col-lg-6">
            <?php if ($msg): ?>
                <div class="alert alert-warning" role="alert" aria-live="polite"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body text-center p-4">
                    <img src="<?= htmlspecialchars(photo_or_avatar($user['foto'], $_SESSION['usuario']['nome'], 120)) ?>" class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                    <h4 class="mb-1"><?= htmlspecialchars($_SESSION['usuario']['nome']) ?></h4>
                    <p class="text-muted mb-3">@<?= htmlspecialchars($_SESSION['usuario']['usuario']) ?></p>
                    <p class="small mb-0">E-mail: <?= htmlspecialchars($user['email']) ?></p>
                    <p class="small">Nascimento: <?= htmlspecialchars($user['nascimento']) ?></p>

                    <form method="post" enctype="multipart/form-data" class="mt-3">
                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                        <label class="form-label" for="foto">Trocar foto</label>
                        <input id="foto" class="form-control mb-2" type="file" name="foto" accept=".jpg,.jpeg,.png" required>
                        <button class="btn btn-sm btn-primary" type="submit">Salvar imagem</button>
                    </form>
                    <hr>
                    <form method="post" class="mt-2 text-start">
                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                        <input type="hidden" name="atualizar_dados" value="1">
                        <div class="mb-2">
                            <label class="form-label">Nome</label>
                            <input class="form-control" name="nome" value="<?= htmlspecialchars($_SESSION['usuario']['nome']) ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Usuário</label>
                            <input class="form-control" name="usuario" value="<?= htmlspecialchars($_SESSION['usuario']['usuario']) ?>" required>
                        </div>
                        <button class="btn btn-sm btn-outline-secondary">Salvar dados</button>
                    </form>
                </div>
            </div>
        </main>
    </div>
</div>
</body>
</html>
