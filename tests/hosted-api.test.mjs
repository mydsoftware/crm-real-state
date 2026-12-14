import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const php = (name) => readFileSync('api/' + name, 'utf8');
const auth = php('auth.php');
const records = php('records.php');
const users = php('users.php');
const upload = php('upload.php');
const common = php('common.php');
const app = readFileSync('app.js', 'utf8');
const sw = readFileSync('sw.js', 'utf8');

assert.ok(auth.includes('password_hash') && auth.includes('password_verify'));
assert.ok(auth.includes("if ($count !== 0)"));
assert.ok(users.includes('require_admin'));
assert.ok(records.includes('require_auth') && records.includes('ON DUPLICATE KEY UPDATE'));
assert.ok(upload.includes("image/webp") && upload.includes("1600") && upload.includes("400"));
assert.ok(common.includes("httponly'=>true") && common.includes("samesite'=>'Strict'"));
assert.ok(app.includes('const converted=await convertImageFile(file)'));
assert.ok(app.includes('renderBlob(1600,0.65)') && app.includes('renderBlob(400,0.55)'));
assert.ok(app.includes('blobToDataURL') && app.includes('dataUrlToOptimizedImage'));
assert.ok(sw.includes("pathname.includes('/api/')"));
console.log('Hosted CRM security and migration checks passed');

assert.ok(app.includes('imageSrc(p.images[0],true)'),'property cards should use the lightweight thumbnail');
assert.ok(app.includes('setInterval(') && app.includes('},20000)'),'shared data should refresh periodically');
assert.ok(app.includes('esc(item.src)'),'image preview URLs must be escaped');

assert.ok(records.includes('contactRestricted') && records.includes('privateFields'),'private contacts must be redacted and preserved on edits');
assert.ok(app.includes('p.contactRestricted') && app.includes('l.contactRestricted'),'restricted contact state must be visible in the UI');

assert.ok(records.includes('حذف این رکورد فقط برای ثبت‌کننده یا مدیر مجاز است.'),'only record creator or admin may delete');
assert.ok(app.includes("p.contactRestricted?'':'<button data-delete") && app.includes("l.contactRestricted?'':'<button data-delete"),'delete controls must be hidden for records owned by others');

assert.ok(app.includes("remoteMode&&currentUser?.role!=='admin'?'':'<label class=\"secondary wide\">بازیابی پشتیبان"),'only admins should import shared backups');

assert.ok(app.includes("v.contactRestricted?'<label>آدرس دقیق<input disabled"),'exact address must be hidden from other agents');
