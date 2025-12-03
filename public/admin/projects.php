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
        $projectId = (int)$_GET['id'];
        $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
        $stmt->execute([$projectId]);
        header('Location: projects.php?success=deleted');
        exit;
    } catch (Exception $e) {
        error_log("Delete Project Error: " . $e->getMessage());
        header('Location: projects.php?error=delete_failed');
        exit;
    }
}

// معالجة تغيير الحالة
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    try {
        $projectId = (int)$_GET['id'];
        $stmt = $pdo->prepare("UPDATE projects SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$projectId]);
        header('Location: projects.php?success=status_updated');
        exit;
    } catch (Exception $e) {
        error_log("Toggle Status Error: " . $e->getMessage());
    }
}

try {
    $projects = fetchAll("
        SELECT p.*, u.full_name as creator_name,
               (SELECT COUNT(*) FROM user_project_progress WHERE project_id = p.id) as participants_count,
               (SELECT COUNT(*) FROM user_project_progress WHERE project_id = p.id AND status = 'completed') as completed_count
        FROM projects p
        LEFT JOIN users u ON p.created_by = u.id
        ORDER BY p.created_at DESC
    ");
} catch (Exception $e) {
    error_log("Fetch Projects Error: " . $e->getMessage());
    $projects = [];
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
$error = isset($_GET['error']) ? $_GET['error'] : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Projects - Admin</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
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
                            Projects
                        </h1>
                        <p style="color: var(--text-gray);">
                            إنشاء وإدارة مشاريع التعليق
                        </p>
                    </div>
                    <a href="project_builder.php" class="btn btn-primary" style="text-decoration: none;">
                        ➕ Create New Project
                    </a>
                </div>
            </div>

            <?php if ($success === 'created'): ?>
                <div class="alert alert-success">تم إنشاء المشروع بنجاح!</div>
            <?php elseif ($success === 'updated'): ?>
                <div class="alert alert-success">تم تحديث المشروع بنجاح!</div>
            <?php elseif ($success === 'deleted'): ?>
                <div class="alert alert-success">تم حذف المشروع بنجاح!</div>
            <?php elseif ($success === 'status_updated'): ?>
                <div class="alert alert-success">تم تحديث حالة المشروع بنجاح!</div>
            <?php elseif ($error === 'delete_failed'): ?>
                <div class="alert alert-error">فشل حذف المشروع. حاول مرة أخرى.</div>
            <?php endif; ?>

            <div class="card">
                <?php if (empty($projects)): ?>
                    <div style="text-align: center; padding: 60px 20px;">
                        <div style="font-size: 64px; margin-bottom: 20px;">📁</div>
                        <h3 style="color: var(--text-gray); margin-bottom: 10px;">لا توجد مشاريع بعد</h3>
                        <p style="color: var(--text-gray); margin-bottom: 20px;">ابدأ بإنشاء مشروعك الأول</p>
                        <a href="project_builder.php" class="btn btn-primary" style="text-decoration: none;">
                            إنشاء مشروع جديد
                        </a>
                    </div>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>اسم المشروع</th>
                                    <th>الأسئلة</th>
                                    <th>المشاركون</th>
                                    <th>المكتمل</th>
                                    <th>الحالة</th>
                                    <th>التاريخ</th>
                                    <th style="text-align: center;">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($projects as $index => $project): ?>
                                <tr>
                                    <td style="font-weight: 600;"><?php echo $index + 1; ?></td>
                                    <td>
                                        <div style="font-weight: 600; color: var(--text-dark); margin-bottom: 4px;">
                                            <?php echo htmlspecialchars($project['title']); ?>
                                        </div>
                                        <div style="font-size: 13px; color: var(--text-gray);">
                                            <?php echo htmlspecialchars(truncateText($project['description'] ?? '', 60)); ?>
                                        </div>
                                    </td>
                                    <td><?php echo $project['total_questions']; ?> سؤال</td>
                                    <td><?php echo $project['participants_count']; ?> مستخدم</td>
                                    <td><?php echo $project['completed_count']; ?> مكتمل</td>
                                    <td>
                                        <?php if ($project['is_active']): ?>
                                            <span style="background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 12px; font-size: 13px; font-weight: 500;">
                                                نشط
                                            </span>
                                        <?php else: ?>
                                            <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 12px; font-size: 13px; font-weight: 500;">
                                                غير نشط
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 13px;"><?php echo timeAgo($project['created_at']); ?></td>
                                    <td style="text-align: center;">
                                        <div style="display: flex; gap: 8px; justify-content: center;">
                                            <a href="project_edit.php?id=<?php echo $project['id']; ?>" 
                                               style="background: #3b82f6; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;">
                                                تعديل
                                            </a>
                                            <a href="?action=toggle_status&id=<?php echo $project['id']; ?>" 
                                               style="background: #f59e0b; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;"
                                               onclick="return confirm('هل تريد تغيير حالة المشروع؟')">
                                                <?php echo $project['is_active'] ? 'تعطيل' : 'تفعيل'; ?>
                                            </a>
                                            <a href="export_results.php?project_id=<?php echo $project['id']; ?>" 
                                               style="background: #10b981; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;">
                                                تصدير
                                            </a>
                                            <a href="?action=delete&id=<?php echo $project['id']; ?>" 
                                               style="background: #ef4444; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;"
                                               onclick="return confirm('هل أنت متأكد من حذف هذا المشروع؟')">
                                                حذف
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>