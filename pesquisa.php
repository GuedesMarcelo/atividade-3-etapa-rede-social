<?php
require_once __DIR__.'/database.php';
session_start();
if (!isset($_SESSION['usuario']['id'])) {
    header('Location: index.php');
    exit;
}

// Logo: preferir foto do usuário "Marcelo" se existir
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

if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));

$meu = $_SESSION['usuario'];
$me_id = (int)$meu['id'];
$mensagem = '';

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

// logout
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) die('CSRF');
    $target_id = (int)($_POST['target_id'] ?? 0);
    if ($target_id > 0 && $target_id !== $me_id) {
        if (isset($_POST['seguir'])) {
            $stmt = $pdo->prepare('INSERT IGNORE INTO seguidores (follower_id, followed_id) VALUES (?, ?)');
            $stmt->execute([$me_id, $target_id]);
            $mensagem = 'Agora você segue esse usuário.';
        } elseif (isset($_POST['deixar'])) {
            $stmt = $pdo->prepare('DELETE FROM seguidores WHERE follower_id=? AND followed_id=?');
            $stmt->execute([$me_id, $target_id]);
            $mensagem = 'Você deixou de seguir esse usuário.';
        }
    }
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like = '%'.$q.'%';
    $stmt = $pdo->prepare('SELECT id,nome,usuario,foto FROM usuarios WHERE (nome LIKE ? OR usuario LIKE ?) AND id <> ? ORDER BY nome ASC LIMIT 50');
    $stmt->execute([$like, $like, $me_id]);
} else {
    $stmt = $pdo->prepare('SELECT id,nome,usuario,foto FROM usuarios WHERE id <> ? ORDER BY created_at DESC LIMIT 20');
    $stmt->execute([$me_id]);
}
$usuarios = $stmt->fetchAll();

$followingStmt = $pdo->prepare('SELECT followed_id FROM seguidores WHERE follower_id=?');
$followingStmt->execute([$me_id]);
$following = array_map(fn($r)=> (int)$r['followed_id'], $followingStmt->fetchAll());
$seguindo = array_flip($following);

// auxiliar: sugestões por nomes/usuários parecidos (Levenshtein)
function sim_score($a, $b) {
    $a = strtolower($a ?? '');
    $b = strtolower($b ?? '');
    if ($a === '' || $b === '') return 0.0;
    $d = levenshtein($a, $b);
    $max = max(strlen($a), strlen($b));
    return $max > 0 ? max(0.0, 1.0 - ($d / $max)) : 0.0;
}

$sugestoes = [];
if ($q !== '') {
    $candStmt = $pdo->prepare('SELECT id,nome,usuario,foto FROM usuarios WHERE id <> ? LIMIT 200');
    $candStmt->execute([$me_id]);
    $cands = $candStmt->fetchAll();
    $idsResultados = array_flip(array_map(fn($u)=> (int)$u['id'], $usuarios));
    foreach ($cands as $c) {
        $idc = (int)$c['id'];
        if (isset($idsResultados[$idc])) continue; // já está nos resultados
        $score = max(sim_score($c['nome'], $q), sim_score($c['usuario'], $q));
        if ($score >= 0.4) { // parecidos o suficiente
            $c['score'] = $score;
            $sugestoes[] = $c;
        }
    }
    usort($sugestoes, fn($a,$b)=> $b['score'] <=> $a['score']);
    $sugestoes = array_slice($sugestoes, 0, 5);
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pesquisar Usuários</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .avatar { width: 40px; height: 40px; object-fit: cover; }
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
            .avatar { width: 32px; height: 32px; }
        }
    </style>
    </head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1 d-flex align-items-center">
            <img src="<?= htmlspecialchars($logoFoto) ?>" alt="Logo" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
            <span class="d-none d-sm-inline">MINHA REDE SOCIAL</span>
            <span class="d-sm-none">REDE SOCIAL</span>
        </span>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a class="btn btn-sm btn-light" href="feed.php">Feed</a>
            <a class="btn btn-sm btn-light d-none d-md-inline" href="perfil.php">Perfil</a>
            <form method="post" class="d-inline">
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                <input type="hidden" name="logout" value="1">
                <button class="btn btn-sm btn-outline-secondary">Sair</button>
            </form>
        </div>
    </div>
