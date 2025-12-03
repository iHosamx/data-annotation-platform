<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireLogin();

if ($_SESSION['user_role'] === 'admin') {
    header('Location: ../admin/dashboard.php');
    exit;
}

$userId = $_SESSION['user_id'];

try {
    $completedProjects = fetchOne("
        SELECT COUNT(*) as total 
        FROM user_project_progress 
        WHERE user_id = ? AND status = 'completed'
    ", [$userId]);
    
    $inProgressProjects = fetchOne("
        SELECT COUNT(*) as total 
        FROM user_project_progress 
        WHERE user_id = ? AND status = 'in_progress'
    ", [$userId]);
    
    $avgScore = fetchOne("
        SELECT AVG(score) as average 
        FROM user_project_progress 
        WHERE user_id = ? AND status = 'completed'
    ", [$userId]);
    
    $availableProjects = fetchAll("
        SELECT p.id, p.title, p.description, p.total_questions, p.created_at,
               upp.status, upp.score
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
        LIMIT 6
    ", [$userId]);
    
} catch (Exception $e) {
    error_log("User Dashboard Error: " . $e->getMessage());
    $completedProjects = $inProgressProjects = $avgScore = ['total' => 0, 'average' => 0];
    $availableProjects = [];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - User</title>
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
            <!-- Welcome Header -->
            <div class="card">
                <h1 style="font-size: 32px; color: var(--text-dark); margin-bottom: 8px; font-weight: 700;">
                    مرحباً، <?php echo htmlspecialchars($_SESSION['user_name']); ?> 👋
                </h1>
                <p style="color: var(--text-gray); font-size: 16px;">
                    ابدأ بحل المشاريع المتاحة وتتبع تقدمك
                </p>
            </div>

            <!-- Statistics Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="card card-small" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <p style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">مشاريع مكتملة</p>
                            <h2 style="font-size: 36px; font-weight: 700; margin: 0;">
                                <?php echo $completedProjects['total']; ?>
                            </h2>
                        </div>
                        <div style="font-size: 40px; opacity: 0.3;">✅</div>
                    </div>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border: none;">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <p style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">قيد التقدم</p>
                            <h2 style="font-size: 36px; font-weight: 700; margin: 0;">
                                <?php echo $inProgressProjects['total']; ?>
                            </h2>
                        </div>
                        <div style="font-size: 40px; opacity: 0.3;">⏳</div>
                    </div>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; border: none;">
                    <div style="display: flex; justify-content: space-between; align-items: start;">
                        <div>
                            <p style="font-size: 14px; opacity: 0.9; margin-bottom: 8px;">متوسط النتيجة</p>
                            <h2 style="font-size: 36px; font-weight: 700; margin: 0;">
                                <?php echo number_format($avgScore['average'] ?? 0, 1); ?>%
                            </h2>
                        </div>
                        <div style="font-size: 40px; opacity: 0.3;">⭐</div>
                    </div>
                </div>
            </div>

            <!-- Available Projects -->
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title" style="font-size: 24px;">المشاريع المتاحة</h3>
                    <p class="card-subtitle">اختر مشروعاً للبدء أو متابعة العمل</p>
                </div>
                
                <?php if (empty($availableProjects)): ?>
                    <p style="text-align: center; color: var(--text-gray); padding: 60px 0;">
                        لا توجد مشاريع متاحة حالياً
                    </p>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px;">
                        <?php foreach ($availableProjects as $project): ?>
                        <div style="border: 2px solid #e5e7eb; border-radius: var(--radius-lg); padding: 24px; background: white; transition: all 0.3s;" onmouseover="this.style.boxShadow='0 8px 20px rgba(0,0,0,0.1)'" onmouseout="this.style.boxShadow='none'">
                            <h4 style="font-size: 18px; font-weight: 600; color: var(--text-dark); margin-bottom: 8px;">
                                <?php echo htmlspecialchars($project['title']); ?>
                            </h4>
                            <p style="font-size: 14px; color: var(--text-gray); margin-bottom: 16px; line-height: 1.6;">
                                <?php echo htmlspecialchars(truncateText($project['description'] ?? 'لا يوجد وصف', 100)); ?>
                            </p>
                            
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 16px; font-size: 13px; color: var(--text-gray);">
                                <span>📝 <?php echo $project['total_questions']; ?> سؤال</span>
                                <?php if ($project['status'] === 'completed'): ?>
                                    <span style="color: var(--success);">✅ مكتمل (<?php echo number_format($project['score'], 1); ?>%)</span>
                                <?php elseif ($project['status'] === 'in_progress'): ?>
                                    <span style="color: var(--warning);">⏳ قيد التقدم</span>
                                <?php endif; ?>
                            </div>
                            
                            <?php if ($project['status'] === 'completed'): ?>
                                <a href="review.php?project_id=<?php echo $project['id']; ?>" 
                                   class="btn btn-secondary" 
                                   style="width: 100%; text-decoration: none;">
                                    مراجعة الإجابات
                                </a>
                            <?php elseif ($project['status'] === 'in_progress'): ?>
                                <a href="solve.php?project_id=<?php echo $project['id']; ?>" 
                                   class="btn btn-primary" 
                                   style="width: 100%; text-decoration: none;">
                                    متابعة الحل
                                </a>
                            <?php else: ?>
                                <a href="solve.php?project_id=<?php echo $project['id']; ?>" 
                                   class="btn btn-primary" 
                                   style="width: 100%; text-decoration: none;">
                                    ابدأ الآن
                                </a>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>