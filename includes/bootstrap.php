<?php
/*
 * Project Allocation System
 * c3 Batch sem-4 (2015-16): Hiren Italiya, Vatsal Jagani, Mohit Jain, Akshit Jariwala
 *
 * Shared setup for every page: database, session, escaping, CSRF,
 * sign-in checks and flash messages. Every page includes this file first.
 */

declare(strict_types=1);

const APP_NAME = 'Project Allocation';
const PASSWORD_MIN = 8;
const PASSWORD_MAX = 72;          // bcrypt only uses the first 72 bytes
const CAPTCHA_AFTER_FAILURES = 3; // per account, across sessions

/** Allocation stages stored in allocation_process.process */
const STAGES = [
    1 => 'Groups open',
    2 => 'Round 1: choose projects',
    3 => 'Round 1: allocated',
    4 => 'Round 2: choose projects',
    5 => 'Round 2: allocated',
    6 => 'Round 3: choose projects',
    7 => 'Round 3: allocated',
    8 => 'Finished',
];
const SELECTION_STAGES = [2, 4, 6];
const ALLOCATION_STAGES = [3, 5, 7];
const STAGE_GROUPS = 1;
const STAGE_FINISHED = 8;

define('APP_ROOT', dirname(__DIR__));

// Never show PHP errors or SQL to visitors; they go to the server log.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e): void {
    error_log('[project-allocation] ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    echo '<!doctype html><meta charset="utf-8"><title>Error</title>'
        . '<p>Something went wrong. Please try again.</p>';
});

send_security_headers();
start_session();

// ── Basics ──────────────────────────────────────────────────────────────────

function env(string $name, string $default): string
{
    $v = getenv($name);
    return ($v === false || $v === '') ? $default : $v;
}

/** HTML-escape anything that goes into a page. */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            env('PAS_DB_HOST', '127.0.0.1'),
            env('PAS_DB_PORT', '3306'),
            env('PAS_DB_NAME', 'project_db')
        );
        $pdo = new PDO($dsn, env('PAS_DB_USER', 'root'), env('PAS_DB_PASS', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

/** Run a prepared statement and return it. */
function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

/** First row or null. */
function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

/** Name of a group's preference table. The id is forced to an integer. */
function pref_table(int $leader): string
{
    return '`p_' . $leader . '`';
}

/** A whole number from user input, or null when it isn't one (max 6 digits, like the schema). */
function int_input($value): ?int
{
    if (!is_string($value) && !is_int($value)) {
        return null;
    }
    $value = trim((string) $value);
    return preg_match('/^\d{1,6}$/', $value) ? (int) $value : null;
}

// ── HTTP, session and CSRF ──────────────────────────────────────────────────

function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; "
        . "script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'; object-src 'none'");
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('pas_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

/** Call right after a successful sign-in, so an old session id can't be reused. */
function new_session_id(): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Every change goes through POST with a valid token. Anything else is refused. */
function require_post(): void
{
    $token = $_POST['csrf'] ?? '';
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST'
        || !is_string($token) || empty($_SESSION['csrf'])
        || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(400);
        flash('That form expired. Please try again.', 'error');
        redirect(back_target());
    }
}

/** Where to send someone after a refused form: their own home page. */
function back_target(): string
{
    if (isset($_SESSION['faculty'])) {
        return 'admin/index.php';
    }
    if (isset($_SESSION['student_id'])) {
        return 'student/index.php';
    }
    return 'index.php';
}

// ── URLs, redirects and messages ────────────────────────────────────────────

/** URL path of the app root ("" when it is the web root), worked out from this request. */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = str_replace('\\', '/', (string) realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $root = str_replace('\\', '/', APP_ROOT);
    $rel = ($script !== '' && strpos($script, $root . '/') === 0) ? substr($script, strlen($root)) : '';
    $name = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $base = ($rel !== '' && substr($name, -strlen($rel)) === $rel) ? substr($name, 0, -strlen($rel)) : '';
    return rtrim($base, '/');
}

/** Link to a page by its path from the app root, e.g. url('admin/index.php'). */
function url(string $path): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}

/** Messages survive one redirect. They live in the session, never in the URL. */
function flash(string $text, string $kind = 'ok'): void
{
    $_SESSION['flash'][] = ['text' => $text, 'kind' => $kind];
}

function take_flashes(): array
{
    $all = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $all;
}

// ── Allocation stage ────────────────────────────────────────────────────────

function process_row(): array
{
    return row('SELECT process, news FROM allocation_process WHERE id = 1')
        ?? ['process' => STAGE_GROUPS, 'news' => ''];
}

function stage(): int
{
    return (int) process_row()['process'];
}

// ── Sign-in checks ──────────────────────────────────────────────────────────
// Each check reads the database again, so a deleted, disabled or demoted
// account loses access at once instead of when its session ends.

function sign_out(string $message): void
{
    $_SESSION = [];
    session_regenerate_id(true);
    flash($message, 'error');
}

