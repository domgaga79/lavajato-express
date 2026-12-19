<?php
// Credenciais publicas de exemplo: somente no ambiente de demonstracao.
$bacuriDemo = getenv('BACURI_DEMO') === '1';
$demoEmail = $bacuriDemo ? 'admin@lavajatoexpress.com' : '';
$demoPass = $bacuriDemo ? 'admin123' : '';
require_once __DIR__ . '/../app/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$erro = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $email = trim($_POST['email'] ?? '');
    $senha = (string)($_POST['senha'] ?? '');
    if (login_attempt($email, $senha)) {
        redirect('dashboard.php');
    }
    $erro = 'E-mail ou senha inválidos.';
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - LavaJato Express</title>
    <meta property="og:title" content="LavaJato Express">
    <meta property="og:description" content="Sistema de controle para lava jato, OS, caixa e relatórios.">
    <meta property="og:image" content="<?= e(app_url('assets/img/og-lavajato.svg')) ?>">
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="login-page">
    <main class="login-card">
        <!-- <img class="login-logo" src="assets/img/favicon-lavajato.png" alt="LavaJato Express"> -->
        <div class="text-center mb-4">
            <p class="eyebrow mb-1">Bacuri Digital</p>
            <h1 class="h3 fw-bold mb-1">LavaJato Express</h1>
            <p class="text-muted mb-0">Controle operacional, caixa e ordens de serviço.</p>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-danger"><?= e($erro) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="on">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">E-mail</label>
                <input class="form-control" type="email" name="email" required value="<?= htmlspecialchars($demoEmail, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="mb-3">
                <label class="form-label">Senha</label>
                <input class="form-control" type="password" name="senha" required value="<?= htmlspecialchars($demoPass, ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <button class="btn btn-primary w-100" type="submit">Entrar</button>
                <?php if ($bacuriDemo): ?>
            <div style="margin-top:16px;font-size:.85rem;line-height:1.5" role="note">
                <strong>Acesso de demonstração</strong><br>
                E-mail: <code><?= htmlspecialchars($demoEmail, ENT_QUOTES, 'UTF-8') ?></code><br>
                Senha: <code><?= htmlspecialchars($demoPass, ENT_QUOTES, 'UTF-8') ?></code>
            </div>
        <?php endif; ?>
    </form>
    </main>
</body>
</html>
