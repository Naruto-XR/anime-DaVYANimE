<?php
// API: تفاصيل مقال واحد
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../functions.php';

$slug = isset($_GET['slug']) ? $_GET['slug'] : null;
if (!$slug) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'الرجاء تمرير slug'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $article = getArticleBySlug($slug);
    if (!$article) {
        echo json_encode(['success' => false, 'message' => 'المقال غير موجود']);
        exit;
    }

    // زيادة المشاهدات
    incrementArticleViews($article['id']);

    $article_payload = [
        'id' => (int)$article['id'],
        'title' => $article['title'],
        'slug' => $article['slug'],
        'content' => $article['content'],
        'excerpt' => $article['excerpt'],
        'featured_image' => $article['featured_image'] ?: null,
        'author_id' => (int)$article['author_id'],
        'author_name' => $article['author_name'] ?? null,
        'status' => $article['status'],
        'views' => (int)$article['views'],
        'views_formatted' => number_format((int)$article['views']),
        'keywords' => $article['keywords'] ?? '',
        'meta_description' => $article['meta_description'] ?? '',
        'created_at' => $article['created_at'],
        'updated_at' => $article['updated_at'],
        'created_at_formatted' => date('Y-m-d', strtotime($article['created_at'])),
        'updated_at_formatted' => date('Y-m-d', strtotime($article['updated_at']))
    ];

    // جلب 3 مقالات ذات صلة بشكل مبسط (أحدث منشورات)
    $related = getPublishedArticles(3, 0);
    $related_payload = [];
    foreach ($related as $r) {
        if ($r['id'] == $article['id']) continue;
        $related_payload[] = [
            'id' => (int)$r['id'],
            'title' => $r['title'],
            'slug' => $r['slug'],
            'featured_image' => $r['featured_image'] ?: null,
            'created_at' => $r['created_at'],
            'created_at_formatted' => date('Y-m-d', strtotime($r['created_at'])),
            'url' => 'blog.php?article=' . urlencode($r['slug'])
        ];
    }

    echo json_encode([
        'success' => true,
        'article' => $article_payload,
        'related_articles' => $related_payload
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'حدث خطأ أثناء جلب المقال',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
// EOF
