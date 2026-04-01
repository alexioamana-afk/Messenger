<?php
require_once __DIR__ . '/../config/config.php';
$me = requireAuth();
$db = getDB();
$body = json_decode(file_get_contents('php://input'),true) ?: [];
$action = $_GET['action'] ?? $body['action'] ?? '';

// =============================================
// SEARCH USERS
// =============================================
if ($action === 'search') {
    $q = sanitize($_GET['q'] ?? '');
    if (strlen($q) < 2) jsonError('Query too short');
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.display_name, u.avatar_url, u.status,
               c.status AS contact_status, c.user_id AS req_from
        FROM users u
        LEFT JOIN contacts c ON (
            (c.user_id=? AND c.contact_id=u.id) OR 
            (c.contact_id=? AND c.user_id=u.id)
        )
        WHERE u.id != ? AND u.is_active=1 AND (u.username LIKE ? OR u.display_name LIKE ? OR u.email LIKE ?)
        LIMIT 20
    ");
    $like = '%'.$q.'%';
    $stmt->execute([$me['id'],$me['id'],$me['id'],$like,$like,$like]);
    jsonSuccess(['users'=>$stmt->fetchAll()]);
}

// =============================================
// GET ALL CONTACTS
// =============================================
if ($action === 'list') {
    $status = $_GET['status'] ?? 'accepted';
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.display_name, u.avatar_url, u.status AS online_status,
               u.last_seen, c.status AS contact_status, c.id AS contact_row_id,
               c.user_id AS requester_id, c.created_at AS connected_at
        FROM contacts c
        JOIN users u ON u.id = IF(c.user_id=?, c.contact_id, c.user_id)
        WHERE (c.user_id=? OR c.contact_id=?) AND c.status=?
        ORDER BY u.display_name ASC
    ");
    $stmt->execute([$me['id'],$me['id'],$me['id'],$status]);
    jsonSuccess(['contacts'=>$stmt->fetchAll()]);
}

// =============================================
// PENDING REQUESTS (received)
// =============================================
if ($action === 'pending') {
    $stmt = $db->prepare("
        SELECT c.id AS contact_row_id, u.id, u.username, u.display_name, u.avatar_url, u.bio, c.created_at
        FROM contacts c
        JOIN users u ON u.id = c.user_id
        WHERE c.contact_id=? AND c.status='pending'
        ORDER BY c.created_at DESC
    ");
    $stmt->execute([$me['id']]);
    jsonSuccess(['requests'=>$stmt->fetchAll()]);
}

// =============================================
// SEND CONTACT REQUEST
// =============================================
if ($action === 'request' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $contactId = (int)($body['contact_id'] ?? 0);
    if (!$contactId || $contactId === (int)$me['id']) jsonError('Invalid user');

    // Check target exists
    $stmt = $db->prepare("SELECT id,display_name FROM users WHERE id=? AND is_active=1");
    $stmt->execute([$contactId]);
    $target = $stmt->fetch();
    if (!$target) jsonError('User not found');

    // Check already connected
    $stmt = $db->prepare("SELECT id,status FROM contacts WHERE (user_id=? AND contact_id=?) OR (user_id=? AND contact_id=?)");
    $stmt->execute([$me['id'],$contactId,$contactId,$me['id']]);
    $existing = $stmt->fetch();
    if ($existing) {
        if ($existing['status']==='accepted') jsonError('Already connected');
        if ($existing['status']==='pending') jsonError('Request already sent');
        if ($existing['status']==='blocked') jsonError('Cannot send request');
    }

    $db->prepare("INSERT INTO contacts (user_id,contact_id,status) VALUES (?,?,'pending')")->execute([$me['id'],$contactId]);

    // Notify
    $stmt = $db->prepare("SELECT display_name FROM users WHERE id=?");
    $stmt->execute([$me['id']]);
    $me_info = $stmt->fetch();
    createNotification($contactId,$me['id'],'contact_request',$me_info['display_name'],'sent you a contact request.',(int)$me['id'],'user');

    jsonSuccess(['message'=>'Contact request sent']);
}

// =============================================
// ACCEPT / DECLINE
// =============================================
if ($action === 'respond' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rowId = (int)($body['contact_row_id'] ?? 0);
    $response = $body['response'] ?? '';

    $stmt = $db->prepare("SELECT * FROM contacts WHERE id=? AND contact_id=?");
    $stmt->execute([$rowId,$me['id']]);
    $contact = $stmt->fetch();
    if (!$contact) jsonError('Request not found');

    if ($response === 'accept') {
        $db->prepare("UPDATE contacts SET status='accepted' WHERE id=?")->execute([$rowId]);
        // Create reverse record for mutual access
        $stmt = $db->prepare("SELECT id FROM contacts WHERE user_id=? AND contact_id=?");
        $stmt->execute([$me['id'],$contact['user_id']]);
        if (!$stmt->fetch()) {
            $db->prepare("INSERT INTO contacts (user_id,contact_id,status) VALUES (?,?,'accepted')")->execute([$me['id'],$contact['user_id']]);
        } else {
            $db->prepare("UPDATE contacts SET status='accepted' WHERE user_id=? AND contact_id=?")->execute([$me['id'],$contact['user_id']]);
        }
        $stmt = $db->prepare("SELECT display_name FROM users WHERE id=?");
        $stmt->execute([$me['id']]);
        $meInfo = $stmt->fetch();
        createNotification($contact['user_id'],$me['id'],'contact_accepted',$meInfo['display_name'],'accepted your contact request.',(int)$me['id'],'user');
        jsonSuccess(['message'=>'Contact accepted']);
    } elseif ($response === 'decline') {
        $db->prepare("DELETE FROM contacts WHERE id=?")->execute([$rowId]);
        jsonSuccess(['message'=>'Request declined']);
    }
    jsonError('Invalid response');
}

// =============================================
// REMOVE / BLOCK
// =============================================
if ($action === 'remove' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $contactId = (int)($body['contact_id'] ?? 0);
    $db->prepare("DELETE FROM contacts WHERE (user_id=? AND contact_id=?) OR (user_id=? AND contact_id=?)")
       ->execute([$me['id'],$contactId,$contactId,$me['id']]);
    jsonSuccess();
}

jsonError('Unknown action');
