<?php
session_start();
require_once '../../../config/database.php';
require_once '../../../config/constants.php';
require_once '../../../includes/auth_check.php';
require_once '../../../includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJsonResponse(false, 'طريقة غير مسموحة', null, 405);
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $projectId = (int)($input['project_id'] ?? 0);
    $questionId = (int)($input['question_id'] ?? 0);
    $answerData = $input['answer_data'] ?? null;
    $userId = $_SESSION['user_id'];
    
    if (!$projectId || !$questionId || !$answerData) {
        sendJsonResponse(false, 'بيانات غير مكتملة');
    }
    
    // جلب السؤال للتصحيح
    $question = fetchOne("SELECT * FROM qbank WHERE id = ?", [$questionId]);
    
    if (!$question) {
        sendJsonResponse(false, 'السؤال غير موجود');
    }
    
    // تصحيح الإجابة
    $isCorrect = checkAnswer($question, $answerData);
    
    // حفظ أو تحديث الإجابة
    $stmt = $pdo->prepare("
        INSERT INTO answers (user_id, project_id, question_id, answer_data, is_correct)
        VALUES (?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
            answer_data = VALUES(answer_data),
            is_correct = VALUES(is_correct),
            answered_at = NOW()
    ");
    
    $stmt->execute([
        $userId,
        $projectId,
        $questionId,
        json_encode($answerData, JSON_UNESCAPED_UNICODE),
        $isCorrect
    ]);
    
    sendJsonResponse(true, 'تم حفظ الإجابة بنجاح', [
        'is_correct' => $isCorrect
    ]);
    
} catch (Exception $e) {
    error_log("Save Answer Error: " . $e->getMessage());
    sendJsonResponse(false, 'حدث خطأ أثناء حفظ الإجابة');
}
?>