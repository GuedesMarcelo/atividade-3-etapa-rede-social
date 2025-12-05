<?php
require_once __DIR__.'/database.php';
session_start();

$erro = '';
$logoFoto = 'https://ui-avatars.com/api/?name='.urlencode('MINHA REDE SOCIAL').'&background=0b3866&color=fff&size=32';
try {
    $logoStmt = $pdo->query("SELECT foto FROM usuarios WHERE nome LIKE '%Marcelo%' OR usuario LIKE '%Marcelo%' ORDER BY id ASC LIMIT 1");
    $logoRow = $logoStmt->fetch();
    if ($logoRow && !empty($logoRow['foto'])) {
        $logoFoto = $logoRow['foto'];
    }
    if ($logoFoto === '' || strpos($logoFoto, 'ui-avatars.com') !== false) {
        $marceloPath = 'imagem/MARCELO.jpg';
        if (file_exists(__DIR__.'/'.$marceloPath)) {
            $logoFoto = $marceloPath;
        }
    }
} catch (Throwable $e) { }
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if ($email && $senha) {
        $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($senha, $user['senha'])) {
            $_SESSION['usuario'] = [
                'id'     => $user['id'],
                'nome'   => $user['nome'],
                'usuario'=> $user['usuario'],
                'foto'   => $user['foto']
            ];
            header('Location: feed.php');
            exit;
        }
        $erro = 'E-mail ou senha incorretos.';
    } else {
        $erro = 'Preencha ambos os campos.';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Entrar</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container-fluid">
        <span class="navbar-brand mb-0 h1 d-flex align-items-center">
            <img src="<?= htmlspecialchars($logoFoto) ?>" alt="Logo" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;">
            <span class="d-none d-sm-inline">MINHA REDE SOCIAL</span>
            <span class="d-sm-none">REDE SOCIAL</span>
        </span>
        <div class="ms-auto d-flex align-items-center gap-2">
            <a class="btn btn-sm btn-light" href="cadastro.php">Cadastrar</a>
        </div>
    </div>
</nav>
<div class="container mt-3 mt-md-5 px-3 px-md-4" style="max-width: 400px">
    <h3 class="mb-4 text-center text-md-start">Entrar</h3>

    <?php if (!empty($_SESSION['flash_sucesso'])): ?>
        <div class="alert alert-success" role="alert" aria-live="polite">
            <?= htmlspecialchars($_SESSION['flash_sucesso']); unset($_SESSION['flash_sucesso']); ?>
        </div>
    <?php endif; ?>

    <?php if ($erro): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($erro) ?></div>
    <?php endif; ?>

    <form method="post" novalidate>
        <div class="mb-3">
            <label class="form-label">E-mail</label>
            <input class="form-control" name="email" type="email" required autofocus>
        </div>
        <div class="mb-3">
            <label class="form-label">Senha</label>
            <div class="input-group">
                <input id="senha" class="form-control" name="senha" type="password" required>
                <button class="btn btn-outline-secondary" type="button" id="toggleSenha">Mostrar</button>
            </div>
        </div>
        <button class="btn btn-primary w-100">Entrar</button>
        <div class="text-center mt-3">
            <a href="cadastro.php">Criar nova conta</a>
        </div>
    </form>
</div>
<script>
const senha = document.getElementById('senha');
document.getElementById('toggleSenha').addEventListener('click', ()=>{
  senha.type = senha.type === 'password' ? 'text' : 'password';
});
</script>
</body>
</html>
