<?php
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();
$hoje = date('Y-m-d');

$totalHoje = (float)$pdo->query("SELECT COALESCE(SUM(valor_total),0) FROM ordens WHERE DATE(criado_em) = CURDATE() AND status <> 'cancelado'")->fetchColumn();
$recebidoHoje = (float)$pdo->query("SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE DATE(criado_em) = CURDATE()")->fetchColumn();
$ordensAbertas = (int)$pdo->query("SELECT COUNT(*) FROM ordens WHERE status IN ('aberta','aguardando','em_lavagem','finalizacao','pronto')")->fetchColumn();
$veiculosProntos = (int)$pdo->query("SELECT COUNT(*) FROM ordens WHERE status = 'pronto'")->fetchColumn();
$clientes = (int)$pdo->query("SELECT COUNT(*) FROM clientes WHERE ativo = 1")->fetchColumn();
$ticketMedio = (float)$pdo->query("SELECT COALESCE(AVG(valor_total),0) FROM ordens WHERE DATE(criado_em) = CURDATE() AND status <> 'cancelado'")->fetchColumn();

$stmt = $pdo->query("SELECT o.*, c.nome AS cliente_nome, c.whatsapp, v.placa, v.modelo, v.cor
    FROM ordens o
    JOIN clientes c ON c.id = o.cliente_id
    JOIN veiculos v ON v.id = o.veiculo_id
    WHERE o.status IN ('aguardando','em_lavagem','finalizacao','pronto')
    ORDER BY FIELD(o.status,'pronto','finalizacao','em_lavagem','aguardando'), o.criado_em ASC
    LIMIT 8");
$ordens = $stmt->fetchAll();

$servicosHoje = $pdo->query("SELECT os.nome_snapshot, SUM(os.quantidade) AS qtd, SUM(os.total) AS total
    FROM ordem_servicos os
    JOIN ordens o ON o.id = os.ordem_id
    WHERE DATE(o.criado_em) = CURDATE() AND o.status <> 'cancelado'
    GROUP BY os.nome_snapshot
    ORDER BY qtd DESC
    LIMIT 6")->fetchAll();

render_header('Dashboard', 'dashboard');
?>
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Vendido hoje</div><div class="value"><?= money_br($totalHoje) ?></div><div class="hint">OS criadas em <?= date('d/m/Y') ?></div></div></div>
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Recebido hoje</div><div class="value"><?= money_br($recebidoHoje) ?></div><div class="hint">Pagamentos confirmados</div></div></div>
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Em atendimento</div><div class="value"><?= $ordensAbertas ?></div><div class="hint">Fila operacional</div></div></div>
    <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Ticket médio</div><div class="value"><?= money_br($ticketMedio) ?></div><div class="hint"><?= $clientes ?> clientes ativos</div></div></div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card-soft p-3 p-md-4 h-100">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Fila atual</h2>
                    <p class="text-muted mb-0">Veículos aguardando, em lavagem, finalização ou prontos.</p>
                </div>
                <a href="nova_ordem.php" class="btn btn-primary">Nova OS</a>
            </div>
            <?php if (!$ordens): ?>
                <div class="alert alert-light border mb-0">Nenhuma ordem em andamento.</div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($ordens as $o): ?>
                        <div class="col-md-6">
                            <div class="card-soft p-3 status-strip status-<?= e($o['status']) ?> h-100">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="os-card-title">#<?= (int)$o['id'] ?> · <?= e($o['modelo']) ?> <?= e($o['placa'] ? '· ' . $o['placa'] : '') ?></div>
                                        <div class="small-muted"><?= e($o['cliente_nome']) ?> <?= e($o['cor'] ? '· ' . $o['cor'] : '') ?></div>
                                    </div>
                                    <?= status_badge($o['status']) ?>
                                </div>
                                <div class="mt-3 d-flex justify-content-between align-items-end">
                                    <strong><?= money_br((float)$o['valor_total']) ?></strong>
                                    <div class="action-row justify-content-end">
                                        <a class="btn btn-sm btn-outline-secondary" href="ordens.php?ver=<?= (int)$o['id'] ?>">Ver</a>
                                        <a class="btn btn-sm btn-outline-primary" href="imprimir_ordem.php?id=<?= (int)$o['id'] ?>" target="_blank">Imprimir</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-xl-4">
        <div class="card-soft p-3 p-md-4 mb-4">
            <h2 class="h5 fw-bold mb-3">Atalhos</h2>
            <div class="d-grid gap-2">
                <a class="btn btn-primary" href="nova_ordem.php">➕ Criar ordem de serviço</a>
                <a class="btn btn-outline-primary" href="painel_lavagem.php">🚗 Abrir painel da lavagem</a>
                <a class="btn btn-outline-dark" href="caixa.php">💰 Abrir caixa</a>
                <a class="btn btn-outline-secondary" href="relatorios.php">📊 Ver relatórios</a>
            </div>
        </div>
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3">Serviços de hoje</h2>
            <?php if (!$servicosHoje): ?>
                <p class="text-muted mb-0">Sem serviços lançados hoje.</p>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($servicosHoje as $s): ?>
                        <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <span><?= e($s['nome_snapshot']) ?><br><small class="text-muted">Qtd. <?= (int)$s['qtd'] ?></small></span>
                            <strong><?= money_br((float)$s['total']) ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php render_footer(); ?>
