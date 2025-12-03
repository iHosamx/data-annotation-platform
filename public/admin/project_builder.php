<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireAdmin();

// جلب جميع الأسئلة من بنك الأسئلة
try {
    $questions = fetchAll("
        SELECT id, question_text, question_type, meta
        FROM qbank
        ORDER BY created_at DESC
    ");
} catch (Exception $e) {
    error_log("Fetch Questions Error: " . $e->getMessage());
    $questions = [];
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء مشروع جديد - Admin</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
</head>
<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <div class="sidebar-logo">
                    <h1>DATA</h1>
                    <h2>ANNOTATION</h2>
                    <p>PLATFORM</p>
                </div>
            </div>
            
            <nav class="sidebar-nav">
                <a href="dashboard.php" class="nav-item">
                    <i>📊</i> لوحة التحكم
                </a>
                <a href="projects.php" class="nav-item active">
                    <i>📁</i> المشاريع
                </a>
                <a href="question_bank.php" class="nav-item">
                    <i>❓</i> بنك الأسئلة
                </a>
                <a href="users.php" class="nav-item">
                    <i>👥</i> المستخدمون
                </a>
                <a href="statistics.php" class="nav-item">
                    <i>📈</i> الإحصائيات
                </a>
                <a href="../logout.php" class="nav-item" style="margin-top: auto;">
                    <i>🚪</i> تسجيل الخروج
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
                            إنشاء مشروع جديد
                        </h1>
                        <p style="color: var(--text-gray);">
                            املأ البيانات واختر الأسئلة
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

            <!-- Project Form -->
            <form id="projectForm">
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
                            placeholder="أدخل عنوان المشروع"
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
                            placeholder="وصف مختصر للمشروع"
                            style="resize: vertical;"
                        ></textarea>
                    </div>

                    <div class="form-group">
                        <div class="form-checkbox">
                            <input type="checkbox" id="is_public" name="is_public" value="1" checked>
                            <label for="is_public">مشروع عام (يمكن لجميع المستخدمين الوصول إليه)</label>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="form-checkbox">
                            <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                            <label for="is_active">مشروع نشط (يظهر للمستخدمين فوراً)</label>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h3 style="font-size: 20px; color: var(--dark-green-panel); margin-bottom: 20px;">
                        اختيار الأسئلة
                    </h3>

                    <?php if (empty($questions)): ?>
                        <div style="text-align: center; padding: 40px;">
                            <p style="color: var(--text-gray); margin-bottom: 15px;">
                                لا توجد أسئلة في بنك الأسئلة
                            </p>
                            <a href="import_questions.php" class="btn btn-secondary" style="text-decoration: none;">
                                استيراد أسئلة
                            </a>
                        </div>
                    <?php else: ?>
                        <div style="margin-bottom: 20px;">
                            <button type="button" onclick="selectAll()" class="btn btn-secondary" style="margin-left: 10px;">
                                تحديد الكل
                            </button>
                            <button type="button" onclick="deselectAll()" class="btn btn-secondary">
                                إلغاء التحديد
                            </button>
                        </div>

                        <div style="max-height: 500px; overflow-y: auto; border: 2px solid #e5e7eb; border-radius: var(--radius-md); padding: 20px;">
                            <?php foreach ($questions as $question): 
                                $meta = json_decode($question['meta'], true);
                                $typeLabels = [
                                    'open_ended' => '📝 مفتوح',
                                    'multiple_choice' => '☑️ اختيار متعدد',
                                    'true_false' => '✓✗ صح/خطأ',
                                    'list_selection' => '📋 قائمة'
                                ];
                            ?>
                            <div style="border-bottom: 1px solid #f3f4f6; padding: 15px 0;">
                                <div class="form-checkbox">
                                    <input 
                                        type="checkbox" 
                                        name="questions[]" 
                                        value="<?php echo $question['id']; ?>"
                                        class="question-checkbox"
                                        id="q_<?php echo $question['id']; ?>"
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
                                💡 تم تحديد <strong id="selectedCount">0</strong> سؤال
                            </span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($questions)): ?>
                <div class="card">
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        ✓ إنشاء المشروع
                    </button>
                </div>
                <?php endif; ?>
            </form>
        </main>
    </div>

    <script>
        // Update selected count
        function updateSelectedCount() {
            const checked = document.querySelectorAll('.question-checkbox:checked').length;
            document.getElementById('selectedCount').textContent = checked;
        }

        // Select all checkboxes
        function selectAll() {
            document.querySelectorAll('.question-checkbox').forEach(cb => cb.checked = true);
            updateSelectedCount();
        }

        // Deselect all checkboxes
        function deselectAll() {
            document.querySelectorAll('.question-checkbox').forEach(cb => cb.checked = false);
            updateSelectedCount();
        }

        // Listen to checkbox changes
        document.querySelectorAll('.question-checkbox').forEach(cb => {
            cb.addEventListener('change', updateSelectedCount);
        });

        // Form submission
        document.getElementById('projectForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('submitBtn');
            const errorContainer = document.getElementById('error-container');
            const successContainer = document.getElementById('success-container');
            
            errorContainer.innerHTML = '';
            successContainer.innerHTML = '';
            
            // Check if at least one question is selected
            const selectedQuestions = document.querySelectorAll('.question-checkbox:checked');
            if (selectedQuestions.length === 0) {
                errorContainer.innerHTML = '<div class="alert alert-error">يرجى اختيار سؤال واحد على الأقل</div>';
                return;
            }
            
            btn.disabled = true;
            btn.innerHTML = 'جاري الإنشاء... <span class="spinner"></span>';
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('<?php echo API_URL; ?>/admin/projects/create.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    setTimeout(() => {
                        window.location.href = 'projects.php?success=created';
                    }, 1500);
                } else {
                    errorContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    btn.disabled = false;
                    btn.innerHTML = '✓ إنشاء المشروع';
                }
            } catch (error) {
                errorContainer.innerHTML = '<div class="alert alert-error">حدث خطأ. يرجى المحاولة مرة أخرى.</div>';
                btn.disabled = false;
                btn.innerHTML = '✓ إنشاء المشروع';
            }
        });
    </script>
</body>
</html>