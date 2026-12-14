<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_admin();
try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
        $rows = db()->query('SELECT id,username,role,is_active,created_at FROM users ORDER BY id')->fetchAll();
        respond(['success'=>true,'users'=>$rows]);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        $input = body_json();
        $username = trim((string)($input['username'] ?? ''));
        $password = (string)($input['password'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_.-]{4,40}$/', $username)) respond(['success'=>false,'error'=>'نام کاربری باید ۴ تا ۴۰ نویسه انگلیسی باشد.'], 422);
        if (strlen($password) < 10) respond(['success'=>false,'error'=>'رمز عبور باید حداقل ۱۰ نویسه باشد.'], 422);
        $stmt = db()->prepare('INSERT INTO users (username,password_hash,role,is_active) VALUES (?,?,?,1)');
        try { $stmt->execute([$username,password_hash($password,PASSWORD_DEFAULT),'agent']); }
        catch (PDOException $e) { respond(['success'=>false,'error'=>'این نام کاربری قبلاً ثبت شده است.'], 409); }
        respond(['success'=>true,'id'=>(int)db()->lastInsertId(),'username'=>$username]);
    }
    respond(['success'=>false,'error'=>'روش درخواست پشتیبانی نمی‌شود.'], 405);
} catch (Throwable $e) {
    respond(['success'=>false,'error'=>'خطا در مدیریت کاربران.'], 500);
}
