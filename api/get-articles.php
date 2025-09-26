<?php
// API: قائمة المقالات
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../functions.php';

$status = isset($_GET['status']) ? $_GET['status'] : null; // draft|published|archived|null
$limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 12;
$offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

try {
    $articles = $status ? getAllArticles($limit, $offset, $status) : getAllArticles($limit, $offset);
    $totalCount = getTotalArticlesCount($status);
    $mapped = [];
    foreach ($articles as $a) {
        // استخراج أول رابط خارجي داخل المحتوى (إن وجد)
        $externalUrl = null;
        if (!empty($a['content'])) {
            if (preg_match('/href=\"([^\"]+)\"/u', $a['content'], $m)) {
                $externalUrl = $m[1];
            }
        }
        $mapped[] = [
            'id' => (int)$a['id'],
            'title' => $a['title'],
            'slug' => $a['slug'],
            'excerpt' => $a['excerpt'],
            'content' => $a['content'],
            'featured_image' => $a['featured_image'] ?: null,
            'author_id' => (int)$a['author_id'],
            'author_name' => $a['author_name'] ?? null,
            'status' => $a['status'],
            'views' => (int)$a['views'],
            'views_formatted' => number_format((int)$a['views']),
            'keywords' => $a['keywords'] ?? '',
            'meta_description' => $a['meta_description'] ?? '',
            'created_at' => $a['created_at'],
            'updated_at' => $a['updated_at'],
            'created_at_formatted' => date('Y-m-d', strtotime($a['created_at'])),
            'url' => 'blog.php?article=' . urlencode($a['slug']),
            'external_url' => $externalUrl
        ];
    }

    echo json_encode([
        'success' => true,
        'count' => count($mapped),
        'total' => $totalCount,
        'articles' => $mapped
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ أثناء جلب المقالات',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
// EOF
