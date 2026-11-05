<?php
// config.php — Database connection via PDO & shared security helpers
// ───────────────────────────────────────────────────────────────────
// Configure via environment variables (recommended) or fall back to XAMPP defaults:
define('DB_HOST', getenv('EMS_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('EMS_DB_NAME') ?: 'employee_management_system');
define('DB_USER', getenv('EMS_DB_USER') ?: 'root');
define('DB_PASS', getenv('EMS_DB_PASS') !== false ? (string)getenv('EMS_DB_PASS') : '');

// Safe session start with hardened cookie parameters (skipped under CLI tests unless explicitly invoked)
function session_start_safe(): void {
    if (PHP_SAPI === 'cli') {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }
        return;
    }
    if (session_status() === PHP_SESSION_NONE) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}
session_start_safe();

// PDO connection with error handling
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $pdo = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME.";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
        } catch (PDOException $e) {
            error_log('EMS DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            die(json_encode(['success' => false, 'message' => 'Database connection failed.']));
        }
    }
    return $pdo;
}

// Security helpers: HTML escaping, CSRF protection, password verification
function e(?string $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string {
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrfToken(?string $token): bool {
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals((string)$_SESSION['csrf_token'], $token);
}

/**
 * Verifies a password against a stored bcrypt/argon2 hash, or falls back to
 * constant-time comparison for legacy plain-text seed rows.
 */
function verifyPassword(string $plain, string $stored): bool {
    if ($stored === '') {
        return false;
    }
    $info = password_get_info($stored);
    if (($info['algo'] ?? null) !== null && $info['algo'] !== 0) {
        return password_verify($plain, $stored);
    }
    return hash_equals($stored, $plain);
}

function passwordNeedsMigration(string $stored): bool {
    $info = password_get_info($stored);
    return ($info['algo'] ?? null) === null || $info['algo'] === 0 || password_needs_rehash($stored, PASSWORD_DEFAULT);
}

// Helper: flash messages via session
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}
function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Helper: redirect
function redirect(string $url): void {
    header("Location: $url"); exit;
}

// Helper: require admin login
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) redirect('login.php');
}
function requireAdmin(): void {
    requireLogin();
    if (($_SESSION['role'] ?? '') !== 'admin') redirect('dashboard.php');
}

// Helper: initials from name
function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    if (empty($parts)) {
        return '?';
    }
    $ini = strtoupper($parts[0][0]);
    if (isset($parts[1])) {
        $ini .= strtoupper($parts[1][0]);
    }
    return $ini;
}

// Helper: avatar color class cycle
function avatarClass(int $id): string {
    $classes = ['av-blue','av-green','av-amber','av-rose','av-purp'];
    return $classes[abs($id) % 5];
}

