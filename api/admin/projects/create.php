<?php
session_start();
require_once '../../../config/database.php';
require_once '../../../config/constants.php';
require_once '../../../includes/auth_check.php';
require_once '../../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'طريقة غير مسموحة', null, 405);
}

try {
    // الحصول على البيانات
    $title = sanitizeInput($_POST['title'] ?? '');
    $description = sanitizeInput($_POST['description'] ?? '');
    $isPublic = isset($_POST['is_public']) && $_POST['is_public'] == '1' ? 1 : 0;
    $isActive = isset($_POST['is_active']) && $_POST['is_active'] == '1' ? 1 : 0;
    $questions = $_POST['questions'] ?? [];
    
    // التحقق من البيانات
    if (empty($title)) {
        sendJsonResponse(false, 'عنوان المشروع مطلوب');
    }
    
    if (empty($questions)) {
        sendJsonResponse(false, 'يجب اختيار سؤال واحد على الأقل');
    }
    
    // بدء معاملة
    beginTransaction();
    
    try {
        // إدراج المشروع
        $stmt = $pdo->prepare("
            INSERT INTO projects (title, description, created_by, is_public, is_active, total_questions)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $title,
            $description,
            $_SESSION['user_id'],
            $isPublic,
            $isActive,
            count($questions)
        ]);
        
        $projectId = getLastInsertId();
        
        // إضافة الأسئلة للمشروع
        $stmt = $pdo->prepare("
            INSERT INTO project_questions (project_id, question_id, question_order)
            VALUES (?, ?, ?)
        ");
        
        foreach ($questions as $index => $questionId) {
            $stmt->execute([$projectId, (int)$questionId, $index + 1]);
        }
        
        // تأكيد المعاملة
        commit();
        
        sendJsonResponse(true, 'تم إنشاء المشروع بنجاح', ['project_id' => $projectId]);
        
    } catch (Exception $e) {
        // التراجع عن المعاملة
        rollback();
        throw $e;
    }
    
} catch (Exception $e) {
    error_log("Create Project Error: " . $e->getMessage());
    sendJsonResponse(false, 'حدث خطأ أثناء إنشاء المشروع');
}
?>
```

---

## 📝 تعليمات التثبيت

### الخطوة 1: إنشاء المجلدات
```
C:\xampp\htdocs\data-annotation-platform\
├── public\admin\
│   ├── projects.php
│   └── project_builder.php
└── api\admin\projects\
    └── create.php