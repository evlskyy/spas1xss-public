<?php
declare(strict_types=1);

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/totp.php';
require_once __DIR__ . '/telegram.php';

function boot(): void
{
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/store.php';

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_start();
    }
}

function users_store(): Store { return new Store('users'); }
function payloads_store(): Store { return new Store('payloads'); }
function reports_store(): Store { return new Store('reports'); }
function notes_store(): Store { return new Store('notes'); }

function user_display_name(array $u): string
{
    $name = trim((string)($u['display_name'] ?? ''));
    return $name !== '' ? $name : (string) $u['username'];
}

function user_initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = strtoupper(substr((string) ($parts[0] ?? '?'), 0, 1));
    $last  = strtoupper(substr((string) (end($parts) ?: ''), 0, 1));
    return $first . ($last !== $first ? $last : '');
}

function avatar_html(array $u, int $size = 32): string
{
    if (!empty($u['avatar']) && is_file(DATA_DIR . '/avatars/' . $u['avatar'])) {
        return '<img class="avatar" src="avatar.php?f=' . e(rawurlencode((string) $u['avatar'])) . '" alt="" width="' . $size . '" height="' . $size . '">';
    }

    $size = max(24, $size);
    $font = max(10, (int) round($size * 0.42));
    return '<span class="avatar avatar-fallback" style="width:' . $size . 'px;height:' . $size . 'px;font-size:' . $font . 'px" aria-hidden="true">'
        . e(user_initials(user_display_name($u)))
        . '</span>';
}

function current_user(): ?array
{
    $id = $_SESSION['uid'] ?? null;
    if (!$id) {
        return null;
    }
    $u = users_store()->find((string)$id);
    if (!$u) {
        return null;
    }
    return $u;
}

function authenticate_user(string $username, string $password): ?array
{
    $username = trim($username);
    foreach (users_store()->all() as $u) {
        if (hash_equals((string) $u['username'], $username) && password_verify($password, (string) $u['pass'])) {
            return $u;
        }
    }
    return null;
}

function start_session(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (string) $u['id'];
}

function login_user(string $username, string $password): bool
{
    $u = authenticate_user($username, $password);
    if (!$u || !empty($u['totp_enabled'])) {
        return false;
    }
    start_session($u);
    return true;
}

function begin_2fa(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['pending_2fa'] = [
        'uid' => (string) $u['id'],
        'username' => (string) $u['username'],
        'expires' => time() + 300,
        'attempts' => 0,
    ];
}

function pending_2fa_user(): ?array
{
    $pending = $_SESSION['pending_2fa'] ?? null;
    if (!is_array($pending) || empty($pending['uid']) || (int) ($pending['expires'] ?? 0) < time()) {
        unset($_SESSION['pending_2fa']);
        return null;
    }

    $u = users_store()->find((string) $pending['uid']);
    if (!$u || empty($u['totp_enabled'])) {
        unset($_SESSION['pending_2fa']);
        return null;
    }

    return $u;
}

function verify_password(array $u, string $password): bool
{
    return password_verify($password, (string) ($u['pass'] ?? ''));
}

function verify_second_factor(array $u, string $code, bool $consume = true): bool
{
    $code = trim($code);

    if (preg_match('/^\d{6}$/', $code) === 1) {
        $step = null;
        if (!totp_verify((string) ($u['totp_secret'] ?? ''), $code, 1, $step)) {
            return false;
        }
        if ($step <= (int) ($u['totp_last_step'] ?? 0)) {
            return false;
        }
        if ($consume) {
            users_store()->update((string) $u['id'], ['totp_last_step' => $step]);
        }
        return true;
    }

    $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    $stored = $u['recovery_codes'] ?? [];
    if (!is_array($stored)) {
        return false;
    }

    foreach ($stored as $i => $hash) {
        if (!is_string($hash)) {
            continue;
        }
        if (password_verify($normalized, $hash)) {
            if ($consume) {
                $remaining = [];
                foreach ($stored as $k => $value) {
                    if ((string) $k !== (string) $i) {
                        $remaining[] = $value;
                    }
                }
                users_store()->update((string) $u['id'], ['recovery_codes' => $remaining]);
            }
            return true;
        }
    }

    return false;
}

function complete_2fa(string $code): ?array
{
    $u = pending_2fa_user();
    if (!$u) {
        return null;
    }

    $pending = $_SESSION['pending_2fa'] ?? ['attempts' => 0];
    if ((int) ($pending['attempts'] ?? 0) >= 5) {
        unset($_SESSION['pending_2fa']);
        return null;
    }

    if (!verify_second_factor($u, $code, true)) {
        $_SESSION['pending_2fa']['attempts'] = (int) ($pending['attempts'] ?? 0) + 1;
        return null;
    }

    session_regenerate_id(true);
    unset($_SESSION['pending_2fa']);
    $_SESSION['uid'] = (string) $u['id'];

    return users_store()->find((string) $u['id']);
}

function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $t = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        exit('CSRF token tidak valid');
    }
}