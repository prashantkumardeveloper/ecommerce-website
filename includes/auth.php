<?php
/**
 * Authentication, session management, CSRF protection, and role guards.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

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

function verify_csrf(?string $token = null): bool
{
    $candidate = $token ?? ($_POST['csrf_token'] ?? '');
    if ($candidate === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $candidate);
}

function require_valid_csrf(): void
{
    if (!verify_csrf()) {
        set_flash('error', 'Security verification failed. Please submit the form again.');
        redirect($_SERVER['REQUEST_URI'] ?? 'index.php');
    }
}

function current_auth(): ?array
{
    return $_SESSION['auth'] ?? null;
}

function is_logged_in(?string $role = null): bool
{
    $auth = current_auth();
    if (!$auth) {
        return false;
    }
    if ($role !== null) {
        return ($auth['role'] ?? '') === $role;
    }
    return true;
}

function role_home(string $role): string
{
    return match ($role) {
        'admin'  => 'admin/dashboard.php',
        'seller' => 'seller/dashboard.php',
        'staff'  => 'staff/dashboard.php',
        default  => 'user/dashboard.php',
    };
}

function require_role(string $role): array
{
    $auth = current_auth();
    if (!$auth) {
        set_flash('error', 'Please sign in to access this page.');
        redirect('login.php?role=' . urlencode($role));
    }
    if (($auth['role'] ?? '') !== $role) {
        set_flash('error', 'You do not have permission to access that section.');
        redirect(role_home($auth['role']));
    }
    return $auth;
}

function is_setup_needed(PDO $pdo): bool
{
    $stmt = $pdo->query("SELECT COUNT(*) FROM admins WHERE password_hash = '__SETUP_REQUIRED__'");
    return (int) $stmt->fetchColumn() > 0;
}

function attempt_login(PDO $pdo, string $role, string $email, string $password): array
{
    $allowed = [
        'user'   => ['table' => 'users',   'label' => 'Customer'],
        'seller' => ['table' => 'sellers', 'label' => 'Seller'],
        'staff'  => ['table' => 'staff',   'label' => 'Staff'],
        'admin'  => ['table' => 'admins',  'label' => 'Admin'],
    ];

    if (!isset($allowed[$role])) {
        return ['ok' => false, 'error' => 'Invalid account role selected.'];
    }

    $table = $allowed[$role]['table'];
    $stmt = $pdo->prepare("SELECT * FROM `{$table}` WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => trim(strtolower($email))]);
    $account = $stmt->fetch();

    if (!$account) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    if ($account['password_hash'] === '__SETUP_REQUIRED__') {
        return [
            'ok'    => false,
            'error' => 'Demo passwords have not been initialized yet. Visit setup.php first to set local passwords.',
        ];
    }

    if (!password_verify($password, $account['password_hash'])) {
        return ['ok' => false, 'error' => 'Invalid email or password.'];
    }

    if (($account['status'] ?? 'active') !== 'active') {
        $msg = $account['status'] === 'pending'
            ? 'Your seller account is pending Admin approval.'
            : 'This account is currently ' . $account['status'] . '. Contact support.';
        return ['ok' => false, 'error' => $msg];
    }

    session_regenerate_id(true);
    $_SESSION['auth'] = [
        'id'         => (int) $account['id'],
        'role'       => $role,
        'name'       => $account['full_name'],
        'email'      => $account['email'],
        'store_name' => $account['store_name'] ?? null,
        'department' => $account['department'] ?? null,
    ];

    return ['ok' => true, 'role' => $role];
}

function get_user_cart_count(PDO $pdo): int
{
    $auth = current_auth();
    if (!$auth || $auth['role'] !== 'user') {
        return 0;
    }
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart WHERE user_id = :uid');
    $stmt->execute([':uid' => $auth['id']]);
    return (int) $stmt->fetchColumn();
}
