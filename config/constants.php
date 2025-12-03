<?php
/**
 * الثوابت والإعدادات العامة للتطبيق
 * Data Annotation Platform - Constants
 */

// مسارات التطبيق
define('BASE_PATH', dirname(__DIR__));
define('BASE_URL', 'http://localhost/data-annotation-platform');
define('PUBLIC_URL', BASE_URL . '/public');
define('ASSETS_URL', BASE_URL . '/assets');
define('API_URL', BASE_URL . '/api');

// إعدادات الجلسات
define('SESSION_TIMEOUT', 3600); // مهلة انتهاء الجلسة: ساعة واحدة (بالثواني)
define('REMEMBER_ME_DURATION', 2592000); // مدة تذكر المستخدم: 30 يوم (بالثواني)

// إعدادات الأمان
define('PASSWORD_MIN_LENGTH', 8);
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 900); // 15 دقيقة

// إعدادات البريد الإلكتروني
define('MAIL_FROM', 'noreply@dataannotation.com');
define('MAIL_FROM_NAME', 'Data Annotation Platform');
define('EMAIL_VERIFICATION_EXPIRY', 86400); // 24 ساعة (بالثواني)
define('PASSWORD_RESET_EXPIRY', 3600); // ساعة واحدة (بالثواني)

// إعدادات الملفات
define('UPLOAD_MAX_SIZE', 5242880); // 5 ميجابايت
define('ALLOWED_FILE_TYPES', ['json', 'csv']);

// إعدادات الأسئلة
define('MAX_QUESTION_TEXT_LENGTH', 1000);
define('MAX_OPEN_ENDED_ANSWER_LENGTH', 5000);
define('MAX_OPTIONS_PER_QUESTION', 20);

// إعدادات المشاريع
define('MAX_PROJECT_TITLE_LENGTH', 255);
define('MAX_PROJECT_DESCRIPTION_LENGTH', 2000);

// رسائل النظام
define('MSG_SUCCESS_REGISTER', 'تم التسجيل بنجاح! يرجى التحقق من بريدك الإلكتروني.');
define('MSG_SUCCESS_LOGIN', 'تم تسجيل الدخول بنجاح');
define('MSG_SUCCESS_LOGOUT', 'تم تسجيل الخروج بنجاح');
define('MSG_ERROR_LOGIN', 'البريد الإلكتروني أو كلمة المرور غير صحيحة');
define('MSG_ERROR_EMAIL_EXISTS', 'البريد الإلكتروني مسجل مسبقاً');
define('MSG_ERROR_WEAK_PASSWORD', 'كلمة المرور ضعيفة. يجب أن تحتوي على 8 أحرف على الأقل');
define('MSG_ERROR_UNAUTHORIZED', 'غير مصرح لك بالوصول لهذه الصفحة');
define('MSG_ERROR_SESSION_EXPIRED', 'انتهت جلستك. يرجى تسجيل الدخول مرة أخرى');

// حالات المشاريع
define('PROJECT_STATUS_ACTIVE', 1);
define('PROJECT_STATUS_INACTIVE', 0);

// أنواع الأسئلة
define('QUESTION_TYPE_OPEN_ENDED', 'open_ended');
define('QUESTION_TYPE_MULTIPLE_CHOICE', 'multiple_choice');
define('QUESTION_TYPE_TRUE_FALSE', 'true_false');
define('QUESTION_TYPE_LIST_SELECTION', 'list_selection');

// حالات تقدم المستخدم
define('PROGRESS_NOT_STARTED', 'not_started');
define('PROGRESS_IN_PROGRESS', 'in_progress');
define('PROGRESS_COMPLETED', 'completed');

// أدوار المستخدمين
define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'user');

// المنطقة الزمنية
date_default_timezone_set('Asia/Riyadh');

// عرض الأخطاء (فقط في بيئة التطوير)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// إعدادات JSON
define('JSON_OPTIONS', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
?>