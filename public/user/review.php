<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireLogin();

if (!isset($_GET['project_id'])) {
    header('Location: projects.php');
    exit;
}

$projectId = (int)$_GET['project_id'];
$userId = $_SESSION['user_id'];

try {
    // جلب المشروع
    $project = fetchOne("SELECT * FROM projects WHERE id = ?", [$projectId]);
    
    if (!$project) {
        header('Location: projects.php?error=not_found');
        exit;
    }
    
    // جلب التقدم
    $progress = fetchOne("
        SELECT * FROM user_project_progress 
        WHERE user_id = ? AND project_id = ?
    ", [$userId, $projectId]);
    
    if (!$progress || $progress['status'] !== 'completed') {
        header('Location: solve.php?project_id=' . $projectId);
        exit;
    }
    
    // جلب الأسئلة والإجابات
    $results = fetchAll("
        SELECT q.*, pq.question_order, a.answer_data, a.is_correct
        FROM project_questions pq
        JOIN qbank q ON pq.question_id = q.id
        LEFT JOIN answers a ON a.question_id = q.id AND a.user_id = ? AND a.project_id = ?
        WHERE pq.project_id = ?
        ORDER BY pq.question_order ASC
    ", [$userId, $projectId, $projectId]);
    
} catch (Exception $e) {
    error_log("Review Error: " . $e->getMessage());
    header('Location: projects.php?error=system_error');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>مراجعة: <?php echo htmlspecialchars($project['title']); ?></title>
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
        
        <a href="projects.php" class="nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['projects.php', 'solve.php', 'review.php']) ? 'active' : ''; ?>">
            <span>Projects</span>
            <span class="nav-icon-circle">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M3 6h18M3 12h18M3 18h18"/>
                </svg>
            </span>
        </a>
        
        <a href="statistics.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'statistics.php' ? 'active' : ''; ?>">
            <span>Stats</span>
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
                        <h1 style="font-size: 24px; color: var(--dark-green-panel); margin-bottom: 8px;">
                            مراجعة: <?php echo htmlspecialchars($project['title']); ?>
                        </h1>
                        <p style="color: var(--text-gray);">
                            مكتمل في <?php echo formatArabicDate($progress['completed_at']); ?>
                        </p>
                    </div>
                    <a href="projects.php" class="btn btn-secondary" style="text-decoration: none;">
                        ← رجوع
                    </a>
                </div>
            </div>

            <!-- Score Card -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="card card-small" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <p style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">النتيجة النهائية</p>
                    <h2 style="font-size: 48px; font-weight: 700; margin: 0;">
                        <?php echo number_format($progress['score'], 1); ?>%
                    </h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white;">
                    <p style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">إجابات صحيحة</p>
                    <h2 style="font-size: 48px; font-weight: 700; margin: 0;">
                        <?php echo $progress['correct_answers']; ?>
                    </h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); color: white;">
                    <p style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">إجمالي الأسئلة</p>
                    <h2 style="font-size: 48px; font-weight: 700; margin: 0;">
                        <?php echo $progress['total_questions']; ?>
                    </h2>
                </div>
            </div>

            <!-- Results -->
            <div class="card">
                <h3 style="font-size: 20px; margin-bottom: 25px; color: var(--dark-green-panel);">
                    تفاصيل الإجابات
                </h3>

                <?php 
                $typeLabels = [
                    'open_ended' => '📝 مفتوح',
                    'multiple_choice' => '☑️ اختيار متعدد',
                    'true_false' => '✓✗ صح/خطأ',
                    'list_selection' => '📋 قائمة'
                ];
                
                foreach ($results as $index => $result): 
                    $meta = json_decode($result['meta'], true);
                    $userAnswer = $result['answer_data'] ? json_decode($result['answer_data'], true) : null;
                ?>
                <div style="border: 2px solid <?php echo $result['is_correct'] === 1 ? '#22c55e' : ($result['is_correct'] === 0 ? '#ef4444' : '#e5e7eb'); ?>; border-radius: var(--radius-md); padding: 20px; margin-bottom: 20px; background: white;">
                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 15px;">
                        <div style="display: flex; gap: 12px; align-items: center;">
                            <span style="background: #f3f4f6; padding: 8px 14px; border-radius: 8px; font-weight: 700; font-size: 16px;">
                                #<?php echo $index + 1; ?>
                            </span>
                            <span style="background: #f3f4f6; padding: 6px 12px; border-radius: 6px; font-size: 13px; font-weight: 600;">
                                <?php echo $typeLabels[$result['question_type']] ?? $result['question_type']; ?>
                            </span>
                        </div>
                        
                        <?php if ($result['is_correct'] === 1): ?>
                            <span style="background: #dcfce7; color: #166534; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600;">
                                ✓ صحيح
                            </span>
                        <?php elseif ($result['is_correct'] === 0): ?>
                            <span style="background: #fee2e2; color: #991b1b; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600;">
                                ✗ خطأ
                            </span>
                        <?php else: ?>
                            <span style="background: #f3f4f6; color: #6b7280; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: 600;">
                                - غير مصحح
                            </span>
                        <?php endif; ?>
                    </div>

                    <h4 style="font-size: 16px; font-weight: 600; color: var(--dark-green-panel); margin-bottom: 15px;">
                        <?php echo htmlspecialchars($result['question_text']); ?>
                    </h4>

                    <!-- User Answer -->
                    <div style="background: #f9fafb; padding: 15px; border-radius: var(--radius-sm); margin-bottom: 12px;">
                        <strong style="font-size: 14px; color: var(--text-gray); display: block; margin-bottom: 8px;">
                            إجابتك:
                        </strong>
                        <?php if ($result['question_type'] === 'open_ended'): ?>
                            <p style="color: var(--text-dark); line-height: 1.6;">
                                <?php echo $userAnswer ? htmlspecialchars($userAnswer['text']) : 'لم تجب'; ?>
                            </p>
                        <?php elseif ($result['question_type'] === 'true_false'): ?>
                            <span style="font-weight: 600; color: var(--dark-green-panel);">
                                <?php echo isset($userAnswer['answer']) ? ($userAnswer['answer'] ? 'صح ✓' : 'خطأ ✗') : 'لم تجب'; ?>
                            </span>
                        <?php else: ?>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                <?php foreach ($userAnswer['selected'] ?? [] as $answer): ?>
                                    <span style="background: #e0e7ff; color: #3730a3; padding: 4px 10px; border-radius: 6px; font-size: 14px;">
                                        <?php echo htmlspecialchars($answer); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Correct Answer -->
                    <?php if (!empty($meta['correct_answers']) || isset($meta['correct_answer'])): ?>
                    <div style="background: #dcfce7; padding: 15px; border-radius: var(--radius-sm);">
                        <strong style="font-size: 14px; color: #166534; display: block; margin-bottom: 8px;">
                            الإجابة الصحيحة:
                        </strong>
                        <?php if ($result['question_type'] === 'true_false'): ?>
                            <span style="font-weight: 600; color: #166534;">
                                <?php echo $meta['correct_answer'] ? 'صح ✓' : 'خطأ ✗'; ?>
                            </span>
                        <?php else: ?>
                            <div style="display: flex; flex-wrap: wrap; gap: 8px;">
                                <?php foreach ($meta['correct_answers'] ?? [] as $answer): ?>
                                    <span style="background: #166534; color: white; padding: 4px 10px; border-radius: 6px; font-size: 14px;">
                                        <?php echo htmlspecialchars($answer); ?>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Actions -->
            <div class="card">
                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                    <a href="projects.php" class="btn btn-primary" style="text-decoration: none;">
                        → العودة للمشاريع
                    </a>
                    <a href="statistics.php" class="btn btn-secondary" style="text-decoration: none;">
                        📊 عرض إحصائياتي
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>