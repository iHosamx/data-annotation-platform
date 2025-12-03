<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireAdmin();

// معالجة الحذف
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    try {
        $questionId = (int)$_GET['id'];
        
        // حذف السؤال
        $stmt = $pdo->prepare("DELETE FROM qbank WHERE id = ?");
        $stmt->execute([$questionId]);
        
        header('Location: question_bank.php?success=deleted');
        exit;
    } catch (Exception $e) {
        error_log("Delete Question Error: " . $e->getMessage());
        header('Location: question_bank.php?error=delete_failed');
        exit;
    }
}

// الفلترة حسب النوع
$typeFilter = isset($_GET['type']) ? $_GET['type'] : '';

// جلب الأسئلة
try {
    $sql = "
        SELECT q.*, u.full_name as creator_name,
               (SELECT COUNT(*) FROM project_questions WHERE question_id = q.id) as usage_count
        FROM qbank q
        LEFT JOIN users u ON q.created_by = u.id
    ";
    
    if ($typeFilter) {
        $sql .= " WHERE q.question_type = ?";
        $questions = fetchAll($sql . " ORDER BY q.created_at DESC", [$typeFilter]);
    } else {
        $questions = fetchAll($sql . " ORDER BY q.created_at DESC");
    }
    
    // إحصائيات
    $totalQuestions = fetchOne("SELECT COUNT(*) as total FROM qbank");
    $openEnded = fetchOne("SELECT COUNT(*) as total FROM qbank WHERE question_type = 'open_ended'");
    $multipleChoice = fetchOne("SELECT COUNT(*) as total FROM qbank WHERE question_type = 'multiple_choice'");
    $trueFalse = fetchOne("SELECT COUNT(*) as total FROM qbank WHERE question_type = 'true_false'");
    $listSelection = fetchOne("SELECT COUNT(*) as total FROM qbank WHERE question_type = 'list_selection'");
    
} catch (Exception $e) {
    error_log("Fetch Questions Error: " . $e->getMessage());
    $questions = [];
    $totalQuestions = $openEnded = $multipleChoice = $trueFalse = $listSelection = ['total' => 0];
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بنك الأسئلة - Admin</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
       <aside class="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <h1>DAT</h1>
            <h2>SAMPLE</h2>
        </div>
    </div>
    
    <nav class="sidebar-nav">
        <a href="dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
            <span>Dashboard</span>
            <span class="nav-icon-circle">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <rect x="3" y="3" width="8" height="8" rx="1"/>
                    <rect x="13" y="3" width="8" height="4" rx="1"/>
                    <rect x="13" y="9" width="8" height="4" rx="1"/>
                    <rect x="3" y="13" width="8" height="8" rx="1"/>
                </svg>
            </span>
        </a>
        
        <a href="projects.php" class="nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['projects.php', 'project_builder.php', 'project_edit.php']) ? 'active' : ''; ?>">
            <span>Projects</span>
            <span class="nav-icon-circle">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M3 6h18M3 12h18M3 18h18"/>
                </svg>
            </span>
        </a>
        
        <a href="question_bank.php" class="nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['question_bank.php', 'import_questions.php']) ? 'active' : ''; ?>">
            <span>Questions</span>
            <span class="nav-icon-circle">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 22C6.477 22 2 17.523 2 12S6.477 2 12 2s10 4.477 10 10-4.477 10-10 10zm-1-7v2h2v-2h-2zm2-1.645A3.502 3.502 0 0 0 12 6.5a3.501 3.501 0 0 0-3.433 2.813l1.962.393A1.5 1.5 0 1 1 12 11.5a1 1 0 0 0-1 1V14h2v-.645z"/>
                </svg>
            </span>
        </a>
        
        <a href="users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
            <span>User Management</span>
            <span class="nav-icon-circle">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    <circle cx="18" cy="8" r="2.5"/>
                    <path d="M18 11c-1.5 0-3.5.67-4.5 1.5.5.83.5 1.67.5 2.5v2h8v-2c0-2-3-4-4-4z"/>
                </svg>
            </span>
        </a>
        
        <a href="statistics.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'statistics.php' ? 'active' : ''; ?>">
            <span>Statistics</span>
            <span class="nav-icon-circle">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M5 9.2h3V19H5V9.2zM10.6 5h2.8v14h-2.8V5zm5.6 8H19v6h-2.8v-6z"/>
                </svg>
            </span>
        </a>
        
        <a href="../logout.php" class="nav-item" style="margin-top: auto;">
            <span>Logout</span>
            <span class="nav-icon-circle">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                    <polyline points="16 17 21 12 16 7"/>
                    <line x1="21" y1="12" x2="9" y2="12"/>
                </svg>
            </span>
        </a>
    </nav>
</aside>

        <!-- Main Content -->
        <main class="main-content">
            <!-- Header -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 style="font-size: 28px; color: var(--dark-green-panel); margin-bottom: 8px;">
                            بنك الأسئلة
                        </h1>
                        <p style="color: var(--text-gray);">
                            إدارة واستيراد الأسئلة
                        </p>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <a href="import_questions.php" class="btn btn-primary" style="text-decoration: none;">
                            📥 استيراد من JSON
                        </a>
                        <a href="export_questions.php" class="btn btn-secondary" style="text-decoration: none;">
                            📤 تصدير إلى JSON
                        </a>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <?php if ($success === 'imported'): ?>
                <div class="alert alert-success">تم استيراد الأسئلة بنجاح!</div>
            <?php elseif ($success === 'deleted'): ?>
                <div class="alert alert-success">تم حذف السؤال بنجاح!</div>
            <?php elseif ($error === 'delete_failed'): ?>
                <div class="alert alert-error">فشل حذف السؤال. قد يكون مستخدماً في مشروع.</div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px;">
                <div class="card card-small" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">إجمالي الأسئلة</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;">
                        <?php echo $totalQuestions['total']; ?>
                    </h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">أسئلة مفتوحة</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;">
                        <?php echo $openEnded['total']; ?>
                    </h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">اختيار متعدد</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;">
                        <?php echo $multipleChoice['total']; ?>
                    </h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">صح/خطأ</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;">
                        <?php echo $trueFalse['total']; ?>
                    </h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">قائمة اختيار</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;">
                        <?php echo $listSelection['total']; ?>
                    </h2>
                </div>
            </div>

            <!-- Filter -->
            <div class="card">
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="question_bank.php" 
                       class="btn <?php echo !$typeFilter ? 'btn-primary' : 'btn-secondary'; ?>" 
                       style="text-decoration: none; padding: 10px 20px;">
                        الكل
                    </a>
                    <a href="?type=open_ended" 
                       class="btn <?php echo $typeFilter === 'open_ended' ? 'btn-primary' : 'btn-secondary'; ?>" 
                       style="text-decoration: none; padding: 10px 20px;">
                        📝 مفتوح
                    </a>
                    <a href="?type=multiple_choice" 
                       class="btn <?php echo $typeFilter === 'multiple_choice' ? 'btn-primary' : 'btn-secondary'; ?>" 
                       style="text-decoration: none; padding: 10px 20px;">
                        ☑️ اختيار متعدد
                    </a>
                    <a href="?type=true_false" 
                       class="btn <?php echo $typeFilter === 'true_false' ? 'btn-primary' : 'btn-secondary'; ?>" 
                       style="text-decoration: none; padding: 10px 20px;">
                        ✓✗ صح/خطأ
                    </a>
                    <a href="?type=list_selection" 
                       class="btn <?php echo $typeFilter === 'list_selection' ? 'btn-primary' : 'btn-secondary'; ?>" 
                       style="text-decoration: none; padding: 10px 20px;">
                        📋 قائمة
                    </a>
                </div>
            </div>

            <!-- Questions List -->
            <div class="card">
                <?php if (empty($questions)): ?>
                    <div style="text-align: center; padding: 60px 20px;">
                        <div style="font-size: 64px; margin-bottom: 20px;">❓</div>
                        <h3 style="color: var(--text-gray); margin-bottom: 10px;">لا توجد أسئلة</h3>
                        <p style="color: var(--text-gray); margin-bottom: 20px;">ابدأ باستيراد أسئلة من ملف JSON</p>
                        <a href="import_questions.php" class="btn btn-primary" style="text-decoration: none;">
                            استيراد أسئلة
                        </a>
                    </div>
                <?php else: ?>
                    <div style="display: grid; gap: 20px;">
                        <?php 
                        $typeLabels = [
                            'open_ended' => '📝 مفتوح',
                            'multiple_choice' => '☑️ اختيار متعدد',
                            'true_false' => '✓✗ صح/خطأ',
                            'list_selection' => '📋 قائمة'
                        ];
                        
                        foreach ($questions as $question): 
                            $meta = json_decode($question['meta'], true);
                        ?>
                        <div style="border: 2px solid #e5e7eb; border-radius: var(--radius-md); padding: 20px; background: white;">
                            <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
                                <span style="background: #f3f4f6; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                    <?php echo $typeLabels[$question['question_type']] ?? $question['question_type']; ?>
                                </span>
                                <div style="display: flex; gap: 8px;">
                                    <a href="?action=delete&id=<?php echo $question['id']; ?>" 
                                       style="background: #ef4444; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;"
                                       onclick="return confirm('هل أنت متأكد من حذف هذا السؤال؟')">
                                        حذف
                                    </a>
                                </div>
                            </div>

                            <h4 style="font-size: 16px; font-weight: 600; color: var(--dark-green-panel); margin-bottom: 12px;">
                                <?php echo htmlspecialchars($question['question_text']); ?>
                            </h4>

                            <?php if ($question['question_type'] === 'multiple_choice' || $question['question_type'] === 'list_selection'): ?>
                                <div style="margin-bottom: 12px;">
                                    <strong style="font-size: 13px; color: var(--text-gray);">الخيارات:</strong>
                                    <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px;">
                                        <?php foreach ($meta['options'] ?? [] as $option): ?>
                                            <span style="background: #f0f9ff; color: #1e40af; padding: 4px 10px; border-radius: 6px; font-size: 13px;">
                                                <?php echo htmlspecialchars($option); ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($meta['correct_answers']) || isset($meta['correct_answer'])): ?>
                                <div style="margin-bottom: 12px;">
                                    <strong style="font-size: 13px; color: var(--text-gray);">الإجابة الصحيحة:</strong>
                                    <div style="margin-top: 6px;">
                                        <?php if ($question['question_type'] === 'true_false'): ?>
                                            <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 6px; font-size: 13px;">
                                                <?php echo $meta['correct_answer'] ? 'صح ✓' : 'خطأ ✗'; ?>
                                            </span>
                                        <?php else: ?>
                                            <?php foreach ($meta['correct_answers'] ?? [] as $answer): ?>
                                                <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 6px; font-size: 13px; margin-left: 6px;">
                                                    <?php echo htmlspecialchars($answer); ?>
                                                </span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div style="display: flex; justify-content: space-between; align-items: center; font-size: 13px; color: var(--text-gray); padding-top: 12px; border-top: 1px solid #f3f4f6;">
                                <span>مستخدم في <?php echo $question['usage_count']; ?> مشروع</span>
                                <span><?php echo timeAgo($question['created_at']); ?></span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>