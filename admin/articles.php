<?php
session_start();
require_once __DIR__ . '/../functions.php';

// حماية إضافية من الوصول المباشر
if (!isset($_SERVER['HTTP_REFERER']) || strpos($_SERVER['HTTP_REFERER'], $_SERVER['HTTP_HOST']) === false) {
    // التحقق من أن الطلب يأتي من نفس الموقع
    if (!isset($_SESSION['admin_verified']) || $_SESSION['admin_verified'] !== true) {
        header('Location: access_denied.php');
        exit;
    }
}

if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// تعيين جلسة التحقق من الإدارة
$_SESSION['admin_verified'] = true;

$user = getCurrentUser();
$message = null;

// معالجة إنشاء مقال (حقول مبسطة: العنوان، الوصف، رابط صورة، رابط مقال)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'create') {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $article_url = trim($_POST['article_url'] ?? '');

    if ($title && $article_url) {
        $slug = createSlug($title);
        // في حال كان العنوان عربي والـ slug فارغ أو مكرر، أنشئ بديل فريد
        if (!$slug || $slug === '') {
            $slug = 'article-' . time();
        }
        // تأكيد التفرد
        $trySlug = $slug;
        $suffix = 1;
        while (getArticleBySlug($trySlug)) {
            $trySlug = $slug . '-' . $suffix;
            $suffix++;
        }
        $slug = $trySlug;
        // نجعل المحتوى يحتوي رابطاً قابلاً للنقر مع الوصف إن وجد
        $content = '<div class="article-external">'
                 . ($description ? '<p>' . htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' : '')
                 . '<p><a href="' . htmlspecialchars($article_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" target="_blank" rel="noopener">رابط المقال الخارجي</a></p>'
                 . '</div>';
        $excerpt = $description;
        $status = 'published';
        $keywords = '';
        $meta_description = '';

        $ok = createArticle($title, $slug, $content, $excerpt, $user['id'], $status, $keywords, $meta_description);
        if ($ok && $image_url) {
            try {
                $pdo = getDBConnection();
                $stmt = $pdo->prepare("UPDATE articles SET featured_image = ? WHERE slug = ?");
                $stmt->execute([$image_url, $slug]);
            } catch (Throwable $e) {}
        }
        $message = $ok ? ['type'=>'success','text'=>'تم إنشاء المقال بنجاح'] : ['type'=>'danger','text'=>'حدث خطأ أثناء الإنشاء'];
    } else {
        $message = ['type'=>'warning','text'=>'العنوان ورابط المقال مطلوبان'];
    }
}

$pdo = getDBConnection();

// حذف مقال
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $article_id = (int)($_POST['article_id'] ?? 0);
    if ($article_id > 0) {
        $ok = deleteArticle($article_id);
        $message = $ok ? ['type'=>'success','text'=>'تم حذف المقال'] : ['type'=>'danger','text'=>'تعذر حذف المقال'];
    }
}

// حذف جميع المقالات
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_all') {
    try {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("DELETE FROM articles");
        $ok = $stmt->execute();
        $message = $ok ? ['type'=>'success','text'=>'تم حذف جميع المقالات بنجاح'] : ['type'=>'danger','text'=>'تعذر حذف جميع المقالات'];
    } catch (Throwable $e) {
        $message = ['type'=>'danger','text'=>'حدث خطأ أثناء حذف جميع المقالات'];
    }
}

