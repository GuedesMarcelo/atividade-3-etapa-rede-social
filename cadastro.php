<?php
require_once __DIR__.'/database.php';
session_start();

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

$erros = [];
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome       = trim($_POST['nome']      ?? '');
    $usuario    = trim($_POST['usuario']   ?? '');
    $email      = trim($_POST['email']     ?? '');
    $senha      = trim($_POST['senha']     ?? '');
    $confirma   = trim($_POST['confirma']  ?? '');
    $nascimento = trim($_POST['nascimento']?? '') ?: null;
    $sexo       = trim($_POST['sexo']      ?? '') ?: null;

    if ($nome === '' || $usuario === '' || $email === '' || $senha === '' || $confirma === '' || !$nascimento || !$sexo) {
        $erros[] = 'Preencha todos os campos obrigatórios.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erros[] = 'E-mail inválido.';
    }
    if ($senha !== $confirma) {
        $erros[] = 'As senhas não coincidem.';
    }
    if (strlen($senha) < 6 || !preg_match('/[A-Z]/', $senha) || !preg_match('/\d/', $senha)) {
        $erros[] = 'A senha deve ter no mínimo 6 caracteres, com pelo menos 1 letra maiúscula e 1 número.';
    }

    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? OR usuario = ?');
    $stmt->execute([$email, $usuario]);
    if ($stmt->fetch()) {
        $erros[] = 'E-mail ou usuário já cadastrado.';
    }

    $foto = '';
    $imgBlob = null; $imgMime = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $tmp = $_FILES['foto']['tmp_name'];
        $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg','jpeg','png'], true)) {
            $imgBlob = @file_get_contents($tmp);
            $imgMime = $ext === 'png' ? 'image/png' : 'image/jpeg';
        }
    }
    if (!$foto) {
        $partes   = explode(' ', $nome);
        $iniciais = strtoupper(substr($partes[0],0,1).(isset($partes[1])?substr($partes[1],0,1):''));
        $foto     = 'https://ui-avatars.com/api/?name='.urlencode($iniciais).'&background=4F5B93&color=fff&size=100';
    }

    if (!$nascimento || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $nascimento)) {
        $erros[] = 'Data de nascimento inválida.';
    }
    if (!$sexo || !in_array($sexo, ['M','F','O'], true)) {
        $erros[] = 'Gênero inválido.';
    }

    if (!$erros) {
        $hash = password_hash($senha, PASSWORD_DEFAULT);
        if ($imgBlob && $imgMime) {
            try {
                $imgStmt = $pdo->prepare('INSERT INTO imagens (user_id, tipo, path, mime, dados) VALUES (?,?,?,?,?)');
                $imgStmt->execute([null, 'perfil', '', $imgMime, $imgBlob]);
                $newImgId = (int)$pdo->lastInsertId();
                $foto = 'imagem.php?id='.$newImgId;
            } catch (Throwable $e) { $foto = ''; }
        }
        $stmt = $pdo->prepare('INSERT INTO usuarios (nome,usuario,email,senha,nascimento,sexo,foto)
                               VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$nome,$usuario,$email,$hash,$nascimento,$sexo,$foto]);
        $userId = (int)$pdo->lastInsertId();
        if (!empty($foto) && strpos($foto, 'imagem.php?id=') === 0) {
            $imgId = (int)substr($foto, strlen('imagem.php?id='));
            try {
                $pdo->prepare('UPDATE imagens SET user_id=? WHERE id=?')->execute([$userId, $imgId]);
            } catch (Throwable $e) { /* ignore */ }
        }
        $_SESSION['flash_sucesso'] = 'Cadastro realizado com sucesso! Faça login para continuar.';
        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-size: 16px; /* Evita zoom automático no iOS */
        }
        .container {
            width: 100%;
            max-width: 500px;
        }
        @media (max-width: 576px) {
            .container {
                padding-left: 15px;
                padding-right: 15px;
                margin-left: auto;
                margin-right: auto;
            }
            .navbar {
                padding: 0.5rem 1rem;
            }
            .navbar-brand {
                font-size: 0.9rem;
                margin-right: 0.5rem;
            }
            .navbar-brand img {
                width: 24px !important;
                height: 24px !important;
                margin-right: 0.25rem !important;
            }
            .navbar .btn {
                font-size: 0.875rem;
                padding: 0.25rem 0.5rem;
            }
            h3 {
                font-size: 1.5rem;
                margin-bottom: 1.5rem !important;
            }
            .form-label {
                font-size: 0.9rem;
                margin-bottom: 0.5rem;
            }
            .form-control, .form-select {
                font-size: 16px; /* Evita zoom no iOS */
                padding: 0.5rem 0.75rem;
            }
            .input-group .btn {
                font-size: 0.875rem;
                padding: 0.5rem 0.75rem;
                white-space: nowrap;
            }
            #pwHelp {
                font-size: 0.75rem;
                line-height: 1.5;
                margin-top: 0.5rem;
            }
            #pwHelp span {
                display: inline-block;
                margin-right: 0.25rem;
            }
            .btn-primary {
                font-size: 1rem;
                padding: 0.75rem;
                margin-top: 0.5rem;
            }
            .alert {
                font-size: 0.875rem;
                padding: 0.75rem;
                margin-bottom: 1rem;
            }
            .mb-3 {
                margin-bottom: 1rem !important;
            }
        }
        @media (max-width: 375px) {
            #pwHelp {
                font-size: 0.7rem;
            }
            #pwHelp span {
                display: block;
                margin-bottom: 0.25rem;
            }
            .navbar-brand span {
                font-size: 0.8rem;
            }
        }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
    <div class="container-fluid px-2 px-md-3">
        <span class="navbar-brand mb-0 h1 d-flex align-items-center flex-shrink-0">
            <img src="<?= htmlspecialchars($logoFoto) ?>" alt="Logo" class="rounded-circle me-1 me-md-2" width="32" height="32" style="object-fit: cover;">
            <span class="d-none d-sm-inline">MINHA REDE SOCIAL</span>
            <span class="d-sm-none">REDE SOCIAL</span>
        </span>
        <div class="ms-auto d-flex align-items-center">
            <a class="btn btn-sm btn-light" href="index.php">Entrar</a>
        </div>
    </div>
