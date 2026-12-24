<?php
// session auth helper
const AUTH_USERS = [
    'Admin' =>[
        'hash' =>'$2y$10$NcbYJK6h3A8K7yqfXnWen.lOBUS9KG8mT7/Ud5QugLG.1NmUzmNRK',
        'role' =>'admin',
    ],
    'viewer' =>[
        'hash' =>'$2y$10$EsSB7u8FUoC9adoptFKUGOEJTda.B0geSMqp9DKKKTeYkJ0mbfsmq',
        'role' =>'viewer',
    ],
];

// lockout settings
const AUTH_MAX_ATTEMPTS = 5;
const AUTH_LOCKOUT_SECS = 300;

// set cookie params
function auth_set_cookie_params(): void
{
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' =>0,
        'path' =>'/',
        'secure' =>$secure,
        'httponly' =>true,
        'samesite' =>'Strict',
    ]);
}

// start session
function auth_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        auth_set_cookie_params();
        session_start();
    }
}

// get csrf token
function csrf_token(): string
{
    auth_session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// verify csrf token
function csrf_verify(): void
{
    $submitted = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals(csrf_token(), $submitted)) {
        http_response_code(403);
        // show error page
        $error_page = __DIR__ . '/../errors/403.php';
        if (file_exists($error_page)) {
            require $error_page;
        } else {
            echo 'Forbidden: Invalid or missing CSRF token.';
        }
        exit;
    }
}

// check lockout
function auth_is_locked(string $username): bool
{
    auth_session_start();
    $key = 'bf_' . md5($username);
    $data = $_SESSION[$key] ?? null;
    if (!$data) {
        return false;
    }
    if ($data['attempts'] >= AUTH_MAX_ATTEMPTS) {
        $elapsed = time() - $data['last_attempt'];
        if ($elapsed < AUTH_LOCKOUT_SECS) {
            return true;
        }
        // reset expired lockout
        unset($_SESSION[$key]);
    }
    return false;
}

// remaining lockout time
function auth_lockout_remaining(string $username): int
{
    auth_session_start();
    $key = 'bf_' . md5($username);
    $data = $_SESSION[$key] ?? null;
    if (!$data || $data['attempts'] < AUTH_MAX_ATTEMPTS) {
        return 0;
    }
    $remaining = AUTH_LOCKOUT_SECS - (time() - $data['last_attempt']);
    return max(0, (int) $remaining);
}

// record failed login
function auth_record_failure(string $username): void
{
    auth_session_start();
    $key = 'bf_' . md5($username);
    $data = $_SESSION[$key] ?? ['attempts' =>0, 'last_attempt' =>0];

    // reset expired counter
    if (
        $data['attempts'] >= AUTH_MAX_ATTEMPTS &&
        (time() - $data['last_attempt']) >= AUTH_LOCKOUT_SECS
    ) {
        $data = ['attempts' =>0, 'last_attempt' =>0];
    }

    $data['attempts']++;
    $data['last_attempt'] = time();
    $_SESSION[$key] = $data;
}

// clear failures
function auth_clear_failures(string $username): void
{
    auth_session_start();
    unset($_SESSION['bf_' . md5($username)]);
}

// attempt login
function auth_attempt(string $username, string $password): string|false
{
    if (auth_is_locked($username)) {
        return false;
    }

    $users = AUTH_USERS;
    if (!isset($users[$username])) {
        // prevent username enumeration
        auth_record_failure('__unknown__');
        return false;
    }

    if (password_verify($password, $users[$username]['hash'])) {
        auth_clear_failures($username);
        return $users[$username]['role'];
    }

    auth_record_failure($username);
    return false;
}

// require auth role
function auth_require(array $allowed_roles = ['admin', 'viewer']): void
{
    auth_session_start();

    $logged_in = !empty($_SESSION['auth_user']) && !empty($_SESSION['auth_role']);

    if (!$logged_in || !in_array($_SESSION['auth_role'], $allowed_roles, true)) {
        // safe return url
        $raw = $_SERVER['REQUEST_URI'] ?? '';
        $parsed = parse_url($raw);
        // relative paths only
        $safe_return = (isset($parsed['path']) && !isset($parsed['host']))
            ? urlencode($raw)
            : '';

        header('Location: ../Backend/login.php' . ($safe_return ? '?return=' . $safe_return : ''));
        exit;
    }
}

// current user role
function auth_role(): ?string
{
    auth_session_start();
    return $_SESSION['auth_role'] ?? null;
}

// current username
function auth_user(): ?string
{
    auth_session_start();
    return $_SESSION['auth_user'] ?? null;
}

// destroy session
function auth_logout(): void
{
    auth_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 3600,
            $p['path'],
            $p['domain'],
            $p['secure'],
            $p['httponly']
        );
    }
    session_destroy();
    header('Location: ../Backend/login.php?logged_out=1');
    exit;
}
