<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','atendente','lavagem']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $acao = $_POST['acao'] ?? '';
    if ($acao === 'status_ordem') {
        $id = (int)($_POST['id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if ($id > 0 && in_array($status, ['aguardando','em_lavagem','finalizacao','pronto'], true)) {
            $stmt = $pdo->prepare('UPDATE ordens SET status=?, finalizado_em = CASE WHEN ? = \'pronto\' THEN COALESCE(finalizado_em, NOW()) ELSE finalizado_em END WHERE id=?');
            $stmt->execute([$status, $status, $id]);
            log_action('Status atualizado no painel de lavagem', 'ordens', $id);
            flash('success', 'Status atualizado.');
        }
        redirect('painel_lavagem.php');
    }
    if ($acao === 'status_item') {
        $itemId = (int)($_POST['item_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if ($itemId > 0 && in_array($status, ['pendente','em_execucao','concluido','cancelado'], true)) {
            $stmt = $pdo->prepare('UPDATE ordem_servicos SET status=?, funcionario_id=COALESCE(funcionario_id, ?) WHERE id=?');
            $stmt->execute([$status, (int)current_user()['id'], $itemId]);
            log_action('Status de item atualizado', 'ordem_servicos', $itemId);
            flash('success', 'Item atualizado.');
        }
        redirect('painel_lavagem.php');
    }
}

$stmt = $pdo->query("SELECT o.*, c.nome AS cliente_nome, c.whatsapp, v.placa, v.marca, v.modelo, v.cor, v.tipo, TIMESTAMPDIFF(MINUTE, o.criado_em, NOW()) AS minutos
    FROM ordens o
    JOIN clientes c ON c.id = o.cliente_id
    JOIN veiculos v ON v.id = o.veiculo_id
    WHERE o.status IN ('aguardando','em_lavagem','finalizacao','pronto')
    ORDER BY FIELD(o.status,'em_lavagem','finalizacao','aguardando','pronto'), o.criado_em ASC");
$ordens = $stmt->fetchAll();

$itensPorOrdem = [];
if ($ordens) {
    $ids = array_column($ordens, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT os.*, u.nome AS funcionario_nome FROM ordem_servicos os LEFT JOIN usuarios u ON u.id = os.funcionario_id WHERE os.ordem_id IN ($placeholders) ORDER BY os.id");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $item) {
        $itensPorOrdem[(int)$item['ordem_id']][] = $item;
    }
}

render_header('Painel da lavagem', 'lavagem');
?>
<div class="d-flex flex-column flex-lg-row justify-content-between gap-3 mb-4">
    <div>
        <h2 class="h5 fw-bold mb-1">Fila operacional</h2>
        <p class="text-muted mb-0">Atualize o andamento dos veículos em tempo real.</p>
    </div>
    <a class="btn btn-primary" href="nova_ordem.php">Nova OS</a>
</div>

<?php if (!$ordens): ?>
    <div class="card-soft p-4 text-center text-muted">Nenhum veículo na fila da lavagem.</div>
<?php else: ?>
    <div class="row g-3">
        <?php foreach ($ordens as $o): ?>
            <div class="col-xl-4 col-md-6">
                <div class="card-soft p-3 h-100 status-strip status-<?= e($o['status']) ?>">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="os-card-title">#<?= (int)$o['id'] ?> · <?= e($o['modelo']) ?></div>
                            <div class="small-muted"><?= e($o['cliente_nome']) ?> <?= e($o['placa'] ? '· ' . $o['placa'] : '') ?></div>
                        </div>
                        <?= status_badge($o['status']) ?>
                    </div>
                    <div class="small-muted mb-3">Na fila há <?= (int)$o['minutos'] ?> min · <?= e($o['cor']) ?> · <?= money_br((float)$o['valor_total']) ?></div>

                    <div class="mb-3">
                        <?php foreach ($itensPorOrdem[(int)$o['id']] ?? [] as $item): ?>
                            <div class="border rounded-4 p-2 mb-2 bg-light">
                                <div class="d-flex justify-content-between gap-2">
                                    <strong><?= e($item['nome_snapshot']) ?></strong>
                                    <span class="badge <?= $item['status'] === 'concluido' ? 'text-bg-success' : ($item['status'] === 'em_execucao' ? 'text-bg-primary' : 'text-bg-secondary') ?>"><?= e(ucfirst(str_replace('_', ' ', $item['status']))) ?></span>
                                </div>
                                <small class="text-muted">Qtd. <?= (int)$item['quantidade'] ?> <?= $item['funcionario_nome'] ? '· ' . e($item['funcionario_nome']) : '' ?></small>
                                <form method="post" class="action-row mt-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="acao" value="status_item">
                                    <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                                    <button class="btn btn-sm btn-outline-primary" name="status" value="em_execucao">Iniciar</button>
                                    <button class="btn btn-sm btn-outline-success" name="status" value="concluido">Concluir</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <form method="post" class="action-row mobile-stack">
                        <?= csrf_field() ?>
                        <input type="hidden" name="acao" value="status_ordem">
                        <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
                        <button class="btn btn-sm btn-outline-primary" name="status" value="em_lavagem">Em lavagem</button>
                        <button class="btn btn-sm btn-outline-info" name="status" value="finalizacao">Finalização</button>
                        <button class="btn btn-sm btn-success" name="status" value="pronto">Pronto</button>
                    </form>
                    <div class="action-row mt-3">
                        <a class="btn btn-sm btn-outline-secondary" href="ordens.php?ver=<?= (int)$o['id'] ?>">Ver OS</a>
                        <a class="btn btn-sm btn-outline-dark" href="imprimir_ordem.php?id=<?= (int)$o['id'] ?>" target="_blank">Imprimir</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
