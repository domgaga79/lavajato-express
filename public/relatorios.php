<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','caixa']);

$pdo = db();
$inicio = $_GET['inicio'] ?? date('Y-m-01');
$fim = $_GET['fim'] ?? date('Y-m-d');

$params = [$inicio . ' 00:00:00', $fim . ' 23:59:59'];

$stmt = $pdo->prepare("SELECT COUNT(*) AS total_os,
    COALESCE(SUM(CASE WHEN status <> 'cancelado' THEN valor_total ELSE 0 END),0) AS faturamento,
    COALESCE(AVG(CASE WHEN status <> 'cancelado' THEN valor_total END),0) AS ticket,
    SUM(CASE WHEN status='cancelado' THEN 1 ELSE 0 END) AS canceladas,
    SUM(CASE WHEN pago=1 THEN 1 ELSE 0 END) AS pagas
    FROM ordens WHERE criado_em BETWEEN ? AND ?");
$stmt->execute($params);
$resumo = $stmt->fetch();

$stmt = $pdo->prepare('SELECT forma_pagamento, COUNT(*) AS qtd, SUM(valor) AS total FROM pagamentos WHERE criado_em BETWEEN ? AND ? GROUP BY forma_pagamento ORDER BY total DESC');
$stmt->execute($params);
$porPagamento = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT os.nome_snapshot, SUM(os.quantidade) AS qtd, SUM(os.total) AS total
    FROM ordem_servicos os
    JOIN ordens o ON o.id=os.ordem_id
    WHERE o.criado_em BETWEEN ? AND ? AND o.status <> 'cancelado'
    GROUP BY os.nome_snapshot
    ORDER BY qtd DESC, total DESC
    LIMIT 20");
$stmt->execute($params);
$servicos = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COALESCE(u.nome, 'Sem responsável') AS funcionario, COUNT(DISTINCT o.id) AS ordens, SUM(os.total) AS producao,
    SUM(os.total * (s.comissao_percentual / 100)) AS comissao
    FROM ordem_servicos os
    JOIN ordens o ON o.id=os.ordem_id
    LEFT JOIN usuarios u ON u.id=os.funcionario_id
    LEFT JOIN servicos s ON s.id=os.servico_id
    WHERE o.criado_em BETWEEN ? AND ? AND o.status <> 'cancelado'
    GROUP BY funcionario
    ORDER BY producao DESC");
$stmt->execute($params);
$producao = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT DATE(criado_em) AS dia, COUNT(*) AS qtd, SUM(valor_total) AS total
    FROM ordens
    WHERE criado_em BETWEEN ? AND ? AND status <> 'cancelado'
    GROUP BY DATE(criado_em)
    ORDER BY dia DESC");
$stmt->execute($params);
$porDia = $stmt->fetchAll();

render_header('Relatórios', 'relatorios');
?>
<div class="card-soft p-3 p-md-4 mb-4">
    <form class="row g-2 align-items-end" method="get">
        <div class="col-md-4"><label class="form-label">Início</label><input class="form-control" type="date" name="inicio" value="<?= e($inicio) ?>"></div>
        <div class="col-md-4"><label class="form-label">Fim</label><input class="form-control" type="date" name="fim" value="<?= e($fim) ?>"></div>
        <div class="col-md-4 d-grid"><button class="btn btn-primary">Atualizar relatório</button></div>
    </form>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Faturamento</div><div class="value"><?= money_br((float)$resumo['faturamento']) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Ordens</div><div class="value"><?= (int)$resumo['total_os'] ?></div><div class="hint"><?= (int)$resumo['pagas'] ?> pagas</div></div></div>
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Ticket médio</div><div class="value"><?= money_br((float)$resumo['ticket']) ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Canceladas</div><div class="value"><?= (int)$resumo['canceladas'] ?></div></div></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card-soft p-3 p-md-4 h-100">
            <h2 class="h5 fw-bold mb-3">Por forma de pagamento</h2>
            <div class="table-responsive"><table class="table"><thead><tr><th>Forma</th><th>Qtd.</th><th>Total</th></tr></thead><tbody><?php foreach ($porPagamento as $p): ?><tr><td><?= e(ucfirst(str_replace('_',' ', $p['forma_pagamento']))) ?></td><td><?= (int)$p['qtd'] ?></td><td><?= money_br((float)$p['total']) ?></td></tr><?php endforeach; ?><?php if (!$porPagamento): ?><tr><td colspan="3" class="text-center text-muted py-4">Sem pagamentos no período.</td></tr><?php endif; ?></tbody></table></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-soft p-3 p-md-4 h-100">
            <h2 class="h5 fw-bold mb-3">Serviços mais vendidos</h2>
            <div class="table-responsive"><table class="table"><thead><tr><th>Serviço</th><th>Qtd.</th><th>Total</th></tr></thead><tbody><?php foreach ($servicos as $s): ?><tr><td><?= e($s['nome_snapshot']) ?></td><td><?= (int)$s['qtd'] ?></td><td><?= money_br((float)$s['total']) ?></td></tr><?php endforeach; ?><?php if (!$servicos): ?><tr><td colspan="3" class="text-center text-muted py-4">Sem serviços no período.</td></tr><?php endif; ?></tbody></table></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-soft p-3 p-md-4 h-100">
            <h2 class="h5 fw-bold mb-3">Produção e comissão</h2>
            <div class="table-responsive"><table class="table"><thead><tr><th>Funcionário</th><th>OS</th><th>Produção</th><th>Comissão</th></tr></thead><tbody><?php foreach ($producao as $p): ?><tr><td><?= e($p['funcionario']) ?></td><td><?= (int)$p['ordens'] ?></td><td><?= money_br((float)$p['producao']) ?></td><td><?= money_br((float)$p['comissao']) ?></td></tr><?php endforeach; ?><?php if (!$producao): ?><tr><td colspan="4" class="text-center text-muted py-4">Sem produção no período.</td></tr><?php endif; ?></tbody></table></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card-soft p-3 p-md-4 h-100">
            <h2 class="h5 fw-bold mb-3">Resumo diário</h2>
            <div class="table-responsive"><table class="table"><thead><tr><th>Dia</th><th>OS</th><th>Total</th></tr></thead><tbody><?php foreach ($porDia as $d): ?><tr><td><?= date('d/m/Y', strtotime($d['dia'])) ?></td><td><?= (int)$d['qtd'] ?></td><td><?= money_br((float)$d['total']) ?></td></tr><?php endforeach; ?><?php if (!$porDia): ?><tr><td colspan="3" class="text-center text-muted py-4">Sem dados no período.</td></tr><?php endif; ?></tbody></table></div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
