<?php
require_once __DIR__ . '/../app/layout.php';
require_login();

$pdo = db();
$allowedStatus = ['aberta','aguardando','em_lavagem','finalizacao','pronto','entregue','cancelado'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $acao = $_POST['acao'] ?? '';
    $id = (int)($_POST['id'] ?? 0);

    if ($acao === 'status' && $id > 0) {
        $status = $_POST['status'] ?? '';
        if (in_array($status, $allowedStatus, true)) {
            $stmt = $pdo->prepare('UPDATE ordens SET status=?, finalizado_em = CASE WHEN ? IN (\'pronto\',\'entregue\') THEN COALESCE(finalizado_em, NOW()) ELSE finalizado_em END WHERE id=?');
            $stmt->execute([$status, $status, $id]);
            log_action('Status da OS atualizado para ' . $status, 'ordens', $id);
            flash('success', 'Status da ordem atualizado.');
        }
        redirect('ordens.php?ver=' . $id);
    }

    if ($acao === 'cancelar' && $id > 0) {
        $pdo->prepare("UPDATE ordens SET status='cancelado' WHERE id=? AND pago=0")->execute([$id]);
        log_action('Ordem cancelada', 'ordens', $id);
        flash('success', 'Ordem cancelada.');
        redirect('ordens.php');
    }
}

