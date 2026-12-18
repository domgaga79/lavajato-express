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
        $unidade = trim($_POST['unidade'] ?? 'un');
        $quantidade = parse_money($_POST['quantidade'] ?? 0);
        $estoqueMinimo = parse_money($_POST['estoque_minimo'] ?? 0);
        $custo = parse_money($_POST['custo'] ?? 0);

        if ($nome === '') {
            flash('danger', 'Informe o nome do produto.');
        } elseif ($id > 0) {
            $stmt = $pdo->prepare('UPDATE produtos SET nome=?, unidade=?, quantidade=?, estoque_minimo=?, custo=? WHERE id=?');
            $stmt->execute([$nome, $unidade, $quantidade, $estoqueMinimo, $custo, $id]);
            log_action('Produto atualizado', 'produtos', $id);
            flash('success', 'Produto atualizado com sucesso.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO produtos (nome, unidade, quantidade, estoque_minimo, custo) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$nome, $unidade, $quantidade, $estoqueMinimo, $custo]);
            log_action('Produto cadastrado', 'produtos', (int)$pdo->lastInsertId());
            flash('success', 'Produto cadastrado com sucesso.');
        }
        redirect('produtos.php');
    }

    if ($acao === 'ajustar') {
        $id = (int)($_POST['id'] ?? 0);
        $tipo = $_POST['tipo'] ?? 'entrada';
        $qtd = parse_money($_POST['qtd'] ?? 0);
        if ($id > 0 && $qtd > 0) {
            $operacao = $tipo === 'saida' ? '-' : '+';
            $stmt = $pdo->prepare("UPDATE produtos SET quantidade = GREATEST(0, quantidade $operacao ?) WHERE id=?");
            $stmt->execute([$qtd, $id]);
            log_action('Estoque ajustado', 'produtos', $id);
            flash('success', 'Estoque ajustado.');
        }
        redirect('produtos.php');
    }

    if ($acao === 'alternar') {
        $id = (int)($_POST['id'] ?? 0);
        $pdo->prepare('UPDATE produtos SET ativo = IF(ativo=1,0,1) WHERE id=?')->execute([$id]);
        log_action('Produto ativado/inativado', 'produtos', $id);
        flash('success', 'Status do produto atualizado.');
        redirect('produtos.php');
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM produtos WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$produtos = $pdo->query('SELECT * FROM produtos ORDER BY ativo DESC, nome ASC')->fetchAll();
render_header('Estoque', 'produtos');
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Editar produto' : 'Novo produto' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="salvar">
                <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                <div class="mb-3"><label class="form-label">Nome *</label><input class="form-control" name="nome" required value="<?= e($edit['nome'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">Unidade</label><input class="form-control" name="unidade" value="<?= e($edit['unidade'] ?? 'un') ?>" placeholder="un, litro, ml, kg"></div>
                <div class="row g-2">
                    <div class="col-6 mb-3"><label class="form-label">Quantidade</label><input class="form-control" name="quantidade" data-money value="<?= e(isset($edit['quantidade']) ? decimal_br((float)$edit['quantidade']) : '0,00') ?>"></div>
                    <div class="col-6 mb-3"><label class="form-label">Mínimo</label><input class="form-control" name="estoque_minimo" data-money value="<?= e(isset($edit['estoque_minimo']) ? decimal_br((float)$edit['estoque_minimo']) : '0,00') ?>"></div>
                </div>
                <div class="mb-3"><label class="form-label">Custo unitário</label><input class="form-control" name="custo" data-money value="<?= e(isset($edit['custo']) ? decimal_br((float)$edit['custo']) : '0,00') ?>"></div>
                <div class="d-grid gap-2"><button class="btn btn-primary">Salvar produto</button><?php if ($edit): ?><a class="btn btn-outline-secondary" href="produtos.php">Cancelar edição</a><?php endif; ?></div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3">Produtos e insumos</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Produto</th><th>Qtd.</th><th>Mínimo</th><th>Custo</th><th>Ajuste rápido</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($produtos as $p): ?>
                        <?php $baixo = (float)$p['quantidade'] <= (float)$p['estoque_minimo']; ?>
                        <tr>
                            <td><strong><?= e($p['nome']) ?></strong><br><?= $p['ativo'] ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>' ?> <?= $baixo ? '<span class="badge text-bg-warning">Estoque baixo</span>' : '' ?></td>
                            <td><?= decimal_br((float)$p['quantidade']) ?> <?= e($p['unidade']) ?></td>
                            <td><?= decimal_br((float)$p['estoque_minimo']) ?> <?= e($p['unidade']) ?></td>
                            <td><?= money_br((float)$p['custo']) ?></td>
                            <td>
                                <form method="post" class="d-flex gap-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="acao" value="ajustar">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <select class="form-select form-select-sm" name="tipo"><option value="entrada">+</option><option value="saida">-</option></select>
                                    <input class="form-control form-control-sm" name="qtd" placeholder="Qtd.">
                                    <button class="btn btn-sm btn-outline-primary">OK</button>
                                </form>
                            </td>
                            <td class="text-end"><div class="btn-group btn-group-sm"><a class="btn btn-outline-primary" href="produtos.php?edit=<?= (int)$p['id'] ?>">Editar</a><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>"><button class="btn btn-outline-secondary" data-confirm="Alterar status deste produto?" type="submit"><?= $p['ativo'] ? 'Inativar' : 'Ativar' ?></button></form></div></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$produtos): ?><tr><td colspan="6" class="text-center text-muted py-4">Nenhum produto cadastrado.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
