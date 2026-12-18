<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin','atendente']);

$pdo = db();
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar') {
        $id = (int)($_POST['id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $descricao = trim($_POST['descricao'] ?? '');
        $preco = parse_money($_POST['preco'] ?? 0);
        $tempo = $_POST['tempo_estimado'] !== '' ? (int)$_POST['tempo_estimado'] : null;
        $comissao = parse_money($_POST['comissao_percentual'] ?? 0);

        if ($nome === '') {
            flash('danger', 'Informe o nome do serviço.');
        } elseif ($id > 0) {
            $stmt = $pdo->prepare('UPDATE servicos SET nome=?, descricao=?, preco=?, tempo_estimado=?, comissao_percentual=? WHERE id=?');
            $stmt->execute([$nome, $descricao, $preco, $tempo, $comissao, $id]);
            log_action('Serviço atualizado', 'servicos', $id);
            flash('success', 'Serviço atualizado com sucesso.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO servicos (nome, descricao, preco, tempo_estimado, comissao_percentual) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$nome, $descricao, $preco, $tempo, $comissao]);
            log_action('Serviço cadastrado', 'servicos', (int)$pdo->lastInsertId());
            flash('success', 'Serviço cadastrado com sucesso.');
        }
        redirect('servicos.php');
    }

    if ($acao === 'alternar') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE servicos SET ativo = IF(ativo=1,0,1) WHERE id=?')->execute([$id]);
        log_action('Serviço ativado/inativado', 'servicos', $id);
        flash('success', 'Status do serviço atualizado.');
        redirect('servicos.php');
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM servicos WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$servicos = $pdo->query('SELECT * FROM servicos ORDER BY ativo DESC, nome ASC')->fetchAll();
render_header('Serviços', 'servicos');
?>
<div class="row g-4 servicos-page">
    <div class="col-12">
        <div class="card-soft p-3 p-md-4 servicos-list-card">
            <h2 class="h5 fw-bold mb-3">Tabela de serviços</h2>
            <div class="table-responsive servicos-table-wrap">
                <table class="table table-sm servicos-table servicos-mobile-cards align-middle">
                    <thead>
                        <tr>
                            <th>Serviço</th>
                            <th>Preço</th>
                            <th>Tempo</th>
                            <th>Comissão</th>
                            <th>Status</th>
                            <th>Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($servicos as $s): ?>
                        <tr>
                            <td data-label="Serviço" class="servico-info"><strong><?= e($s['nome']) ?></strong><?php if (!empty($s['descricao'])): ?><br><small class="text-muted"><?= e($s['descricao']) ?></small><?php endif; ?></td>
                            <td data-label="Preço" class="servico-preco"><?= decimal_br((float)$s['preco']) ?></td>
                            <td data-label="Tempo"><?= $s['tempo_estimado'] ? (int)$s['tempo_estimado'] . ' min' : '-' ?></td>
                            <td data-label="Comissão"><?= decimal_br((float)$s['comissao_percentual']) ?>%</td>
                            <td data-label="Status"><?= $s['ativo'] ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>' ?></td>
                            <td data-label="Ações" class="servicos-actions">
                                <div class="mini-actions mini-actions-vertical">
                                    <a class="btn btn-outline-primary btn-mini-action" href="servicos.php?edit=<?= (int)$s['id'] ?>#form-servico">Editar</a>
                                    <form method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="acao" value="alternar">
                                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                        <button class="btn btn-outline-secondary btn-mini-action" type="submit" data-confirm="Alterar status deste serviço?">
                                            <?= $s['ativo'] ? 'Inativar' : 'Ativar' ?>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$servicos): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhum serviço cadastrado.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5" id="form-servico">
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Editar serviço' : 'Novo serviço' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="salvar">
                <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                <div class="mb-3"><label class="form-label">Nome *</label><input class="form-control" name="nome" required value="<?= e($edit['nome'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">Descrição</label><textarea class="form-control" name="descricao" rows="3"><?= e($edit['descricao'] ?? '') ?></textarea></div>
                <div class="row g-2">
                    <div class="col-6 mb-3"><label class="form-label">Preço</label><input class="form-control" name="preco" data-money value="<?= e(isset($edit['preco']) ? decimal_br((float)$edit['preco']) : '0,00') ?>"></div>
                    <div class="col-6 mb-3"><label class="form-label">Tempo min.</label><input class="form-control" type="number" min="0" name="tempo_estimado" value="<?= e($edit['tempo_estimado'] ?? '') ?>"></div>
                </div>
                <div class="mb-3"><label class="form-label">Comissão %</label><input class="form-control" name="comissao_percentual" data-money value="<?= e(isset($edit['comissao_percentual']) ? decimal_br((float)$edit['comissao_percentual']) : '0,00') ?>"></div>
                <div class="d-grid gap-2"><button class="btn btn-primary">Salvar serviço</button><?php if ($edit): ?><a class="btn btn-outline-secondary" href="servicos.php">Cancelar edição</a><?php endif; ?></div>
            </form>
        </div>
    </div>
</div>
<?php render_footer(); ?>
