<?php
require_once __DIR__ . '/../config/config.php';
startSecureSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isAjax()) {
    jsonError('Invalid request', 405);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!$data || empty($data['action'])) jsonError('Missing action');

$action = $data['action'];
$db = getDB();

// =============================================
// LOGIN
// =============================================
if ($action === 'login') {
    $identifier = trim($data['identifier'] ?? '');
    $password = $data['password'] ?? '';

    if (!$identifier || !$password) jsonError('All fields are required');

    $stmt = $db->prepare("SELECT id, username, email, password_hash, display_name, is_active, is_admin FROM users WHERE email = ? OR username = ? LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        jsonError('Invalid credentials. Please try again.');
    }
    if (!$user['is_active']) jsonError('Account is suspended. Contact support.');

    // Regenerate session for security
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['is_admin'] = $user['is_admin'];

    updateUserStatus($user['id'], 'online');

    jsonSuccess(['user' => ['id' => $user['id'], 'username' => $user['username'], 'display_name' => $user['display_name'], 'is_admin' => $user['is_admin']]]);
}

// =============================================
// REGISTER
// =============================================
if ($action === 'register') {
    $firstName = sanitize($data['firstName'] ?? '');
    $lastName = sanitize($data['lastName'] ?? '');
    $username = strtolower(trim($data['username'] ?? ''));
    $email = strtolower(trim($data['email'] ?? ''));
    $password = $data['password'] ?? '';

    if (!$firstName || !$username || !$email || !$password) jsonError('All fields are required');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonError('Invalid email address');
    if (!preg_match('/^[a-z0-9_]{3,30}$/', $username)) jsonError('Username must be 3-30 chars (letters, numbers, underscore)');
    if (strlen($password) < 8) jsonError('Password must be at least 8 characters');

    // Check uniqueness
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
    $stmt->execute([$email, $username]);
    if ($stmt->fetch()) jsonError('Email or username already taken');

    $displayName = trim($firstName . ' ' . $lastName);
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    $stmt = $db->prepare("INSERT INTO users (username, email, password_hash, display_name) VALUES (?,?,?,?)");
    $stmt->execute([$username, $email, $hash, $displayName]);
    $userId = $db->lastInsertId();

    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['username'] = $username;
    $_SESSION['is_admin'] = 0;

    updateUserStatus($userId, 'online');

    // Welcome notification
    createNotification($userId, null, 'system', 'Welcome to Nexus! 🎉', 'Your account is ready. Start by adding contacts and sending your first message!');

    jsonSuccess(['user' => ['id' => $userId, 'username' => $username, 'display_name' => $displayName]]);
}

// =============================================
// LOGOUT
// =============================================
if ($action === 'logout') {
    if (!empty($_SESSION['user_id'])) {
        updateUserStatus($_SESSION['user_id'], 'offline');
    }
    session_destroy();
    jsonSuccess(['redirect' => APP_URL . '/index.php']);
}

jsonError('Unknown action');
