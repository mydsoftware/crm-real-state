<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if (!is_file(__DIR__ . '/config.php')) {
    echo json_encode(['hosted'=>true,'configured'=>false,'authenticated'=>false,'initialized'=>false], JSON_UNESCAPED_UNICODE);
    exit;
}
require __DIR__ . '/common.php';
try {
    $count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
    $user = $_SESSION['user'] ?? null;
    echo json_encode([
        'hosted'=>true,'configured'=>true,'initialized'=>$count > 0,
        'authenticated'=>is_array($user),
        'user'=>$user,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['hosted'=>true,'configured'=>true,'database_ready'=>false,'error'=>'ساختار دیتابیس نصب نشده یا اتصال دیتابیس ناموفق است. فایل schema.sql را در phpMyAdmin اجرا کنید.'], JSON_UNESCAPED_UNICODE);
}
