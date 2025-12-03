<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/functions.php';
require_once '../../includes/email_sender.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'طريقة غير مسموحة', null, 405);
}

try {
    // الحصول على البيانات
    $fullName = sanitizeInput($_POST['full_name'] ?? '');
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // التحقق من البيانات
    if (empty($fullName) || empty($email) || empty($password) || empty($confirmPassword)) {
        sendJsonResponse(false, 'يرجى ملء جميع الحقول');
    }
    
    if (strlen($fullName) < 3) {
        sendJsonResponse(false, 'الاسم يجب أن يكون 3 أحرف على الأقل');
    }
    
    if (!isValidEmail($email)) {
        sendJsonResponse(false, 'البريد الإلكتروني غير صحيح');
    }
    
    if ($password !== $confirmPassword) {
        sendJsonResponse(false, 'كلمتا المرور غير متطابقتين');
    }
    
    if (!isStrongPassword($password)) {
        sendJsonResponse(false, 'كلمة المرور يجب أن تحتوي على 8 أحرف على الأقل، حرف كبير، حرف صغير، ورقم');
    }
    
    // التحقق من أن البريد غير مسجل
    $checkStmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        sendJsonResponse(false, 'البريد الإلكتروني مسجل مسبقاً');
    }
    
    // تشفير كلمة المرور
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    // إدراج المستخدم
    $insertStmt = $pdo->prepare("
        INSERT INTO users (email, password, full_name, role, is_active, is_email_verified)
        VALUES (?, ?, ?, 'user', 1, 0)
    ");
    $insertStmt->execute([$email, $hashedPassword, $fullName]);
    $userId = $pdo->lastInsertId();
    
    // توليد token للتحقق من البريد
    $verificationToken = generateToken(64);
    $expiresAt = date('Y-m-d H:i:s', time() + EMAIL_VERIFICATION_EXPIRY);
    
    $tokenStmt = $pdo->prepare("
        INSERT INTO email_verifications (user_id, token, expires_at)
        VALUES (?, ?, ?)
    ");
    $tokenStmt->execute([$userId, $verificationToken, $expiresAt]);
    
    // إرسال بريد التحقق
    sendVerificationEmail($email, $fullName, $verificationToken);
    
    // رابط التحقق (للتطوير)
    $verificationLink = BASE_URL . "/public/verify_email.php?token=" . $verificationToken;
    
    sendJsonResponse(true, 'تم التسجيل بنجاح! يرجى التحقق من بريدك الإلكتروني.', [
        'verification_link' => $verificationLink
    ]);
    
} catch (Exception $e) {
    error_log("Registration Error: " . $e->getMessage());
    sendJsonResponse(false, 'حدث خطأ أثناء التسجيل');
}
?>