</nav>
<div class="container mt-3 mt-md-5 px-3 px-md-4">
    <h3 class="mb-4 text-center text-md-start">Criar conta</h3>

    <?php if ($erros): ?>
        <div class="alert alert-danger"><?= implode('<br>', $erros) ?></div>
    <?php endif; ?>
    <?php if ($sucesso): ?>
        <div class="alert alert-success"><?= htmlspecialchars($sucesso) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" novalidate>
        <div class="mb-3">
            <label class="form-label">Nome completo *</label>
            <input class="form-control" name="nome" value="<?= htmlspecialchars($_POST['nome']??'') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Nome de usuário *</label>
            <input class="form-control" name="usuario" value="<?= htmlspecialchars($_POST['usuario']??'') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">E-mail *</label>
            <input class="form-control" name="email" type="email" value="<?= htmlspecialchars($_POST['email']??'') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Senha *</label>
            <div class="input-group">
                <input id="senha" class="form-control" name="senha" type="password" required>
                <button class="btn btn-outline-secondary" type="button" id="toggleSenha">Mostrar</button>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label">Confirme a senha *</label>
            <div class="input-group">
                <input id="confirma" class="form-control" name="confirma" type="password" required>
                <button class="btn btn-outline-secondary" type="button" id="toggleConfirma">Mostrar</button>
            </div>
            <div class="form-text" id="pwHelp" style="word-wrap: break-word;">
                <span id="pwLen" class="text-danger">Mínimo 6 caracteres</span><span class="d-none d-sm-inline"> · </span>
                <span id="pwUp" class="text-danger">1 letra maiúscula</span><span class="d-none d-sm-inline"> · </span>
                <span id="pwNum" class="text-danger">1 número</span><span class="d-none d-sm-inline"> · </span>
                <span id="pwMatch" class="text-danger">Senhas iguais</span>
            </div>
        </div>
        
        <div class="mb-3">
            <label class="form-label">Data de nascimento *</label>
            <input class="form-control" name="nascimento" type="date" value="<?= htmlspecialchars($_POST['nascimento']??'') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Gênero *</label>
            <select class="form-select" name="sexo" required>
                <?php $sexoAtual = $_POST['sexo'] ?? ''; ?>
                <option value="" disabled <?= $sexoAtual===''?'selected':'' ?>>Selecione...</option>
                <option value="F" <?= $sexoAtual==='F'?'selected':'' ?>>Feminino</option>
                <option value="M" <?= $sexoAtual==='M'?'selected':'' ?>>Masculino</option>
                <option value="O" <?= $sexoAtual==='O'?'selected':'' ?>>Outro</option>
            </select>
        </div>
        <div class="mb-3">
            <label class="form-label">Foto (opcional)</label>
            <input class="form-control" name="foto" type="file" accept=".jpg,.jpeg,.png">
        </div>
        <button id="btnCadastrar" class="btn btn-primary w-100" type="submit">Cadastrar</button>
        <div class="text-center mt-3">
            <a href="index.php">Já tenho conta</a>
        </div>
    </form>
</div>
</body>
<script>
const senha = document.getElementById('senha');
const confirma = document.getElementById('confirma');
const btnCad = document.getElementById('btnCadastrar');
const pwLen = document.getElementById('pwLen');
const pwUp = document.getElementById('pwUp');
const pwNum = document.getElementById('pwNum');
const pwMatch = document.getElementById('pwMatch');
function met(v){
  const len = v.length >= 6;
  const up = /[A-Z]/.test(v);
  const num = /\d/.test(v);
  return {len,up,num};
}
function refresh(){
  const m = met(senha.value);
  const match = senha.value !== '' && senha.value === confirma.value;
  pwLen.className = m.len ? 'text-success' : 'text-danger';
  pwUp.className = m.up ? 'text-success' : 'text-danger';
  pwNum.className = m.num ? 'text-success' : 'text-danger';
  pwMatch.className = match ? 'text-success' : 'text-danger';
  const ok = m.len && m.up && m.num && match;
  btnCad.disabled = !ok;
  senha.classList.toggle('is-valid', ok);
  confirma.classList.toggle('is-valid', ok && match);
  senha.classList.toggle('is-invalid', !ok && senha.value !== '');
  confirma.classList.toggle('is-invalid', (!match) && confirma.value !== '');
}
document.getElementById('toggleSenha').addEventListener('click', ()=>{
  senha.type = senha.type === 'password' ? 'text' : 'password';
});
document.getElementById('toggleConfirma').addEventListener('click', ()=>{
  confirma.type = confirma.type === 'password' ? 'text' : 'password';
});
senha.addEventListener('input', refresh);
confirma.addEventListener('input', refresh);
refresh();
</script>
</html>
