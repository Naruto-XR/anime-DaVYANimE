<?php
session_start();
require_once __DIR__ . '/../functions.php';

// السماح للجميع بالوصول (زوار ومستخدمين)
header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getDBConnection();
    
    // جلب الإشعارات النشطة وغير منتهية الصلاحية
    $stmt = $pdo->prepare("
        SELECT id, title, message, type, icon, target, is_active, created_at, expires_at 
        FROM notifications 
        WHERE is_active = 1 
        AND (expires_at IS NULL OR expires_at > NOW())
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $stmt->execute();
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // فلترة الإشعارات حسب نوع المستخدم
    $filteredNotifications = [];
    $isLoggedIn = isLoggedIn();
    
    foreach ($notifications as $notification) {
        $shouldShow = false;
        
        switch ($notification['target']) {
            case 'all':
                $shouldShow = true;
                break;
            case 'logged_in':
                $shouldShow = $isLoggedIn;
                break;
            case 'guests':
                $shouldShow = !$isLoggedIn;
                break;
        }
        
        if ($shouldShow) {
            $filteredNotifications[] = $notification;
        }
    }
    
    echo json_encode([
        'success' => true,
        'notifications' => $filteredNotifications,
        'count' => count($filteredNotifications)
    ]);
    
} catch (Exception $e) {
    error_log("خطأ في جلب الإشعارات: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'خطأ في جلب الإشعارات',
        'notifications' => [],
        'count' => 0
    ]);
}
?>
