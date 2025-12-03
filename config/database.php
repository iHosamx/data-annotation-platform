<?php
/**
 * ملف الاتصال بقاعدة البيانات
 * Data Annotation Platform - Database Connection
 */

// إعدادات قاعدة البيانات
define('DB_HOST', 'localhost');
define('DB_NAME', 'data_annotation_platform');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// إنشاء اتصال PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES " . DB_CHARSET
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
} catch (PDOException $e) {
    // في حالة فشل الاتصال
    die(json_encode([
        'success' => false,
        'message' => 'فشل الاتصال بقاعدة البيانات',
        'error' => $e->getMessage()
    ]));
}

/**
 * دالة مساعدة لتنفيذ استعلامات محضرة
 */
function executeQuery($sql, $params = []) {
    global $pdo;
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Database Error: " . $e->getMessage());
        return false;
    }
}

/**
 * دالة للحصول على صف واحد
 */
function fetchOne($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->fetch() : false;
}

/**
 * دالة للحصول على جميع الصفوف
 */
function fetchAll($sql, $params = []) {
    $stmt = executeQuery($sql, $params);
    return $stmt ? $stmt->fetchAll() : false;
}

/**
 * دالة للحصول على آخر ID مُدرج
 */
function getLastInsertId() {
    global $pdo;
    return $pdo->lastInsertId();
}

/**
 * دالة لبدء معاملة قاعدة البيانات
 */
function beginTransaction() {
    global $pdo;
    return $pdo->beginTransaction();
}

/**
 * دالة لتأكيد المعاملة
 */
function commit() {
    global $pdo;
    return $pdo->commit();
}

/**
 * دالة للتراجع عن المعاملة
 */
function rollback() {
    global $pdo;
    return $pdo->rollBack();
}

/**
 * دالة لتنظيف وحماية النصوص من XSS
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * دالة للتحقق من صحة البريد الإلكتروني
 */
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * دالة لتوليد رمز عشوائي آمن
 */
function generateSecureToken($length = 64) {
    return bin2hex(random_bytes($length / 2));
}
?>