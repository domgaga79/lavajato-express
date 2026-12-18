<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function active_class(string $key, string $active): string
{
    return $key === $active ? 'active' : '';
}

function render_header(string $title, string $active = ''): void
{
    $user = current_user();
    $caixa = caixa_aberto_geral();
    $estabelecimento = setting('estabelecimento_nome', APP_NAME);
    ?>
    <!doctype html>
    <html lang="pt-BR">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?= e($title) ?> - <?= e($estabelecimento) ?></title>
        <meta name="description" content="Sistema de controle para lava jato, estética automotiva, caixa e ordens de serviço.">
        <meta property="og:title" content="<?= e($estabelecimento) ?>">
        <meta property="og:description" content="Controle de lava jato com OS, painel de lavagem, caixa e relatórios.">
        <meta property="og:type" content="website">
        <meta property="og:image" content="<?= e(app_url('assets/img/og-lavajato.svg')) ?>">
        <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="assets/css/app.css">
    </head>
    <body>
    <div class="app-shell">
        <aside class="sidebar">
            <a class="brand" href="dashboard.php" aria-label="Página inicial">
                <img src="assets/img/logo.svg" alt="LavaJato Express">
                <span>LavaJato <strong>Express</strong></span>
            </a>
            <nav class="nav flex-column app-nav">
                <a class="nav-link <?= active_class('dashboard', $active) ?>" href="dashboard.php">🏠 Dashboard</a>
                <a class="nav-link <?= active_class('ordens', $active) ?>" href="ordens.php">🧾 Ordens</a>
                <a class="nav-link <?= active_class('nova_ordem', $active) ?>" href="nova_ordem.php">➕ Nova OS</a>
                <a class="nav-link <?= active_class('lavagem', $active) ?>" href="painel_lavagem.php">🚗 Painel lavagem</a>
                <a class="nav-link <?= active_class('caixa', $active) ?>" href="caixa.php">💰 Caixa</a>
                <a class="nav-link <?= active_class('clientes', $active) ?>" href="clientes.php">👤 Clientes</a>
                <a class="nav-link <?= active_class('veiculos', $active) ?>" href="veiculos.php">🚙 Veículos</a>
                <a class="nav-link <?= active_class('servicos', $active) ?>" href="servicos.php">🧽 Serviços</a>
                <a class="nav-link <?= active_class('produtos', $active) ?>" href="produtos.php">🧴 Estoque</a>
                <a class="nav-link <?= active_class('relatorios', $active) ?>" href="relatorios.php">📊 Relatórios</a>
                <?php if ($user && $user['role'] === 'admin'): ?>
                    <a class="nav-link <?= active_class('usuarios', $active) ?>" href="usuarios.php">🔐 Usuários</a>
                <?php endif; ?>
            </nav>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <button class="btn btn-outline-secondary d-lg-none" type="button" data-toggle-sidebar>☰</button>
                <div>
                    <p class="eyebrow mb-0"><?= e($estabelecimento) ?></p>
                    <h1><?= e($title) ?></h1>
                </div>
                <div class="topbar-actions">
                    <?php if ($caixa): ?>
                        <a href="caixa.php" class="cash-pill cash-open">Caixa aberto</a>
                    <?php else: ?>
                        <a href="caixa.php" class="cash-pill cash-closed">Caixa fechado</a>
                    <?php endif; ?>
                    <?php if ($user): ?>
                        <span class="user-pill"><?= e($user['nome']) ?> · <?= e(role_label($user['role'])) ?></span>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-dark" href="logout.php">Deslogar</a>
                </div>
            </header>

            <section class="content-area">
                <?php foreach (flashes() as $item): ?>
                    <div class="alert alert-<?= e($item['type']) ?> alert-dismissible fade show" role="alert">
                        <?= e($item['message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
                    </div>
                <?php endforeach; ?>
    <?php
}

function render_footer(): void
{
    ?>
            </section>
        </main>
    </div>
    <div class="sidebar-backdrop" data-toggle-sidebar></div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js"></script>
    </body>
    </html>
    <?php
}
