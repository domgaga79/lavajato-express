<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','atendente','caixa']);

$pdo = db();
$user = current_user();

function calcular_caixa(int $caixaId): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM caixas WHERE id = ?');
    $stmt->execute([$caixaId]);
    $caixa = $stmt->fetch();
    if (!$caixa) {
        return ['valor_inicial' => 0, 'pagamentos' => 0, 'entradas' => 0, 'saidas' => 0, 'calculado' => 0];
    }
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE caixa_id=?');
    $stmt->execute([$caixaId]);
    $pagamentos = (float)$stmt->fetchColumn();
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(CASE WHEN tipo='entrada' THEN valor ELSE 0 END),0), COALESCE(SUM(CASE WHEN tipo='saida' THEN valor ELSE 0 END),0) FROM movimentacoes_caixa WHERE caixa_id=?");
    $stmt->execute([$caixaId]);
    $mov = $stmt->fetch(PDO::FETCH_NUM);
    $entradas = (float)$mov[0];
    $saidas = (float)$mov[1];
    $calculado = (float)$caixa['valor_inicial'] + $pagamentos + $entradas - $saidas;
    return ['valor_inicial' => (float)$caixa['valor_inicial'], 'pagamentos' => $pagamentos, 'entradas' => $entradas, 'saidas' => $saidas, 'calculado' => $calculado];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'abrir') {
        if (caixa_aberto_geral()) {
            flash('warning', 'Já existe um caixa aberto.');
            redirect('caixa.php');
        }
        $valorInicial = parse_money($_POST['valor_inicial'] ?? 0);
        $stmt = $pdo->prepare('INSERT INTO caixas (usuario_id, valor_inicial, observacoes) VALUES (?, ?, ?)');
        $stmt->execute([(int)$user['id'], $valorInicial, trim($_POST['observacoes'] ?? '')]);
        log_action('Caixa aberto', 'caixas', (int)$pdo->lastInsertId());
        flash('success', 'Caixa aberto com sucesso.');
        redirect('caixa.php');
    }

    $caixa = caixa_aberto_geral();
    if (!$caixa) {
        flash('danger', 'Abra o caixa antes de realizar esta operação.');
        redirect('caixa.php');
    }
    $caixaId = (int)$caixa['id'];

    if ($acao === 'movimentacao') {
        $tipo = $_POST['tipo'] ?? 'entrada';
        $descricao = trim($_POST['descricao'] ?? '');
        $valor = parse_money($_POST['valor'] ?? 0);
        if (!in_array($tipo, ['entrada','saida'], true) || $descricao === '' || $valor <= 0) {
            flash('danger', 'Informe tipo, descrição e valor da movimentação.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO movimentacoes_caixa (caixa_id, tipo, descricao, valor) VALUES (?, ?, ?, ?)');
            $stmt->execute([$caixaId, $tipo, $descricao, $valor]);
            log_action('Movimentação de caixa registrada', 'caixas', $caixaId);
            flash('success', 'Movimentação registrada.');
        }
        redirect('caixa.php');
    }

    if ($acao === 'receber') {
        $ordemId = (int)($_POST['ordem_id'] ?? 0);
        $forma = $_POST['forma_pagamento'] ?? 'pix';
        if (!in_array($forma, ['dinheiro','pix','cartao_credito','cartao_debito','fiado','cortesia'], true)) {
            $forma = 'pix';
        }
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("SELECT * FROM ordens WHERE id=? AND pago=0 AND status <> 'cancelado' FOR UPDATE");
            $stmt->execute([$ordemId]);
            $ordem = $stmt->fetch();
            if (!$ordem) {
                throw new RuntimeException('Ordem não encontrada, cancelada ou já paga.');
            }
            $valor = (float)$ordem['valor_total'];
            $stmt = $pdo->prepare('INSERT INTO pagamentos (ordem_id, caixa_id, forma_pagamento, valor) VALUES (?, ?, ?, ?)');
            $stmt->execute([$ordemId, $caixaId, $forma, $valor]);
            $stmt = $pdo->prepare("UPDATE ordens SET caixa_id=?, forma_pagamento=?, pago=1, status='entregue', finalizado_em=COALESCE(finalizado_em, NOW()) WHERE id=?");
            $stmt->execute([$caixaId, $forma, $ordemId]);
            $pdo->commit();
            log_action('Ordem recebida no caixa', 'ordens', $ordemId);
            flash('success', 'Pagamento registrado e OS entregue.');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('danger', $e->getMessage());
        }
        redirect('caixa.php');
    }

    if ($acao === 'fechar') {
        $valorInformado = parse_money($_POST['valor_informado'] ?? 0);
        $resumo = calcular_caixa($caixaId);
        $diferenca = round($valorInformado - $resumo['calculado'], 2);
        $stmt = $pdo->prepare("UPDATE caixas SET status='fechado', valor_informado=?, valor_calculado=?, diferenca=?, fechado_em=NOW(), observacoes=CONCAT(COALESCE(observacoes,''), ?)
                               WHERE id=? AND status='aberto'");
        $obs = "\nFechamento: " . trim($_POST['observacoes_fechamento'] ?? '');
        $stmt->execute([$valorInformado, $resumo['calculado'], $diferenca, $obs, $caixaId]);
        log_action('Caixa fechado', 'caixas', $caixaId);
        flash('success', 'Caixa fechado com sucesso.');
        redirect('imprimir_fechamento.php?id=' . $caixaId);
    }
}

