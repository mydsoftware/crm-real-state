<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_auth();
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') respond(['success'=>false,'error'=>'روش درخواست نامعتبر است.'],405);
global $config;

function image_dhash(string $path): ?string {
    if (!function_exists('imagecreatefromwebp') || !function_exists('imagecreatetruecolor')) return null;
    $source = @imagecreatefromwebp($path);
    if (!$source) return null;
    $small = imagecreatetruecolor(9,8);
    imagecopyresampled($small,$source,0,0,0,0,9,8,imagesx($source),imagesy($source));
    imagedestroy($source);
    $bits = '';
    for ($y=0;$y<8;$y++) {
        for ($x=0;$x<8;$x++) {
            $left = imagecolorat($small,$x,$y);
            $right = imagecolorat($small,$x+1,$y);
            $lr = ($left >> 16) & 255; $lg = ($left >> 8) & 255; $lb = $left & 255;
            $rr = ($right >> 16) & 255; $rg = ($right >> 8) & 255; $rb = $right & 255;
            $leftGray = 299*$lr + 587*$lg + 114*$lb;
            $rightGray = 299*$rr + 587*$rg + 114*$rb;
            $bits .= $leftGray > $rightGray ? '1' : '0';
        }
    }
    imagedestroy($small);
    if (substr_count($bits,'1') < 4 || substr_count($bits,'1') > 60) return null;
    $hex = '';
    for ($i=0;$i<64;$i+=4) $hex .= dechex(bindec(substr($bits,$i,4)));
    return $hex;
}
function image_hash_distance(string $a, string $b): int {
    $distance = 0;
    for ($i=0;$i<16;$i++) {
        $value = hexdec($a[$i]) ^ hexdec($b[$i]);
        while ($value > 0) { $distance += $value & 1; $value >>= 1; }
    }
    return $distance;
}
try {
    $dir = rtrim((string)$config['upload_dir'],'/');
    $urlBase = rtrim((string)$config['upload_url'],'/');
    $sub = date('Y/m');
    $targetDir = $dir . '/' . $sub;
    if (!is_dir($targetDir) && !mkdir($targetDir,0755,true) && !is_dir($targetDir)) throw new RuntimeException('ساخت پوشه تصاویر ناموفق بود.');

    $readUpload = function(string $key, int $maxSide): array {
        if (empty($_FILES[$key]) || $_FILES[$key]['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('فایل تصویر دریافت نشد.');
        $tmp = $_FILES[$key]['tmp_name'];
        $info = getimagesize($tmp);
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($tmp);
        if (!$info || $mime !== 'image/webp' || $info[0] > $maxSide || $info[1] > $maxSide) throw new RuntimeException('تصویر باید WebP و در ابعاد مجاز باشد.');
        if ((int)$_FILES[$key]['size'] > 5 * 1024 * 1024) throw new RuntimeException('حجم هر تصویر باید کمتر از ۵ مگابایت باشد.');
        return ['tmp'=>$tmp,'width'=>(int)$info[0],'height'=>(int)$info[1],'bytes'=>(int)$_FILES[$key]['size']];
    };
    $mainFile = $readUpload('image',1600);
    $thumbFile = $readUpload('thumbnail',400);
    $sha = hash_file('sha256',$mainFile['tmp']);
    $dhash = image_dhash($mainFile['tmp']);

    $pdo = db();
    $find = $pdo->prepare('SELECT image_url,thumb_url,width,height,bytes FROM crm_image_hashes WHERE sha256=? LIMIT 1');
    $find->execute([$sha]);
    $duplicate = $find->fetch();
    if (!$duplicate && $dhash !== null) {
        $candidates = $pdo->query('SELECT image_url,thumb_url,width,height,bytes,dhash FROM crm_image_hashes WHERE dhash IS NOT NULL ORDER BY id DESC LIMIT 5000')->fetchAll();
        foreach ($candidates as $candidate) {
            if (image_hash_distance($dhash,(string)$candidate['dhash']) <= 4) { $duplicate = $candidate; break; }
        }
    }
    if ($duplicate) {
        respond(['success'=>true,'duplicate'=>true,'message'=>'این تصویر قبلاً در سامانه بارگذاری شده است.','image'=>['url'=>$duplicate['image_url'],'thumb'=>$duplicate['thumb_url'],'width'=>(int)$duplicate['width'],'height'=>(int)$duplicate['height'],'bytes'=>(int)$duplicate['bytes']]]);
    }

    $mainName = bin2hex(random_bytes(16)) . '.webp';
    $thumbName = bin2hex(random_bytes(16)) . '.webp';
    $mainPath = $targetDir.'/'.$mainName;
    $thumbPath = $targetDir.'/'.$thumbName;
    if (!move_uploaded_file($mainFile['tmp'],$mainPath)) throw new RuntimeException('ذخیره تصویر ناموفق بود.');
    if (!move_uploaded_file($thumbFile['tmp'],$thumbPath)) {
        @unlink($mainPath);
        throw new RuntimeException('ذخیره تصویر بندانگشتی ناموفق بود.');
    }
    $mainUrl = $urlBase.'/'.$sub.'/'.$mainName;
    $thumbUrl = $urlBase.'/'.$sub.'/'.$thumbName;
    try {
        $insert = $pdo->prepare('INSERT INTO crm_image_hashes (sha256,dhash,image_url,thumb_url,width,height,bytes) VALUES (?,?,?,?,?,?,?)');
        $insert->execute([$sha,$dhash,$mainUrl,$thumbUrl,$mainFile['width'],$mainFile['height'],$mainFile['bytes']]);
    } catch (PDOException $e) {
        @unlink($mainPath); @unlink($thumbPath);
        $find->execute([$sha]);
        $duplicate = $find->fetch();
        if ($duplicate) respond(['success'=>true,'duplicate'=>true,'message'=>'این تصویر قبلاً در سامانه بارگذاری شده است.','image'=>['url'=>$duplicate['image_url'],'thumb'=>$duplicate['thumb_url'],'width'=>(int)$duplicate['width'],'height'=>(int)$duplicate['height'],'bytes'=>(int)$duplicate['bytes']]]);
        throw $e;
    }
    respond(['success'=>true,'duplicate'=>false,'image'=>['url'=>$mainUrl,'thumb'=>$thumbUrl,'width'=>$mainFile['width'],'height'=>$mainFile['height'],'bytes'=>$mainFile['bytes']]]);
} catch (Throwable $e) {
    respond(['success'=>false,'error'=>$e->getMessage()],422);
}
