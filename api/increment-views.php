<?php
// API: زيادة عدد المشاهدات
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'طريقة الطلب غير مسموحة'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['article_id']) || !is_numeric($input['article_id'])) {
        throw new Exception('معرف المقال غير صحيح');
    }
    
    $articleId = (int)$input['article_id'];
    
    // زيادة عدد المشاهدات
    $success = incrementArticleViews($articleId);
    
    if ($success) {
        echo json_encode([
            'success' => true,
            'message' => 'تم تحديث المشاهدات بنجاح'
        ], JSON_UNESCAPED_UNICODE);
    } else {
        throw new Exception('فشل في تحديث المشاهدات');
    }
    
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ أثناء تحديث المشاهدات',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
// EOF
