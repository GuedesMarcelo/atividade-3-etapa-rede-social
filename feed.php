<?php
require_once __DIR__.'/database.php';
session_start();
if (!isset($_SESSION['usuario']['id'])) {
    header('Location: index.php');
    exit;
}

$logoFoto = 'https://ui-avatars.com/api/?name='.urlencode('MINHA REDE SOCIAL').'&background=0b3866&color=fff&size=32';
try {
    $logoStmt = $pdo->query("SELECT foto FROM usuarios WHERE nome LIKE '%Marcelo%' OR usuario LIKE '%Marcelo%' ORDER BY id ASC LIMIT 1");
    $logoRow = $logoStmt->fetch();
    if ($logoRow && !empty($logoRow['foto'])) { $logoFoto = $logoRow['foto']; }
    if ($logoFoto === '' || strpos($logoFoto, 'ui-avatars.com') !== false) {
        $marceloPath = 'imagem/MARCELO.jpg';
        if (file_exists(__DIR__.'/'.$marceloPath)) {
            $logoFoto = $marceloPath;
        }
    }
} catch (Throwable $e) { }

$usuario      = $_SESSION['usuario'];
$user_id      = (int)$usuario['id'];
$nome         = $usuario['nome'];
$usuario_nome = $usuario['usuario'];
$foto         = $usuario['foto'];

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

function tempo_relativo($datetime) {
    $agora = new DateTime();
    $data = new DateTime($datetime);
    $diff = $agora->diff($data);
    
    if ($diff->y > 0) return $diff->y == 1 ? 'há 1 ano' : 'há ' . $diff->y . ' anos';
    if ($diff->m > 0) return $diff->m == 1 ? 'há 1 mês' : 'há ' . $diff->m . ' meses';
    if ($diff->d > 0) {
        if ($diff->d == 1) return 'ontem';
        if ($diff->d < 7) return 'há ' . $diff->d . ' dias';
        $semanas = floor($diff->d / 7);
        return $semanas == 1 ? 'há 1 semana' : 'há ' . $semanas . ' semanas';
    }
    if ($diff->h > 0) return $diff->h == 1 ? 'há 1 hora' : 'há ' . $diff->h . ' horas';
    if ($diff->i > 0) return $diff->i == 1 ? 'há 1 minuto' : 'há ' . $diff->i . ' minutos';
    return 'agora';
}

if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$erro_post = $sucesso_post = '';
$q = trim($_GET['q'] ?? '');

