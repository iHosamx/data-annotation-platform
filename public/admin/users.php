<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireAdmin();

// معالجة تغيير الدور
if (isset($_GET['action']) && $_GET['action'] === 'change_role' && isset($_GET['id'])) {
    try {
        $userId = (int)$_GET['id'];
        $newRole = $_GET['role'] === 'admin' ? 'admin' : 'user';
        
        $stmt = $pdo->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->execute([$newRole, $userId]);
        
        header('Location: users.php?success=role_updated');
        exit;
    } catch (Exception $e) {
        error_log("Change Role Error: " . $e->getMessage());
    }
}

// معالجة تغيير الحالة
if (isset($_GET['action']) && $_GET['action'] === 'toggle_status' && isset($_GET['id'])) {
    try {
        $userId = (int)$_GET['id'];
        
        $stmt = $pdo->prepare("UPDATE users SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$userId]);
        
        header('Location: users.php?success=status_updated');
        exit;
    } catch (Exception $e) {
        error_log("Toggle Status Error: " . $e->getMessage());
    }
}

// جلب المستخدمين
try {
    $users = fetchAll("
        SELECT u.*,
               (SELECT COUNT(*) FROM user_project_progress WHERE user_id = u.id AND status = 'completed') as completed_projects,
               (SELECT AVG(score) FROM user_project_progress WHERE user_id = u.id AND status = 'completed') as avg_score
        FROM users u
        ORDER BY u.created_at DESC
    ");
    
    $stats = [
        'total' => fetchOne("SELECT COUNT(*) as total FROM users")['total'],
        'admins' => fetchOne("SELECT COUNT(*) as total FROM users WHERE role = 'admin'")['total'],
        'active' => fetchOne("SELECT COUNT(*) as total FROM users WHERE is_active = 1")['total'],
        'verified' => fetchOne("SELECT COUNT(*) as total FROM users WHERE is_email_verified = 1")['total']
    ];
    
} catch (Exception $e) {
    error_log("Fetch Users Error: " . $e->getMessage());
    $users = [];
    $stats = ['total' => 0, 'admins' => 0, 'active' => 0, 'verified' => 0];
}

$success = isset($_GET['success']) ? $_GET['success'] : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين - Admin</title>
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
                <h1 style="font-size: 28px; color: var(--dark-green-panel); margin-bottom: 8px;">
                    إدارة المستخدمين
                </h1>
                <p style="color: var(--text-gray);">
                    عرض وإدارة حسابات المستخدمين
                </p>
            </div>

            <!-- Messages -->
            <?php if ($success === 'role_updated'): ?>
                <div class="alert alert-success">تم تحديث صلاحيات المستخدم بنجاح!</div>
            <?php elseif ($success === 'status_updated'): ?>
                <div class="alert alert-success">تم تحديث حالة المستخدم بنجاح!</div>
            <?php endif; ?>

            <!-- Statistics -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
                <div class="card card-small" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">إجمالي المستخدمين</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;"><?php echo $stats['total']; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">المدراء</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;"><?php echo $stats['admins']; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">نشط</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;"><?php echo $stats['active']; ?></h2>
                </div>

                <div class="card card-small" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); color: white;">
                    <p style="font-size: 13px; opacity: 0.9; margin-bottom: 6px;">موثق</p>
                    <h2 style="font-size: 32px; font-weight: 700; margin: 0;"><?php echo $stats['verified']; ?></h2>
                </div>
            </div>

            <!-- Users Table -->
            <div class="card">
                <?php if (empty($users)): ?>
                    <p style="text-align: center; color: var(--text-gray); padding: 40px;">
                        لا يوجد مستخدمون
                    </p>
                <?php else: ?>
                    <div style="overflow-x: auto;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="border-bottom: 2px solid #e5e7eb; background: #f9fafb;">
                                    <th style="padding: 15px; text-align: right; font-weight: 600; color: var(--dark-green-panel);">#</th>
                                    <th style="padding: 15px; text-align: right; font-weight: 600; color: var(--dark-green-panel);">المستخدم</th>
                                    <th style="padding: 15px; text-align: right; font-weight: 600; color: var(--dark-green-panel);">الدور</th>
                                    <th style="padding: 15px; text-align: right; font-weight: 600; color: var(--dark-green-panel);">الحالة</th>
                                    <th style="padding: 15px; text-align: right; font-weight: 600; color: var(--dark-green-panel);">المشاريع</th>
                                    <th style="padding: 15px; text-align: right; font-weight: 600; color: var(--dark-green-panel);">المعدل</th>
                                    <th style="padding: 15px; text-align: right; font-weight: 600; color: var(--dark-green-panel);">التسجيل</th>
                                    <th style="padding: 15px; text-align: center; font-weight: 600; color: var(--dark-green-panel);">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $index => $user): ?>
                                <tr style="border-bottom: 1px solid #f3f4f6;">
                                    <td style="padding: 15px; font-weight: 500;"><?php echo $index + 1; ?></td>
                                    <td style="padding: 15px;">
                                        <div style="font-weight: 600; color: var(--dark-green-panel); margin-bottom: 4px;">
                                            <?php echo htmlspecialchars($user['full_name']); ?>
                                        </div>
                                        <div style="font-size: 13px; color: var(--text-gray);">
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </div>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span style="background: #fee2e2; color: #991b1b; padding: 4px 12px; border-radius: 12px; font-size: 13px; font-weight: 500;">
                                                👑 مدير
                                            </span>
                                        <?php else: ?>
                                            <span style="background: #e0e7ff; color: #3730a3; padding: 4px 12px; border-radius: 12px; font-size: 13px; font-weight: 500;">
                                                👤 مستخدم
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 15px;">
                                        <?php if ($user['is_active']): ?>
                                            <span style="background: #dcfce7; color: #166534; padding: 4px 12px; border-radius: 12px; font-size: 13px; font-weight: 500;">
                                                ✓ نشط
                                            </span>
                                        <?php else: ?>
                                            <span style="background: #fef3c7; color: #92400e; padding: 4px 12px; border-radius: 12px; font-size: 13px; font-weight: 500;">
                                                ⏸ غير نشط
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="padding: 15px; color: var(--text-gray);">
                                        <?php echo $user['completed_projects']; ?> مكتمل
                                    </td>
                                    <td style="padding: 15px; color: var(--text-gray);">
                                        <?php echo $user['avg_score'] ? number_format($user['avg_score'], 1) . '%' : '-'; ?>
                                    </td>
                                    <td style="padding: 15px; color: var(--text-gray); font-size: 13px;">
                                        <?php echo timeAgo($user['created_at']); ?>
                                    </td>
                                    <td style="padding: 15px; text-align: center;">
                                        <div style="display: flex; gap: 8px; justify-content: center; flex-wrap: wrap;">
                                            <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                                <a href="?action=change_role&id=<?php echo $user['id']; ?>&role=<?php echo $user['role'] === 'admin' ? 'user' : 'admin'; ?>" 
                                                   style="background: #3b82f6; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;"
                                                   onclick="return confirm('هل تريد تغيير صلاحيات هذا المستخدم؟')">
                                                    <?php echo $user['role'] === 'admin' ? 'إلغاء الإدارة' : 'جعله مديراً'; ?>
                                                </a>
                                                <a href="?action=toggle_status&id=<?php echo $user['id']; ?>" 
                                                   style="background: #f59e0b; color: white; padding: 6px 12px; border-radius: 6px; text-decoration: none; font-size: 13px;"
                                                   onclick="return confirm('هل تريد تغيير حالة هذا المستخدم؟')">
                                                    <?php echo $user['is_active'] ? 'تعطيل' : 'تفعيل'; ?>
                                                </a>
                                            <?php else: ?>
                                                <span style="color: var(--text-gray); font-size: 13px;">أنت</span>
                                            <?php endif; ?>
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