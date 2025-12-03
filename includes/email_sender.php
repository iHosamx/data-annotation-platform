<?php
/**
 * إرسال البريد الإلكتروني (محاكاة)
 * Data Annotation Platform - Email Sender
 */

/**
 * دالة لإرسال بريد إلكتروني
 * في الوضع الحالي: محاكاة فقط وعرض الرابط
 */
function sendEmail($to, $subject, $body, $isHTML = true) {
    // في بيئة الإنتاج، يمكنك استخدام PHPMailer أو SMTP حقيقي
    // حالياً: سنحفظ البريد في ملف log أو نعرضه
    
    $currentDate = date('Y-m-d H:i:s');
    
    $logMessage = "\n=====================================\n";
    $logMessage .= "إلى: " . $to . "\n";
    $logMessage .= "الموضوع: " . $subject . "\n";
    $logMessage .= "التاريخ: " . $currentDate . "\n";
    $logMessage .= "-------------------------------------\n";
    $logMessage .= $body . "\n";
    $logMessage .= "=====================================\n\n";
    
    // حفظ في ملف log
    $logFile = dirname(__DIR__) . '/logs/emails.log';
    
    // إنشاء مجلد logs إذا لم يكن موجوداً
    if (!file_exists(dirname(__DIR__) . '/logs')) {
        mkdir(dirname(__DIR__) . '/logs', 0755, true);
    }
    
    file_put_contents($logFile, $logMessage, FILE_APPEND);
    
    return true;
}

/**
 * دالة لإرسال بريد التحقق
 */
function sendVerificationEmail($email, $fullName, $token) {
    $verificationLink = BASE_URL . "/public/verify_email.php?token=" . $token;
    
    $subject = "تأكيد البريد الإلكتروني - منصة تعليق البيانات";
    
    $body = "مرحباً " . $fullName . ",\n\n";
    $body .= "شكراً لتسجيلك في منصة تعليق البيانات!\n\n";
    $body .= "يرجى النقر على الرابط التالي لتأكيد بريدك الإلكتروني:\n\n";
    $body .= $verificationLink . "\n\n";
    $body .= "هذا الرابط صالح لمدة 24 ساعة.\n\n";
    $body .= "إذا لم تقم بالتسجيل، يرجى تجاهل هذا البريد.\n\n";
    $body .= "مع تحيات،\n";
    $body .= "فريق منصة تعليق البيانات";
    
    return sendEmail($email, $subject, $body);
}

/**
 * دالة لإرسال بريد استعادة كلمة المرور
 */
function sendPasswordResetEmail($email, $fullName, $token) {
    $resetLink = BASE_URL . "/public/reset_password.php?token=" . $token;
    
    $subject = "استعادة كلمة المرور - منصة تعليق البيانات";
    
    $body = "مرحباً " . $fullName . ",\n\n";
    $body .= "تلقينا طلباً لإعادة تعيين كلمة المرور الخاصة بك.\n\n";
    $body .= "يرجى النقر على الرابط التالي لإعادة تعيين كلمة المرور:\n\n";
    $body .= $resetLink . "\n\n";
    $body .= "هذا الرابط صالح لمدة ساعة واحدة.\n\n";
    $body .= "إذا لم تطلب إعادة تعيين كلمة المرور، يرجى تجاهل هذا البريد.\n\n";
    $body .= "مع تحيات،\n";
    $body .= "فريق منصة تعليق البيانات";
    
    return sendEmail($email, $subject, $body);
}

/**
 * دالة لإرسال إشعار بتغيير كلمة المرور
 */
function sendPasswordChangedNotification($email, $fullName) {
    $subject = "تم تغيير كلمة المرور - منصة تعليق البيانات";
    
    $body = "مرحباً " . $fullName . ",\n\n";
    $body .= "نود إعلامك بأنه تم تغيير كلمة المرور لحسابك بنجاح.\n\n";
    $body .= "إذا لم تقم بهذا التغيير، يرجى التواصل معنا فوراً.\n\n";
    $body .= "مع تحيات،\n";
    $body .= "فريق منصة تعليق البيانات";
    
    return sendEmail($email, $subject, $body);
}

/**
 * دالة لإرسال إشعار بإكمال مشروع
 */
function sendProjectCompletionEmail($email, $fullName, $projectTitle, $score) {
    $subject = "تم إكمال المشروع - منصة تعليق البيانات";
    
    $body = "مرحباً " . $fullName . ",\n\n";
    $body .= "تهانينا! لقد أكملت المشروع: " . $projectTitle . "\n\n";
    $body .= "النتيجة النهائية: " . $score . "%\n\n";
    $body .= "يمكنك مراجعة إجاباتك وإحصائياتك من لوحة التحكم.\n\n";
    $body .= "مع تحيات،\n";
    $body .= "فريق منصة تعليق البيانات";
    
    return sendEmail($email, $subject, $body);
}
?>