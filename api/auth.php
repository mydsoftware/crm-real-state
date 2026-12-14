<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
ensure_schema();
$input = body_json();
$action = (string)($input['action'] ?? '');
try {
    if ($action === 'setup') {
        $count = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count !== 0) respond(['success'=>false,'error'=>'حساب مدیر قبلاً ساخته شده است.'], 409);
        $username = trim((string)($input['username'] ?? ''));
        $password = (string)($input['password'] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_.-]{4,40}$/', $username)) respond(['success'=>false,'error'=>'نام کاربری باید ۴ تا ۴۰ نویسه انگلیسی باشد.'], 422);
        if (strlen($password) < 10) respond(['success'=>false,'error'=>'رمز عبور مدیر باید حداقل ۱۰ نویسه باشد.'], 422);
        $stmt = db()->prepare('INSERT INTO users (username,first_name,last_name,password_hash,role,is_active) VALUES (?,?,?,?,'admin',1)');
        $stmt->execute([$username,'','',password_hash($password,PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>(int)db()->lastInsertId(),'username'=>$username,'first_name'=>'','last_name'=>'','role'=>'admin'];
        respond(['success'=>true,'user'=>$_SESSION['user']]);
    }
    if ($action === 'login') {
        $username = trim((string)($input['username'] ?? ''));
        $password = (string)($input['password'] ?? '');
        $stmt = db()->prepare('SELECT id,username,first_name,last_name,password_hash,role,is_active FROM users WHERE username=? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if (!$user || !(int)$user['is_active'] || !password_verify($password,$user['password_hash'])) {
            usleep(350000);
            respond(['success'=>false,'error'=>'نام کاربری یا رمز عبور صحیح نیست.'], 401);
        }
        session_regenerate_id(true);
        $_SESSION['user'] = ['id'=>(int)$user['id'],'username'=>$user['username'],'first_name'=>$user['first_name'],'last_name'=>$user['last_name'],'role'=>$user['role']];
        respond(['success'=>true,'user'=>$_SESSION['user']]);
    }
    if ($action === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(),'',time()-42000,$p['path'],$p['domain'] ?? '',$p['secure'],$p['httponly']);
        }
        session_destroy();
        respond(['success'=>true]);
    }
    respond(['success'=>false,'error'=>'درخواست نامعتبر است.'], 400);
} catch (Throwable $e) {
    respond(['success'=>false,'error'=>'خطا در عملیات حساب کاربری.'], 500);
}
