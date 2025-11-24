<?php
session_start();
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'flownote');
define('HUGGINGFACE_API_KEY', 'your-huggingface-token-here');
define('OPENAI_API_KEY', 'your-openai-api-key-here');
define('GEMINI_API_KEY', '');
define('AI_PROVIDER', 'gemini');
function getDBConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die(json_encode(['success' => false, 'message' => 'Database connection failed']));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set('Europe/Warsaw');
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/error.log');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('AVATAR_DIR', __DIR__ . '/../uploads/avatars/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024); 
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}
if (!file_exists(AVATAR_DIR)) {
    mkdir(AVATAR_DIR, 0755, true);
}
if (!file_exists(__DIR__ . '/../logs/')) {
    mkdir(__DIR__ . '/../logs/', 0755, true);
}
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}
function getUserId() {
    return $_SESSION['user_id'] ?? null;
}
function requireLogin() {
    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized - Please login']);
        exit;
    }
}
function columnExists($conn, $table, $column) {
    $stmt = $conn->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1");
    $db = DB_NAME;
    $stmt->bind_param("sss", $db, $table, $column);
    $stmt->execute();
    $exists = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $exists;
}
function addColumnIfMissing($conn, $table, $column, $definition) {
    if (!columnExists($conn, $table, $column)) {
        $conn->query("ALTER TABLE `$table` ADD `$column` $definition");
    }
}
function ensureSchemaUpgrades($conn) {
    static $done = false;
    if ($done) {
        return;
    }
    addColumnIfMissing($conn, 'notes', 'is_public', "TINYINT(1) NOT NULL DEFAULT 0 AFTER content_type");
    addColumnIfMissing($conn, 'notes', 'share_token', "VARCHAR(64) NULL DEFAULT NULL AFTER is_public");
    addColumnIfMissing($conn, 'notes', 'shared_at', "TIMESTAMP NULL DEFAULT NULL AFTER share_token");
    addColumnIfMissing($conn, 'users', 'avatar_url', "VARCHAR(255) NULL DEFAULT NULL AFTER full_name");
    addColumnIfMissing($conn, 'users', 'bio', "TEXT NULL AFTER avatar_url");
    addColumnIfMissing($conn, 'users', 'theme_preference', "ENUM('system','light','dark') NOT NULL DEFAULT 'system' AFTER bio");
    $done = true;
}
?>
