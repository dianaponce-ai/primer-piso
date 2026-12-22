<?php

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $secure = (($_SERVER['HTTPS'] ?? '') && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('ppcrm');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => base_path() . '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    $u = $id ? row('SELECT id, name, email, role FROM users WHERE id = ? AND active = 1', [$id]) : null;
    return $u;
}

function require_login(): array
{
    $u = user();
    if (!$u) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('crm/ingresar');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login();
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('Esta sección es para el rol Administración.');
    }
    return $u;
}

function attempt_login(string $email, string $pass): bool
{
    $key = 'login_fail_' . sha1(strtolower($email) . client_ip());
    $fails = (int)setting($key, '0');
    if ($fails >= 5) {
        $last = (int)setting($key . '_t', '0');
        if (time() - $last < 900) return false;
    }
    $u = row('SELECT * FROM users WHERE email = ? AND active = 1', [strtolower($email)]);
    if ($u && password_verify($pass, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = (int)$u['id'];
        update('users', (int)$u['id'], ['last_login_at' => now()]);
        setting_set($key, '0');
        return true;
    }
    usleep(400000);
    setting_set($key, (string)($fails + 1));
    setting_set($key . '_t', (string)time());
    return false;
}

function logout(): void
{
    $_SESSION = [];
    session_destroy();
}