$ver = isset($_GET['ver']) ? (int)$_GET['ver'] : 0;
$ordem = null;
$itens = [];
$pagamentos = [];
if ($ver > 0) {
    $stmt = $pdo->prepare("SELECT o.*, c.nome AS cliente_nome, c.whatsapp, c.email, v.placa, v.marca, v.modelo, v.cor, v.tipo, u.nome AS funcionario_nome
        FROM ordens o
        JOIN clientes c ON c.id = o.cliente_id
        JOIN veiculos v ON v.id = o.veiculo_id
        LEFT JOIN usuarios u ON u.id = o.funcionario_id
        WHERE o.id = ?");
    $stmt->execute([$ver]);
    $ordem = $stmt->fetch() ?: null;
    if ($ordem) {
        $stmt = $pdo->prepare('SELECT os.*, u.nome AS funcionario_nome FROM ordem_servicos os LEFT JOIN usuarios u ON u.id = os.funcionario_id WHERE os.ordem_id = ? ORDER BY os.id');
        $stmt->execute([$ver]);
        $itens = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT * FROM pagamentos WHERE ordem_id = ? ORDER BY criado_em');
        $stmt->execute([$ver]);
        $pagamentos = $stmt->fetchAll();
    }
}

$statusFiltro = $_GET['status'] ?? '';
$data = $_GET['data'] ?? date('Y-m-d');
$q = trim($_GET['q'] ?? '');

$sql = "SELECT o.*, c.nome AS cliente_nome, c.whatsapp, v.placa, v.modelo, v.cor
        FROM ordens o
        JOIN clientes c ON c.id = o.cliente_id
        JOIN veiculos v ON v.id = o.veiculo_id
        WHERE DATE(o.criado_em) = ?";
$params = [$data];
if ($statusFiltro !== '' && in_array($statusFiltro, $allowedStatus, true)) {
    $sql .= ' AND o.status = ?';
    $params[] = $statusFiltro;
}
if ($q !== '') {
    $sql .= ' AND (c.nome LIKE ? OR v.placa LIKE ? OR v.modelo LIKE ? OR CAST(o.id AS CHAR) LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
$sql .= ' ORDER BY o.id DESC LIMIT 300';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$ordens = $stmt->fetchAll();

render_header('Ordens de serviço', 'ordens');
?>
<?php if ($ordem): ?>
    <?php
    $mensagem = "Olá, {$ordem['cliente_nome']}! Sua OS #{$ordem['id']} do veículo {$ordem['modelo']} {$ordem['placa']} está com status: " . status_label($ordem['status']) . ". Valor: " . money_br((float)$ordem['valor_total']) . ".";
    ?>
    <div class="card-soft p-3 p-md-4 mb-4 status-strip status-<?= e($ordem['status']) ?>">
        <div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-3">
            <div>
                <h2 class="h4 fw-bold mb-1">OS #<?= (int)$ordem['id'] ?> · <?= e($ordem['cliente_nome']) ?></h2>
                <p class="text-muted mb-0"><?= e($ordem['modelo']) ?> <?= e($ordem['placa'] ? '· ' . $ordem['placa'] : '') ?> <?= e($ordem['cor'] ? '· ' . $ordem['cor'] : '') ?> · Criada em <?= date('d/m/Y H:i', strtotime($ordem['criado_em'])) ?></p>
            </div>
            <div class="action-row justify-content-lg-end">
                <?= status_badge($ordem['status']) ?>
                <a class="btn btn-outline-primary" target="_blank" href="imprimir_ordem.php?id=<?= (int)$ordem['id'] ?>">Imprimir</a>
                <a class="btn btn-success <?= $ordem['whatsapp'] ? '' : 'disabled' ?>" target="_blank" href="<?= e(build_whatsapp_link($ordem['whatsapp'], $mensagem)) ?>">WhatsApp</a>
                <a class="btn btn-outline-secondary" href="ordens.php">Fechar</a>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-md-7">
                <div class="table-responsive">
                    <table class="table mb-0">
                        <thead><tr><th>Serviço</th><th>Qtd</th><th>Valor</th><th>Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($itens as $item): ?>
                            <tr><td><?= e($item['nome_snapshot']) ?><br><small class="text-muted"><?= e($item['funcionario_nome'] ?? '') ?></small></td><td><?= (int)$item['quantidade'] ?></td><td><?= money_br((float)$item['preco_snapshot']) ?></td><td><?= money_br((float)$item['total']) ?></td></tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card-soft p-3 shadow-none bg-light">
                    <div class="d-flex justify-content-between"><span>Subtotal</span><strong><?= money_br((float)$ordem['valor_bruto']) ?></strong></div>
                    <div class="d-flex justify-content-between"><span>Desconto</span><strong><?= money_br((float)$ordem['desconto']) ?></strong></div>
                    <hr>
                    <div class="d-flex justify-content-between fs-5"><span>Total</span><strong><?= money_br((float)$ordem['valor_total']) ?></strong></div>
                    <div class="mt-2"><?= $ordem['pago'] ? '<span class="badge text-bg-success">Pago</span>' : '<span class="badge text-bg-warning">Pendente de pagamento</span>' ?></div>
                </div>
                <form method="post" class="mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="status">
                    <input type="hidden" name="id" value="<?= (int)$ordem['id'] ?>">
                    <label class="form-label">Alterar status</label>
                    <div class="input-group">
                        <select class="form-select" name="status">
                            <?php foreach ($allowedStatus as $st): ?>
                                <option value="<?= e($st) ?>" <?= $ordem['status'] === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary">Atualizar</button>
                    </div>
                </form>
                <?php if ($pagamentos): ?>
                    <div class="mt-3">
                        <strong>Pagamentos</strong>
                        <?php foreach ($pagamentos as $p): ?>
                            <div class="small-muted"><?= date('d/m/Y H:i', strtotime($p['criado_em'])) ?> · <?= e(str_replace('_',' ', $p['forma_pagamento'])) ?> · <?= money_br((float)$p['valor']) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php if ($ordem['observacoes']): ?><div class="alert alert-light border mt-3 mb-0"><strong>Observações:</strong> <?= nl2br(e($ordem['observacoes'])) ?></div><?php endif; ?>
    </div>
<?php endif; ?>

<div class="card-soft p-3 p-md-4">
    <div class="d-flex flex-column flex-xl-row justify-content-between gap-3 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Lista de ordens</h2>
            <p class="text-muted mb-0">Filtre por data, status, cliente, placa ou número da OS.</p>
        </div>
        <a class="btn btn-primary" href="nova_ordem.php">Nova OS</a>
    </div>
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-3"><input class="form-control" type="date" name="data" value="<?= e($data) ?>"></div>
        <div class="col-md-3"><select class="form-select" name="status"><option value="">Todos os status</option><?php foreach ($allowedStatus as $st): ?><option value="<?= e($st) ?>" <?= $statusFiltro === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><input class="form-control" name="q" placeholder="Buscar" value="<?= e($q) ?>"></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Filtrar</button></div>
    </form>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>OS</th><th>Cliente / Veículo</th><th>Status</th><th>Total</th><th>Pagamento</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($ordens as $o): ?>
                <tr>
                    <td><strong>#<?= (int)$o['id'] ?></strong><br><small class="text-muted"><?= date('H:i', strtotime($o['criado_em'])) ?></small></td>
                    <td><strong><?= e($o['cliente_nome']) ?></strong><br><small class="text-muted"><?= e($o['modelo']) ?> <?= e($o['placa'] ? '· ' . $o['placa'] : '') ?> <?= e($o['cor'] ? '· ' . $o['cor'] : '') ?></small></td>
                    <td><?= status_badge($o['status']) ?></td>
                    <td><strong><?= money_br((float)$o['valor_total']) ?></strong></td>
                    <td><?= $o['pago'] ? '<span class="badge text-bg-success">Pago</span>' : '<span class="badge text-bg-warning">Aberto</span>' ?></td>
                    <td class="text-end"><div class="btn-group btn-group-sm"><a class="btn btn-outline-primary" href="ordens.php?ver=<?= (int)$o['id'] ?>&data=<?= e($data) ?>">Ver</a><a class="btn btn-outline-secondary" target="_blank" href="imprimir_ordem.php?id=<?= (int)$o['id'] ?>">Imprimir</a><?php if (!$o['pago'] && $o['status'] !== 'cancelado'): ?><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="btn btn-outline-danger" data-confirm="Cancelar a OS #<?= (int)$o['id'] ?>?" type="submit">Cancelar</button></form><?php endif; ?></div></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$ordens): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhuma ordem encontrada.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php render_footer(); ?>
