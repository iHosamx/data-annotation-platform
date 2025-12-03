<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireLogin();

$userId = $_SESSION['user_id'];

try {
    // جلب جميع المشاريع المتاحة
    $projects = fetchAll("
        SELECT p.id, p.title, p.description, p.total_questions, p.created_at,
               upp.status, upp.score, upp.started_at, upp.completed_at
        FROM projects p
        LEFT JOIN user_project_progress upp ON p.id = upp.project_id AND upp.user_id = ?
        WHERE p.is_public = 1 AND p.is_active = 1
        ORDER BY 
            CASE 
                WHEN upp.status = 'in_progress' THEN 1
                WHEN upp.status IS NULL THEN 2
                WHEN upp.status = 'completed' THEN 3
            END,
            p.created_at DESC
    ", [$userId]);
    
} catch (Exception $e) {
    error_log("Projects Error: " . $e->getMessage());
    $projects = [];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>المشاريع</title>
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
                <h1 style="font-size: 28px; color: var(--dark-green-panel); margin-bottom: 8px;">
                    جميع المشاريع
                </h1>
                <p style="color: var(--text-gray);">
                    اختر مشروعاً للبدء أو متابعة العمل
                </p>
            </div>

            <!-- Projects Grid -->
            <?php if (empty($projects)): ?>
                <div class="card">
                    <div style="text-align: center; padding: 80px 20px;">
                        <div style="font-size: 64px; margin-bottom: 20px;">📁</div>
                        <h3 style="color: var(--text-gray); margin-bottom: 10px;">لا توجد مشاريع متاحة</h3>
                        <p style="color: var(--text-gray);">لا توجد مشاريع متاحة حالياً</p>
                    </div>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px;">
                    <?php foreach ($projects as $project): ?>
                    <div class="card" style="position: relative; overflow: hidden;">
                        <!-- Status Badge -->
                        <?php if ($project['status'] === 'completed'): ?>
                            <div style="position: absolute; top: 15px; left: 15px; background: #22c55e; color: white; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; z-index: 1;">
                                ✓ مكتمل
                            </div>
                        <?php elseif ($project['status'] === 'in_progress'): ?>
                            <div style="position: absolute; top: 15px; left: 15px; background: #f59e0b; color: white; padding: 6px 12px; border-radius: 8px; font-size: 12px; font-weight: 600; z-index: 1;">
                                ⏳ قيد التقدم
                            </div>
                        <?php endif; ?>

                        <h3 style="font-size: 20px; font-weight: 700; color: var(--dark-green-panel); margin-bottom: 12px; padding-left: 80px;">
                            <?php echo htmlspecialchars($project['title']); ?>
                        </h3>

                        <p style="font-size: 14px; color: var(--text-gray); margin-bottom: 20px; line-height: 1.6; min-height: 60px;">
                            <?php echo htmlspecialchars(truncateText($project['description'] ?? 'لا يوجد وصف', 120)); ?>
                        </p>

                        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 20px; padding: 12px; background: #f9fafb; border-radius: 8px; font-size: 13px; color: var(--text-gray);">
                            <span>📝 <?php echo $project['total_questions']; ?> سؤال</span>
                            <?php if ($project['status'] === 'completed'): ?>
                                <span style="color: var(--success); font-weight: 600;">
                                    🎯 <?php echo number_format($project['score'], 1); ?>%
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Actions -->
                        <div style="display: flex; gap: 10px;">
                            <?php if ($project['status'] === 'completed'): ?>
                                <a href="review.php?project_id=<?php echo $project['id']; ?>" 
                                   class="btn btn-secondary" 
                                   style="flex: 1; text-align: center; text-decoration: none;">
                                    📋 مراجعة الإجابات
                                </a>
                            <?php elseif ($project['status'] === 'in_progress'): ?>
                                <a href="solve.php?project_id=<?php echo $project['id']; ?>" 
                                   class="btn btn-primary" 
                                   style="flex: 1; text-align: center; text-decoration: none;">
                                    ← متابعة الحل
                                </a>
                            <?php else: ?>
                                <a href="solve.php?project_id=<?php echo $project['id']; ?>" 
                                   class="btn btn-primary" 
                                   style="flex: 1; text-align: center; text-decoration: none;">
                                    🚀 ابدأ الآن
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($project['status']): ?>
                            <div style="margin-top: 15px; padding-top: 15px; border-top: 1px solid #e5e7eb; font-size: 12px; color: var(--text-gray);">
                                <?php if ($project['status'] === 'completed'): ?>
                                    مكتمل في <?php echo formatArabicDate($project['completed_at']); ?>
                                <?php elseif ($project['status'] === 'in_progress'): ?>
                                    بدأت في <?php echo formatArabicDate($project['started_at']); ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>