<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_auth();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') respond(['success'=>false,'error'=>'روش درخواست نامعتبر است.'],405);
global $config;
try {
    $dir = rtrim((string)$config['upload_dir'],'/');
    $urlBase = rtrim((string)$config['upload_url'],'/');
    $sub = date('Y/m');
    $targetDir = $dir . '/' . $sub;
    if (!is_dir($targetDir) && !mkdir($targetDir,0755,true) && !is_dir($targetDir)) throw new RuntimeException('ساخت پوشه تصاویر ناموفق بود.');
    $saveImage = function(string $key, int $maxSide) use ($targetDir,$sub,$urlBase): array {
        if (empty($_FILES[$key]) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('فایل تصویر دریافت نشد.');
        $tmp = $_FILES[$key]['tmp_name'];
        $info = getimagesize($tmp);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if (!$info || $mime !== 'image/webp' || $info[0] > $maxSide || $info[1] > $maxSide) throw new RuntimeException('تصویر باید WebP و در ابعاد مجاز باشد.');
        if ((int)$_FILES[$key]['size'] > 5 * 1024 * 1024) throw new RuntimeException('حجم هر تصویر باید کمتر از ۵ مگابایت باشد.');
        $name = bin2hex(random_bytes(16)) . '.webp';
        if (!move_uploaded_file($tmp,$targetDir.'/'.$name)) throw new RuntimeException('ذخیره تصویر ناموفق بود.');
        return ['url'=>$urlBase.'/'.$sub.'/'.$name,'width'=>(int)$info[0],'height'=>(int)$info[1],'bytes'=>(int)filesize($targetDir.'/'.$name)];
    };
    $main = $saveImage('image',1600);
    $thumb = $saveImage('thumbnail',400);
    respond(['success'=>true,'image'=>['url'=>$main['url'],'thumb'=>$thumb['url'],'width'=>$main['width'],'height'=>$main['height'],'bytes'=>$main['bytes']]]);
} catch (Throwable $e) {
    respond(['success'=>false,'error'=>$e->getMessage()],422);
}
