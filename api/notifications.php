<?php
// =============================================
// NOTIFICATIONS API
// =============================================
require_once __DIR__ . '/../config/config.php';
$me = requireAuth();
$db = getDB();
$action = $_GET['action'] ?? (json_decode(file_get_contents('php://input'),true)['action'] ?? '');

if ($action === 'list') {
    $stmt = $db->prepare("
        SELECT n.*, u.display_name AS sender_name, u.avatar_url AS sender_avatar
        FROM notifications n
        LEFT JOIN users u ON u.id = n.sender_id
        WHERE n.user_id=?
        ORDER BY n.created_at DESC LIMIT 50
    ");
    $stmt->execute([$me['id']]);
    $notifs = $stmt->fetchAll();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute([$me['id']]);
    $unread = $stmt->fetchColumn();
    jsonSuccess(['notifications'=>$notifs,'unread'=>$unread]);
}

if ($action === 'mark_read') {
    $body = json_decode(file_get_contents('php://input'),true);
    $id = $body['id'] ?? 'all';
    if ($id === 'all') {
        $db->prepare("UPDATE notifications SET is_read=1,read_at=NOW() WHERE user_id=?")->execute([$me['id']]);
    } else {
        $db->prepare("UPDATE notifications SET is_read=1,read_at=NOW() WHERE id=? AND user_id=?")->execute([(int)$id,$me['id']]);
    }
    jsonSuccess();
}

if ($action === 'unread_count') {
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0");
    $stmt->execute([$me['id']]);
    jsonSuccess(['count'=>(int)$stmt->fetchColumn()]);
}

jsonError('Unknown action');
