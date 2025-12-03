<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireAdmin();

try {
    $totalUsers = fetchOne("SELECT COUNT(*) as total FROM users WHERE role = 'user'");
    $totalProjects = fetchOne("SELECT COUNT(*) as total FROM projects");
    $totalSubmissions = fetchOne("SELECT COUNT(*) as total FROM user_project_progress WHERE status = 'completed'");
    $totalQuestions = fetchOne("SELECT COUNT(*) as total FROM qbank");
    
    $recentUsers = fetchAll("
        SELECT id, full_name, email, created_at 
        FROM users 
        WHERE role = 'user'
        ORDER BY created_at DESC 
        LIMIT 5
    ");
    
    $recentProjects = fetchAll("
        SELECT p.id, p.title, p.total_questions, p.created_at, u.full_name as creator
        FROM projects p
        JOIN users u ON p.created_by = u.id
        ORDER BY p.created_at DESC
        LIMIT 5
    ");
    
} catch (Exception $e) {
    error_log("Dashboard Error: " . $e->getMessage());
    $totalUsers = $totalProjects = $totalSubmissions = $totalQuestions = ['total' => 0];
    $recentUsers = $recentProjects = [];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Admin</title>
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
            <!-- Welcome Header -->
            <div class="card">
                <h1 style="font-size: 32px; color: var(--text-dark); margin-bottom: 8px; font-weight: 700;">
                    مرحباً، <?php echo htmlspecialchars($_SESSION['user_name']); ?> 👋
                </h1>
                <p style="color: var(--text-gray); font-size: 16px;">
                    إليك نظرة عامة على نشاط المنصة
                </p>
            </div>

            <!-- Statistics Cards -->
            <div class="dashboard-stats">
                <!-- إجمالي المستخدمين -->
                <div class="card card-small" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                    <div class="stats-card-inner">
                        <div>
                            <p class="stat-label">إجمالي المستخدمين</p>
                            <h2 class="stat-value">
                                <?php echo $totalUsers['total']; ?>
                            </h2>
                        </div>
                        <div class="stat-icon">👥</div>
                    </div>
                </div>

                <!-- إجمالي المشاريع -->
                <div class="card card-small" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border: none;">
                    <div class="stats-card-inner">
                        <div>
                            <p class="stat-label">إجمالي المشاريع</p>
                            <h2 class="stat-value">
                                <?php echo $totalProjects['total']; ?>
                            </h2>
                        </div>
                        <div class="stat-icon">📁</div>
                    </div>
                </div>

                <!-- إجمالي الأسئلة -->
                <div class="card card-small" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
                    <div class="stats-card-inner">
                        <div>
                            <p class="stat-label">إجمالي الأسئلة</p>
                            <h2 class="stat-value">
                                <?php echo $totalQuestions['total']; ?>
                            </h2>
                        </div>
                        <div class="stat-icon">❓</div>
                    </div>
                </div>

                <!-- إجمالي الإجابات -->
                <div class="card card-small" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; border: none;">
                    <div class="stats-card-inner">
                        <div>
                            <p class="stat-label">إجمالي الإجابات</p>
                            <h2 class="stat-value">
                                <?php echo $totalSubmissions['total']; ?>
                            </h2>
                        </div>
                        <div class="stat-icon">✍️</div>
                    </div>
                </div>
            </div>


            <!-- Two Columns Layout -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 30px;">
                <!-- Recent Users -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">آخر المستخدمين المسجلين</h3>
                    </div>
                    
                    <?php if (empty($recentUsers)): ?>
                        <p style="text-align: center; color: var(--text-gray); padding: 40px 0;">
                            لا يوجد مستخدمون بعد
                        </p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>الاسم</th>
                                        <th>البريد</th>
                                        <th>التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentUsers as $user): ?>
                                    <tr>
                                        <td style="font-weight: 500;">
                                            <?php echo htmlspecialchars($user['full_name']); ?>
                                        </td>
                                        <td style="color: var(--text-gray); font-size: 14px;">
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </td>
                                        <td style="color: var(--text-gray); font-size: 14px;">
                                            <?php echo timeAgo($user['created_at']); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 20px; text-align: center;">
                        <a href="users.php" class="btn btn-secondary" style="text-decoration: none; padding: 10px 24px;">
                            عرض جميع المستخدمين
                        </a>
                    </div>
                </div>

                <!-- Recent Projects -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">آخر المشاريع</h3>
                    </div>
                    
                    <?php if (empty($recentProjects)): ?>
                        <p style="text-align: center; color: var(--text-gray); padding: 40px 0;">
                            لا توجد مشاريع بعد
                        </p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table>
                                <thead>
                                    <tr>
                                        <th>اسم المشروع</th>
                                        <th>الأسئلة</th>
                                        <th>التاريخ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentProjects as $project): ?>
                                    <tr>
                                        <td style="font-weight: 500;">
                                            <?php echo htmlspecialchars($project['title']); ?>
                                        </td>
                                        <td style="color: var(--text-gray);">
                                            <?php echo $project['total_questions']; ?> سؤال
                                        </td>
                                        <td style="color: var(--text-gray); font-size: 14px;">
                                            <?php echo timeAgo($project['created_at']); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 20px; text-align: center;">
                        <a href="projects.php" class="btn btn-secondary" style="text-decoration: none; padding: 10px 24px;">
                            عرض جميع المشاريع
                        </a>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3 class="card-title">إجراءات سريعة</h3>
                </div>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px;">
                    <a href="project_builder.php" class="btn btn-primary" style="text-decoration: none;">
                        ➕ إنشاء مشروع جديد
                    </a>
                    <a href="import_questions.php" class="btn btn-secondary" style="text-decoration: none;">
                        📥 استيراد أسئلة
                    </a>
                    <a href="users.php" class="btn btn-secondary" style="text-decoration: none;">
                        👥 إدارة المستخدمين
                    </a>
                    <a href="statistics.php" class="btn btn-secondary" style="text-decoration: none;">
                        📊 عرض الإحصائيات
                    </a>
                </div>
            </div>
        </main>
    </div>
</body>
</html>