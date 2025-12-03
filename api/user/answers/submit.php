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
    $userId = $_SESSION['user_id'];
    
    if (!$projectId) {
        sendJsonResponse(false, 'بيانات غير مكتملة');
    }
    
    // حساب النتيجة
    $totalQuestions = fetchOne("
        SELECT COUNT(*) as total 
        FROM project_questions 
        WHERE project_id = ?
    ", [$projectId])['total'];
    
    $correctAnswers = fetchOne("
        SELECT COUNT(*) as total 
        FROM answers 
        WHERE user_id = ? AND project_id = ? AND is_correct = 1
    ", [$userId, $projectId])['total'];
    
    $score = $totalQuestions > 0 ? ($correctAnswers / $totalQuestions) * 100 : 0;
    
    // تحديث سجل التقدم
    $stmt = $pdo->prepare("
        UPDATE user_project_progress 
        SET status = 'completed',
            score = ?,
            correct_answers = ?,
            completed_at = NOW()
        WHERE user_id = ? AND project_id = ?
    ");
    
    $stmt->execute([$score, $correctAnswers, $userId, $projectId]);
    
    sendJsonResponse(true, 'تم إنهاء المشروع بنجاح', [
        'score' => number_format($score, 2),
        'correct_answers' => $correctAnswers,
        'total_questions' => $totalQuestions
    ]);
    
} catch (Exception $e) {
    error_log("Submit Project Error: " . $e->getMessage());
    sendJsonResponse(false, 'حدث خطأ أثناء إنهاء المشروع');
}
?>