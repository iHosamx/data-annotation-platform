<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireAdmin();

try {
    $totalUsers = fetchOne("SELECT COUNT(*) as total FROM users WHERE role = 'user'")['total'];
    $totalProjects = fetchOne("SELECT COUNT(*) as total FROM projects")['total'];
    $totalQuestions = fetchOne("SELECT COUNT(*) as total FROM qbank")['total'];
    $totalSubmissions = fetchOne("SELECT COUNT(*) as total FROM user_project_progress WHERE status = 'completed'")['total'];
    
    $popularProjects = fetchAll("
        SELECT p.title, COUNT(upp.id) as participants
        FROM projects p
        LEFT JOIN user_project_progress upp ON p.id = upp.project_id
        GROUP BY p.id
        ORDER BY participants DESC
        LIMIT 3
    ");
    
    $questionTypes = fetchAll("
        SELECT question_type, COUNT(*) as count
        FROM qbank
        GROUP BY question_type
    ");
    
} catch (Exception $e) {
    error_log("Statistics Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistics - Admin</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .chart-container {
            position: relative;
            height: 280px;
            width: 100%;
        }
    </style>
</head>
<body>
    <div class="app-container">
    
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

        <main class="main-content">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 style="font-size: 28px; color: var(--text-dark); margin-bottom: 8px; font-weight: 700;">
                            Statistics
                        </h1>
                        <p style="color: var(--text-gray);">نظرة سريعة على أداء المنصة</p>
                    </div>
                    <a href="export_results.php" class="btn btn-primary" style="text-decoration: none;">
                        📥 Export Results (CSV)
                    </a>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="card card-small" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">المستخدمون</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo $totalUsers; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">المشاريع</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo $totalProjects; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">الأسئلة</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo $totalQuestions; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">المكتمل</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo $totalSubmissions; ?></h2>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 20px;">
                <div class="card">
                    <h3 style="font-size: 16px; margin-bottom: 15px; color: var(--text-dark); font-weight: 600;">
                        توزيع الأسئلة
                    </h3>
                    <div class="chart-container">
                        <canvas id="questionTypesChart"></canvas>
                    </div>
                </div>

                <div class="card">
                    <h3 style="font-size: 16px; margin-bottom: 15px; color: var(--text-dark); font-weight: 600;">
                        أشهر المشاريع
                    </h3>
                    <div class="chart-container">
                        <canvas id="popularProjectsChart"></canvas>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        Chart.defaults.font.family = "'Noto Sans Arabic', sans-serif";
        
        const questionTypesCtx = document.getElementById('questionTypesChart').getContext('2d');
        new Chart(questionTypesCtx, {
            type: 'doughnut',
            data: {
                labels: [
                    <?php foreach ($questionTypes as $type): ?>
                    '<?php 
                    $labels = [
                        'open_ended' => 'مفتوح',
                        'multiple_choice' => 'اختيار متعدد',
                        'true_false' => 'صح/خطأ',
                        'list_selection' => 'قائمة'
                    ];
                    echo $labels[$type['question_type']] ?? $type['question_type'];
                    ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    data: [<?php foreach ($questionTypes as $type): echo $type['count'] . ','; endforeach; ?>],
                    backgroundColor: ['#8b1538', '#667eea', '#43e97b', '#fa709a'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1.5,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { padding: 12, font: { size: 12 } }
                    }
                }
            }
        });

        const popularProjectsCtx = document.getElementById('popularProjectsChart').getContext('2d');
        new Chart(popularProjectsCtx, {
            type: 'bar',
            data: {
                labels: [
                    <?php foreach ($popularProjects as $project): ?>
                    '<?php echo addslashes(substr($project['title'], 0, 20)); ?>',
                    <?php endforeach; ?>
                ],
                datasets: [{
                    label: 'المشاركين',
                    data: [<?php foreach ($popularProjects as $project): echo $project['participants'] . ','; endforeach; ?>],
                    backgroundColor: '#8b1538',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: 1.5,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0, font: { size: 11 } }
                    },
                    x: { ticks: { font: { size: 11 } } }
                },
                plugins: { legend: { display: false } }
            }
        });
    </script>
</body>
</html>