<?php
require_once __DIR__ . '/../app/auth.php';
require_login();

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT c.*, u.nome AS usuario_nome FROM caixas c JOIN usuarios u ON u.id=c.usuario_id WHERE c.id=?');
$stmt->execute([$id]);
$caixa = $stmt->fetch();
if (!$caixa) {
    http_response_code(404);
    echo 'Caixa não encontrado.';
    exit;
}
$stmt = $pdo->prepare('SELECT forma_pagamento, COUNT(*) AS qtd, SUM(valor) AS total FROM pagamentos WHERE caixa_id=? GROUP BY forma_pagamento ORDER BY total DESC');
$stmt->execute([$id]);
$pagamentos = $stmt->fetchAll();
$stmt = $pdo->prepare("SELECT tipo, descricao, valor, criado_em FROM movimentacoes_caixa WHERE caixa_id=? ORDER BY criado_em");
$stmt->execute([$id]);
$movs = $stmt->fetchAll();
$nome = setting('estabelecimento_nome', APP_NAME);
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Fechamento de caixa #<?= (int)$caixa['id'] ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <div class="no-print" style="max-width:320px;margin:16px auto;display:flex;gap:8px;justify-content:flex-start;">
        <button onclick="window.print()" style="padding:8px 12px;border-radius:10px;border:1px solid #111;background:#111;color:#fff;cursor:pointer;">Imprimir</button>
        <a href="caixa.php" style="padding:8px 12px;border-radius:10px;border:1px solid #ccc;color:#111;text-decoration:none;">Voltar</a>
    </div>
    <main class="receipt">
        <h1><?= e($nome) ?></h1>
        <div style="text-align:center;">Fechamento de Caixa #<?= (int)$caixa['id'] ?></div>
        <div class="line"></div>
        Operador: <?= e($caixa['usuario_nome']) ?><br>
        Abertura: <?= date('d/m/Y H:i', strtotime($caixa['aberto_em'])) ?><br>
        Fechamento: <?= $caixa['fechado_em'] ? date('d/m/Y H:i', strtotime($caixa['fechado_em'])) : 'Aberto' ?><br>
        Status: <?= e(ucfirst($caixa['status'])) ?>
        <div class="line"></div>
        <table>
            <tr><td>Valor inicial</td><td class="right"><?= money_br((float)$caixa['valor_inicial']) ?></td></tr>
            <tr><td>Calculado</td><td class="right"><?= money_br((float)$caixa['valor_calculado']) ?></td></tr>
            <tr><td>Informado</td><td class="right"><?= money_br((float)$caixa['valor_informado']) ?></td></tr>
            <tr><td><strong>Diferença</strong></td><td class="right"><strong><?= money_br((float)$caixa['diferenca']) ?></strong></td></tr>
        </table>
        <div class="line"></div>
        <strong>Pagamentos</strong>
        <table>
            <?php foreach ($pagamentos as $p): ?>
                <tr><td><?= e(ucfirst(str_replace('_',' ', $p['forma_pagamento']))) ?> (<?= (int)$p['qtd'] ?>)</td><td class="right"><?= money_br((float)$p['total']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$pagamentos): ?><tr><td colspan="2">Nenhum pagamento.</td></tr><?php endif; ?>
        </table>
        <?php if ($movs): ?>
            <div class="line"></div>
            <strong>Movimentações</strong>
            <table>
                <?php foreach ($movs as $m): ?>
                    <tr><td><?= e(ucfirst($m['tipo'])) ?> - <?= e($m['descricao']) ?></td><td class="right"><?= money_br((float)$m['valor']) ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
        <?php if ($caixa['observacoes']): ?><div class="line"></div><strong>Obs.:</strong><br><?= nl2br(e($caixa['observacoes'])) ?><?php endif; ?>
    </main>
    <script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 300); });</script>
</body>
</html>
