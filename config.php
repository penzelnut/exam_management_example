<?php
// ไฟล์การตั้งค่าฐานข้อมูลและการเชื่อมต่อ

// การตั้งค่าฐานข้อมูล
define('DB_HOST', 'localhost');
define('DB_NAME', 'exam_system');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// การตั้งค่า session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// ฟังก์ชันเชื่อมต่อฐานข้อมูล
function getDBConnection() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        return $pdo;
    } catch (PDOException $e) {
        die("การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
    }
}

// ฟังก์ชันตรวจสอบการล็อกอิน
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

// ฟังก์ชันตรวจสอบสิทธิ์ admin
function requireAdmin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// ฟังก์ชันล็อกเอาท์
function logout() {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit();
}

// ฟังก์ชันป้องกัน XSS
function sanitize($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

// ฟังก์ชันสร้าง CSRF Token
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// ฟังก์ชันตรวจสอบ CSRF Token
function validateCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ตั้งค่า timezone
date_default_timezone_set('Asia/Bangkok');

// ตัวแปรสำหรับข้อความแจ้งเตือน
if (!isset($_SESSION['messages'])) {
    $_SESSION['messages'] = [];
}

// ฟังก์ชันเพิ่มข้อความแจ้งเตือน
function addMessage($type, $message) {
    $_SESSION['messages'][] = [
        'type' => $type,
        'message' => $message
    ];
}

// ฟังก์ชันแสดงข้อความแจ้งเตือน
function displayMessages() {
    if (!empty($_SESSION['messages'])) {
        foreach ($_SESSION['messages'] as $msg) {
            $alertClass = '';
            switch ($msg['type']) {
                case 'success':
                    $alertClass = 'alert-success';
                    break;
                case 'error':
                    $alertClass = 'alert-danger';
                    break;
                case 'warning':
                    $alertClass = 'alert-warning';
                    break;
                case 'info':
                    $alertClass = 'alert-info';
                    break;
                default:
                    $alertClass = 'alert-primary';
            }
            echo '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">';
            echo sanitize($msg['message']);
            echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
            echo '</div>';
        }
        $_SESSION['messages'] = [];
    }
}
?>