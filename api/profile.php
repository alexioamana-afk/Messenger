<?php
require_once __DIR__ . '/../config/config.php';
$me = requireAuth();
$db = getDB();
$body = json_decode(file_get_contents('php://input'),true) ?: [];
$action = $_GET['action'] ?? $body['action'] ?? $_POST['action'] ?? '';

// GET PROFILE
if ($action === 'get') {
    $userId = (int)($_GET['user_id'] ?? $me['id']);
    $stmt = $db->prepare("SELECT id,username,email,display_name,avatar_url,bio,status,last_seen,created_at,is_admin FROM users WHERE id=?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) jsonError('User not found',404);
    // Stats
    $stmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE sender_id=?");
    $stmt->execute([$userId]);
    $user['messages_sent'] = $stmt->fetchColumn();
    $stmt = $db->prepare("SELECT COUNT(*) FROM contacts WHERE (user_id=? OR contact_id=?) AND status='accepted'");
    $stmt->execute([$userId,$userId]);
    $user['contact_count'] = $stmt->fetchColumn();
    jsonSuccess(['user'=>$user]);
}

// UPDATE PROFILE
if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $displayName = sanitize($body['display_name'] ?? '');
    $bio = sanitize($body['bio'] ?? '');
    $status = in_array($body['status']??'',['online','away','busy','offline']) ? $body['status'] : 'online';

    $updates = [];$params = [];
    if ($displayName) { $updates[]='display_name=?'; $params[]=$displayName; }
    if ($bio !== null) { $updates[]='bio=?'; $params[]=$bio; }
    $updates[]='status=?'; $params[]=$status;

    // Password change
    if (!empty($body['current_password']) && !empty($body['new_password'])) {
        $stmt = $db->prepare("SELECT password_hash FROM users WHERE id=?");
        $stmt->execute([$me['id']]);
        $row = $stmt->fetch();
        if (!password_verify($body['current_password'], $row['password_hash'])) jsonError('Current password is incorrect');
        if (strlen($body['new_password']) < 8) jsonError('New password must be at least 8 characters');
        $updates[]='password_hash=?';
        $params[]=password_hash($body['new_password'],PASSWORD_BCRYPT,['cost'=>12]);
    }

    if (empty($updates)) jsonError('Nothing to update');
    $params[]=$me['id'];
    $db->prepare("UPDATE users SET ".implode(',',$updates)." WHERE id=?")->execute($params);
    jsonSuccess(['message'=>'Profile updated']);
}

// UPLOAD AVATAR
if ($action === 'avatar' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== 0) jsonError('No file uploaded');
    $file = $_FILES['avatar'];
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGES)) jsonError('Invalid file type. Use JPG, PNG, GIF, or WebP.');
    if ($file['size'] > 2*1024*1024) jsonError('Avatar must be under 2MB');

    $ext = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'][$mime]??'jpg';
    $filename = 'avatar_'.$me['id'].'_'.time().'.'.$ext;
    $dir = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . 'avatars' . DIRECTORY_SEPARATOR;
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    if (!move_uploaded_file($file['tmp_name'],$dir.$filename)) jsonError('Upload failed');

    $url = UPLOAD_URL.'avatars/'.$filename;
    $db->prepare("UPDATE users SET avatar_url=? WHERE id=?")->execute([$url,$me['id']]);
    jsonSuccess(['avatar_url'=>$url]);
}

// STATUS UPDATE
if ($action === 'status' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $s = in_array($body['status']??'',['online','away','busy','offline'])?$body['status']:'online';
    $db->prepare("UPDATE users SET status=?,last_seen=NOW() WHERE id=?")->execute([$s,$me['id']]);
    jsonSuccess();
}

// HEARTBEAT (keeps user online)
if ($action === 'heartbeat') {
    $db->prepare("UPDATE users SET last_seen=NOW(),status='online' WHERE id=?")->execute([$me['id']]);
    jsonSuccess();
}

jsonError('Unknown action');
