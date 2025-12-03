<?php
session_start();
require_once '../../config/database.php';
require_once '../../config/constants.php';
require_once '../../includes/auth_check.php';
require_once '../../includes/functions.php';

requireLogin();

// التأكد من وجود project_id
if (!isset($_GET['project_id'])) {
    header('Location: projects.php');
    exit;
}

$projectId = (int)$_GET['project_id'];
$userId = $_SESSION['user_id'];

try {
    // جلب معلومات المشروع
    $project = fetchOne("
        SELECT * FROM projects 
        WHERE id = ? AND is_public = 1 AND is_active = 1
    ", [$projectId]);
    
    if (!$project) {
        header('Location: projects.php?error=project_not_found');
        exit;
    }
    
    // جلب أو إنشاء سجل التقدم
    $progress = fetchOne("
        SELECT * FROM user_project_progress 
        WHERE user_id = ? AND project_id = ?
    ", [$userId, $projectId]);
    
    if (!$progress) {
        // إنشاء سجل تقدم جديد
        $stmt = $pdo->prepare("
            INSERT INTO user_project_progress (user_id, project_id, status, total_questions, started_at)
            VALUES (?, ?, 'in_progress', ?, NOW())
        ");
        $stmt->execute([$userId, $projectId, $project['total_questions']]);
        
        $progress = fetchOne("
            SELECT * FROM user_project_progress 
            WHERE user_id = ? AND project_id = ?
        ", [$userId, $projectId]);
    } else {
        // تحديث الحالة إلى in_progress إذا كانت not_started
        if ($progress['status'] === 'not_started') {
            $stmt = $pdo->prepare("
                UPDATE user_project_progress 
                SET status = 'in_progress', started_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$progress['id']]);
        }
    }
    
    // جلب أسئلة المشروع مع الإجابات السابقة
    $questions = fetchAll("
        SELECT q.*, pq.question_order,
               a.answer_data, a.is_correct
        FROM project_questions pq
        JOIN qbank q ON pq.question_id = q.id
        LEFT JOIN answers a ON a.question_id = q.id 
            AND a.user_id = ? AND a.project_id = ?
        WHERE pq.project_id = ?
        ORDER BY pq.question_order ASC
    ", [$userId, $projectId, $projectId]);
    
    if (empty($questions)) {
        header('Location: projects.php?error=no_questions');
        exit;
    }
    
    // حساب التقدم
    $answeredCount = 0;
    foreach ($questions as $q) {
        if ($q['answer_data']) {
            $answeredCount++;
        }
    }
    
    $progressPercentage = ($answeredCount / count($questions)) * 100;
    
} catch (Exception $e) {
    error_log("Solve Page Error: " . $e->getMessage());
    header('Location: projects.php?error=system_error');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['title']); ?> - حل المشروع</title>
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/main.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/responsive.css">
    <style>
        .question-nav {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(50px, 1fr));
            gap: 10px;
            margin-bottom: 20px;
        }
        .question-nav-btn {
            padding: 10px;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
        }
        .question-nav-btn:hover {
            border-color: var(--burgundy-accent);
        }
        .question-nav-btn.active {
            background: var(--burgundy-accent);
            color: white;
            border-color: var(--burgundy-accent);
        }
        .question-nav-btn.answered {
            background: #dcfce7;
            border-color: #22c55e;
        }
        .question-card {
            display: none;
        }
        .question-card.active {
            display: block;
        }
        .option-btn {
            display: block;
            width: 100%;
            padding: 15px 20px;
            margin-bottom: 12px;
            border: 2px solid #e5e7eb;
            background: white;
            border-radius: var(--radius-md);
            text-align: right;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 15px;
        }
        .option-btn:hover {
            border-color: var(--burgundy-accent);
            background: #fef2f2;
        }
        .option-btn.selected {
            border-color: var(--burgundy-accent);
            background: var(--burgundy-accent);
            color: white;
        }
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e5e7eb;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 10px;
        }
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--burgundy-accent) 0%, #a0324a 100%);
            transition: width 0.3s ease;
        }
    </style>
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
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
                    <div style="flex: 1;">
                        <h1 style="font-size: 24px; color: var(--dark-green-panel); margin-bottom: 8px;">
                            <?php echo htmlspecialchars($project['title']); ?>
                        </h1>
                        <p style="color: var(--text-gray); font-size: 14px;">
                            <?php echo htmlspecialchars($project['description']); ?>
                        </p>
                    </div>
                    <a href="projects.php" class="btn btn-secondary" style="text-decoration: none;">
                        ← رجوع
                    </a>
                </div>
                
                <!-- Progress Bar -->
                <div style="margin-top: 20px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <span style="font-size: 14px; font-weight: 600; color: var(--dark-green-panel);">
                            التقدم: <span id="answered-count"><?php echo $answeredCount; ?></span> / <?php echo count($questions); ?>
                        </span>
                        <span style="font-size: 14px; font-weight: 600; color: var(--burgundy-accent);">
                            <span id="progress-percentage"><?php echo number_format($progressPercentage, 0); ?></span>%
                        </span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" id="progress-fill" style="width: <?php echo $progressPercentage; ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Messages -->
            <div id="save-message" style="display: none;"></div>

            <!-- Question Navigation -->
            <div class="card">
                <h3 style="font-size: 18px; margin-bottom: 15px; color: var(--dark-green-panel);">
                    اختر سؤالاً:
                </h3>
                <div class="question-nav" id="questionNav">
                    <?php foreach ($questions as $index => $q): ?>
                    <button 
                        class="question-nav-btn <?php echo $index === 0 ? 'active' : ''; ?> <?php echo $q['answer_data'] ? 'answered' : ''; ?>"
                        data-question="<?php echo $index; ?>"
                        onclick="showQuestion(<?php echo $index; ?>)"
                    >
                        <?php echo $index + 1; ?>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Questions -->
            <?php foreach ($questions as $index => $question): 
                $meta = json_decode($question['meta'], true);
                $savedAnswer = $question['answer_data'] ? json_decode($question['answer_data'], true) : null;
            ?>
            <div class="card question-card <?php echo $index === 0 ? 'active' : ''; ?>" id="question-<?php echo $index; ?>" data-question-id="<?php echo $question['id']; ?>" data-type="<?php echo $question['question_type']; ?>">
                <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px;">
                    <h2 style="font-size: 20px; color: var(--dark-green-panel); flex: 1;">
                        السؤال <?php echo $index + 1; ?> من <?php echo count($questions); ?>
                    </h2>
                    <span style="background: #f3f4f6; padding: 6px 14px; border-radius: 8px; font-size: 13px; font-weight: 600;">
                        <?php 
                        $typeLabels = [
                            'open_ended' => '📝 مفتوح',
                            'multiple_choice' => '☑️ اختيار متعدد',
                            'true_false' => '✓✗ صح/خطأ',
                            'list_selection' => '📋 قائمة'
                        ];
                        echo $typeLabels[$question['question_type']] ?? $question['question_type'];
                        ?>
                    </span>
                </div>

                <div style="background: #f9fafb; padding: 20px; border-radius: var(--radius-md); margin-bottom: 25px;">
                    <p style="font-size: 18px; line-height: 1.8; color: var(--text-dark);">
                        <?php echo htmlspecialchars($question['question_text']); ?>
                    </p>
                </div>

                <!-- Open Ended -->
                <?php if ($question['question_type'] === 'open_ended'): ?>
                    <textarea 
                        class="form-input answer-input" 
                        rows="6" 
                        placeholder="اكتب إجابتك هنا..."
                        maxlength="<?php echo $meta['max_length'] ?? 5000; ?>"
                        style="resize: vertical;"
                    ><?php echo $savedAnswer ? htmlspecialchars($savedAnswer['text'] ?? '') : ''; ?></textarea>
                    <small style="color: var(--text-gray); font-size: 13px; display: block; margin-top: 8px;">
                        الحد الأقصى: <?php echo $meta['max_length'] ?? 5000; ?> حرف
                    </small>

                <!-- Multiple Choice -->
                <?php elseif ($question['question_type'] === 'multiple_choice'): ?>
                    <?php 
                    $allowMultiple = $meta['allow_multiple'] ?? false;
                    $savedSelections = $savedAnswer['selected'] ?? [];
                    ?>
                    <?php if ($allowMultiple): ?>
                        <p style="color: var(--text-gray); margin-bottom: 15px; font-size: 14px;">
                            💡 يمكنك اختيار أكثر من إجابة
                        </p>
                    <?php endif; ?>
                    
                    <div class="options-container">
                        <?php foreach ($meta['options'] ?? [] as $optIndex => $option): ?>
                        <button 
                            type="button"
                            class="option-btn <?php echo in_array($option, $savedSelections) ? 'selected' : ''; ?>"
                            data-value="<?php echo htmlspecialchars($option); ?>"
                            onclick="selectOption(this, <?php echo $allowMultiple ? 'true' : 'false'; ?>)"
                        >
                            <?php echo htmlspecialchars($option); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>

                <!-- True/False -->
                <?php elseif ($question['question_type'] === 'true_false'): ?>
                    <?php $savedValue = $savedAnswer['answer'] ?? null; ?>
                    <div class="options-container">
                        <button 
                            type="button"
                            class="option-btn <?php echo $savedValue === true ? 'selected' : ''; ?>"
                            data-value="true"
                            onclick="selectOption(this, false)"
                        >
                            ✓ صح
                        </button>
                        <button 
                            type="button"
                            class="option-btn <?php echo $savedValue === false ? 'selected' : ''; ?>"
                            data-value="false"
                            onclick="selectOption(this, false)"
                        >
                            ✗ خطأ
                        </button>
                    </div>

                <!-- List Selection -->
                <?php elseif ($question['question_type'] === 'list_selection'): ?>
                    <?php 
                    $minSelections = $meta['min_selections'] ?? 1;
                    $maxSelections = $meta['max_selections'] ?? count($meta['options'] ?? []);
                    $savedSelections = $savedAnswer['selected'] ?? [];
                    ?>
                    <p style="color: var(--text-gray); margin-bottom: 15px; font-size: 14px;">
                        💡 اختر من <?php echo $minSelections; ?> إلى <?php echo $maxSelections; ?> خيارات
                    </p>
                    
                    <div class="options-container">
                        <?php foreach ($meta['options'] ?? [] as $option): ?>
                        <button 
                            type="button"
                            class="option-btn <?php echo in_array($option, $savedSelections) ? 'selected' : ''; ?>"
                            data-value="<?php echo htmlspecialchars($option); ?>"
                            data-min="<?php echo $minSelections; ?>"
                            data-max="<?php echo $maxSelections; ?>"
                            onclick="selectListOption(this)"
                        >
                            <?php echo htmlspecialchars($option); ?>
                        </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Navigation Buttons -->
                <div style="display: flex; justify-content: space-between; margin-top: 30px; gap: 15px;">
                    <?php if ($index > 0): ?>
                        <button onclick="showQuestion(<?php echo $index - 1; ?>)" class="btn btn-secondary">
                            → السابق
                        </button>
                    <?php else: ?>
                        <div></div>
                    <?php endif; ?>

                    <button onclick="saveAnswer(<?php echo $index; ?>)" class="btn btn-primary" id="save-btn-<?php echo $index; ?>">
                        💾 حفظ الإجابة
                    </button>

                    <?php if ($index < count($questions) - 1): ?>
                        <button onclick="showQuestion(<?php echo $index + 1; ?>)" class="btn btn-secondary">
                            التالي ←
                        </button>
                    <?php else: ?>
                        <button onclick="submitProject()" class="btn btn-primary" style="background: #22c55e;">
                            ✓ إنهاء المشروع
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </main>
    </div>

    <script>
        const projectId = <?php echo $projectId; ?>;
        const totalQuestions = <?php echo count($questions); ?>;
        let currentQuestion = 0;

        function showQuestion(index) {
            // Hide all questions
            document.querySelectorAll('.question-card').forEach(card => {
                card.classList.remove('active');
            });
            
            // Show selected question
            document.getElementById('question-' + index).classList.add('active');
            
            // Update navigation
            document.querySelectorAll('.question-nav-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            document.querySelector('[data-question="' + index + '"]').classList.add('active');
            
            currentQuestion = index;
            
            // Scroll to top
            window.scrollTo(0, 0);
        }

        function selectOption(btn, allowMultiple) {
            const container = btn.parentElement;
            
            if (!allowMultiple) {
                // Deselect all
                container.querySelectorAll('.option-btn').forEach(b => {
                    b.classList.remove('selected');
                });
            }
            
            // Toggle current
            btn.classList.toggle('selected');
        }

        function selectListOption(btn) {
            const container = btn.parentElement;
            const max = parseInt(btn.dataset.max);
            const selected = container.querySelectorAll('.option-btn.selected');
            
            if (!btn.classList.contains('selected') && selected.length >= max) {
                alert('لقد وصلت للحد الأقصى من الخيارات (' + max + ')');
                return;
            }
            
            btn.classList.toggle('selected');
        }

        async function saveAnswer(questionIndex) {
            const questionCard = document.getElementById('question-' + questionIndex);
            const questionId = questionCard.dataset.questionId;
            const questionType = questionCard.dataset.type;
            const saveBtn = document.getElementById('save-btn-' + questionIndex);
            const messageDiv = document.getElementById('save-message');
            
            let answerData = {};
            
            // جمع الإجابة حسب النوع
            if (questionType === 'open_ended') {
                const textarea = questionCard.querySelector('.answer-input');
                answerData = { text: textarea.value.trim() };
                
                if (!answerData.text) {
                    messageDiv.innerHTML = '<div class="alert alert-error">يرجى كتابة إجابة</div>';
                    messageDiv.style.display = 'block';
                    setTimeout(() => messageDiv.style.display = 'none', 3000);
                    return;
                }
            } else if (questionType === 'true_false') {
                const selected = questionCard.querySelector('.option-btn.selected');
                if (!selected) {
                    messageDiv.innerHTML = '<div class="alert alert-error">يرجى اختيار إجابة</div>';
                    messageDiv.style.display = 'block';
                    setTimeout(() => messageDiv.style.display = 'none', 3000);
                    return;
                }
                answerData = { answer: selected.dataset.value === 'true' };
            } else {
                // multiple_choice or list_selection
                const selected = questionCard.querySelectorAll('.option-btn.selected');
                if (selected.length === 0) {
                    messageDiv.innerHTML = '<div class="alert alert-error">يرجى اختيار إجابة واحدة على الأقل</div>';
                    messageDiv.style.display = 'block';
                    setTimeout(() => messageDiv.style.display = 'none', 3000);
                    return;
                }
                
                answerData = {
                    selected: Array.from(selected).map(btn => btn.dataset.value)
                };
            }
            
            // حفظ الإجابة
            saveBtn.disabled = true;
            saveBtn.innerHTML = 'جاري الحفظ...';
            
            try {
                const response = await fetch('<?php echo API_URL; ?>/user/answers/save.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        project_id: projectId,
                        question_id: questionId,
                        answer_data: answerData
                    })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    messageDiv.innerHTML = '<div class="alert alert-success">تم حفظ الإجابة بنجاح ✓</div>';
                    messageDiv.style.display = 'block';
                    setTimeout(() => messageDiv.style.display = 'none', 2000);
                    
                    // تحديث التقدم
                    updateProgress();
                    
                    // Mark as answered
                    document.querySelector('[data-question="' + questionIndex + '"]').classList.add('answered');
                } else {
                    messageDiv.innerHTML = '<div class="alert alert-error">' + data.message + '</div>';
                    messageDiv.style.display = 'block';
                    setTimeout(() => messageDiv.style.display = 'none', 3000);
                }
            } catch (error) {
                messageDiv.innerHTML = '<div class="alert alert-error">حدث خطأ. يرجى المحاولة مرة أخرى</div>';
                messageDiv.style.display = 'block';
                setTimeout(() => messageDiv.style.display = 'none', 3000);
            }
            
            saveBtn.disabled = false;
            saveBtn.innerHTML = '💾 حفظ الإجابة';
        }

        function updateProgress() {
            const answered = document.querySelectorAll('.question-nav-btn.answered').length;
            const percentage = (answered / totalQuestions) * 100;
            
            document.getElementById('answered-count').textContent = answered;
            document.getElementById('progress-percentage').textContent = Math.round(percentage);
            document.getElementById('progress-fill').style.width = percentage + '%';
        }

        async function submitProject() {
            const answered = document.querySelectorAll('.question-nav-btn.answered').length;
            
            if (answered < totalQuestions) {
                if (!confirm('لم تجب على جميع الأسئلة (' + answered + '/' + totalQuestions + '). هل تريد الإنهاء الآن؟')) {
                    return;
                }
            }
            
            if (!confirm('هل أنت متأكد من إنهاء المشروع؟ سيتم تقييم إجاباتك.')) {
                return;
            }
            
            try {
                const response = await fetch('<?php echo API_URL; ?>/user/answers/submit.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ project_id: projectId })
                });
                
                const data = await response.json();
                
                if (data.success) {
                    alert('تم إنهاء المشروع بنجاح! النتيجة: ' + data.score + '%');
                    window.location.href = 'review.php?project_id=' + projectId;
                } else {
                    alert(data.message);
                }
            } catch (error) {
                alert('حدث خطأ. يرجى المحاولة مرة أخرى');
            }
        }

        // Auto-save on navigation
        window.addEventListener('beforeunload', function(e) {
            const hasUnsaved = document.querySelector('.question-card.active .answer-input, .question-card.active .option-btn.selected');
            if (hasUnsaved) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    </script>
</body>
</html>