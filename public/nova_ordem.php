<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','atendente','caixa']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $clienteId = (int)($_POST['cliente_id'] ?? 0);
    $veiculoId = (int)($_POST['veiculo_id'] ?? 0);
    $funcionarioId = (int)($_POST['funcionario_id'] ?? 0) ?: null;
    $desconto = parse_money($_POST['desconto'] ?? 0);
    $observacoes = trim($_POST['observacoes'] ?? '');
    $servicoIds = array_map('intval', $_POST['servicos'] ?? []);
    $quantidades = $_POST['quantidade'] ?? [];

    if ($clienteId <= 0 || $veiculoId <= 0 || !$servicoIds) {
        flash('danger', 'Selecione cliente, veículo e pelo menos um serviço.');
        redirect('nova_ordem.php');
    }

    try {
        $pdo->beginTransaction();

        $stmtCheck = $pdo->prepare('SELECT COUNT(*) FROM veiculos WHERE id = ? AND cliente_id = ? AND ativo = 1');
        $stmtCheck->execute([$veiculoId, $clienteId]);
        if ((int)$stmtCheck->fetchColumn() === 0) {
            throw new RuntimeException('O veículo selecionado não pertence ao cliente informado ou está inativo.');
        }

        $placeholders = implode(',', array_fill(0, count($servicoIds), '?'));
        $stmtServicos = $pdo->prepare("SELECT * FROM servicos WHERE ativo = 1 AND id IN ($placeholders)");
        $stmtServicos->execute($servicoIds);
        $servicos = $stmtServicos->fetchAll();

        if (!$servicos) {
            throw new RuntimeException('Nenhum serviço válido foi encontrado.');
        }

        $valorBruto = 0.0;
        $itens = [];
        foreach ($servicos as $servico) {
            $sid = (int)$servico['id'];
            $qtd = max(1, (int)($quantidades[$sid] ?? 1));
            $preco = (float)$servico['preco'];
            $total = round($preco * $qtd, 2);
            $valorBruto += $total;
            $itens[] = [$sid, $servico['nome'], $preco, $qtd, $total];
        }
        $valorTotal = max(0, round($valorBruto - $desconto, 2));

        $stmt = $pdo->prepare("INSERT INTO ordens (cliente_id, veiculo_id, funcionario_id, status, valor_bruto, desconto, valor_total, observacoes)
                               VALUES (?, ?, ?, 'aguardando', ?, ?, ?, ?)");
        $stmt->execute([$clienteId, $veiculoId, $funcionarioId, $valorBruto, $desconto, $valorTotal, $observacoes]);
        $ordemId = (int)$pdo->lastInsertId();

        $stmtItem = $pdo->prepare("INSERT INTO ordem_servicos (ordem_id, servico_id, nome_snapshot, preco_snapshot, quantidade, total, funcionario_id)
                                   VALUES (?, ?, ?, ?, ?, ?, ?)");
        foreach ($itens as $item) {
            $stmtItem->execute([$ordemId, $item[0], $item[1], $item[2], $item[3], $item[4], $funcionarioId]);
        }

        $pdo->commit();
        log_action('Ordem de serviço criada', 'ordens', $ordemId);
        flash('success', 'Ordem de serviço criada com sucesso.');
        redirect('ordens.php?ver=' . $ordemId);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        flash('danger', $e->getMessage());
        redirect('nova_ordem.php');
    }
}

$clientes = $pdo->query('SELECT id, nome, whatsapp FROM clientes WHERE ativo = 1 ORDER BY nome')->fetchAll();
$veiculos = $pdo->query("SELECT v.*, c.nome AS cliente_nome FROM veiculos v JOIN clientes c ON c.id = v.cliente_id WHERE v.ativo = 1 AND c.ativo = 1 ORDER BY c.nome, v.modelo")->fetchAll();
$servicos = $pdo->query('SELECT * FROM servicos WHERE ativo = 1 ORDER BY nome')->fetchAll();
$funcionarios = $pdo->query("SELECT id, nome, role FROM usuarios WHERE ativo = 1 AND role IN ('admin','lavagem','atendente') ORDER BY nome")->fetchAll();

render_header('Nova ordem de serviço', 'nova_ordem');
?>
<form method="post">
    <?= csrf_field() ?>
    <div class="row g-4">
        <div class="col-xl-4">
            <div class="card-soft p-3 p-md-4 mb-4">
                <h2 class="h5 fw-bold mb-3">Dados da entrada</h2>
                <div class="mb-3">
                    <label class="form-label">Cliente *</label>
                    <select class="form-select" name="cliente_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($clientes as $c): ?>
                            <option value="<?= (int)$c['id'] ?>"><?= e($c['nome']) ?><?= $c['whatsapp'] ? ' · ' . e($c['whatsapp']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small><a href="clientes.php">Cadastrar novo cliente</a></small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Veículo *</label>
                    <select class="form-select" name="veiculo_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($veiculos as $v): ?>
                            <option data-cliente="<?= (int)$v['cliente_id'] ?>" value="<?= (int)$v['id'] ?>"><?= e($v['cliente_nome']) ?> · <?= e($v['modelo']) ?> <?= e($v['placa'] ? '· ' . $v['placa'] : '') ?> <?= e($v['cor'] ? '· ' . $v['cor'] : '') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small><a href="veiculos.php">Cadastrar novo veículo</a></small>
                </div>
                <div class="mb-3">
                    <label class="form-label">Responsável</label>
                    <select class="form-select" name="funcionario_id">
                        <option value="">Definir depois</option>
                        <?php foreach ($funcionarios as $f): ?>
                            <option value="<?= (int)$f['id'] ?>"><?= e($f['nome']) ?> · <?= e(role_label($f['role'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Desconto</label>
                    <input class="form-control" name="desconto" data-money data-desconto-os value="0,00">
                </div>
                <div class="mb-3">
                    <label class="form-label">Observações</label>
                    <textarea class="form-control" name="observacoes" rows="4" placeholder="Ex.: cuidado com insulfilm, bancos claros, cliente aguarda no local..."></textarea>
                </div>
                <div class="card-soft p-3 mb-3 bg-light shadow-none">
                    <div class="text-muted small fw-bold">Total previsto</div>
                    <div class="fs-3 fw-bold" data-total-os>R$ 0,00</div>
                </div>
                <button class="btn btn-primary w-100 btn-lg" type="submit">Salvar OS e enviar para lavagem</button>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card-soft p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-1">Serviços</h2>
                        <p class="text-muted mb-0">Selecione um ou mais serviços e ajuste a quantidade.</p>
                    </div>
                    <a class="btn btn-outline-primary" href="servicos.php">Gerenciar serviços</a>
                </div>
                <div class="row g-3">
                    <?php foreach ($servicos as $s): ?>
                        <div class="col-md-6" data-servico-row>
                            <label class="service-check d-block">
                                <div class="d-flex align-items-start justify-content-between gap-3">
                                    <div>
                                        <input class="form-check-input me-2" type="checkbox" name="servicos[]" value="<?= (int)$s['id'] ?>" data-servico-check data-preco="<?= e((string)$s['preco']) ?>">
                                        <strong><?= e($s['nome']) ?></strong>
                                        <div class="small-muted"><?= e($s['descricao']) ?></div>
                                    </div>
                                    <strong><?= money_br((float)$s['preco']) ?></strong>
                                </div>
                                <div class="row g-2 mt-2 align-items-end">
                                    <div class="col-6"><small class="text-muted">Qtd.</small><input class="form-control form-control-sm" type="number" min="1" value="1" name="quantidade[<?= (int)$s['id'] ?>]" data-servico-qty></div>
                                    <div class="col-6 text-end"><small class="text-muted"><?= $s['tempo_estimado'] ? (int)$s['tempo_estimado'] . ' min' : 'Tempo livre' ?></small></div>
                                </div>
                            </label>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$servicos): ?>
                        <div class="col-12"><div class="alert alert-warning mb-0">Cadastre pelo menos um serviço ativo antes de criar OS.</div></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>
<?php render_footer(); ?>
