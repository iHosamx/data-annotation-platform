<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireAdmin();

if (!isset($_GET['id'])) {
    header('Location: projects.php');
    exit;
}

$projectId = (int)$_GET['id'];

try {
    // جلب المشروع
    $project = fetchOne("SELECT * FROM projects WHERE id = ?", [$projectId]);
    
    if (!$project) {
        header('Location: projects.php?error=not_found');
        exit;
    }
    
    // جلب جميع الأسئلة
    $allQuestions = fetchAll("
        SELECT id, question_text, question_type, meta
        FROM qbank
        ORDER BY created_at DESC
    ");
    
    // جلب أسئلة المشروع الحالية
    $projectQuestions = fetchAll("
        SELECT question_id 
        FROM project_questions 
        WHERE project_id = ?
        ORDER BY question_order ASC
    ", [$projectId]);
    
    $selectedQuestionIds = array_column($projectQuestions, 'question_id');
    
} catch (Exception $e) {
    error_log("Edit Project Error: " . $e->getMessage());
    header('Location: projects.php?error=system_error');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل المشروع</title>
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
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h1 style="font-size: 28px; color: var(--dark-green-panel); margin-bottom: 8px;">
                            تعديل المشروع
                        </h1>
                        <p style="color: var(--text-gray);">
                            تعديل معلومات وأسئلة المشروع
                        </p>
                    </div>
                    <a href="projects.php" class="btn btn-secondary" style="text-decoration: none;">
                        ← رجوع
                    </a>
                </div>
            </div>

            <!-- Messages -->
            <div id="error-container"></div>
            <div id="success-container"></div>

            <!-- Edit Form -->
            <form id="editForm">
                <input type="hidden" name="project_id" value="<?php echo $projectId; ?>">
                
                <div class="card">
                    <h3 style="font-size: 20px; color: var(--dark-green-panel); margin-bottom: 20px;">
                        معلومات المشروع
                    </h3>

                    <div class="form-group">
                        <label class="form-label" for="title">عنوان المشروع *</label>
                        <input 
                            type="text" 
                            id="title" 
                            name="title" 
                            class="form-input" 
                            value="<?php echo htmlspecialchars($project['title']); ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="description">الوصف</label>
                        <textarea 
                            id="description" 
                            name="description" 
                            class="form-input" 
                            rows="4"
                            style="resize: vertical;"
                        ><?php echo htmlspecialchars($project['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <div class="form-checkbox">
                            <input type="checkbox" id="is_public" name="is_public" value="1" <?php echo $project['is_public'] ? 'checked' : ''; ?>>
                            <label for="is_public">مشروع عام</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="form-checkbox">
                            <input type="checkbox" id="is_active" name="is_active" value="1" <?php echo $project['is_active'] ? 'checked' : ''; ?>>
                            <label for="is_active">مشروع نشط</label>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3 style="font-size: 20px; color: var(--dark-green-panel); margin-bottom: 20px;">
                        اختيار الأسئلة
                    </h3>

                    <div style="margin-bottom: 20px;">
                        <button type="button" onclick="selectAll()" class="btn btn-secondary" style="margin-left: 10px;">
                            تحديد الكل
                        </button>
                        <button type="button" onclick="deselectAll()" class="btn btn-secondary">
                            إلغاء التحديد
                        </button>
                    </div>

                    <div style="max-height: 500px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: var(--radius-md); padding: 20px;">
                        <?php foreach ($allQuestions as $question): 
                            $meta = json_decode($question['meta'], true);
                            $typeLabels = [
                                'open_ended' => '📝 مفتوح',
                                'multiple_choice' => '☑️ اختيار متعدد',
                                'true_false' => '✓✗ صح/خطأ',
                                'list_selection' => '📋 قائمة'
                            ];
                            $isSelected = in_array($question['id'], $selectedQuestionIds);
                        ?>
                        <div style="border-bottom: 1px solid #f3f4f6; padding: 15px 0;">
                            <div class="form-checkbox">
                                <input 
                                    type="checkbox" 
                                    name="questions[]" 
                                    value="<?php echo $question['id']; ?>"
                                    class="question-checkbox"
                                    id="q_<?php echo $question['id']; ?>"
                                    <?php echo $isSelected ? 'checked' : ''; ?>
                                >
                                <label for="q_<?php echo $question['id']; ?>" style="flex: 1; cursor: pointer;">
                                    <div style="display: flex; justify-content: space-between; align-items: start;">
                                        <div style="flex: 1;">
                                            <span style="font-weight: 500; color: var(--dark-green-panel);">
                                                <?php echo htmlspecialchars($question['question_text']); ?>
                                            </span>
                                        </div>
                                        <span style="background: #f3f4f6; padding: 4px 10px; border-radius: 6px; font-size: 12px; font-weight: 500; margin-right: 10px;">
                                            <?php echo $typeLabels[$question['question_type']] ?? $question['question_type']; ?>
                                        </span>
                                    </div>
                                </label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div style="margin-top: 15px; padding: 12px; background: #f0f9ff; border-right: 4px solid #3b82f6; border-radius: 6px;">
                        <span style="color: #1e40af; font-size: 14px;">
                            💡 تم تحديد <strong id="selectedCount"><?php echo count($selectedQuestionIds); ?></strong> سؤال
                        </span>
                    </div>
                </div>

                <div class="card">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        ✓ حفظ التعديلات
                    </button>
                </div>
            </form>
        </main>
    </div>

    <script>
        function updateSelectedCount() {
            const checked = document.querySelectorAll('.question-checkbox:checked').length;
            document.getElementById('selectedCount').textContent = checked;
        }

        function selectAll() {
            document.querySelectorAll('.question-checkbox').forEach(cb => cb.checked = true);
            updateSelectedCount();
        }

        function deselectAll() {
            document.querySelectorAll('.question-checkbox').forEach(cb => cb.checked = false);
            updateSelectedCount();
        }

        document.querySelectorAll('.question-checkbox').forEach(cb => {
            cb.addEventListener('change', updateSelectedCount);
        });

        document.getElementById('editForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('submitBtn');
            const errorContainer = document.getElementById('error-container');
            const successContainer = document.getElementById('success-container');
            
            errorContainer.innerHTML = '';
            successContainer.innerHTML = '';
            
            const selectedQuestions = document.querySelectorAll('.question-checkbox:checked');
            if (selectedQuestions.length === 0) {
                errorContainer.innerHTML = '<div class="alert alert-error">يرجى اختيار سؤال واحد على الأقل</div>';
                return;
            }
            
            btn.disabled = true;
            btn.innerHTML = 'جاري الحفظ...';
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('<?php echo API_URL; ?>/admin/projects/update.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    setTimeout(() => {
                        window.location.href = 'projects.php?success=updated';
                    }, 1500);
                } else {
                    errorContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    btn.disabled = false;
                    btn.innerHTML = '✓ حفظ التعديلات';
                }
            } catch (error) {
                errorContainer.innerHTML = '<div class="alert alert-error">حدث خطأ. يرجى المحاولة مرة أخرى.</div>';
                btn.disabled = false;
                btn.innerHTML = '✓ حفظ التعديلات';
            }
        });
    </script>
</body>
</html>