/** The signed-in, participating student, or a redirect to the sign-in page. */
function require_student(): array
{
    $id = $_SESSION['student_id'] ?? null;
    $s = $id === null ? null
        : row('SELECT * FROM students WHERE student_id = ? AND participate = 1', [(int) $id]);
    if ($s === null) {
        sign_out('Please sign in.');
        redirect('index.php');
    }
    if (stage() === STAGE_FINISHED) {
        sign_out('Project allocation is closed.');
        redirect('index.php');
    }
    return $s;
}

/** The signed-in, enabled faculty member (admin or not). */
function require_faculty(): array
{
    $id = $_SESSION['faculty'] ?? null;
    $f = $id === null ? null
        : row('SELECT faculty_id, name, admin FROM faculty WHERE faculty_id = ? AND enable = 1', [(int) $id]);
    if ($f === null) {
        sign_out('Please sign in.');
        redirect('admin/admin_login.php');
    }
    $_SESSION['faculty_name'] = $f['name'];
    if ((int) $f['admin'] === 1) {
        $_SESSION['admin'] = (int) $f['faculty_id'];
    } else {
        unset($_SESSION['admin']);
    }
    return $f;
}

function require_admin(): array
{
    $f = require_faculty();
    if ((int) $f['admin'] !== 1) {
        flash('Only an admin can open that page.', 'error');
        redirect('admin/index.php');
    }
    return $f;
}

// ── Passwords ───────────────────────────────────────────────────────────────

/** Columns we store password hashes in, by table. */
const PASSWORD_TABLES = ['students' => 'student_id', 'faculty' => 'faculty_id'];

/**
 * True when the password column can hold a hash. Databases made from the
 * original SQL file have varchar(20); sql/upgrade_2027.sql widens it.
 */
function password_column_ready(string $table): bool
{
    static $ready = [];
    if (!isset($ready[$table])) {
        $len = row(
            'SELECT CHARACTER_MAXIMUM_LENGTH AS len FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, 'password']
        );
        $ready[$table] = $len !== null && (int) $len['len'] >= 60;
    }
    return $ready[$table];
}

/** Checks a password against a stored hash, or against an old plain-text value. */
function check_password(string $given, ?string $stored): bool
{
    if ($stored === null || $stored === '') {
        return false;
    }
    $info = password_get_info($stored);
    if ($info['algo'] !== null && $info['algo'] !== 0) {
        return password_verify($given, $stored);
    }
    return hash_equals($stored, $given); // legacy plain text, upgraded on sign-in
}

/** Stores a hash. Returns false when the database still needs sql/upgrade_2027.sql. */
function save_password(string $table, int $id, string $plain): bool
{
    if (!isset(PASSWORD_TABLES[$table]) || !password_column_ready($table)) {
        return false;
    }
    $col = PASSWORD_TABLES[$table];
    q("UPDATE `$table` SET password = ? WHERE `$col` = ?", [password_hash($plain, PASSWORD_DEFAULT), $id]);
    return true;
}

/** Hash for a new account. Null when the database still needs the upgrade script. */
function new_password_hash(string $table, string $plain): ?string
{
    return password_column_ready($table) ? password_hash($plain, PASSWORD_DEFAULT) : null;
}

function password_problem(string $new, string $again): ?string
{
    if ($new !== $again) {
        return 'The two passwords don\'t match.';
    }
    $len = strlen($new);
    if ($len < PASSWORD_MIN || $len > PASSWORD_MAX) {
        return 'Use ' . PASSWORD_MIN . ' to ' . PASSWORD_MAX . ' characters.';
    }
    return null;
}

const UPGRADE_NEEDED = 'The database needs a one-time upgrade first: run sql/upgrade_2027.sql.';

// ── Sign-in throttling ──────────────────────────────────────────────────────
// After a few wrong passwords on one account, that account needs the picture
// code too. This is counted in the database, so a fresh session doesn't reset it.

function throttle_ready(): bool
{
    static $ready = null;
    if ($ready === null) {
        $ready = row(
            "SELECT 1 AS ok FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'login_throttle'"
        ) !== null;
    }
    return $ready;
}

function failures(string $key): int
{
    if (!throttle_ready()) {
        return 0;
    }
    $r = row(
        'SELECT failures FROM login_throttle WHERE user_key = ? AND last_failure > NOW() - INTERVAL 30 MINUTE',
        [$key]
    );
    return $r ? (int) $r['failures'] : 0;
}

function record_failure(string $key): void
{
    if (throttle_ready()) {
        q('INSERT INTO login_throttle (user_key, failures, last_failure) VALUES (?, 1, NOW())
           ON DUPLICATE KEY UPDATE
             failures = IF(last_failure > NOW() - INTERVAL 30 MINUTE, failures + 1, 1),
             last_failure = NOW()', [$key]);
    }
}

function clear_failures(string $key): void
{
    if (throttle_ready()) {
        q('DELETE FROM login_throttle WHERE user_key = ?', [$key]);
    }
}

function needs_captcha(string $key): bool
{
    return !empty($_SESSION['try']) || failures($key) >= CAPTCHA_AFTER_FAILURES;
}

/** Each code works once, so it can't be replayed. */
function captcha_ok($given): bool
{
    $code = $_SESSION['code'] ?? '';
    unset($_SESSION['code']);
    return is_string($given) && $code !== '' && hash_equals($code, strtolower(trim($given)));
}
