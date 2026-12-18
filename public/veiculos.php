<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','atendente','caixa']);

$pdo = db();
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar') {
        $id = (int)($_POST['id'] ?? 0);
        $clienteId = (int)($_POST['cliente_id'] ?? 0);
        $placa = strtoupper(trim($_POST['placa'] ?? ''));
        $marca = trim($_POST['marca'] ?? '');
        $modelo = trim($_POST['modelo'] ?? '');
        $cor = trim($_POST['cor'] ?? '');
        $tipo = $_POST['tipo'] ?? 'carro';
        $obs = trim($_POST['observacoes'] ?? '');

        if ($clienteId <= 0 || $modelo === '') {
            flash('danger', 'Informe cliente e modelo do veículo.');
        } elseif ($id > 0) {
            $stmt = $pdo->prepare('UPDATE veiculos SET cliente_id=?, placa=?, marca=?, modelo=?, cor=?, tipo=?, observacoes=? WHERE id=?');
            $stmt->execute([$clienteId, $placa, $marca, $modelo, $cor, $tipo, $obs, $id]);
            log_action('Veículo atualizado', 'veiculos', $id);
            flash('success', 'Veículo atualizado com sucesso.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO veiculos (cliente_id, placa, marca, modelo, cor, tipo, observacoes) VALUES (?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$clienteId, $placa, $marca, $modelo, $cor, $tipo, $obs]);
            log_action('Veículo cadastrado', 'veiculos', (int)$pdo->lastInsertId());
            flash('success', 'Veículo cadastrado com sucesso.');
        }
        redirect('veiculos.php');
    }

    if ($acao === 'alternar') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE veiculos SET ativo = IF(ativo=1,0,1) WHERE id=?')->execute([$id]);
        log_action('Veículo ativado/inativado', 'veiculos', $id);
        flash('success', 'Status do veículo atualizado.');
        redirect('veiculos.php');
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM veiculos WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$clientes = $pdo->query('SELECT id, nome FROM clientes WHERE ativo = 1 ORDER BY nome')->fetchAll();
$q = trim($_GET['q'] ?? '');
$sql = "SELECT v.*, c.nome AS cliente_nome, c.whatsapp
        FROM veiculos v
        JOIN clientes c ON c.id = v.cliente_id";
$params = [];
if ($q !== '') {
    $sql .= ' WHERE v.placa LIKE ? OR v.modelo LIKE ? OR v.marca LIKE ? OR c.nome LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like, $like];
}
$sql .= ' ORDER BY v.id DESC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$veiculos = $stmt->fetchAll();

render_header('Veículos', 'veiculos');
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Editar veículo' : 'Novo veículo' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="salvar">
                <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                <div class="mb-3">
                    <label class="form-label">Cliente *</label>
                    <select class="form-select" name="cliente_id" required>
                        <option value="">Selecione</option>
                        <?php foreach ($clientes as $cliente): ?>
                            <option value="<?= (int)$cliente['id'] ?>" <?= (int)($edit['cliente_id'] ?? 0) === (int)$cliente['id'] ? 'selected' : '' ?>><?= e($cliente['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small><a href="clientes.php">Cadastrar cliente</a></small>
                </div>
                <div class="row g-2">
                    <div class="col-6 mb-3"><label class="form-label">Placa</label><input class="form-control text-uppercase" name="placa" value="<?= e($edit['placa'] ?? '') ?>"></div>
                    <div class="col-6 mb-3"><label class="form-label">Cor</label><input class="form-control" name="cor" value="<?= e($edit['cor'] ?? '') ?>"></div>
                </div>
                <div class="mb-3"><label class="form-label">Marca</label><input class="form-control" name="marca" value="<?= e($edit['marca'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">Modelo *</label><input class="form-control" name="modelo" required value="<?= e($edit['modelo'] ?? '') ?>"></div>
                <div class="mb-3">
                    <label class="form-label">Tipo</label>
                    <select class="form-select" name="tipo">
                        <?php foreach (['carro'=>'Carro','moto'=>'Moto','caminhonete'=>'Caminhonete','caminhao'=>'Caminhão','outro'=>'Outro'] as $key=>$label): ?>
                            <option value="<?= e($key) ?>" <?= ($edit['tipo'] ?? 'carro') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label class="form-label">Observações</label><textarea class="form-control" name="observacoes" rows="3"><?= e($edit['observacoes'] ?? '') ?></textarea></div>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary">Salvar veículo</button>
                    <?php if ($edit): ?><a class="btn btn-outline-secondary" href="veiculos.php">Cancelar edição</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-soft p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                <div><h2 class="h5 fw-bold mb-1">Veículos cadastrados</h2><p class="text-muted mb-0">Busque por placa, cliente, marca ou modelo.</p></div>
                <form class="d-flex gap-2" method="get"><input class="form-control" name="q" placeholder="Buscar" value="<?= e($q) ?>"><button class="btn btn-outline-primary">Buscar</button></form>
            </div>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Veículo</th><th>Cliente</th><th>Tipo</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($veiculos as $v): ?>
                        <tr>
                            <td><strong><?= e($v['modelo']) ?></strong><br><small class="text-muted"><?= e(trim(($v['marca'] ?? '') . ' ' . ($v['cor'] ?? ''))) ?> <?= e($v['placa'] ? '· ' . $v['placa'] : '') ?></small></td>
                            <td><?= e($v['cliente_nome']) ?><br><small class="text-muted"><?= e($v['whatsapp']) ?></small></td>
                            <td><?= e(ucfirst($v['tipo'])) ?></td>
                            <td><?= $v['ativo'] ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>' ?></td>
                            <td class="text-end"><div class="btn-group btn-group-sm"><a class="btn btn-outline-primary" href="veiculos.php?edit=<?= (int)$v['id'] ?>">Editar</a><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?= (int)$v['id'] ?>"><button class="btn btn-outline-secondary" data-confirm="Alterar status deste veículo?" type="submit"><?= $v['ativo'] ? 'Inativar' : 'Ativar' ?></button></form></div></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$veiculos): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhum veículo encontrado.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
