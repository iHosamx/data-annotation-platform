<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireAdmin();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استيراد أسئلة - Admin</title>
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
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <div>
                        <h1 style="font-size: 28px; color: var(--dark-green-panel); margin-bottom: 8px;">
                            استيراد أسئلة من JSON
                        </h1>
                        <p style="color: var(--text-gray);">
                            قم برفع ملف JSON يحتوي على الأسئلة
                        </p>
                    </div>
                    <a href="question_bank.php" class="btn btn-secondary" style="text-decoration: none;">
                        ← رجوع
                    </a>
                </div>
            </div>

            <!-- Messages -->
            <div id="error-container"></div>
            <div id="success-container"></div>
            <div id="preview-container"></div>

            <!-- Upload Form -->
            <div class="card">
                <h3 style="font-size: 20px; color: var(--dark-green-panel); margin-bottom: 20px;">
                    رفع ملف JSON
                </h3>

                <form id="uploadForm" enctype="multipart/form-data">
                    <div class="form-group">
                        <label class="form-label" for="json_file">اختر ملف JSON</label>
                        <input 
                            type="file" 
                            id="json_file" 
                            name="json_file" 
                            class="form-input" 
                            accept=".json"
                            required
                        >
                        <small style="color: var(--text-gray); font-size: 13px; display: block; margin-top: 8px;">
                            يجب أن يكون الملف بصيغة JSON فقط
                        </small>
                    </div>

                    <div class="form-group">
                        <div class="form-checkbox">
                            <input type="checkbox" id="skip_duplicates" name="skip_duplicates" value="1" checked>
                            <label for="skip_duplicates">تجاهل الأسئلة المكررة</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary" id="uploadBtn">
                        📥 استيراد الأسئلة
                    </button>
                </form>
            </div>

            <!-- JSON Format Guide -->
            <div class="card">
                <h3 style="font-size: 20px; color: var(--dark-green-panel); margin-bottom: 20px;">
                    📋 تنسيق ملف JSON المطلوب
                </h3>

                <p style="color: var(--text-gray); margin-bottom: 15px;">
                    يجب أن يكون ملف JSON على الشكل التالي:
                </p>

                <pre style="background: #1e293b; color: #e2e8f0; padding: 20px; border-radius: var(--radius-md); overflow-x: auto; font-size: 13px; line-height: 1.6;">
[
  {
    "question_text": "ما هي عاصمة السعودية؟",
    "question_type": "multiple_choice",
    "meta": {
      "options": ["الرياض", "جدة", "مكة", "الدمام"],
      "correct_answers": ["الرياض"],
      "allow_multiple": false,
      "tags": ["جغرافيا"]
    }
  },
  {
    "question_text": "الشمس نجم وليست كوكب",
    "question_type": "true_false",
    "meta": {
      "correct_answer": true,
      "tags": ["علوم"]
    }
  },
  {
    "question_text": "ما رأيك في الخدمة؟",
    "question_type": "open_ended",
    "meta": {
      "max_length": 500,
      "tags": ["استبيان"]
    }
  }
]</pre>

                <div style="margin-top: 20px; padding: 15px; background: #fef3c7; border-right: 4px solid #f59e0b; border-radius: 6px;">
                    <strong style="color: #92400e;">💡 ملاحظة:</strong>
                    <ul style="margin: 10px 0 0 20px; color: #92400e;">
                        <li>أنواع الأسئلة المدعومة: open_ended, multiple_choice, true_false, list_selection</li>
                        <li>جميع الحقول داخل meta اختيارية ما عدا الإجابات الصحيحة</li>
                        <li>يمكنك إضافة tags لتصنيف الأسئلة</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.getElementById('uploadForm').addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const btn = document.getElementById('uploadBtn');
            const errorContainer = document.getElementById('error-container');
            const successContainer = document.getElementById('success-container');
            const previewContainer = document.getElementById('preview-container');
            
            errorContainer.innerHTML = '';
            successContainer.innerHTML = '';
            previewContainer.innerHTML = '';
            
            const fileInput = document.getElementById('json_file');
            if (!fileInput.files.length) {
                errorContainer.innerHTML = '<div class="alert alert-error">يرجى اختيار ملف</div>';
                return;
            }
            
            btn.disabled = true;
            btn.innerHTML = 'جاري الاستيراد... <span class="spinner"></span>';
            
            const formData = new FormData(this);
            
            try {
                const response = await fetch('<?php echo API_URL; ?>/admin/questions/import.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (data.success) {
                    successContainer.innerHTML = '<div class="alert alert-success">' + data.message + '</div>';
                    
                    if (data.imported_count) {
                        successContainer.innerHTML += '<div class="alert alert-info" style="margin-top: 10px;">تم استيراد ' + data.imported_count + ' سؤال بنجاح</div>';
                    }
                    
                    if (data.skipped_count) {
                        successContainer.innerHTML += '<div class="alert alert-warning" style="margin-top: 10px;">تم تجاهل ' + data.skipped_count + ' سؤال مكرر</div>';
                    }
                    
                    setTimeout(() => {
                        window.location.href = 'question_bank.php?success=imported';
                    }, 2000);
                } else {
                    errorContainer.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    btn.disabled = false;
                    btn.innerHTML = '📥 استيراد الأسئلة';
                }
            } catch (error) {
                errorContainer.innerHTML = '<div class="alert alert-error">حدث خطأ. يرجى المحاولة مرة أخرى.</div>';
                btn.disabled = false;
                btn.innerHTML = '📥 استيراد الأسئلة';
            }
        });
    </script>
</body>
</html>