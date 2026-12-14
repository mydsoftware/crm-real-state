<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_admin();
try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $rows = db()->query('SELECT id,username,first_name,last_name,role,is_active,created_at FROM users ORDER BY id')->fetchAll();
        respond(['success'=>true,'users'=>$rows]);
    }
    if ($method === 'POST') {
        $input = body_json();
        $username = trim((string)($input['username'] ?? ''));
        $firstName = trim((string)($input['first_name'] ?? ''));
        $lastName = trim((string)($input['last_name'] ?? ''));
        $password = (string)($input['password'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_.-]{4,40}$/', $username)) respond(['success'=>false,'error'=>'نام کاربری باید ۴ تا ۴۰ نویسه انگلیسی باشد.'], 422);
        if ($firstName === '' || mb_strlen($firstName) > 80 || $lastName === '' || mb_strlen($lastName) > 80) respond(['success'=>false,'error'=>'نام و نام خانوادگی مشاور را کامل وارد کنید.'], 422);
        if (strlen($password) < 10) respond(['success'=>false,'error'=>'رمز عبور باید حداقل ۱۰ نویسه باشد.'], 422);
        $stmt = db()->prepare("INSERT INTO users (username,first_name,last_name,password_hash,role,is_active) VALUES (?,?,?,?, 'agent',1)");
        try { $stmt->execute([$username,$firstName,$lastName,password_hash($password,PASSWORD_DEFAULT)]); }
        catch (PDOException $e) { if ((string)$e->getCode() === '23000') respond(['success'=>false,'error'=>'این نام کاربری قبلاً ثبت شده است.'], 409); throw $e; }
        respond(['success'=>true,'id'=>(int)db()->lastInsertId(),'username'=>$username,'first_name'=>$firstName,'last_name'=>$lastName]);
    }
    if ($method === 'PUT') {
        $input = body_json();
        $id = (int)($input['id'] ?? 0);
        $firstName = trim((string)($input['first_name'] ?? ''));
        $lastName = trim((string)($input['last_name'] ?? ''));
        $role = (string)($input['role'] ?? '');
        $active = !empty($input['is_active']) ? 1 : 0;
        if ($id < 1 || $firstName === '' || mb_strlen($firstName) > 80 || $lastName === '' || mb_strlen($lastName) > 80 || !in_array($role,['admin','agent'],true)) {
            respond(['success'=>false,'error'=>'مشخصات یا نقش کاربر معتبر نیست.'], 422);
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT id,role,is_active FROM users WHERE id=? FOR UPDATE');
            $lock->execute([$id]);
            $target = $lock->fetch();
            if (!$target) { $pdo->rollBack(); respond(['success'=>false,'error'=>'کاربر پیدا نشد.'],404); }
            if ($target['role'] === 'admin' && (int)$target['is_active'] === 1 && ($role !== 'admin' || $active !== 1)) {
                $admins = $pdo->query("SELECT id FROM users WHERE role='admin' AND is_active=1 FOR UPDATE")->fetchAll();
                if (count($admins) <= 1) {
                    $pdo->rollBack();
                    respond(['success'=>false,'error'=>'تغییر نقش یا غیرفعال‌کردن آخرین مدیر فعال مجاز نیست.'],409);
                }
            }
            $update = $pdo->prepare('UPDATE users SET first_name=?,last_name=?,role=?,is_active=? WHERE id=?');
            $update->execute([$firstName,$lastName,$role,$active,$id]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
        if ((int)($_SESSION['user']['id'] ?? 0) === $id) {
            if ($active !== 1) { $_SESSION = []; session_destroy(); }
            else {
                $_SESSION['user']['first_name'] = $firstName;
                $_SESSION['user']['last_name'] = $lastName;
                $_SESSION['user']['role'] = $role;
            }
        }
        respond(['success'=>true,'user'=>['id'=>$id,'first_name'=>$firstName,'last_name'=>$lastName,'role'=>$role,'is_active'=>$active]]);
    }
    header('Allow: GET, POST, PUT');
    respond(['success'=>false,'error'=>'روش درخواست پشتیبانی نمی‌شود.'], 405);
} catch (Throwable $e) {
    respond(['success'=>false,'error'=>'خطا در مدیریت کاربران.'], 500);
}
