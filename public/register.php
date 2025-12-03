<?php
session_start();
require_once '../config/database.php';
require_once '../config/constants.php';

// إعادة التوجيه إذا كان المستخدم مسجل دخول بالفعل
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['user_role'] === 'admin') {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: user/dashboard.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>التسجيل - منصة تعليق البيانات</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <!-- Logo -->
            <div class="auth-logo">
                <h1>DATA</h1>
                <h2>ANNOTATION</h2>
                <p>PLATFORM</p>
            </div>

            <!-- Card -->
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">إنشاء حساب جديد</h2>
                    <p class="card-subtitle">املأ البيانات التالية للتسجيل</p>
                </div>

                <!-- Error Container -->
                <div id="error-container"></div>
                <div id="success-container"></div>

                <!-- Register Form -->
                <form id="registerForm" method="POST">
                    <div class="form-group">
                        <label class="form-label" for="full_name">الاسم الكامل</label>
                        <input 
                            type="text" 
                            id="full_name" 
                            name="full_name" 
                            class="form-input" 
                            placeholder="أدخل اسمك الكامل"
                            required
                            minlength="3"
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="email">البريد الإلكتروني</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-input" 
                            placeholder="example@email.com"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="password">كلمة المرور</label>
                        <input 
                            type="password" 
                            id="password" 
                            name="password" 
                            class="form-input" 
                            placeholder="••••••••"
                            required
                            minlength="8"
                        >
                        <small style="color: #6b7280; font-size: 12px; display: block; margin-top: 6px;">
                            يجب أن تحتوي على 8 أحرف على الأقل، حرف كبير، حرف صغير، ورقم
                        </small>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="confirm_password">تأكيد كلمة المرور</label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-input" 
                            placeholder="••••••••"
                            required
                        >
                    </div>

                    <div class="form-checkbox">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            أوافق على <a href="#" class="text-link">الشروط والأحكام</a>
                        </label>
                    </div>

                    <button type="submit" class="btn btn-primary" id="registerBtn">
                        إنشاء حساب
                    </button>
                </form>

                <div class="divider">
                    <span>أو</span>
                </div>

                <div class="text-center">
                    <span style="color: #6b7280; font-size: 14px;">لديك حساب بالفعل؟</span>
                    <a href="login.php" class="text-link">سجل الدخول</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('registerForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('registerBtn');
            const errorContainer = document.getElementById('error-container');
            const successContainer = document.getElementById('success-container');
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            // Clear previous messages
            errorContainer.innerHTML = '';
            successContainer.innerHTML = '';
            
            // Validate password match
            if (password !== confirmPassword) {
                errorContainer.innerHTML = '<div class="alert alert-error">كلمتا المرور غير متطابقتين</div>';
                return;
            }
            
            // Disable button
            btn.disabled = true;
            btn.innerHTML = 'جاري إنشاء الحساب... <span class="spinner"></span>';
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('<?php echo API_URL; ?>/auth/register.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    
                    // Show verification link if exists
                    if (data.verification_link) {
                        successContainer.innerHTML += '<div class="alert alert-info" style="margin-top: 10px;">رابط التحقق (للتطوير فقط): <a href="' + data.verification_link + '" target="_blank">انقر هنا</a></div>';
                    }
                    
                    // Redirect after 3 seconds
                    setTimeout(() => {
                        window.location.href = 'login.php?success=registered';
                    }, 3000);
                } else {
                    errorContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    btn.disabled = false;
                    btn.innerHTML = 'إنشاء حساب';
                }
            } catch (error) {
                errorContainer.innerHTML = '<div class="alert alert-error">حدث خطأ. يرجى المحاولة مرة أخرى.</div>';
                btn.disabled = false;
                btn.innerHTML = 'إنشاء حساب';
            }
        });
    </script>
</body>
</html>