<?php
/**
 * Authentication, session management, CSRF protection, and role guards.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

/**
 * Stateless encrypted cookie session handler for serverless container runtimes (e.g. Vercel).
 */
class StatelessCookieSessionHandler implements SessionHandlerInterface
{
    private string $cookieName = 'shopsphere_sess';
    private string $encKey;
    private string $macKey;
    private bool $secure;

    public function __construct(string $secret, bool $secure)
    {
        $this->encKey = hash('sha256', 'enc:' . $secret, true);
        $this->macKey = hash('sha256', 'mac:' . $secret, true);
        $this->secure = $secure;
    }

    public function open(string $path, string $name): bool { return true; }
    public function close(): bool { return true; }
    public function destroy(string $id): bool
    {
        unset($_COOKIE[$this->cookieName]);
        if (!headers_sent()) {
            setcookie($this->cookieName, '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'httponly' => true,
                'secure'   => $this->secure,
                'samesite' => 'Lax',
            ]);
        }
        return true;
    }
    public function gc(int $max_lifetime): int|false { return 0; }

    public function read(string $id): string|false
    {
        $raw = $_COOKIE[$this->cookieName] ?? '';
        if ($raw === '' || !str_contains($raw, '.')) {
            return '';
        }
        [$b64, $sig] = explode('.', $raw, 2);
        $expected = hash_hmac('sha256', $b64, $this->macKey);
        if (!hash_equals($expected, $sig)) {
            return '';
        }
        $bin = base64_decode(strtr($b64, '-_', '+/'), true);
        if ($bin === false || strlen($bin) < 17) {
            return '';
        }
        $iv = substr($bin, 0, 16);
        $cipher = substr($bin, 16);
        $plain = openssl_decrypt($cipher, 'aes-256-cbc', $this->encKey, OPENSSL_RAW_DATA, $iv);
        return $plain !== false ? $plain : '';
    }

    public function write(string $id, string $data): bool
    {
        if (headers_sent()) {
            return true;
        }
        $iv = random_bytes(16);
        $cipher = openssl_encrypt($data, 'aes-256-cbc', $this->encKey, OPENSSL_RAW_DATA, $iv);
        if ($cipher === false) {
            return false;
        }
        $b64 = rtrim(strtr(base64_encode($iv . $cipher), '+/', '-_'), '=');
        $sig = hash_hmac('sha256', $b64, $this->macKey);
        setcookie($this->cookieName, $b64 . '.' . $sig, [
            'expires'  => 0,
            'path'     => '/',
            'httponly' => true,
            'secure'   => $this->secure,
            'samesite' => 'Lax',
        ]);
        return true;
    }
}

if (session_status() === PHP_SESSION_NONE) {
    if (ob_get_level() === 0) {
        ob_start();
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    $useStateless = (env_value('SESSION_DRIVER') === 'cookie') || (getenv('VERCEL') === '1');
    if ($useStateless) {
        $secret = env_value('APP_KEY')
            ?: hash('sha256', (string) env_value('DB_HOST', '') . '|' . (string) env_value('DB_NAME', '') . '|' . (string) env_value('DB_PASS', 'shopsphere'));
        session_set_save_handler(new StatelessCookieSessionHandler($secret, $isHttps), true);
    }

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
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
