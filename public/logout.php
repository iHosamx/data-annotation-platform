<?php
session_start();
require_once '../config/database.php';
require_once '../includes/auth_check.php';

// تسجيل الخروج
logout();

// إعادة التوجيه لصفحة تسجيل الدخول
header('Location: login.php?success=logout');
exit;
?>