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
        $nome = trim($_POST['nome'] ?? '');
        $whatsapp = trim($_POST['whatsapp'] ?? '');
        $cpfCnpj = trim($_POST['cpf_cnpj'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $endereco = trim($_POST['endereco'] ?? '');
        $obs = trim($_POST['observacoes'] ?? '');

        if ($nome === '') {
            flash('danger', 'Informe o nome do cliente.');
        } elseif ($id > 0) {
            $stmt = $pdo->prepare('UPDATE clientes SET nome=?, whatsapp=?, cpf_cnpj=?, email=?, endereco=?, observacoes=? WHERE id=?');
            $stmt->execute([$nome, $whatsapp, $cpfCnpj, $email, $endereco, $obs, $id]);
            log_action('Cliente atualizado', 'clientes', $id);
            flash('success', 'Cliente atualizado com sucesso.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO clientes (nome, whatsapp, cpf_cnpj, email, endereco, observacoes) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$nome, $whatsapp, $cpfCnpj, $email, $endereco, $obs]);
            log_action('Cliente cadastrado', 'clientes', (int)$pdo->lastInsertId());
            flash('success', 'Cliente cadastrado com sucesso.');
        }
        redirect('clientes.php');
    }

    if ($acao === 'alternar') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE clientes SET ativo = IF(ativo=1,0,1) WHERE id=?')->execute([$id]);
        log_action('Cliente ativado/inativado', 'clientes', $id);
        flash('success', 'Status do cliente atualizado.');
        redirect('clientes.php');
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM clientes WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$q = trim($_GET['q'] ?? '');
$sql = 'SELECT c.*, COUNT(v.id) AS total_veiculos FROM clientes c LEFT JOIN veiculos v ON v.cliente_id = c.id';
$params = [];
if ($q !== '') {
    $sql .= ' WHERE c.nome LIKE ? OR c.whatsapp LIKE ? OR c.cpf_cnpj LIKE ?';
    $like = '%' . $q . '%';
    $params = [$like, $like, $like];
}
$sql .= ' GROUP BY c.id ORDER BY c.nome ASC LIMIT 200';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$clientes = $stmt->fetchAll();

render_header('Clientes', 'clientes');
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Editar cliente' : 'Novo cliente' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="salvar">
                <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                <div class="mb-3">
                    <label class="form-label">Nome *</label>
                    <input class="form-control" name="nome" required value="<?= e($edit['nome'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">WhatsApp</label>
                    <input class="form-control" name="whatsapp" placeholder="(71) 99999-9999" value="<?= e($edit['whatsapp'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">CPF/CNPJ</label>
                    <input class="form-control" name="cpf_cnpj" value="<?= e($edit['cpf_cnpj'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">E-mail</label>
                    <input class="form-control" type="email" name="email" value="<?= e($edit['email'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Endereço</label>
                    <input class="form-control" name="endereco" value="<?= e($edit['endereco'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label class="form-label">Observações</label>
                    <textarea class="form-control" name="observacoes" rows="3"><?= e($edit['observacoes'] ?? '') ?></textarea>
                </div>
                <div class="d-grid gap-2">
                    <button class="btn btn-primary" type="submit">Salvar cliente</button>
                    <?php if ($edit): ?><a class="btn btn-outline-secondary" href="clientes.php">Cancelar edição</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-soft p-3 p-md-4">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">Clientes cadastrados</h2>
                    <p class="text-muted mb-0">Busque por nome, WhatsApp ou documento.</p>
                </div>
                <form class="d-flex gap-2" method="get">
                    <input class="form-control" name="q" placeholder="Buscar" value="<?= e($q) ?>">
                    <button class="btn btn-outline-primary">Buscar</button>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead><tr><th>Cliente</th><th>Contato</th><th>Veículos</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($clientes as $c): ?>
                        <tr>
                            <td><strong><?= e($c['nome']) ?></strong><br><small class="text-muted"><?= e($c['cpf_cnpj']) ?></small></td>
                            <td><?= e($c['whatsapp']) ?><br><small class="text-muted"><?= e($c['email']) ?></small></td>
                            <td><?= (int)$c['total_veiculos'] ?></td>
                            <td><?= $c['ativo'] ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>' ?></td>
                            <td class="text-end">
                                <div class="btn-group btn-group-sm">
                                    <a class="btn btn-outline-primary" href="clientes.php?edit=<?= (int)$c['id'] ?>">Editar</a>
                                    <form method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="acao" value="alternar">
                                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                        <button class="btn btn-outline-secondary" data-confirm="Alterar status deste cliente?" type="submit"><?= $c['ativo'] ? 'Inativar' : 'Ativar' ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$clientes): ?><tr><td colspan="5" class="text-center text-muted py-4">Nenhum cliente encontrado.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
