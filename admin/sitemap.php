<?php
session_start();
require_once '../functions.php';

// التحقق من تسجيل الدخول أولاً
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// التحقق من صلاحيات المدير
if (!isAdmin()) {
    header('Location: access_denied.php');
    exit;
}

$message = '';
$messageType = '';

// معالجة إنشاء sitemap
if ($_POST && isset($_POST['generate_sitemap'])) {
    try {
        $sitemapContent = generateSitemap();
        $sitemapFile = '../sitemap.xml';
        
        if (file_put_contents($sitemapFile, $sitemapContent)) {
            $message = 'تم إنشاء ملف sitemap.xml بنجاح!';
            $messageType = 'success';
        } else {
            $message = 'خطأ في إنشاء ملف sitemap.xml';
            $messageType = 'error';
        }
    } catch (Exception $e) {
        $message = 'خطأ: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// دالة إنشاء sitemap
function generateSitemap() {
    $baseUrl = 'https://hokage.shop';
    $sitemap = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    $sitemap .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    
    // الصفحات الثابتة
    $staticPages = [
        '' => ['priority' => '1.0', 'changefreq' => 'daily'],
        'animes.php' => ['priority' => '0.9', 'changefreq' => 'daily'],
        'animes.php?filter=airing' => ['priority' => '0.9', 'changefreq' => 'daily'],
        'animes.php?filter=movies' => ['priority' => '0.8', 'changefreq' => 'weekly'],
        'animes.php?filter=completed' => ['priority' => '0.8', 'changefreq' => 'weekly'],
        'blog.php' => ['priority' => '0.7', 'changefreq' => 'weekly'],
        'contact.php' => ['priority' => '0.6', 'changefreq' => 'monthly'],
        'search.php' => ['priority' => '0.7', 'changefreq' => 'daily']
    ];
    
    foreach ($staticPages as $page => $settings) {
        $sitemap .= '  <url>' . "\n";
        $sitemap .= '    <loc>' . $baseUrl . '/' . $page . '</loc>' . "\n";
        $sitemap .= '    <lastmod>' . date('Y-m-d') . '</lastmod>' . "\n";
        $sitemap .= '    <changefreq>' . $settings['changefreq'] . '</changefreq>' . "\n";
        $sitemap .= '    <priority>' . $settings['priority'] . '</priority>' . "\n";
        $sitemap .= '  </url>' . "\n";
    }
    
    // صفحات الأنمي من ملفات JSON
    $animePages = getAnimePagesFromJSON();
    foreach ($animePages as $anime) {
        $sitemap .= '  <url>' . "\n";
        $sitemap .= '    <loc>' . $baseUrl . '/anime.php?title=' . urlencode($anime['name']) . '</loc>' . "\n";
        $sitemap .= '    <lastmod>' . $anime['lastmod'] . '</lastmod>' . "\n";
        $sitemap .= '    <changefreq>weekly</changefreq>' . "\n";
        $sitemap .= '    <priority>0.8</priority>' . "\n";
        $sitemap .= '  </url>' . "\n";
        
        // صفحات الحلقات
        if (isset($anime['episodes']) && is_array($anime['episodes'])) {
            foreach ($anime['episodes'] as $episode) {
                // التحقق من وجود رقم الحلقة
                if (isset($episode['number']) && !empty($episode['number'])) {
                    $sitemap .= '  <url>' . "\n";
                    $sitemap .= '    <loc>' . $baseUrl . '/watch.php?title=' . urlencode($anime['name']) . '&ep=' . urlencode($episode['number']) . '</loc>' . "\n";
                    $sitemap .= '    <lastmod>' . $anime['lastmod'] . '</lastmod>' . "\n";
                    $sitemap .= '    <changefreq>monthly</changefreq>' . "\n";
                    $sitemap .= '    <priority>0.7</priority>' . "\n";
                    $sitemap .= '  </url>' . "\n";
                }
            }
        }
    }
    
    $sitemap .= '</urlset>';
    return $sitemap;
}

// دالة لجلب صفحات الأنمي من ملفات JSON
function getAnimePagesFromJSON() {
    $animes = [];
    $dirs = [__DIR__ . '/../anime_airing', __DIR__ . '/../anime_completed'];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        
        $files = glob($dir . '/*.json');
        foreach ($files as $file) {
            $json = @file_get_contents($file);
            if ($json === false) continue;
            
            $data = json_decode($json, true);
            if (!$data || !is_array($data)) continue;
            
            foreach ($data as $title => $anime) {
                if (isset($anime['name'])) {
                    $animes[] = [
                        'name' => $anime['name'],
                        'lastmod' => date('Y-m-d', filemtime($file)),
                        'episodes' => $anime['episodes'] ?? []
                    ];
                }
            }
        }
    }
    
    return $animes;
}

// إحصائيات sitemap
$totalAnimes = 0;
$totalEpisodes = 0;
$animePages = getAnimePagesFromJSON();
foreach ($animePages as $anime) {
    $totalAnimes++;
    if (isset($anime['episodes']) && is_array($anime['episodes'])) {
        $totalEpisodes += count($anime['episodes']);
    }
}
$totalPages = 8 + $totalAnimes + $totalEpisodes; // 8 صفحات ثابتة + الأنمي + الحلقات
?>

<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>إدارة Sitemap - لوحة التحكم</title>
    <link rel="icon" type="image/png" href="../Favicon.png">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .admin-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 10px 10px 0 0;
            font-weight: bold;
        }
        .card-body {
            padding: 20px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            color: white;
        }
        .btn-success {
            background: linear-gradient(135deg, #56ab2f 0%, #a8e6cf 100%);
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            color: white;
            text-decoration: none;
            display: inline-block;
            margin: 5px;
        }
        .btn-success:hover {
            background: linear-gradient(135deg, #4a9a1f 0%, #98d6bf 100%);
            color: white;
        }
        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }
        .alert-success {
            background-color: #d4edda;
            border-color: #c3e6cb;
            color: #155724;
        }
        .alert-error {
            background-color: #f8d7da;
            border-color: #f5c6cb;
            color: #721c24;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 20px 0;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-number {
            font-size: 2em;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .stat-label {
            font-size: 0.9em;
            opacity: 0.9;
        }
        .back-btn {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            border-radius: 5px;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 20px;
        }
        .back-btn:hover {
            background: #5a6268;
            color: white;
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <a href="index.php" class="back-btn">
            <i class="fa fa-arrow-right"></i> العودة للوحة التحكم
        </a>

        <div class="card">
            <div class="card-header">
                <i class="fa fa-sitemap"></i> إدارة Sitemap
            </div>
            <div class="card-body">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $totalPages; ?></div>
                        <div class="stat-label">إجمالي الصفحات</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $totalAnimes; ?></div>
                        <div class="stat-label">عدد الأنمي</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number"><?php echo $totalEpisodes; ?></div>
                        <div class="stat-label">عدد الحلقات</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-number">8</div>
                        <div class="stat-label">الصفحات الثابتة</div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <h4>إنشاء Sitemap</h4>
                        <p>قم بإنشاء ملف sitemap.xml جديد يحتوي على جميع صفحات الموقع</p>
                        <form method="POST">
                            <button type="submit" name="generate_sitemap" class="btn-success">
                                <i class="fa fa-plus"></i> إنشاء Sitemap
                            </button>
                        </form>
                    </div>
                    <div class="col-md-6">
                        <h4>إجراءات إضافية</h4>
                        <p>روابط مفيدة لإدارة sitemap</p>
                        <a href="../sitemap.xml" target="_blank" class="btn-primary">
                            <i class="fa fa-eye"></i> عرض Sitemap
                        </a>
                        <a href="https://search.google.com/search-console" target="_blank" class="btn-primary">
                            <i class="fa fa-google"></i> Google Search Console
                        </a>
                    </div>
                </div>

                <div class="mt-4">
                    <h4>معلومات Sitemap</h4>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>نوع الصفحة</th>
                                    <th>العدد</th>
                                    <th>الأولوية</th>
                                    <th>تكرار التحديث</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>الصفحة الرئيسية</td>
                                    <td>1</td>
                                    <td>1.0</td>
                                    <td>يومي</td>
                                </tr>
                                <tr>
                                    <td>صفحات الأنمي</td>
                                    <td><?php echo $totalAnimes; ?></td>
                                    <td>0.8</td>
                                    <td>أسبوعي</td>
                                </tr>
                                <tr>
                                    <td>صفحات الحلقات</td>
                                    <td><?php echo $totalEpisodes; ?></td>
                                    <td>0.7</td>
                                    <td>شهري</td>
                                </tr>
                                <tr>
                                    <td>صفحات أخرى</td>
                                    <td>7</td>
                                    <td>0.6-0.9</td>
                                    <td>أسبوعي/شهري</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-4">
                    <h4>تعليمات الاستخدام</h4>
                    <ol>
                        <li>اضغط على "إنشاء Sitemap" لإنشاء ملف sitemap.xml جديد</li>
                        <li>سيتم حفظ الملف في المجلد الرئيسي للموقع</li>
                        <li>أرسل رابط sitemap إلى Google Search Console</li>
                        <li>أرسل رابط sitemap إلى Bing Webmaster Tools</li>
                        <li>أضف رابط sitemap في ملف robots.txt</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

