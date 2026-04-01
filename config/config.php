<?php
// =============================================
// NEXUS MESSENGER - XAMPP Configuration
// Place folder in: C:\xampp\htdocs\messenger\
// Access via:      http://localhost/messenger
// =============================================

// --- Database (XAMPP defaults: root / no password) ---
define('DB_HOST',    'localhost');
define('DB_NAME',    'nexus_messenger');
define('DB_USER',    'root');  // XAMPP default
define('DB_PASS',    '');      // XAMPP default is blank — fill in if you set a password
define('DB_PORT',    3306);
define('DB_CHARSET', 'utf8mb4');

// --- App Settings ---
define('APP_NAME', 'Nexus Messenger');

// !! IMPORTANT: If your folder inside htdocs is NOT named "messenger", change this !!
define('APP_SUBFOLDER', 'messenger');
define('APP_URL',  'http://localhost/' . APP_SUBFOLDER);

// Upload paths — DIRECTORY_SEPARATOR keeps paths correct on Windows & Linux
define('UPLOAD_DIR', rtrim(dirname(__DIR__), '/\\')
                   . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR);
define('UPLOAD_URL', APP_URL . '/uploads/');

define('MAX_FILE_SIZE',   10 * 1024 * 1024); // 10 MB
define('ALLOWED_IMAGES',  ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_FILES',   [
    'application/pdf',
    'application/zip',
    'text/plain',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
]);
define('SESSION_LIFETIME', 7 * 24 * 3600); // 7 days
define('POLL_INTERVAL',    3000);           // milliseconds between message polls

// --- Cloud Storage (leave false to store files locally) ---
define('USE_CLOUD_STORAGE',    false);
define('CLOUDINARY_CLOUD_NAME','');
define('CLOUDINARY_API_KEY',   '');
define('CLOUDINARY_API_SECRET','');

// =============================================
// Database Connection (Singleton PDO)
// =============================================
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST
                 . ";port="      . DB_PORT
                 . ";dbname="    . DB_NAME
                 . ";charset="   . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}

// =============================================
// Session Management
// =============================================
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        ini_set('session.cookie_samesite', 'Lax');
        session_set_cookie_params(SESSION_LIFETIME);
        session_start();
    }
}

function requireAuth(): array {
    startSecureSession();
    if (empty($_SESSION['user_id'])) {
        if (isAjax()) {
            http_response_code(401);
            die(json_encode(['error' => 'Unauthorized',
                             'redirect' => APP_URL . '/index.php']));
        }
        header('Location: ' . APP_URL . '/index.php');
        exit;
    }
    return ['id' => $_SESSION['user_id'], 'username' => $_SESSION['username']];
}

function requireAdmin(): void {
    $user = requireAuth();
    $db   = getDB();
    $stmt = $db->prepare("SELECT is_admin FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();
    if (!$row || !$row['is_admin']) {
        header('Location: ' . APP_URL . '/chat.php');
        exit;
    }
}

function isAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

// =============================================
// Response Helpers
// =============================================
function jsonResponse(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function jsonError(string $message, int $code = 400): void {
    jsonResponse(['success' => false, 'error' => $message], $code);
}

function jsonSuccess(array $data = []): void {
    jsonResponse(array_merge(['success' => true], $data));
}

// =============================================
// Utility Functions
// =============================================
function sanitize(string $str): string {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

function timeAgo(string $datetime): string {
    $time = time() - strtotime($datetime);
    if ($time < 60)     return 'just now';
    if ($time < 3600)   return floor($time / 60)   . 'm ago';
    if ($time < 86400)  return floor($time / 3600)  . 'h ago';
    if ($time < 604800) return floor($time / 86400) . 'd ago';
    return date('M j', strtotime($datetime));
}

function formatFileSize(int $bytes): string {
    if ($bytes < 1024)    return $bytes . ' B';
    if ($bytes < 1048576) return round($bytes / 1024,    1) . ' KB';
    return                       round($bytes / 1048576,  1) . ' MB';
}

function updateUserStatus(int $userId, string $status = 'online'): void {
    $db = getDB();
    $db->prepare("UPDATE users SET status=?, last_seen=NOW() WHERE id=?")
       ->execute([$status, $userId]);
}

function createNotification(int $userId, ?int $senderId, string $type,
                            string $title, string $body,
                            ?int $refId = null, ?string $refType = null): void {
    $db = getDB();
    $db->prepare("INSERT INTO notifications
                    (user_id, sender_id, type, title, body, reference_id, reference_type)
                  VALUES (?,?,?,?,?,?,?)")
       ->execute([$userId, $senderId, $type, $title, $body, $refId, $refType]);
}
