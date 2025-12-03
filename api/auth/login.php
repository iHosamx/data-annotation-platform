<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'طريقة غير مسموحة', null, 405);
}

try {
    // الحصول على البيانات
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']) && $_POST['remember'] == '1';
    
    // التحقق من البيانات
    if (empty($email) || empty($password)) {
        sendJsonResponse(false, 'يرجى ملء جميع الحقول');
    }
    
    if (!isValidEmail($email)) {
        sendJsonResponse(false, 'البريد الإلكتروني غير صحيح');
    }
    
    // البحث عن المستخدم
    $stmt = $pdo->prepare("
        SELECT id, email, password, full_name, role, is_active, is_email_verified 
        FROM users 
        WHERE email = ?
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    
    // التحقق من وجود المستخدم
    if (!$user) {
        sendJsonResponse(false, 'البريد الإلكتروني أو كلمة المرور غير صحيحة');
    }
    
    // التحقق من كلمة المرور
    if (!password_verify($password, $user['password'])) {
        sendJsonResponse(false, 'البريد الإلكتروني أو كلمة المرور غير صحيحة');
    }
    
    // التحقق من أن الحساب نشط
    if (!$user['is_active']) {
        sendJsonResponse(false, 'حسابك غير نشط. يرجى التواصل مع الإدارة');
    }
    
    // التحقق من البريد الإلكتروني (اختياري - يمكن تعطيله)
    // if (!$user['is_email_verified']) {
    //     sendJsonResponse(false, 'يرجى التحقق من بريدك الإلكتروني أولاً');
    // }
    
    // تسجيل الدخول
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['last_activity'] = time();
    
    // تحديث آخر تسجيل دخول
    $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $updateStmt->execute([$user['id']]);
    
    // Remember Me
    if ($remember) {
        $token = generateToken(64);
        $expires = date('Y-m-d H:i:s', time() + REMEMBER_ME_DURATION);
        
        // حفظ Token في قاعدة البيانات
        $tokenStmt = $pdo->prepare("
            UPDATE users 
            SET remember_token = ?, remember_token_expires = ? 
            WHERE id = ?
        ");
        $tokenStmt->execute([$token, $expires, $user['id']]);
        
        // حفظ Cookie
        setcookie('remember_token', $token, time() + REMEMBER_ME_DURATION, '/');
    }
    
    // تسجيل الجلسة
    $sessionId = session_id();
    $ipAddress = getUserIP();
    $userAgent = getUserAgent();
    
    $sessionStmt = $pdo->prepare("
        INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE last_activity = NOW()
    ");
    $sessionStmt->execute([$user['id'], $sessionId, $ipAddress, $userAgent]);
    
    // تحديد صفحة التوجيه
    $redirect = $user['role'] === 'admin' 
        ? PUBLIC_URL . '/admin/dashboard.php' 
        : PUBLIC_URL . '/user/dashboard.php';
    
    // Check if there's a redirect URL
    if (isset($_SESSION['redirect_after_login'])) {
        $redirect = $_SESSION['redirect_after_login'];
        unset($_SESSION['redirect_after_login']);
    }
    
    sendJsonResponse(true, 'تم تسجيل الدخول بنجاح', ['redirect' => $redirect]);
    
} catch (Exception $e) {
    error_log("Login Error: " . $e->getMessage());
    sendJsonResponse(false, 'حدث خطأ أثناء تسجيل الدخول');
}
?>