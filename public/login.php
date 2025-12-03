<?php
session_start();

// إذا كان المستخدم مسجل دخول، إعادة توجيه
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit;
}

require_once '../config/database.php';
require_once '../config/constants.php';
require_once '../includes/functions.php';

$error = '';
$success = isset($_GET['success']) ? $_GET['success'] : '';

// معالجة تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitizeInput($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $rememberMe = isset($_POST['remember_me']);
    
    if (empty($email) || empty($password)) {
        $error = 'empty_fields';
    } else {
        try {
            // جلب المستخدم
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            
            if ($user && password_verify($password, $user['password'])) {
                // التحقق من حالة الحساب
                if (!$user['is_active']) {
                    $error = 'account_inactive';
                } else {
                    // تسجيل الدخول بنجاح
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['user_role'] = $user['role'];
                    $_SESSION['last_activity'] = time();
                    
                    // تحديث آخر تسجيل دخول
                    $updateStmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                    $updateStmt->execute([$user['id']]);
                    
                    // تسجيل الجلسة
                    $sessionId = session_id();
                    $ipAddress = getUserIP();
                    $userAgent = getUserAgent();
                    
                    $sessionStmt = $pdo->prepare("
                        INSERT INTO user_sessions (user_id, session_id, ip_address, user_agent, last_activity)
                        VALUES (?, ?, ?, ?, NOW())
                        ON DUPLICATE KEY UPDATE last_activity = NOW()
                    ");
                    $sessionStmt->execute([$user['id'], $sessionId, $ipAddress, $userAgent]);
                    
                    // Remember Me
                    if ($rememberMe) {
                        $rememberToken = generateToken(64);
                        $expiresAt = date('Y-m-d H:i:s', time() + REMEMBER_ME_DURATION);
                        
                        $rememberStmt = $pdo->prepare("
                            UPDATE users 
                            SET remember_token = ?, remember_token_expires = ? 
                            WHERE id = ?
                        ");
                        $rememberStmt->execute([$rememberToken, $expiresAt, $user['id']]);
                        
                        setcookie('remember_token', $rememberToken, time() + REMEMBER_ME_DURATION, '/');
                    }
                    
                    // إعادة التوجيه
                    if ($user['role'] === 'admin') {
                        header('Location: admin/dashboard.php');
                    } else {
                        header('Location: user/dashboard.php');
                    }
                    exit;
                }
            } else {
                $error = 'invalid_credentials';
            }
        } catch (Exception $e) {
            error_log("Login Error: " . $e->getMessage());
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
    <title>تسجيل الدخول - Data Annotation Platform</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
</head>
<body style="background: linear-gradient(135deg, #1a4d2e 0%, #0f2419 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 20px;">
    
    <div style="width: 100%; max-width: 450px;">
        <!-- Logo -->
        <div style="text-align: center; margin-bottom: 30px;">
            <div style="background: #1a3829; padding: 25px 35px; border-radius: 14px; display: inline-block; box-shadow: 0 10px 30px rgba(0,0,0,0.4); border: 3px solid #8b1538;">
                <h1 style="color: white; font-size: 26px; font-weight: 700; margin: 0 0 3px 0; letter-spacing: 1.5px;">DAT</h1>
                <h2 style="color: white; font-size: 22px; font-weight: 700; margin: 0; letter-spacing: 1px;">SAMPLE</h2>
            </div>
        </div>

        <!-- Login Card -->
        <div style="background: white; border-radius: 14px; padding: 35px; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <h2 style="font-size: 26px; font-weight: 700; color: #1a4d2e; margin-bottom: 10px; text-align: center;">
                Login
            </h2>
            <p style="text-align: center; color: #666; margin-bottom: 30px; font-size: 14px;">
                سجل دخولك للمتابعة
            </p>

            <!-- Messages (نفس الرسائل السابقة) -->
            <?php if ($success === 'logout'): ?>
                <div class="alert alert-success">تم تسجيل الخروج بنجاح</div>
            <?php elseif ($success === 'registered'): ?>
                <div class="alert alert-success">تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول</div>
            <?php elseif ($success === 'email_verified'): ?>
                <div class="alert alert-success">✓ تم تفعيل بريدك الإلكتروني بنجاح!</div>
            <?php elseif ($success === 'password_reset'): ?>
                <div class="alert alert-success">✓ تم تغيير كلمة المرور بنجاح!</div>
            <?php elseif ($error === 'invalid_credentials'): ?>
                <div class="alert alert-error">البريد الإلكتروني أو كلمة المرور غير صحيحة</div>
            <?php elseif ($error === 'session_expired'): ?>
                <div class="alert alert-warning">انتهت صلاحية الجلسة</div>
            <?php endif; ?>

            <!-- Login Form -->
            <form method="POST" action="">
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1a1a1a; font-size: 14px;">
                        Email
                    </label>
                    <input 
                        type="email" 
                        name="email" 
                        style="width: 100%; padding: 12px 16px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 15px; transition: all 0.3s;"
                        placeholder="أدخل بريدك الإلكتروني"
                        required
                        autofocus
                    >
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: #1a1a1a; font-size: 14px;">
                        Password
                    </label>
                    <input 
                        type="password" 
                        name="password" 
                        style="width: 100%; padding: 12px 16px; border: 2px solid #e0e0e0; border-radius: 10px; font-size: 15px;"
                        placeholder="أدخل كلمة المرور"
                        required
                    >
                </div>

                <div style="margin-bottom: 25px; display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" name="remember_me" id="remember" style="width: 18px; height: 18px; cursor: pointer;">
                    <label for="remember" style="font-size: 14px; color: #666; cursor: pointer;">
                        Remember me
                    </label>
                </div>

                <button type="submit" style="width: 100%; padding: 14px; background: #8b1538; color: white; border: none; border-radius: 10px; font-size: 16px; font-weight: 700; cursor: pointer; transition: all 0.3s; margin-bottom: 15px;">
                    Log in
                </button>

                <div style="text-align: center; margin-bottom: 20px;">
                    <a href="forgot_password.php" style="color: #8b1538; text-decoration: none; font-size: 14px; font-weight: 500;">
                        نسيت كلمة المرور؟
                    </a>
                </div>

                <div style="text-align: center; padding-top: 20px; border-top: 1px solid #e0e0e0;">
                    <span style="color: #666; font-size: 14px;">لا تملك حساباً؟</span>
                    <a href="register.php" style="color: #8b1538; text-decoration: none; font-weight: 600; margin-right: 5px;">
                        سجل الآن
                    </a>
                </div>
            </form>
        </div>

        <!-- Development Info -->
        <div style="margin-top: 20px; background: rgba(255,255,255,0.95); padding: 20px; border-radius: 10px; border: 2px solid #8b1538;">
            <p style="margin: 0 0 10px 0; font-size: 13px; color: #1a1a1a; font-weight: 600;">
                💡 بيانات تسجيل الدخول:
            </p>
            <div style="font-size: 12px; color: #1a1a1a; line-height: 1.8;">
                <strong>Admin:</strong> admin@example.com<br>
                <strong>User:</strong> ahmed@example.com<br>
                <strong>Password:</strong> Password123
            </div>
        </div>
    </div>

</body>
</html>