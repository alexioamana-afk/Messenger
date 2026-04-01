<?php
require_once __DIR__ . '/../config/config.php';
$me = requireAuth();
$db = getDB();
$action = $_GET['action'] ?? $_POST['action'] ?? (json_decode(file_get_contents('php://input'),true)['action'] ?? '');

updateUserStatus($me['id'], 'online');

// =============================================
// GET MESSAGES (conversation)
// =============================================
if ($action === 'get' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $contactId = (int)($_GET['contact_id'] ?? 0);
    $page = max(1,(int)($_GET['page'] ?? 1));
    $limit = 40;
    $offset = ($page-1)*$limit;

    if (!$contactId) jsonError('contact_id required');

    // Mark messages as read
    $db->prepare("UPDATE messages SET is_read=1, read_at=NOW() WHERE sender_id=? AND receiver_id=? AND is_read=0")
       ->execute([$contactId, $me['id']]);

    // Mark notifications read for this sender
    $db->prepare("UPDATE notifications SET is_read=1, read_at=NOW() WHERE user_id=? AND sender_id=? AND type='new_message'")
       ->execute([$me['id'], $contactId]);

    $stmt = $db->prepare("
        SELECT m.*, 
               u.display_name AS sender_name, u.avatar_url AS sender_avatar,
               f.file_url, f.original_name AS file_name, f.file_size, f.mime_type, f.file_type AS ftype, f.thumbnail_url,
               rm.content AS reply_content, ru.display_name AS reply_sender
        FROM messages m
        JOIN users u ON u.id = m.sender_id
        LEFT JOIN files f ON f.message_id = m.id
        LEFT JOIN messages rm ON rm.id = m.reply_to_id
        LEFT JOIN users ru ON ru.id = rm.sender_id
        WHERE ((m.sender_id=? AND m.receiver_id=? AND m.is_deleted_sender=0)
            OR (m.sender_id=? AND m.receiver_id=? AND m.is_deleted_receiver=0))
        ORDER BY m.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$me['id'], $contactId, $contactId, $me['id'], $limit, $offset]);
    $messages = array_reverse($stmt->fetchAll());

    // Get contact info
    $stmt = $db->prepare("SELECT id,display_name,avatar_url,status,last_seen FROM users WHERE id=?");
    $stmt->execute([$contactId]);
    $contact = $stmt->fetch();

    jsonSuccess(['messages'=>$messages,'contact'=>$contact,'page'=>$page]);
}

// =============================================
// SEND MESSAGE
// =============================================
if ($action === 'send' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'),true) ?: $_POST;
    $receiverId = (int)($body['receiver_id'] ?? 0);
    $content = trim($body['content'] ?? '');
    $replyTo = !empty($body['reply_to']) ? (int)$body['reply_to'] : null;

    if (!$receiverId) jsonError('receiver_id required');
    if (!$content && empty($_FILES['file'])) jsonError('Message cannot be empty');

    // Verify contact relationship
    $stmt = $db->prepare("SELECT id FROM contacts WHERE ((user_id=? AND contact_id=?) OR (user_id=? AND contact_id=?)) AND status='accepted' LIMIT 1");
    $stmt->execute([$me['id'],$receiverId,$receiverId,$me['id']]);
    if (!$stmt->fetch()) jsonError('You can only message accepted contacts');

    $msgType = 'text';
    $db->beginTransaction();

    try {
        $stmt = $db->prepare("INSERT INTO messages (sender_id,receiver_id,content,message_type,reply_to_id) VALUES (?,?,?,?,?)");
        $stmt->execute([$me['id'],$receiverId,$content,$msgType,$replyTo]);
        $msgId = $db->lastInsertId();

        // Handle file upload
        if (!empty($_FILES['file']) && $_FILES['file']['error'] === 0) {
            $file = $_FILES['file'];
            $mime = mime_content_type($file['tmp_name']);
            $maxSize = MAX_FILE_SIZE;

            if ($file['size'] > $maxSize) throw new Exception('File too large (max 10MB)');

            $isImage = in_array($mime, ALLOWED_IMAGES);
            $isDoc = in_array($mime, ALLOWED_FILES);
            if (!$isImage && !$isDoc) throw new Exception('File type not allowed');

            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $stored = uniqid('file_', true) . '.' . strtolower($ext);
            $subDir = $isImage ? 'images' : 'files';
            $destDir = rtrim(UPLOAD_DIR, '/\\') . DIRECTORY_SEPARATOR . $subDir . DIRECTORY_SEPARATOR;
            if (!is_dir($destDir)) mkdir($destDir, 0777, true);
            $destPath = $destDir . $stored;

            if (!move_uploaded_file($file['tmp_name'], $destPath)) throw new Exception('Upload failed');

            $fileUrl = UPLOAD_URL . $subDir . $stored;
            $ftype = $isImage ? 'image' : 'document';
            $msgType = $isImage ? 'image' : 'file';

            $db->prepare("UPDATE messages SET message_type=? WHERE id=?")->execute([$msgType,$msgId]);
            $db->prepare("INSERT INTO files (message_id,uploader_id,original_name,stored_name,file_path,file_url,mime_type,file_size,file_type) VALUES (?,?,?,?,?,?,?,?,?)")
               ->execute([$msgId,$me['id'],$file['name'],$stored,$destPath,$fileUrl,$mime,$file['size'],$ftype]);
        }

        $db->commit();

        // Create notification for receiver
        $stmt = $db->prepare("SELECT display_name FROM users WHERE id=?");
        $stmt->execute([$me['id']]);
        $sender = $stmt->fetch();
        $notifBody = $content ?: ($msgType==='image'?'📷 Sent a photo':'📎 Sent a file');
        createNotification($receiverId,$me['id'],'new_message',$sender['display_name'],$notifBody,$msgId,'message');

        // Return the new message
        $stmt = $db->prepare("SELECT m.*,u.display_name AS sender_name,u.avatar_url AS sender_avatar,f.file_url,f.original_name AS file_name,f.file_size,f.mime_type,f.file_type AS ftype,f.thumbnail_url FROM messages m JOIN users u ON u.id=m.sender_id LEFT JOIN files f ON f.message_id=m.id WHERE m.id=?");
        $stmt->execute([$msgId]);
        $msg = $stmt->fetch();

        jsonSuccess(['message'=>$msg]);

    } catch(Exception $e) {
        $db->rollBack();
        jsonError($e->getMessage());
    }
}

