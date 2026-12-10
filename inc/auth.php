<?php
/** Sessions for customers and admins (same users table, role column). */

function current_user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $u = !empty($_SESSION['uid']) ? row('SELECT * FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']]) : null;
    return $u;
}

function is_admin(): bool { $u = current_user(); return $u && in_array($u['role'], ['admin', 'staff'], true); }

function login_user(array $u): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id'];
    q('UPDATE users SET last_login = ? WHERE id = ?', [now(), $u['id']]);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function attempt_login(string $email, string $password): ?array
{
    // Simple throttle: 8 tries per 10 minutes per session.
    $_SESSION['login_tries'] = array_filter($_SESSION['login_tries'] ?? [], fn($t) => $t > time() - 600);
    if (count($_SESSION['login_tries']) >= 8) return null;
    $u = row('SELECT * FROM users WHERE LOWER(email) = LOWER(?) AND active = 1', [$email]);
    if ($u && password_verify($password, $u['password'])) {
        if (password_needs_rehash($u['password'], PASSWORD_DEFAULT)) {
            q('UPDATE users SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $u['id']]);
        }
        $_SESSION['login_tries'] = [];
        return $u;
    }
    $_SESSION['login_tries'][] = time();
    return null;
}

function require_customer(): array
{
    $u = current_user();
    if (!$u) redirect(url('account/login.php?next=' . rawurlencode($_SERVER['REQUEST_URI'] ?? '')));
    return $u;
}

function require_admin(): array
{
    $u = current_user();
    if (!$u || !in_array($u['role'], ['admin', 'staff'], true)) redirect(url('admin/login.php'));
    return $u;
}

/** Owner-only areas (settings, admin users). */
function require_owner(): array
{
    $u = require_admin();
    if ($u['role'] !== 'admin') { flash('Only the owner account can open that page.', 'error'); redirect(url('admin/')); }
    return $u;
}

function safe_next(string $next, string $fallback): string
{
    return ($next !== '' && str_starts_with($next, '/') && !str_starts_with($next, '//')) ? $next : $fallback;
}
