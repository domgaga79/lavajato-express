<?php
require_once __DIR__ . '/../app/auth.php';
require_login();

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT o.*, c.nome AS cliente_nome, c.whatsapp, v.placa, v.marca, v.modelo, v.cor, v.tipo, u.nome AS funcionario_nome
    FROM ordens o
    JOIN clientes c ON c.id=o.cliente_id
    JOIN veiculos v ON v.id=o.veiculo_id
    LEFT JOIN usuarios u ON u.id=o.funcionario_id
    WHERE o.id=?");
$stmt->execute([$id]);
$ordem = $stmt->fetch();
if (!$ordem) {
    http_response_code(404);
    echo 'Ordem não encontrada.';
    exit;
}
$stmt = $pdo->prepare('SELECT * FROM ordem_servicos WHERE ordem_id=? ORDER BY id');
$stmt->execute([$id]);
$itens = $stmt->fetchAll();
$nome = setting('estabelecimento_nome', APP_NAME);
$fone = setting('estabelecimento_whatsapp', '');
?>
<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Imprimir OS #<?= (int)$ordem['id'] ?></title>
    <link rel="icon" type="image/svg+xml" href="assets/img/logo.svg">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body>
    <div class="no-print" style="max-width:320px;margin:16px auto;display:flex;gap:8px;justify-content:flex-start;">
        <button onclick="window.print()" style="padding:8px 12px;border-radius:10px;border:1px solid #111;background:#111;color:#fff;cursor:pointer;">Imprimir</button>
        <a href="ordens.php?ver=<?= (int)$ordem['id'] ?>" style="padding:8px 12px;border-radius:10px;border:1px solid #ccc;color:#111;text-decoration:none;">Voltar</a>
    </div>
    <main class="receipt">
        <h1><?= e($nome) ?></h1>
        <?php if ($fone): ?><div style="text-align:center;">WhatsApp: <?= e($fone) ?></div><?php endif; ?>
        <div class="line"></div>
        <strong>OS #<?= (int)$ordem['id'] ?></strong><br>
        Data: <?= date('d/m/Y H:i', strtotime($ordem['criado_em'])) ?><br>
        Status: <?= e(status_label($ordem['status'])) ?><br>
        Cliente: <?= e($ordem['cliente_nome']) ?><br>
        WhatsApp: <?= e($ordem['whatsapp']) ?><br>
        Veículo: <?= e(trim(($ordem['marca'] ?? '') . ' ' . ($ordem['modelo'] ?? ''))) ?><br>
        Placa: <?= e($ordem['placa']) ?> · Cor: <?= e($ordem['cor']) ?><br>
        Resp.: <?= e($ordem['funcionario_nome'] ?? '-') ?>
        <div class="line"></div>
        <table>
            <?php foreach ($itens as $item): ?>
                <tr>
                    <td><?= e($item['nome_snapshot']) ?><br><?= (int)$item['quantidade'] ?> x <?= money_br((float)$item['preco_snapshot']) ?></td>
                    <td class="right"><?= money_br((float)$item['total']) ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
        <div class="line"></div>
        <table>
            <tr><td>Subtotal</td><td class="right"><?= money_br((float)$ordem['valor_bruto']) ?></td></tr>
            <tr><td>Desconto</td><td class="right"><?= money_br((float)$ordem['desconto']) ?></td></tr>
            <tr><td><strong>Total</strong></td><td class="right"><strong><?= money_br((float)$ordem['valor_total']) ?></strong></td></tr>
            <tr><td>Pagamento</td><td class="right"><?= $ordem['pago'] ? e(str_replace('_',' ', $ordem['forma_pagamento'])) : 'Pendente' ?></td></tr>
        </table>
        <?php if ($ordem['observacoes']): ?>
            <div class="line"></div>
            <strong>Obs.:</strong><br><?= nl2br(e($ordem['observacoes'])) ?>
        <?php endif; ?>
        <div class="line"></div>
        <div style="text-align:center;">Obrigado pela preferência.</div>
    </main>
    <script>window.addEventListener('load', function(){ setTimeout(function(){ window.print(); }, 300); });</script>
</body>
</html>