// =============================================
// POLL: NEW MESSAGES (long polling fallback)
// =============================================
if ($action === 'poll' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $lastId = (int)($_GET['last_id'] ?? 0);
    $contactId = (int)($_GET['contact_id'] ?? 0);

    $stmt = $db->prepare("
        SELECT m.*, u.display_name AS sender_name, u.avatar_url AS sender_avatar,
               f.file_url, f.original_name AS file_name, f.file_size, f.mime_type, f.file_type AS ftype
        FROM messages m JOIN users u ON u.id=m.sender_id LEFT JOIN files f ON f.message_id=m.id
        WHERE m.receiver_id=? AND m.sender_id=? AND m.id > ?
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$me['id'], $contactId, $lastId]);
    $msgs = $stmt->fetchAll();

    if ($msgs) {
        $db->prepare("UPDATE messages SET is_read=1,read_at=NOW() WHERE sender_id=? AND receiver_id=? AND is_read=0")
           ->execute([$contactId,$me['id']]);
    }

    jsonSuccess(['messages'=>$msgs]);
}

// =============================================
// GET CONVERSATIONS LIST
// =============================================
if ($action === 'conversations') {
    $stmt = $db->prepare("
        SELECT 
            u.id, u.display_name, u.avatar_url, u.status, u.last_seen,
            lm.content AS last_message, lm.message_type AS last_type,
            lm.created_at AS last_time, lm.sender_id AS last_sender_id,
            (SELECT COUNT(*) FROM messages WHERE sender_id=u.id AND receiver_id=? AND is_read=0) AS unread_count
        FROM contacts c
        JOIN users u ON u.id = IF(c.user_id=?, c.contact_id, c.user_id)
        LEFT JOIN messages lm ON lm.id = (
            SELECT id FROM messages m2 
            WHERE (m2.sender_id=? AND m2.receiver_id=u.id) OR (m2.sender_id=u.id AND m2.receiver_id=?)
            ORDER BY m2.created_at DESC LIMIT 1
        )
        WHERE (c.user_id=? OR c.contact_id=?) AND c.status='accepted'
        ORDER BY lm.created_at DESC, u.display_name ASC
    ");
    $stmt->execute([$me['id'],$me['id'],$me['id'],$me['id'],$me['id'],$me['id']]);
    jsonSuccess(['conversations'=>$stmt->fetchAll()]);
}

// =============================================
// DELETE MESSAGE
// =============================================
if ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $body = json_decode(file_get_contents('php://input'),true);
    $msgId = (int)($body['message_id'] ?? 0);
    $stmt = $db->prepare("SELECT sender_id,receiver_id FROM messages WHERE id=?");
    $stmt->execute([$msgId]);
    $msg = $stmt->fetch();
    if (!$msg) jsonError('Message not found');

    if ($msg['sender_id'] == $me['id']) {
        $db->prepare("UPDATE messages SET is_deleted_sender=1, content='[Message deleted]' WHERE id=?")->execute([$msgId]);
    } elseif ($msg['receiver_id'] == $me['id']) {
        $db->prepare("UPDATE messages SET is_deleted_receiver=1 WHERE id=?")->execute([$msgId]);
    } else jsonError('Unauthorized');

    jsonSuccess();
}

jsonError('Unknown action');