</nav>
<div class="container py-4">
    <div class="row justify-content-start">
        <aside class="col-12 col-md-4 col-lg-3 mb-3 px-0">
            <div class="card sidebar-card shadow-sm text-white">
                <div class="card-body text-center">
                    <h6 class="text-uppercase mb-2">MINHA REDE SOCIAL</h6>
                    <img src="<?= htmlspecialchars(photo_or_avatar($meu['foto'], $meu['nome'], 72)) ?>" alt="Minha foto" class="rounded-circle mb-2" width="72" height="72" style="object-fit: cover;">
                    <h6 class="mb-0"><?= htmlspecialchars($meu['nome']) ?></h6>
                    <small class="text-white-50">@<?= htmlspecialchars($meu['usuario']) ?></small>
                    <div class="d-grid gap-2 mt-3">
                        <a class="btn btn-sm btn-light" href="perfil.php">Perfil</a>
                        <a class="btn btn-sm btn-light" href="feed.php">Feed</a>
                    </div>
                    <form method="get" class="mt-3" autocomplete="off">
                        <div class="input-group input-group-sm">
                            <input class="form-control" name="q" placeholder="Pesquisar usuários..." value="<?= htmlspecialchars($q) ?>">
                            <button class="btn btn-light">Buscar</button>
                        </div>
                    </form>
                    <?php if ($q !== ''): ?>
                    <div class="mt-3 text-start">
                        <h6 class="text-white-50">Resultados rápidos</h6>
                        <?php $preview = array_slice($usuarios, 0, 5); ?>
                        <?php if (!$preview): ?>
                            <div class="text-white-50 small">Nenhum resultado.</div>
                        <?php else: ?>
                            <?php foreach ($preview as $u): ?>
                                <div class="d-flex align-items-center justify-content-between mb-2">
                                    <div class="d-flex align-items-center">
                    <img src="<?= htmlspecialchars(photo_or_avatar($u['foto'], $u['nome'], 32)) ?>" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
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
                        <input type="hidden" name="logout" value="1">
                        <button class="btn btn-sm btn-light">Sair</button>
                    </form>
                </div>
            </div>
        </aside>

        <main class="col-12 col-md-8 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h5 class="card-title">Resultados</h5>
                    <?php if ($mensagem): ?>
                        <div class="alert alert-success" role="alert" aria-live="polite"><?= htmlspecialchars($mensagem) ?></div>
                    <?php endif; ?>
                    <div class="small text-muted">Consulta: "<?= htmlspecialchars($q) ?>" • Total encontrados: <?= count($usuarios) ?></div>
                </div>
            </div>

            <div class="mt-3">
                <?php if (!$usuarios): ?>
                    <p class="text-muted">Nenhum usuário encontrado.</p>
                <?php else: ?>
                    <?php foreach ($usuarios as $u): ?>
                        <div class="card mb-2">
                            <div class="card-body d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center">
                                    <img src="<?= htmlspecialchars($u['foto'] ?: ('https://ui-avatars.com/api/?name='.urlencode($u['nome']).'&background=0b3866&color=fff&size=40')) ?>" class="rounded-circle me-3 avatar" alt="Foto">
                                    <div>
                                        <strong><?= htmlspecialchars($u['nome']) ?></strong>
                                        <div class="text-muted">@<?= htmlspecialchars($u['usuario']) ?></div>
                                    </div>
                                </div>
                                <form method="post" class="d-inline">
                                    <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                    <input type="hidden" name="target_id" value="<?= (int)$u['id'] ?>">
                                    <?php if (isset($seguindo[(int)$u['id']])): ?>
                                        <button class="btn btn-outline-secondary btn-sm" name="deixar">Deixar de seguir</button>
                                    <?php else: ?>
                                        <button class="btn btn-primary btn-sm" name="seguir">Seguir</button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if ($q !== '' && $sugestoes): ?>
            <div class="card mt-3">
                <div class="card-body">
                    <h6 class="card-title">Sugestões parecidas</h6>
                    <?php foreach ($sugestoes as $s): ?>
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <div class="d-flex align-items-center">
                                <img src="<?= htmlspecialchars($s['foto'] ?: ('https://ui-avatars.com/api/?name='.urlencode($s['nome']).'&background=0b3866&color=fff&size=40')) ?>" class="rounded-circle me-3 avatar" alt="Foto">
                                <div>
                                    <strong><?= htmlspecialchars($s['nome']) ?></strong>
                                    <div class="text-muted">@<?= htmlspecialchars($s['usuario']) ?></div>
                                </div>
                            </div>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
                                <input type="hidden" name="target_id" value="<?= (int)$s['id'] ?>">
                                <?php if (isset($seguindo[(int)$s['id']])): ?>
                                    <button class="btn btn-outline-secondary btn-sm" name="deixar">Deixar de seguir</button>
                                <?php else: ?>
                                    <button class="btn btn-primary btn-sm" name="seguir">Seguir</button>
                                <?php endif; ?>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
