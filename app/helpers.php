<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function app_url(string $path = ''): string
{
    $base = APP_URL;
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $basePath = rtrim($scriptDir === '/' ? '' : $scriptDir, '/');
        $base = $scheme . '://' . $host . $basePath;
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        echo 'Sessão expirada ou token inválido.';
        exit;
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function money_br(float $value): string
{
    return 'R$ ' . number_format($value, 2, ',', '.');
}

function decimal_br($value): string
{
    return number_format((float)$value, 2, ',', '.');
}

function parse_money($value): float
{
    $value = trim((string)$value);
    if ($value === '') {
        return 0.0;
    }
    $value = str_replace(['R$', ' '], '', $value);
    if (str_contains($value, ',') && str_contains($value, '.')) {
        $value = str_replace('.', '', $value);
        $value = str_replace(',', '.', $value);
    } elseif (str_contains($value, ',')) {
        $value = str_replace(',', '.', $value);
    }
    return round((float)$value, 2);
}

function only_digits(?string $value): string
{
    return preg_replace('/\D+/', '', (string)$value) ?? '';
}

function status_label(string $status): string
{
    return match ($status) {
        'aberta' => 'Aberta',
        'aguardando' => 'Aguardando',
        'em_lavagem' => 'Em lavagem',
        'finalizacao' => 'Finalização',
        'pronto' => 'Pronto',
        'entregue' => 'Entregue',
        'cancelado' => 'Cancelado',
        default => ucfirst(str_replace('_', ' ', $status)),
    };
}

function status_badge(string $status): string
{
    $class = match ($status) {
        'aberta' => 'text-bg-secondary',
        'aguardando' => 'text-bg-warning',
        'em_lavagem' => 'text-bg-primary',
        'finalizacao' => 'text-bg-info',
        'pronto' => 'text-bg-success',
        'entregue' => 'text-bg-dark',
        'cancelado' => 'text-bg-danger',
        default => 'text-bg-secondary',
    };
    return '<span class="badge rounded-pill ' . $class . '">' . e(status_label($status)) . '</span>';
}

function role_label(string $role): string
{
    return match ($role) {
        'admin' => 'Admin',
        'atendente' => 'Atendente',
        'lavagem' => 'Lavagem',
        'caixa' => 'Caixa',
        default => ucfirst($role),
    };
}

function caixa_aberto(?int $usuarioId = null): ?array
{
    $sql = "SELECT c.*, u.nome AS usuario_nome
            FROM caixas c
            JOIN usuarios u ON u.id = c.usuario_id
            WHERE c.status = 'aberto'";
    $params = [];
    if ($usuarioId !== null) {
        $sql .= ' AND c.usuario_id = ?';
        $params[] = $usuarioId;
    }
    $sql .= ' ORDER BY c.id DESC LIMIT 1';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function caixa_aberto_geral(): ?array
{
    return caixa_aberto(null);
}

function setting(string $key, string $default = ''): string
{
    try {
        $stmt = db()->prepare('SELECT valor FROM configuracoes WHERE chave = ? LIMIT 1');
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? (string)$row['valor'] : $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function log_action(string $acao, ?string $alvo = null, ?int $alvoId = null): void
{
    try {
        $stmt = db()->prepare('INSERT INTO logs (usuario_id, acao, alvo, alvo_id, ip, user_agent) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([
            $_SESSION['user']['id'] ?? null,
            $acao,
            $alvo,
            $alvoId,
            $_SERVER['REMOTE_ADDR'] ?? null,
            $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);
    } catch (Throwable $e) {
        // Log não deve quebrar a operação principal.
    }
}

function build_whatsapp_link(?string $numero, string $mensagem): string
{
    $digits = only_digits($numero);
    if ($digits === '') {
        return '#';
    }
    if (!str_starts_with($digits, '55')) {
        $digits = '55' . $digits;
    }
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($mensagem);
}

function is_mobile_hint(): bool
{
    return isset($_SERVER['HTTP_USER_AGENT']) && preg_match('/Mobile|Android|iPhone|iPad/i', $_SERVER['HTTP_USER_AGENT']);
}
