<?php
declare(strict_types=1);
require __DIR__ . '/common.php';
require_auth();
try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET') {
        $type = (string)($_GET['type'] ?? '');
        if (!valid_type($type)) respond(['success'=>false,'error'=>'نوع اطلاعات نامعتبر است.'], 422);
        $stmt = db()->prepare("SELECT r.payload,r.created_by,COALESCE(NULLIF(CONCAT_WS(' ',NULLIF(u.first_name,''),NULLIF(u.last_name,'')),''),u.username,'') AS creator_name FROM crm_records r LEFT JOIN users u ON u.id=r.created_by WHERE r.record_type=? ORDER BY r.updated_at ASC");
        $stmt->execute([$type]);
        $rows = [];
        while ($row = $stmt->fetch()) {
            $decoded = json_decode($row['payload'], true);
            if (is_array($decoded)) {
                $ownerId = (int)($row['created_by'] ?? 0);
                if ($type === 'activities') $decoded['creatorName'] = (string)($row['creator_name'] ?? '');
                if (($_SESSION['user']['role'] ?? '') !== 'admin' && $ownerId !== (int)$_SESSION['user']['id']) {
                    if ($type === 'properties') { unset($decoded['owner'],$decoded['ownerPhone'],$decoded['address']); }
                    if ($type === 'leads') unset($decoded['phone']);
                    if ($type === 'activities') unset($decoded['phone']);
                    $decoded['contactRestricted'] = true;
                }
                $rows[] = $decoded;
            }
        }
        respond(['success'=>true,'records'=>$rows]);
    }
    if ($method === 'POST') {
        $input = body_json();
        $type = (string)($input['type'] ?? '');
        $record = $input['record'] ?? null;
        if (!valid_type($type) || !is_array($record) || empty($record['id'])) respond(['success'=>false,'error'=>'اطلاعات ارسالی معتبر نیست.'], 422);
        $existingStmt = db()->prepare('SELECT payload,created_by FROM crm_records WHERE record_type=? AND record_id=? LIMIT 1');
        $existingStmt->execute([$type,(string)$record['id']]);
        $existing = $existingStmt->fetch();
        if ($existing && ($_SESSION['user']['role'] ?? '') !== 'admin' && (int)$existing['created_by'] !== (int)$_SESSION['user']['id']) {
            $private = json_decode($existing['payload'], true) ?: [];
            $privateFields = $type === 'properties' ? ['owner','ownerPhone','address'] : (($type === 'leads' || $type === 'activities') ? ['phone'] : []);
            foreach ($privateFields as $field) {
                if (array_key_exists($field,$private)) $record[$field] = $private[$field];
                else unset($record[$field]);
            }
        }
        unset($record['contactRestricted']);
        $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false || strlen($json) > 2000000) respond(['success'=>false,'error'=>'حجم اطلاعات رکورد بیش از حد مجاز است.'], 413);
        $stmt = db()->prepare('INSERT INTO crm_records (record_type,record_id,payload,created_by) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload), updated_at=CURRENT_TIMESTAMP');
        $stmt->execute([$type,(string)$record['id'],$json,$_SESSION['user']['id']]);
        respond(['success'=>true,'record'=>$record]);
    }
    if ($method === 'DELETE') {
        $type = (string)($_GET['type'] ?? '');
        $id = (string)($_GET['id'] ?? '');
        if (!valid_type($type)) respond(['success'=>false,'error'=>'نوع اطلاعات نامعتبر است.'], 422);
        if ($id === '') {
            if (($_SESSION['user']['role'] ?? '') !== 'admin') respond(['success'=>false,'error'=>'فقط مدیر می‌تواند همه رکوردهای این بخش را پاک کند.'], 403);
            $stmt = db()->prepare('DELETE FROM crm_records WHERE record_type=?');
            $stmt->execute([$type]);
        } else {
            $ownerStmt = db()->prepare('SELECT created_by FROM crm_records WHERE record_type=? AND record_id=? LIMIT 1');
            $ownerStmt->execute([$type,$id]);
            $ownerId = $ownerStmt->fetchColumn();
            if ($ownerId === false) respond(['success'=>false,'error'=>'رکورد پیدا نشد.'],404);
            if (($_SESSION['user']['role'] ?? '') !== 'admin' && (int)$ownerId !== (int)$_SESSION['user']['id']) {
                respond(['success'=>false,'error'=>'حذف این رکورد فقط برای ثبت‌کننده یا مدیر مجاز است.'],403);
            }
            $stmt = db()->prepare('DELETE FROM crm_records WHERE record_type=? AND record_id=?');
            $stmt->execute([$type,$id]);
        }
        respond(['success'=>true]);
    }
    header('Allow: GET, POST, DELETE');
    respond(['success'=>false,'error'=>'روش درخواست پشتیبانی نمی‌شود.'], 405);
} catch (Throwable $e) {
    respond(['success'=>false,'error'=>'خطا در دسترسی به اطلاعات.'], 500);
}
