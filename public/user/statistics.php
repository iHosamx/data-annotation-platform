<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireLogin();

$userId = $_SESSION['user_id'];

try {
    $completedProjects = fetchOne("
        SELECT COUNT(*) as total 
        FROM user_project_progress 
        WHERE user_id = ? AND status = 'completed'
    ", [$userId])['total'];
    
    $inProgressProjects = fetchOne("
        SELECT COUNT(*) as total 
        FROM user_project_progress 
        WHERE user_id = ? AND status = 'in_progress'
    ", [$userId])['total'];
    
    $avgScore = fetchOne("
        SELECT AVG(score) as average 
        FROM user_project_progress 
        WHERE user_id = ? AND status = 'completed'
    ", [$userId])['average'] ?? 0;
    
    $totalAnswers = fetchOne("
        SELECT COUNT(*) as total 
        FROM answers 
        WHERE user_id = ?
    ", [$userId])['total'];
    
    $recentProjects = fetchAll("
        SELECT p.title, upp.score, upp.completed_at
        FROM user_project_progress upp
        JOIN projects p ON upp.project_id = p.id
        WHERE upp.user_id = ? AND upp.status = 'completed'
        ORDER BY upp.completed_at DESC
        LIMIT 5
    ", [$userId]);
    
    $scoreDistribution = [
        'excellent' => 0, 'good' => 0, 'average' => 0, 'poor' => 0
    ];
    
    foreach ($recentProjects as $project) {
        if ($project['score'] >= 90) $scoreDistribution['excellent']++;
        elseif ($project['score'] >= 70) $scoreDistribution['good']++;
        elseif ($project['score'] >= 50) $scoreDistribution['average']++;
        else $scoreDistribution['poor']++;
    }
    
} catch (Exception $e) {
    error_log("User Statistics Error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Statistics</title>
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

        <main class="main-content">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div>
                        <h1 style="font-size: 28px; color: var(--text-dark); margin-bottom: 8px; font-weight: 700;">
                            My Statistics
                        </h1>
                        <p style="color: var(--text-gray);">تتبع أدائك وتقدمك</p>
                    </div>
                    <a href="export_my_results.php" class="btn btn-primary" style="text-decoration: none;">
                        📥 Export My Results
                    </a>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="card card-small" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">مكتمل</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo $completedProjects; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">قيد التقدم</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo $inProgressProjects; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">معدل النتائج</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo number_format($avgScore, 1); ?>%</h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white; border: none;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">إجمالي الإجابات</p>
                    <h2 style="font-size: 36px; font-weight: 700; margin: 0;"><?php echo $totalAnswers; ?></h2>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)); gap: 20px;">
                <div class="card">
                    <h3 style="font-size: 16px; margin-bottom: 15px; color: var(--text-dark); font-weight: 600;">
                        توزيع النتائج
                    </h3>
                    <div class="chart-container">
                        <canvas id="scoreChart"></canvas>
                    </div>
                </div>

                <div class="card">
                    <h3 style="font-size: 16px; margin-bottom: 15px; color: var(--text-dark); font-weight: 600;">
                        آخر المشاريع
                    </h3>
                    
                    <?php if (empty($recentProjects)): ?>
                        <p style="text-align: center; color: var(--text-gray); padding: 60px 0;">
                            لم تكمل أي مشروع بعد
                        </p>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 12px; max-height: 280px; overflow-y: auto;">
                            <?php foreach ($recentProjects as $project): ?>
                            <div style="padding: 12px; background: #f9fafb; border-radius: 8px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                                    <span style="font-weight: 600; font-size: 14px; color: var(--text-dark);">
                                        <?php echo htmlspecialchars(substr($project['title'], 0, 30)); ?>
                                    </span>
                                    <span style="
                                        background: <?php 
                                            if ($project['score'] >= 90) echo '#dcfce7';
                                            elseif ($project['score'] >= 70) echo '#dbeafe';
                                            else echo '#fef3c7';
                                        ?>;
                                        color: <?php 
                                            if ($project['score'] >= 90) echo '#166534';
                                            elseif ($project['score'] >= 70) echo '#1e40af';
                                            else echo '#92400e';
                                        ?>;
                                        padding: 3px 10px;
                                        border-radius: 6px;
                                        font-weight: 600;
                                        font-size: 13px;
                                    ">
                                        <?php echo number_format($project['score'], 0); ?>%
                                    </span>
                                </div>
                                <span style="font-size: 12px; color: var(--text-gray);">
                                    <?php echo timeAgo($project['completed_at']); ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script>
        Chart.defaults.font.family = "'Noto Sans Arabic', sans-serif";
        
        const scoreCtx = document.getElementById('scoreChart').getContext('2d');
        new Chart(scoreCtx, {
            type: 'doughnut',
            data: {
                labels: ['ممتاز 90%+', 'جيد 70-89%', 'متوسط 50-69%', 'ضعيف <50%'],
                datasets: [{
                    data: [
                        <?php echo $scoreDistribution['excellent']; ?>,
                        <?php echo $scoreDistribution['good']; ?>,
                        <?php echo $scoreDistribution['average']; ?>,
                        <?php echo $scoreDistribution['poor']; ?>
                    ],
                    backgroundColor: ['#22c55e', '#3b82f6', '#f59e0b', '#ef4444'],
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
                        labels: { padding: 10, font: { size: 11 } }
                    }
                }
            }
        });
    </script>
</body>
</html>