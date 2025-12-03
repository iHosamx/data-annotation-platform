<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';
require_once '../includes/email_sender.php';

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';

// معالجة النموذج
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'invalid_email';
    } else {
        try {
            // التحقق من وجود البريد
            $user = fetchOne("SELECT id, full_name FROM users WHERE email = ?", [$email]);
            
            if ($user) {
                // توليد token
                $token = generateToken(64);
                $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
                
                // حذف الـ tokens القديمة
                $stmt = $pdo->prepare("DELETE FROM password_resets WHERE email = ?");
                $stmt->execute([$email]);
                
                // إدراج token جديد
                $stmt = $pdo->prepare("
                    INSERT INTO password_resets (email, token, expires_at)
                    VALUES (?, ?, ?)
                ");
                $stmt->execute([$email, $token, $expiresAt]);
                
                // إرسال البريد
                sendPasswordResetEmail($email, $user['full_name'], $token);
                
                header('Location: forgot_password.php?success=email_sent');
                exit;
            } else {
                // لا نخبر المستخدم أن البريد غير موجود (أمان)
                header('Location: forgot_password.php?success=email_sent');
                exit;
            }
        } catch (Exception $e) {
            error_log("Forgot Password Error: " . $e->getMessage());
            $error = 'system_error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نسيت كلمة المرور</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
</head>
<body style="background: linear-gradient(135deg, var(--green-gradient-start) 0%, var(--green-gradient-end) 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;">
    
    <div style="width: 100%; max-width: 450px;">
        <!-- Logo -->
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="background: var(--dark-green-sidebar); padding: 20px 30px; border-radius: var(--radius-lg); display: inline-block; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
                <h1 style="color: white; font-size: 28px; font-weight: 700; margin: 0 0 5px 0; letter-spacing: 2px;">DATA</h1>
                <h2 style="color: white; font-size: 20px; font-weight: 600; margin: 0 0 3px 0; letter-spacing: 1px;">ANNOTATION</h2>
                <p style="color: rgba(255,255,255,0.8); font-size: 12px; margin: 0; letter-spacing: 1px;">PLATFORM</p>
            </div>
        </div>

        <!-- Form Card -->
        <div class="card" style="box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <h2 style="font-size: 24px; font-weight: 700; color: var(--dark-green-panel); margin-bottom: 10px; text-align: center;">
                نسيت كلمة المرور؟
            </h2>
            <p style="text-align: center; color: var(--text-gray); margin-bottom: 30px; font-size: 14px;">
                أدخل بريدك الإلكتروني وسنرسل لك رابط إعادة تعيين كلمة المرور
            </p>

            <!-- Messages -->
            <?php if ($success === 'email_sent'): ?>
                <div class="alert alert-success" style="margin-bottom: 20px;">
                    ✓ تم إرسال رابط إعادة التعيين إلى بريدك الإلكتروني
                </div>
            <?php elseif ($error === 'invalid_email'): ?>
                <div class="alert alert-error" style="margin-bottom: 20px;">
                    البريد الإلكتروني غير صحيح
                </div>
            <?php elseif ($error === 'system_error'): ?>
                <div class="alert alert-error" style="margin-bottom: 20px;">
                    حدث خطأ. حاول مرة أخرى.
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="email">البريد الإلكتروني</label>
                    <input 
                        type="email" 
                        id="email" 
                        name="email" 
                        class="form-input" 
                        placeholder="أدخل بريدك الإلكتروني"
                        required
                        autofocus
                    >
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 20px;">
                    📧 إرسال رابط إعادة التعيين
                </button>

                <div style="text-align: center;">
                    <a href="login.php" style="color: var(--burgundy-accent); text-decoration: none; font-size: 14px; font-weight: 500;">
                        ← العودة لتسجيل الدخول
                    </a>
                </div>
            </form>
        </div>

        <!-- Development Note -->
        <?php if ($success === 'email_sent'): ?>
        <div class="card" style="margin-top: 20px; background: #fef3c7; border: 2px solid #f59e0b;">
            <p style="margin: 0; font-size: 13px; color: #92400e; text-align: center;">
                💡 <strong>ملاحظة للتطوير:</strong> تحقق من ملف <code>logs/emails.log</code> للحصول على رابط إعادة التعيين
            </p>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>