$caixa = caixa_aberto_geral();
$resumo = $caixa ? calcular_caixa((int)$caixa['id']) : null;

$ordensPendentes = $pdo->query("SELECT o.*, c.nome AS cliente_nome, v.placa, v.modelo, v.cor
    FROM ordens o
    JOIN clientes c ON c.id = o.cliente_id
    JOIN veiculos v ON v.id = o.veiculo_id
    WHERE o.pago = 0 AND o.status <> 'cancelado'
    ORDER BY FIELD(o.status,'pronto','finalizacao','em_lavagem','aguardando','aberta'), o.id DESC
    LIMIT 200")->fetchAll();

$movimentacoes = [];
$pagamentos = [];
if ($caixa) {
    $stmt = $pdo->prepare('SELECT * FROM movimentacoes_caixa WHERE caixa_id=? ORDER BY criado_em DESC LIMIT 20');
    $stmt->execute([(int)$caixa['id']]);
    $movimentacoes = $stmt->fetchAll();
    $stmt = $pdo->prepare("SELECT p.*, o.id AS ordem_id, c.nome AS cliente_nome FROM pagamentos p JOIN ordens o ON o.id=p.ordem_id JOIN clientes c ON c.id=o.cliente_id WHERE p.caixa_id=? ORDER BY p.criado_em DESC LIMIT 20");
    $stmt->execute([(int)$caixa['id']]);
    $pagamentos = $stmt->fetchAll();
}

render_header('Caixa', 'caixa');
?>
<?php if (!$caixa): ?>
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="card-soft p-4">
                <h2 class="h4 fw-bold mb-2">Abrir caixa</h2>
                <p class="text-muted">Informe o valor inicial para começar os recebimentos.</p>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="abrir">
                    <div class="mb-3"><label class="form-label">Valor inicial</label><input class="form-control" name="valor_inicial" data-money value="0,00"></div>
                    <div class="mb-3"><label class="form-label">Observações</label><textarea class="form-control" name="observacoes" rows="3"></textarea></div>
                    <button class="btn btn-primary w-100 btn-lg">Abrir caixa</button>
                </form>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Inicial</div><div class="value"><?= money_br($resumo['valor_inicial']) ?></div></div></div>
        <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Pagamentos</div><div class="value"><?= money_br($resumo['pagamentos']) ?></div></div></div>
        <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Entradas/Saídas</div><div class="value"><?= money_br($resumo['entradas'] - $resumo['saidas']) ?></div></div></div>
        <div class="col-6 col-xl-3"><div class="card-soft metric-card"><div class="label">Calculado</div><div class="value"><?= money_br($resumo['calculado']) ?></div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-soft p-3 p-md-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Ordens pendentes de recebimento</h2>
                <div class="table-responsive">
                    <table class="table">
                        <thead><tr><th>OS</th><th>Cliente / Veículo</th><th>Status</th><th>Total</th><th>Receber</th></tr></thead>
                        <tbody>
                        <?php foreach ($ordensPendentes as $o): ?>
                            <tr>
                                <td><strong>#<?= (int)$o['id'] ?></strong></td>
                                <td><strong><?= e($o['cliente_nome']) ?></strong><br><small class="text-muted"><?= e($o['modelo']) ?> <?= e($o['placa'] ? '· ' . $o['placa'] : '') ?></small></td>
                                <td><?= status_badge($o['status']) ?></td>
                                <td><strong><?= money_br((float)$o['valor_total']) ?></strong></td>
                                <td>
                                    <form method="post" class="d-flex gap-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="acao" value="receber">
                                        <input type="hidden" name="ordem_id" value="<?= (int)$o['id'] ?>">
                                        <select class="form-select form-select-sm" name="forma_pagamento">
                                            <option value="pix">Pix</option><option value="dinheiro">Dinheiro</option><option value="cartao_debito">Cartão débito</option><option value="cartao_credito">Cartão crédito</option><option value="fiado">Fiado</option><option value="cortesia">Cortesia</option>
                                        </select>
                                        <button class="btn btn-sm btn-success" data-confirm="Confirmar recebimento da OS #<?= (int)$o['id'] ?> no valor de <?= money_br((float)$o['valor_total']) ?>?">Receber</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (!$ordensPendentes): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhuma OS pendente.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-soft p-3 p-md-4">
                <h2 class="h5 fw-bold mb-3">Pagamentos recentes</h2>
                <?php if (!$pagamentos): ?><p class="text-muted mb-0">Nenhum pagamento neste caixa.</p><?php else: ?>
                    <div class="table-responsive"><table class="table"><thead><tr><th>Hora</th><th>OS</th><th>Cliente</th><th>Forma</th><th>Valor</th></tr></thead><tbody><?php foreach ($pagamentos as $p): ?><tr><td><?= date('H:i', strtotime($p['criado_em'])) ?></td><td>#<?= (int)$p['ordem_id'] ?></td><td><?= e($p['cliente_nome']) ?></td><td><?= e(str_replace('_',' ', $p['forma_pagamento'])) ?></td><td><?= money_br((float)$p['valor']) ?></td></tr><?php endforeach; ?></tbody></table></div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card-soft p-3 p-md-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Entrada ou saída manual</h2>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="movimentacao">
                    <div class="mb-3"><label class="form-label">Tipo</label><select class="form-select" name="tipo"><option value="entrada">Entrada</option><option value="saida">Saída</option></select></div>
                    <div class="mb-3"><label class="form-label">Descrição</label><input class="form-control" name="descricao" placeholder="Ex.: compra de produto, troco..." required></div>
                    <div class="mb-3"><label class="form-label">Valor</label><input class="form-control" name="valor" data-money required></div>
                    <button class="btn btn-outline-primary w-100">Registrar</button>
                </form>
                <?php if ($movimentacoes): ?><hr><strong>Últimas movimentações</strong><?php foreach ($movimentacoes as $m): ?><div class="small-muted mt-2"><?= date('H:i', strtotime($m['criado_em'])) ?> · <?= e(ucfirst($m['tipo'])) ?> · <?= e($m['descricao']) ?> · <?= money_br((float)$m['valor']) ?></div><?php endforeach; ?><?php endif; ?>
            </div>
            <div class="card-soft p-3 p-md-4">
                <h2 class="h5 fw-bold mb-3">Fechar caixa</h2>
                <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="acao" value="fechar">
                    <div class="mb-3"><label class="form-label">Valor contado/informado</label><input class="form-control" name="valor_informado" data-money value="<?= e(decimal_br($resumo['calculado'])) ?>" required></div>
                    <div class="mb-3"><label class="form-label">Observações</label><textarea class="form-control" name="observacoes_fechamento" rows="3"></textarea></div>
                    <button class="btn btn-dark w-100" data-confirm="Fechar o caixa atual? Após fechar, ele irá para impressão.">Fechar e imprimir</button>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
<?php render_footer(); ?>
