<?php
require_once __DIR__ . '/config/config.php';
header('Content-Type: application/json');
try {
    $db = getDB();
    $stats = $db->query("SELECT * FROM admin_stats")->fetch();
    echo json_encode([
        'total_users' => (int)($stats['total_users']??0),
        'online_users' => (int)($stats['online_users']??0),
        'total_messages' => (int)($stats['total_messages']??0),
        'messages_today' => (int)($stats['messages_today']??0),
    ]);
} catch(Exception $e) {
    echo json_encode(['total_users'=>0,'online_users'=>0,'total_messages'=>0]);
}
