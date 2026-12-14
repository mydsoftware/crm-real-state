<?php
declare(strict_types=1);
$configFile = __DIR__ . '/config.php';
if (!is_file($configFile)) {
    http_response_code(503);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success'=>false,'error'=>'تنظیمات دیتابیس انجام نشده است. فایل api/config.php را بسازید.'], JSON_UNESCAPED_UNICODE);
    exit;
}
$config = require $configFile;
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('crm24melk_session');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Strict']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, private');
function respond(array $data, int $status=200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function db(): PDO {
    global $config;
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $dsn = 'mysql:host=' . $config['db_host'] . ';dbname=' . $config['db_name'] . ';charset=utf8mb4';
    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}
function body_json(): array {
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}
function ensure_schema(): void {
    static $done = false;
    if ($done) return;
    $pdo = db();
    $columns = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN, 0);
    if (!in_array('first_name', $columns, true)) $pdo->exec("ALTER TABLE users ADD COLUMN first_name VARCHAR(80) NOT NULL DEFAULT '' AFTER username");
    if (!in_array('last_name', $columns, true)) $pdo->exec("ALTER TABLE users ADD COLUMN last_name VARCHAR(80) NOT NULL DEFAULT '' AFTER first_name");
    $pdo->exec("CREATE TABLE IF NOT EXISTS crm_image_hashes (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        sha256 CHAR(64) NOT NULL,
        dhash CHAR(16) NULL,
        image_url VARCHAR(600) NOT NULL,
        thumb_url VARCHAR(600) NOT NULL,
        width INT UNSIGNED NOT NULL,
        height INT UNSIGNED NOT NULL,
        bytes INT UNSIGNED NOT NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        UNIQUE KEY uq_image_sha256 (sha256),
        KEY idx_image_dhash (dhash)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $done = true;
}
function require_auth(): array {
    ensure_schema();
    if (empty($_SESSION['user']['id'])) respond(['success'=>false,'error'=>'ابتدا وارد حساب شوید.'], 401);
    $stmt = db()->prepare('SELECT id,username,first_name,last_name,role,is_active FROM users WHERE id=? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user']['id']]);
    $fresh = $stmt->fetch();
    if (!$fresh || !(int)$fresh['is_active']) {
        $_SESSION = [];
        session_destroy();
        respond(['success'=>false,'error'=>'حساب کاربری غیرفعال است یا وجود ندارد.'], 401);
    }
    $_SESSION['user'] = ['id'=>(int)$fresh['id'],'username'=>$fresh['username'],'first_name'=>$fresh['first_name'],'last_name'=>$fresh['last_name'],'role'=>$fresh['role']];
    return $_SESSION['user'];
}
function require_admin(): array {
    $user = require_auth();
    if (($user['role'] ?? '') !== 'admin') respond(['success'=>false,'error'=>'دسترسی مدیر لازم است.'], 403);
    return $user;
}
function valid_type(string $type): bool {
    return in_array($type, ['properties','leads','activities','settings'], true);
}