$followingStmt = $pdo->prepare('SELECT followed_id FROM seguidores WHERE follower_id=?');
$followingStmt->execute([$user_id]);
$following = array_map(fn($r)=> (int)$r['followed_id'], $followingStmt->fetchAll());
$seguindo = array_flip($following);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['seguir']) || isset($_POST['deixar']))) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $target_id = (int)($_POST['target_id'] ?? 0);
    if ($target_id > 0 && $target_id !== $user_id) {
        if (isset($_POST['seguir'])) {
            $stmt = $pdo->prepare('INSERT IGNORE INTO seguidores (follower_id, followed_id) VALUES (?, ?)');
            $stmt->execute([$user_id, $target_id]);
        } else {
            $stmt = $pdo->prepare('DELETE FROM seguidores WHERE follower_id=? AND followed_id=?');
            $stmt->execute([$user_id, $target_id]);
        }
    }
    $redir = $_SERVER['PHP_SELF'];
    if ($q !== '') $redir .= '?q='.urlencode($q);
    header('Location: '.$redir);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_post'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $conteudo = trim($_POST['conteudo'] ?? '');
    if ($conteudo === '') {
        $erro_post = 'Escreva algo antes de publicar';
    } elseif (mb_strlen($conteudo) > 280) {
        $erro_post = 'O texto é muito longo (máximo 280 caracteres)';
    } else {
        $stmt = $pdo->prepare('INSERT INTO posts (user_id, conteudo) VALUES (?, ?)');
        $stmt->execute([$user_id, htmlspecialchars($conteudo, ENT_QUOTES, 'UTF-8')]);
        $sucesso_post = 'Publicado com sucesso!';
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['curtir'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $post_id = (int)($_POST['post_id'] ?? 0);
    if ($post_id > 0) {
        $check = $pdo->prepare('SELECT 1 FROM likes WHERE user_id=? AND post_id=?');
        $check->execute([$user_id, $post_id]);
        if ($check->fetch()) {
            $del = $pdo->prepare('DELETE FROM likes WHERE user_id=? AND post_id=?');
            $del->execute([$user_id, $post_id]);
        } else {
            $ins = $pdo->prepare('INSERT INTO likes (user_id, post_id) VALUES (?, ?)');
            $ins->execute([$user_id, $post_id]);
        }
        header('Location: '.$_SERVER['PHP_SELF']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adicionar_comentario'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $post_id    = (int)($_POST['post_id'] ?? 0);
    $parent_id  = (int)($_POST['parent_id'] ?? 0);
    $texto      = trim($_POST['comentario_texto'] ?? '');
    if ($post_id > 0 && $texto !== '') {
        if ($parent_id > 0) {
            $stmt = $pdo->prepare('INSERT INTO comentarios (post_id, user_id, texto, parent_id) VALUES (?, ?, ?, ?)');
            $stmt->execute([$post_id, $user_id, htmlspecialchars($texto, ENT_QUOTES, 'UTF-8'), $parent_id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO comentarios (post_id, user_id, texto) VALUES (?, ?, ?)');
            $stmt->execute([$post_id, $user_id, htmlspecialchars($texto, ENT_QUOTES, 'UTF-8')]);
        }
        header('Location: '.$_SERVER['PHP_SELF']);
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['curtir_comentario'])) {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $comentario_id = (int)($_POST['comentario_id'] ?? 0);
    if ($comentario_id > 0) {
        $check = $pdo->prepare('SELECT 1 FROM comentario_likes WHERE user_id=? AND comentario_id=?');
        $check->execute([$user_id, $comentario_id]);
        if ($check->fetch()) {
            $del = $pdo->prepare('DELETE FROM comentario_likes WHERE user_id=? AND comentario_id=?');
            $del->execute([$user_id, $comentario_id]);
        } else {
            $ins = $pdo->prepare('INSERT INTO comentario_likes (user_id, comentario_id) VALUES (?, ?)');
            $ins->execute([$user_id, $comentario_id]);
        }
        header('Location: '.$_SERVER['PHP_SELF']);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Feed</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .card {
            border: none;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1) !important;
        }
        .btn-outline-danger:hover, .btn-danger {
            background-color: #dc3545;
            border-color: #dc3545;
        }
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
            <img src="<?= htmlspecialchars($logoFoto) ?>" alt="Logo" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
            <span class="d-none d-sm-inline">MINHA REDE SOCIAL</span>
            <span class="d-sm-none">REDE SOCIAL</span>
        </span>
        <div class="ms-auto d-flex align-items-center gap-2 gap-md-3">
            <img src="<?= htmlspecialchars(photo_or_avatar($foto, $nome, 36)) ?>" alt="Eu" class="rounded-circle d-none d-md-inline" width="36" style="object-fit: cover;">
            <span class="d-none d-lg-inline"><?= htmlspecialchars($nome) ?></span>
            <form method="post" class="d-inline">
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                <button class="btn btn-sm btn-outline-secondary" name="logout">Sair</button>
            </form>
        </div>
    </div>
</nav>

<div class="container py-4">
    <div class="row justify-content-start">
        <aside class="col-12 col-md-4 col-lg-3 mb-3 px-0">
            <div class="card sidebar-card shadow-sm text-white">
                <div class="card-body text-center">
                    <img src="<?= htmlspecialchars(photo_or_avatar($foto, $nome, 72)) ?>" class="rounded-circle mb-2" width="72" height="72" style="object-fit: cover;">
                    <h6 class="mb-0"><?= htmlspecialchars($nome) ?></h6>
                    <small class="text-white-50">@<?= htmlspecialchars($usuario_nome) ?></small>
                    <div class="d-grid gap-2 mt-3">
                        <a class="btn btn-sm btn-light" href="perfil.php">Perfil</a>
                        <a class="btn btn-sm btn-light" href="pesquisa.php">Pesquisar</a>
                    </div>
                    <form method="get" action="<?= htmlspecialchars($_SERVER['PHP_SELF']) ?>" class="mt-3" autocomplete="off">
                        <div class="input-group input-group-sm">
                            <input class="form-control" name="q" placeholder="Pesquisar usuários..." value="<?= htmlspecialchars($q) ?>" autocomplete="off">
                            <button class="btn btn-light">Buscar</button>
                        </div>
                    </form>
                    <?php if ($q !== ''): ?>
                    <?php
                        $like = '%'.$q.'%';
                        $quick = $pdo->prepare('SELECT id,nome,usuario,foto FROM usuarios WHERE (nome LIKE ? OR usuario LIKE ?) AND id <> ? ORDER BY nome ASC LIMIT 5');
                        $quick->execute([$like, $like, $user_id]);
                        $rapidos = $quick->fetchAll();
                    ?>
                    <div class="mt-3 text-start">
                        <h6 class="text-white-50">Resultados rápidos</h6>
                        <?php if (!$rapidos): ?>
                            <div class="text-white-50 small">Nenhum resultado.</div>
                        <?php else: ?>
                            <?php foreach ($rapidos as $u): ?>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center">
                    <img src="<?= htmlspecialchars($u['foto'] ?: ('https://ui-avatars.com/api/?name='.urlencode($u['nome']).'&background=0b3866&color=fff&size=32')) ?>" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
                                        <div>
                                            <strong class="text-white"><?= htmlspecialchars($u['nome']) ?></strong>
                                            <div class="text-white-50 small">@<?= htmlspecialchars($u['usuario']) ?></div>
                                        </div>
                                    </div>
                                    <form method="post" class="d-inline">
                                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                        <input type="hidden" name="target_id" value="<?= (int)$u['id'] ?>">
                                        <?php if (isset($seguindo[(int)$u['id']])): ?>
                                            <button class="btn btn-sm btn-outline-light" name="deixar">Deixar</button>
                                        <?php else: ?>
                                            <button class="btn btn-sm btn-light" name="seguir">Seguir</button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    <form method="post" class="mt-3">
                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                        <button class="btn btn-sm btn-light" name="logout">Sair</button>
                    </form>
                </div>
            </div>
        </aside>

        <main class="col-12 col-md-8 col-lg-6">
    <!-- novo post -->
    <div class="card mb-4">
        <div class="card-body">
            <?php if ($erro_post): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($erro_post) ?></div>
            <?php endif; ?>
            <?php if ($sucesso_post): ?>
                <div class="alert alert-success"><?= htmlspecialchars($sucesso_post) ?></div>
            <?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                <div class="d-flex align-items-start gap-2">
                    <img src="<?= htmlspecialchars(photo_or_avatar($foto, $nome, 40)) ?>" class="rounded-circle flex-shrink-0" width="40" height="40" style="object-fit: cover; border: 2px solid #e9ecef;">
                    <div class="flex-grow-1">
                        <textarea class="form-control mb-2" name="conteudo" rows="3" maxlength="280" placeholder="O que você está pensando?" required style="resize: none;"></textarea>
                        <div class="d-flex justify-content-between align-items-center">
                            <small class="text-muted">Máximo 280 caracteres</small>
                            <button class="btn btn-primary" name="novo_post" type="submit">Publicar</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- posts de todos os usuários -->
    <?php
        // Mostra TODOS os posts de TODOS os usuários
        $sql = "SELECT p.id, p.conteudo, p.created_at, u.nome, u.usuario, u.foto, u.id as user_id
                FROM posts p
                JOIN usuarios u ON u.id = p.user_id
                ORDER BY p.created_at DESC, p.id DESC
                LIMIT 50";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $posts = $stmt->fetchAll();
        
        if (empty($posts)):
    ?>
        <div class="card mb-3">
            <div class="card-body text-center text-muted py-5">
                <p class="mb-0">Ainda não há posts por aqui... Seja o primeiro a compartilhar algo!</p>
            </div>
        </div>
    <?php
        endif;
        
        foreach ($posts as $p):
            // Verifica se o usuário curtiu este post
            $userLikedPost = $pdo->prepare('SELECT 1 FROM likes WHERE user_id=? AND post_id=?');
            $userLikedPost->execute([$user_id, $p['id']]);
            $curtiu = (bool)$userLikedPost->fetch();
            
            $likeCount = $pdo->prepare('SELECT COUNT(*) AS c FROM likes WHERE post_id=?');
            $likeCount->execute([$p['id']]);
            $curtidas = (int)$likeCount->fetch()['c'];

            $comments = $pdo->prepare('SELECT c.id, c.parent_id, c.texto, c.created_at, u.nome, u.usuario, u.foto FROM comentarios c JOIN usuarios u ON u.id=c.user_id WHERE c.post_id=? ORDER BY c.id ASC');
            $comments->execute([$p['id']]);
            $allComments = $comments->fetchAll();
            $comentarios = array_filter($allComments, fn($r)=> empty($r['parent_id']));
    ?>
        <div class="card mb-3 shadow-sm">
            <div class="card-body">
                <div class="d-flex align-items-center mb-3">
                    <img src="<?= htmlspecialchars(photo_or_avatar($p['foto'], $p['nome'], 40)) ?>" class="rounded-circle me-2" width="40" height="40" style="object-fit: cover; border: 2px solid #e9ecef;">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2">
                            <strong class="mb-0"><?= htmlspecialchars($p['nome']) ?></strong>
                            <?php if ((int)$p['user_id'] === $user_id): ?>
                                <span class="badge bg-secondary" style="font-size: 0.65rem;">Você</span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted">@<?= htmlspecialchars($p['usuario']) ?> · <?= tempo_relativo($p['created_at']) ?></small>
                    </div>
                </div>
                <p class="mb-3" style="line-height: 1.6; white-space: pre-wrap;"><?= nl2br(htmlspecialchars($p['conteudo'])) ?></p>
                <div class="d-flex align-items-center gap-3 border-top pt-2">
                    <form method="post" class="d-inline">
                        <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                        <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                        <button class="btn btn-sm <?= $curtiu ? 'btn-danger' : 'btn-outline-danger' ?>" name="curtir" type="submit">
                            <?= $curtiu ? '❤️' : '🤍' ?> 
                            <?php if ($curtidas > 0): ?>
                                <span class="ms-1"><?= $curtidas ?></span>
                            <?php endif; ?>
                        </button>
                    </form>
                    <span class="text-muted small">
                        <?php 
                        $numComentarios = count($comentarios);
                        if ($numComentarios == 0) {
                            echo 'Nenhum comentário';
                        } elseif ($numComentarios == 1) {
                            echo '1 comentário';
                        } else {
                            echo $numComentarios . ' comentários';
                        }
                        ?>
                    </span>
                </div>

                <!-- comentários -->
                <?php if ($comentarios): ?>
                    <div class="mt-3 pt-3 border-top">
                        <?php foreach ($comentarios as $c): ?>
                            <?php
                                $comLikeCount = $pdo->prepare('SELECT COUNT(*) AS c FROM comentario_likes WHERE comentario_id=?');
                                $comLikeCount->execute([$c['id']]);
                                $comCurtidas = (int)$comLikeCount->fetch()['c'];

                                $userLiked = $pdo->prepare('SELECT 1 FROM comentario_likes WHERE comentario_id=? AND user_id=?');
                                $userLiked->execute([$c['id'], $user_id]);
                                $liked = (bool)$userLiked->fetch();

                                $replies = array_filter($allComments, fn($r)=> (int)$r['parent_id'] === (int)$c['id']);
                            ?>
                            <div class="mb-3">
                                <div class="d-flex align-items-start">
                                    <img src="<?= htmlspecialchars(photo_or_avatar($c['foto'], $c['nome'], 32)) ?>" class="rounded-circle me-2 flex-shrink-0" width="32" height="32" style="object-fit: cover;">
                                    <div class="flex-grow-1">
                                        <div class="bg-light rounded p-2 mb-1">
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <strong class="small"><?= htmlspecialchars($c['nome']) ?></strong>
                                                <small class="text-muted">@<?= htmlspecialchars($c['usuario']) ?></small>
                                                <small class="text-muted ms-auto"><?= tempo_relativo($c['created_at']) ?></small>
                                            </div>
                                            <p class="mb-0 small" style="line-height: 1.5;"><?= nl2br(htmlspecialchars($c['texto'])) ?></p>
                                        </div>
                                        <div class="d-flex align-items-center gap-2 ms-2">
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                                <input type="hidden" name="comentario_id" value="<?= (int)$c['id'] ?>">
                                                <button class="btn btn-sm p-0 border-0 bg-transparent <?= $liked ? 'text-primary' : 'text-muted' ?>" name="curtir_comentario" type="submit" style="font-size: 0.75rem;">
                                                    👍
                                                    <?php if ($comCurtidas > 0): ?>
                                                        <span class="ms-1"><?= $comCurtidas ?></span>
                                                    <?php endif; ?>
                                                </button>
                                            </form>
                                        </div>
                                        
                                        <!-- respostas -->
                                        <?php if ($replies): ?>
                                            <div class="mt-2 ms-3">
                                                <?php foreach ($replies as $r): ?>
                                                    <div class="mb-2 d-flex align-items-start">
                                                        <img src="<?= htmlspecialchars(photo_or_avatar($r['foto'], $r['nome'], 24)) ?>" class="rounded-circle me-2 flex-shrink-0" width="24" height="24" style="object-fit: cover;">
                                                        <div class="flex-grow-1">
                                                            <div class="bg-white border rounded p-2">
                                                                <div class="d-flex align-items-center gap-2 mb-1">
                                                                    <strong class="small" style="font-size: 0.7rem;"><?= htmlspecialchars($r['nome']) ?></strong>
                                                                    <small class="text-muted" style="font-size: 0.65rem;">@<?= htmlspecialchars($r['usuario']) ?></small>
                                                                    <small class="text-muted ms-auto" style="font-size: 0.65rem;"><?= tempo_relativo($r['created_at']) ?></small>
                                                                </div>
                                                                <p class="mb-0" style="font-size: 0.75rem; line-height: 1.4;"><?= nl2br(htmlspecialchars($r['texto'])) ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                        
                                        <!-- responder -->
                                        <form method="post" class="mt-2 ms-2">
                                            <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                            <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                                            <input type="hidden" name="parent_id" value="<?= (int)$c['id'] ?>">
                                            <div class="input-group input-group-sm">
                                                <input class="form-control form-control-sm" name="comentario_texto" placeholder="Responder..." required>
                                                <button class="btn btn-outline-secondary btn-sm" name="adicionar_comentario" type="submit">Enviar</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- adicionar comentário -->
                <form method="post" class="mt-3 pt-3 border-top">
                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                    <input type="hidden" name="post_id" value="<?= $p['id'] ?>">
                    <div class="d-flex align-items-center gap-2">
                        <img src="<?= htmlspecialchars(photo_or_avatar($foto, $nome, 32)) ?>" class="rounded-circle flex-shrink-0" width="32" height="32" style="object-fit: cover;">
                        <div class="input-group input-group-sm flex-grow-1">
                            <input class="form-control" name="comentario_texto" placeholder="Escreva um comentário..." required>
                            <button class="btn btn-primary" name="adicionar_comentario" type="submit">Comentar</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
        </main>
</div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