// تعديل مقال (نفس الحقول المبسطة)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $article_id = (int)($_POST['article_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $image_url = trim($_POST['image_url'] ?? '');
    $article_url = trim($_POST['article_url'] ?? '');
    
    if ($article_id > 0 && $title && $article_url) {
        $existing = getArticleById($article_id);
        if ($existing) {
            $slug = $existing['slug']; // الحفاظ على الرابط كما هو
            $content = '<div class="article-external">'
                     . ($description ? '<p>' . htmlspecialchars($description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>' : '')
                     . '<p><a href="' . htmlspecialchars($article_url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '" target="_blank" rel="noopener">رابط المقال الخارجي</a></p>'
                     . '</div>';
            $excerpt = $description;
            $status = 'published';
            $keywords = $existing['keywords'] ?? '';
            $meta_description = $existing['meta_description'] ?? '';
            
            $ok = updateArticle($article_id, $title, $slug, $content, $excerpt, $status, $keywords, $meta_description);
            if ($ok) {
                if ($image_url !== '') {
                    try {
                        $stmt = $pdo->prepare("UPDATE articles SET featured_image = ? WHERE id = ?");
                        $stmt->execute([$image_url, $article_id]);
                    } catch (Throwable $e) {}
                }
                $message = ['type'=>'success','text'=>'تم تحديث المقال'];
            } else {
                $message = ['type'=>'danger','text'=>'تعذر تحديث المقال'];
            }
        } else {
            $message = ['type'=>'danger','text'=>'المقال غير موجود'];
        }
    } else {
        $message = ['type'=>'warning','text'=>'العنوان ورابط المقال مطلوبان'];
    }
}

$articles = getAllArticles(50, 0);
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
  <meta name="color-scheme" content="dark light">
  <meta name="theme-color" content="#0F121E">
  <title>إدارة المقالات</title>
  <link rel="icon" type="image/png" href="../Favicon.png">
  <link rel="stylesheet" href="../css/font-awesome.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://cdn.jsdelivr.net/npm/flowbite@2.5.1/dist/flowbite.min.css" rel="stylesheet">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
  <script>
    tailwind.config = { 
      theme: { 
        extend: { 
          fontFamily: { tajawal: ['Tajawal','ui-sans-serif','system-ui'] }, 
          colors:{ dark:'#0F121E', dark2:'#0B0D13', card:'#15192B', brand:'#00ACC1' },
          screens: {
            'xs': '475px',
            'sm': '640px',
            'md': '768px',
            'lg': '1024px',
            'xl': '1280px',
            '2xl': '1536px',
          }
        } 
      } 
    }
  </script>
  <style> 
    body{
      font-family:'Tajawal',ui-sans-serif,system-ui;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }
    /* قيم افتراضية قبل نقاط التوقف */
    .responsive-text { font-size: 1rem; }
    .responsive-icon { font-size: 1.125rem; }
    .responsive-padding { padding: 1rem; }
    .responsive-gap { gap: 0.5rem; }
    
    /* تحسينات التجاوب */
    @media (max-width: 640px) {
      .responsive-text { font-size: 0.875rem; }
      .responsive-icon { font-size: 1rem; }
      .responsive-padding { padding: 0.75rem; }
      .responsive-gap { gap: 0.5rem; }
    }
    
    @media (min-width: 641px) and (max-width: 768px) {
      .responsive-text { font-size: 1rem; }
      .responsive-icon { font-size: 1.125rem; }
      .responsive-padding { padding: 1rem; }
      .responsive-gap { gap: 0.75rem; }
    }
    
    @media (min-width: 769px) {
      .responsive-text { font-size: 1.125rem; }
      .responsive-icon { font-size: 1.25rem; }
      .responsive-padding { padding: 1.25rem; }
      .responsive-gap { gap: 1rem; }
    }
    
    /* تحسينات للشاشات الصغيرة */
    @media (max-width: 480px) {
      .mobile-stack {
        flex-direction: column;
        align-items: stretch;
      }
      
      .mobile-full {
        width: 100%;
      }
      
      .mobile-text-sm {
        font-size: 0.75rem;
      }
      
      .mobile-p-2 {
        padding: 0.5rem;
      }
    }
    
    /* تحسينات خاصة لبطاقات المقالات */
    .article-card {
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .article-card:hover {
      transform: translateY(-4px);
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.4), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
    }
    
    /* تحسينات للصور */
    .article-image {
      transition: transform 0.3s ease;
    }
    
    .article-card:hover .article-image {
      transform: scale(1.05);
    }
    
    /* تحسينات للنصوص */
    .line-clamp-2 {
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    
    /* تحسينات للأزرار */
    .article-btn {
      transition: all 0.2s ease;
      position: relative;
      overflow: hidden;
    }
    
    .article-btn:hover {
      transform: translateY(-1px);
    }
    
    .article-btn:active {
      transform: translateY(0);
    }
    
    /* تحسينات للشاشات الصغيرة جداً */
    @media (max-width: 360px) {
      .article-card {
        margin-bottom: 0.75rem;
      }
      
      .article-card .p-3 {
        padding: 0.75rem;
      }
    }
    
    /* تحسينات للشاشات المتوسطة */
    @media (min-width: 768px) and (max-width: 1024px) {
      .article-card {
        min-height: 280px;
      }
    }
    
    /* تحسينات للشاشات الكبيرة */
    @media (min-width: 1280px) {
      .article-card {
        min-height: 320px;
      }
    }
    
    /* تأثيرات بصرية محسنة */
    .card-hover {
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .card-hover:hover {
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.1);
      transform: translateY(-2px);
    }
    
    /* تحسينات للوصولية */
    @media (prefers-reduced-motion: reduce) {
      .card-hover:hover {
        transform: none;
      }
    }
    
    /* تحسينات للتباين العالي */
    @media (prefers-contrast: high) {
      .border-contrast {
        border-width: 2px;
      }
    }

    /* تحسينات للحالة النشطة والتركيز */
    .focusable:focus-visible {
      outline: 2px solid #00ACC1;
      outline-offset: 2px;
    }
  </style>
</head>
<body class="bg-dark text-white min-h-screen">
  <div class="max-w-6xl mx-auto px-2 sm:px-4 lg:px-6 py-4 sm:py-6">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
      <h4 class="text-lg sm:text-xl md:text-2xl font-bold flex items-center gap-2 responsive-gap">
        <i class="fa fa-file-text text-brand responsive-icon"></i> 
        <span class="responsive-text">إدارة المقالات</span>
      </h4>
      <div class="flex flex-col sm:flex-row gap-2 w-full sm:w-auto">
        <a class="inline-flex items-center gap-2 bg-card hover:bg-card/80 border border-white/10 px-3 py-2 rounded-xl responsive-gap mobile-full sm:w-auto focusable" href="index.php">
          <i class="fa fa-arrow-right responsive-icon"></i> 
          <span class="responsive-text">لوحة التحكم</span>
        </a>
        <a class="inline-flex items-center gap-2 bg-brand/20 text-brand border border-brand/40 px-3 py-2 rounded-xl responsive-gap mobile-full sm:w-auto focusable" href="../blog.php" target="_blank" rel="noopener">
          <i class="fa fa-external-link responsive-icon"></i> 
          <span class="responsive-text">عرض المدونة</span>
        </a>
        <button type="button" 
                class="inline-flex items-center gap-2 bg-red-500/20 text-red-300 border border-red-500/40 px-3 py-2 rounded-xl responsive-gap mobile-full sm:w-auto focusable" 
                onclick="confirmDeleteAll()"
                <?php echo count($articles) === 0 ? 'disabled' : ''; ?>>
          <i class="fa fa-trash responsive-icon"></i> 
          <span class="responsive-text">حذف جميع المقالات</span>
        </button>
      </div>
    </div>

    <?php if ($message): ?>
    <div class="rounded-xl px-3 sm:px-4 py-2 sm:py-3 mb-4 responsive-text <?php echo $message['type']==='success'?'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30':($message['type']==='warning'?'bg-yellow-500/15 text-yellow-300 border border-yellow-500/30':'bg-red-500/15 text-red-300 border border-red-500/30'); ?>"><?php echo htmlspecialchars($message['text']); ?></div>
    <?php endif; ?>

    <!-- نموذج حذف جميع المقالات (مخفي) -->
    <form method="post" id="delete-all-form" style="display: none;">
        <input type="hidden" name="action" value="delete_all" />
    </form>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 lg:gap-6">
      <div class="bg-card rounded-2xl p-3 sm:p-4 shadow-xl card-hover border-contrast" id="article-form">
        <h5 class="mb-3 font-semibold flex items-center gap-2 responsive-gap" id="article-form-title">
          <i class="fa fa-plus-circle text-brand responsive-icon"></i> 
          <span class="responsive-text">إنشاء مقال</span>
        </h5>
        <form class="space-y-2 sm:space-y-3" method="post" id="article-main-form">
          <input type="hidden" name="action" value="create" id="article-action" />
          <input type="hidden" name="article_id" value="" id="article-id" />
          <div>
            <label class="block mb-1 text-white/80 responsive-text">العنوان</label>
            <input class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-brand/40 responsive-text focusable" name="title" id="article-title" required />
          </div>
          <div>
            <label class="block mb-1 text-white/80 responsive-text">الوصف</label>
            <textarea class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 responsive-text focusable" name="description" id="article-description" rows="3" placeholder="وصف مختصر للمقال"></textarea>
          </div>
          <div>
            <label class="block mb-1 text-white/80 responsive-text">رابط صورة</label>
            <input class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 responsive-text focusable" name="image_url" id="article-image-url" placeholder="https://..." />
          </div>
          <div>
            <label class="block mb-1 text-white/80 responsive-text">رابط المقال</label>
            <input class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 responsive-text focusable" name="article_url" id="article-url" placeholder="https://..." required />
          </div>
          <div class="flex items-center gap-2 flex-wrap">
            <button class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-brand text-white px-4 py-2 rounded-xl hover:opacity-95 responsive-gap focusable" id="article-submit-btn">
              <i class="fa fa-save responsive-icon"></i> 
              <span class="responsive-text" id="article-submit-text">حفظ</span>
            </button>
            <button type="button" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-white/10 hover:bg-white/15 text-white/90 border border-white/15 px-4 py-2 rounded-xl responsive-gap focusable hidden" id="article-reset-btn">
              <i class="fa fa-undo responsive-icon"></i>
              <span class="responsive-text">عودة للوضع: إنشاء</span>
            </button>
          </div>
        </form>
      </div>
      <div class="bg-card rounded-2xl p-3 sm:p-4 lg:p-6 shadow-xl">
        <!-- شريط العنوان والتحكم -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-4 mb-4 sm:mb-6">
          <h5 class="font-semibold flex items-center gap-2 responsive-gap">
            <i class="fa fa-th text-brand responsive-icon"></i> 
            <span class="responsive-text">المقالات الأخيرة</span>
          </h5>
          
          <!-- شريط التحكم والفلترة -->
          <div class="flex flex-col xs:flex-row items-stretch xs:items-center gap-2 w-full sm:w-auto">
            <!-- شريط البحث -->
            <div class="relative flex-1 xs:flex-none xs:w-48">
              <input type="text" 
                     id="article-search" 
                     placeholder="البحث في المقالات..." 
                     class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 pr-8 text-sm focus:outline-none focus:ring-2 focus:ring-brand/40 focusable">
              <i class="fa fa-search absolute right-3 top-1/2 transform -translate-y-1/2 text-white/40 text-xs"></i>
            </div>
            
            <!-- فلتر الحالة -->
            <select id="status-filter" 
                    class="bg-dark2 border border-white/10 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand/40 focusable">
              <option value="">جميع الحالات</option>
              <option value="published">منشور</option>
              <option value="draft">مسودة</option>
              <option value="pending">معلق</option>
            </select>
            
            <!-- ترتيب -->
            <select id="sort-order" 
                    class="bg-dark2 border border-white/10 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-brand/40 focusable">
              <option value="newest">الأحدث</option>
              <option value="oldest">الأقدم</option>
              <option value="title">حسب العنوان</option>
              <option value="views">الأكثر مشاهدة</option>
            </select>
          </div>
        </div>
        
        <!-- شريط الإحصائيات -->
        <div class="grid grid-cols-2 xs:grid-cols-4 gap-3 sm:gap-4 mb-4 sm:mb-6">
          <div class="bg-dark2/50 rounded-xl p-3 text-center border border-white/5">
            <div class="text-lg sm:text-xl font-bold text-brand" id="total-articles"><?php echo count($articles); ?></div>
            <div class="text-xs sm:text-sm text-white/60">إجمالي المقالات</div>
          </div>
          <div class="bg-dark2/50 rounded-xl p-3 text-center border border-white/5">
            <div class="text-lg sm:text-xl font-bold text-emerald-400" id="published-articles"><?php echo count(array_filter($articles, fn($a) => $a['status'] === 'published')); ?></div>
            <div class="text-xs sm:text-sm text-white/60">منشور</div>
          </div>
          <div class="bg-dark2/50 rounded-xl p-3 text-center border border-white/5">
            <div class="text-lg sm:text-xl font-bold text-yellow-400" id="draft-articles"><?php echo count(array_filter($articles, fn($a) => $a['status'] === 'draft')); ?></div>
            <div class="text-xs sm:text-sm text-white/60">مسودة</div>
          </div>
          <div class="bg-dark2/50 rounded-xl p-3 text-center border border-white/5">
            <div class="text-lg sm:text-xl font-bold text-blue-400" id="total-views"><?php echo number_format(array_sum(array_column($articles, 'views'))); ?></div>
            <div class="text-xs sm:text-sm text-white/60">إجمالي المشاهدات</div>
          </div>
        </div>
        
        <?php if (empty($articles)): ?>
        <div class="text-center py-8 sm:py-12">
          <i class="fa fa-file-text text-4xl sm:text-5xl text-white/30 mb-4"></i>
          <p class="text-white/60 responsive-text">لا توجد مقالات بعد</p>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 xs:grid-cols-2 lg:grid-cols-2 xl:grid-cols-3 gap-3 sm:gap-4 lg:gap-6">
          <?php foreach ($articles as $a): ?>
          <div class="bg-dark2 rounded-2xl overflow-hidden border border-white/5 card-hover group article-card">
            <!-- صورة المقال -->
            <div class="relative h-32 xs:h-36 sm:h-40 md:h-44 lg:h-48 xl:h-52 bg-dark overflow-hidden">
              <?php 
              $imageUrl = getImagePath($a['featured_image'], 'admin');
              ?>
              <img src="<?php echo htmlspecialchars($imageUrl); ?>" 
                   class="w-full h-full object-cover article-image" 
                   alt="<?php echo htmlspecialchars($a['title']); ?>"
                   loading="lazy"
                   onerror="this.src='../images/thumbnail-default-category.png'">
              
              <!-- حالة المقال -->
              <div class="absolute top-2 right-2">
                <span class="text-xs px-2 py-1 rounded-full font-medium <?php echo $a['status']==='published'?'bg-emerald-500/20 text-emerald-300 border border-emerald-500/40':($a['status']==='draft'?'bg-white/15 text-white/80 border border-white/20':'bg-yellow-500/20 text-yellow-300 border border-yellow-500/40'); ?>">
                  <?php echo htmlspecialchars($a['status']); ?>
                </span>
              </div>
            </div>
            
            <!-- محتوى البطاقة -->
            <div class="p-3 sm:p-4 space-y-3">
              <!-- العنوان -->
              <div class="min-h-[2.5rem] flex items-start">
                <h6 class="m-0 font-semibold text-sm sm:text-base leading-tight line-clamp-2 break-words text-white group-hover:text-brand transition-colors duration-200">
                  <?php echo htmlspecialchars($a['title']); ?>
                </h6>
              </div>
              
              <!-- الوصف -->
              <?php if (!empty($a['excerpt'])): ?>
              <p class="text-xs sm:text-sm text-white/60 line-clamp-2 break-words leading-relaxed">
                <?php echo htmlspecialchars($a['excerpt']); ?>
              </p>
              <?php endif; ?>
              
              <!-- إحصائيات -->
              <div class="flex items-center justify-between text-xs sm:text-sm pt-2 border-t border-white/5">
                <a class="inline-flex items-center gap-1.5 text-brand hover:text-brand/80 transition-colors focusable" 
                   target="_blank" 
                   rel="noopener" 
                   href="../blog.php?article=<?php echo urlencode($a['slug']); ?>">
                  <i class="fa fa-external-link text-xs"></i> 
                  <span class="hidden xs:inline">عرض</span>
                </a>
                <span class="text-white/50 flex items-center gap-1.5">
                  <i class="fa fa-eye text-xs"></i> 
                  <span><?php echo number_format((int)$a['views']); ?></span>
                </span>
              </div>
              
              <!-- أزرار التحكم -->
              <div class="grid grid-cols-1 xs:grid-cols-2 gap-2 pt-3">
                <button type="button" 
                        class="w-full inline-flex items-center justify-center gap-1.5 sm:gap-2 bg-white/10 hover:bg-white/15 text-white/90 border border-white/15 px-3 py-2 sm:py-2.5 rounded-xl focusable text-xs sm:text-sm article-btn"
                        data-edit-title="<?php echo htmlspecialchars($a['title']); ?>"
                        data-edit-description="<?php echo htmlspecialchars($a['excerpt']); ?>"
                        data-edit-image="<?php echo htmlspecialchars($a['featured_image']); ?>"
                        data-edit-url="<?php $extUrl = null; if (preg_match('/href=\"([^\"]+)\"/u', $a['content'], $mm)) { $extUrl = $mm[1]; } echo htmlspecialchars($extUrl ?? ''); ?>"
                        data-edit-id="<?php echo (int)$a['id']; ?>"
                        onclick="fillArticleForm(this)">
                  <i class="fa fa-pencil text-xs"></i> 
                  <span class="hidden xs:inline">تعديل</span>
                  <span class="xs:hidden">تعديل سريع</span>
                </button>
                
                <form method="post" class="w-full">
                  <input type="hidden" name="action" value="delete" />
                  <input type="hidden" name="article_id" value="<?php echo (int)$a['id']; ?>" />
                  <button onclick="return confirm('تأكيد حذف المقال؟');" 
                          class="w-full inline-flex items-center justify-center gap-1.5 sm:gap-2 bg-red-500/20 hover:bg-red-500/25 text-red-300 border border-red-500/30 px-3 py-2 sm:py-2.5 rounded-xl focusable text-xs sm:text-sm article-btn">
                    <i class="fa fa-trash text-xs"></i> 
                    <span class="hidden xs:inline">حذف</span>
                    <span class="xs:hidden">حذف</span>
                  </button>
                </form>
              </div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/flowbite@2.5.1/dist/flowbite.min.js"></script>
  <script>
    // دالة تأكيد حذف جميع المقالات
    function confirmDeleteAll() {
      if (confirm('هل أنت متأكد من حذف جميع المقالات؟\n\nهذا الإجراء لا يمكن التراجع عنه!')) {
        if (confirm('تأكيد نهائي: سيتم حذف جميع المقالات نهائياً!\n\nاضغط OK للمتابعة أو Cancel للإلغاء.')) {
          document.getElementById('delete-all-form').submit();
        }
      }
    }

    function fillArticleForm(btn){
      try {
        var id = btn.getAttribute('data-edit-id') || '';
        var title = btn.getAttribute('data-edit-title') || '';
        var desc = btn.getAttribute('data-edit-description') || '';
        var img = btn.getAttribute('data-edit-image') || '';
        var url = btn.getAttribute('data-edit-url') || '';

        document.getElementById('article-action').value = 'update';
        document.getElementById('article-id').value = id;
        document.getElementById('article-title').value = title;
        document.getElementById('article-description').value = desc;
        document.getElementById('article-image-url').value = img;
        document.getElementById('article-url').value = url;

        var titleWrap = document.getElementById('article-form-title');
        if (titleWrap) {
          titleWrap.innerHTML = '<i class="fa fa-pencil text-brand responsive-icon"></i> <span class="responsive-text">تعديل مقال</span>';
        }

        var submitText = document.getElementById('article-submit-text');
        if (submitText) submitText.textContent = 'حفظ التعديل';

        var resetBtn = document.getElementById('article-reset-btn');
        if (resetBtn) resetBtn.classList.remove('hidden');

        document.getElementById('article-form').scrollIntoView({ behavior: 'smooth', block: 'start' });
      } catch(e){}
    }

    (function(){
      var resetBtn = document.getElementById('article-reset-btn');
      if (resetBtn) {
        resetBtn.addEventListener('click', function(){
          try {
            document.getElementById('article-action').value = 'create';
            document.getElementById('article-id').value = '';
            document.getElementById('article-title').value = '';
            document.getElementById('article-description').value = '';
            document.getElementById('article-image-url').value = '';
            document.getElementById('article-url').value = '';
            var titleWrap = document.getElementById('article-form-title');
            if (titleWrap) {
              titleWrap.innerHTML = '<i class="fa fa-plus-circle text-brand responsive-icon"></i> <span class="responsive-text">إنشاء مقال</span>';
            }
            var submitText = document.getElementById('article-submit-text');
            if (submitText) submitText.textContent = 'حفظ';
            resetBtn.classList.add('hidden');
          } catch(e){}
        });
      }
    })();

    // وظائف البحث والفلترة
    (function(){
      const searchInput = document.getElementById('article-search');
      const statusFilter = document.getElementById('status-filter');
      const sortOrder = document.getElementById('sort-order');
      const articleCards = document.querySelectorAll('.article-card');
      
      let allArticles = Array.from(articleCards).map(card => ({
        element: card,
        title: card.querySelector('h6').textContent.toLowerCase(),
        status: card.querySelector('span[class*="bg-"]').textContent.trim(),
        views: parseInt(card.querySelector('.fa-eye').nextElementSibling.textContent.replace(/,/g, '')) || 0,
        date: card.querySelector('h6').getAttribute('data-date') || ''
      }));

      function filterAndSortArticles() {
        const searchTerm = searchInput.value.toLowerCase();
        const selectedStatus = statusFilter.value;
        const sortBy = sortOrder.value;
        
        let filteredArticles = allArticles.filter(article => {
          const matchesSearch = article.title.includes(searchTerm);
          const matchesStatus = !selectedStatus || article.status === selectedStatus;
          return matchesSearch && matchesStatus;
        });

        // ترتيب المقالات
        filteredArticles.sort((a, b) => {
          switch(sortBy) {
            case 'oldest':
              return new Date(a.date) - new Date(b.date);
            case 'title':
              return a.title.localeCompare(b.title);
            case 'views':
              return b.views - a.views;
            case 'newest':
            default:
              return new Date(b.date) - new Date(a.date);
          }
        });

        // إخفاء/إظهار المقالات
        allArticles.forEach(article => {
          if (filteredArticles.includes(article)) {
            article.element.style.display = 'block';
          } else {
            article.element.style.display = 'none';
          }
        });

        // تحديث الإحصائيات
        updateStats(filteredArticles);
      }

      function updateStats(articles) {
        const totalArticles = articles.length;
        const publishedArticles = articles.filter(a => a.status === 'منشور').length;
        const draftArticles = articles.filter(a => a.status === 'مسودة').length;
        const totalViews = articles.reduce((sum, a) => sum + a.views, 0);

        document.getElementById('total-articles').textContent = totalArticles;
        document.getElementById('published-articles').textContent = publishedArticles;
        document.getElementById('draft-articles').textContent = draftArticles;
        document.getElementById('total-views').textContent = totalViews.toLocaleString();
      }

      // إضافة مستمعي الأحداث
      if (searchInput) {
        searchInput.addEventListener('input', filterAndSortArticles);
      }
      if (statusFilter) {
        statusFilter.addEventListener('change', filterAndSortArticles);
      }
      if (sortOrder) {
        sortOrder.addEventListener('change', filterAndSortArticles);
      }

      // إضافة تأثيرات بصرية للبحث
      if (searchInput) {
        searchInput.addEventListener('focus', function() {
          this.parentElement.classList.add('ring-2', 'ring-brand/40');
        });
        
        searchInput.addEventListener('blur', function() {
          this.parentElement.classList.remove('ring-2', 'ring-brand/40');
        });
      }
    })();
  </script>
</body>
</html>


