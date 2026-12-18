<?php
require_once __DIR__ . '/../app/layout.php';
require_role(['admin']);

$pdo = db();
$edit = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $acao = $_POST['acao'] ?? '';

    if ($acao === 'salvar') {
        $id = (int)($_POST['id'] ?? 0);
        $nome = trim($_POST['nome'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $role = $_POST['role'] ?? 'atendente';
        $senha = (string)($_POST['senha'] ?? '');

        if ($nome === '' || $email === '') {
            flash('danger', 'Informe nome e e-mail.');
        } elseif (!in_array($role, ['admin','atendente','lavagem','caixa'], true)) {
            flash('danger', 'Perfil inválido.');
        } elseif ($id > 0) {
            if ($senha !== '') {
                $stmt = $pdo->prepare('UPDATE usuarios SET nome=?, email=?, role=?, senha=? WHERE id=?');
                $stmt->execute([$nome, $email, $role, password_hash($senha, PASSWORD_DEFAULT), $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE usuarios SET nome=?, email=?, role=? WHERE id=?');
                $stmt->execute([$nome, $email, $role, $id]);
            }
            log_action('Usuário atualizado', 'usuarios', $id);
            flash('success', 'Usuário atualizado com sucesso.');
        } else {
            if ($senha === '') {
                $senha = '123456';
            }
            $stmt = $pdo->prepare('INSERT INTO usuarios (nome, email, senha, role) VALUES (?, ?, ?, ?)');
            $stmt->execute([$nome, $email, password_hash($senha, PASSWORD_DEFAULT), $role]);
            log_action('Usuário cadastrado', 'usuarios', (int)$pdo->lastInsertId());
            flash('success', 'Usuário cadastrado com sucesso.');
        }
        redirect('usuarios.php');
    }

    if ($acao === 'alternar') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id === (int)current_user()['id']) {
            flash('danger', 'Você não pode inativar seu próprio usuário.');
        } else {
            $pdo->prepare('UPDATE usuarios SET ativo = IF(ativo=1,0,1) WHERE id=?')->execute([$id]);
            log_action('Usuário ativado/inativado', 'usuarios', $id);
            flash('success', 'Status do usuário atualizado.');
        }
        redirect('usuarios.php');
    }
}

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM usuarios WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $edit = $stmt->fetch() ?: null;
}

$usuarios = $pdo->query('SELECT * FROM usuarios ORDER BY ativo DESC, nome ASC')->fetchAll();
render_header('Usuários', 'usuarios');
?>
<div class="row g-4">
    <div class="col-lg-4">
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3"><?= $edit ? 'Editar usuário' : 'Novo usuário' ?></h2>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="acao" value="salvar">
                <input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
                <div class="mb-3"><label class="form-label">Nome *</label><input class="form-control" name="nome" required value="<?= e($edit['nome'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">E-mail *</label><input class="form-control" type="email" name="email" required value="<?= e($edit['email'] ?? '') ?>"></div>
                <div class="mb-3"><label class="form-label">Perfil</label><select class="form-select" name="role"><?php foreach (['admin','atendente','lavagem','caixa'] as $r): ?><option value="<?= e($r) ?>" <?= ($edit['role'] ?? 'atendente') === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select></div>
                <div class="mb-3"><label class="form-label">Senha <?= $edit ? '<small class="text-muted">deixe em branco para manter</small>' : '' ?></label><input class="form-control" type="password" name="senha" <?= $edit ? '' : 'required' ?>></div>
                <div class="d-grid gap-2"><button class="btn btn-primary">Salvar usuário</button><?php if ($edit): ?><a class="btn btn-outline-secondary" href="usuarios.php">Cancelar edição</a><?php endif; ?></div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-soft p-3 p-md-4">
            <h2 class="h5 fw-bold mb-3">Usuários do sistema</h2>
            <div class="table-responsive">
                <table class="table">
                    <thead><tr><th>Nome</th><th>E-mail</th><th>Perfil</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <tr>
                            <td><strong><?= e($u['nome']) ?></strong></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e(role_label($u['role'])) ?></td>
                            <td><?= $u['ativo'] ? '<span class="badge text-bg-success">Ativo</span>' : '<span class="badge text-bg-secondary">Inativo</span>' ?></td>
                            <td class="text-end"><div class="btn-group btn-group-sm"><a class="btn btn-outline-primary" href="usuarios.php?edit=<?= (int)$u['id'] ?>">Editar</a><form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-outline-secondary" type="submit" data-confirm="Alterar status deste usuário?"><?= $u['ativo'] ? 'Inativar' : 'Ativar' ?></button></form></div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php render_footer(); ?>
