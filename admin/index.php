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

// السماح فقط للمديرين
if (!isLoggedIn() || !isAdmin()) {
    header('Location: ../login.php');
    exit;
}

// تعيين جلسة التحقق من الإدارة
$_SESSION['admin_verified'] = true;

$user = getCurrentUser();
$stats = [
    'animes' => getAnimeCount(),
    'episodes' => getEpisodesCount(),
    'articles' => getArticlesCount(),
    'users' => getUsersCount()
];
$activities = getRecentActivities();
$lastAnime = getFsLastAnimeAdded();
$lastEpisode = getFsLastEpisodeAdded();

// Toggle maintenance mode (create/remove maintenance.lock in site root)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_maintenance'])) {
    $lockPath = __DIR__ . '/../maintenance.lock';
    if (file_exists($lockPath)) {
        @unlink($lockPath);
        $_SESSION['admin_flash'] = 'تم إيقاف وضع الصيانة';
    } else {
        @file_put_contents($lockPath, 'on');
        $_SESSION['admin_flash'] = 'تم تفعيل وضع الصيانة';
    }
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
    <meta name="color-scheme" content="dark light">
    <meta name="theme-color" content="#0F121E">
    <title>لوحة التحكم</title>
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
            fontFamily: { tajawal: ['Tajawal', 'ui-sans-serif', 'system-ui'] },
            colors: { dark: '#0F121E', dark2:'#0B0D13', card:'#15192B', brand:'#00ACC1' },
            screens: {
              'xs': '475px',
              'sm': '640px',
              'md': '768px',
              'lg': '1024px',
              'xl': '1280px',
              '2xl': '1536px',
            }
          }
        },
        corePlugins: { preflight: true }
      }
    </script>
    <style>
      body { 
        font-family: 'Tajawal', ui-sans-serif, system-ui; 
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
      }
      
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
      
      /* تحسينات للوضع المظلم */
      @media (prefers-color-scheme: dark) {
        .card-hover:hover {
          background-color: rgba(21, 25, 43, 0.8);
          transform: translateY(-2px);
        }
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
      
      /* تأثيرات بصرية محسنة */
      .card-hover {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      }
      
      .card-hover:hover {
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.1);
      }
      
      /* تحسينات للحالة النشطة والتركيز */
      .focusable:focus-visible {
        outline: 2px solid #00ACC1;
        outline-offset: 2px;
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
    </style>
  </head>
  <body class="bg-dark text-white min-h-screen">
    <header class="bg-dark2/90 sticky top-0 z-30 backdrop-blur">
      <div class="max-w-6xl mx-auto px-2 sm:px-4 py-3 sm:py-4">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 sm:gap-0">
          <h1 class="m-0 text-lg sm:text-xl md:text-2xl font-bold flex items-center gap-2 responsive-gap">
            <i class="fa fa-cog text-brand responsive-icon"></i> 
            <span class="responsive-text">لوحة التحكم</span>
          </h1>
          <div class="flex flex-col sm:flex-row items-start sm:items-center gap-2 sm:gap-3 text-sm w-full sm:w-auto">
            <span class="opacity-80 flex items-center gap-2">
              <i class="fa fa-user-circle responsive-icon"></i> 
              <span class="responsive-text"><?php echo htmlspecialchars($user['username']); ?></span>
            </span>
            <a href="../" class="inline-flex items-center gap-2 bg-card hover:bg-brand/20 text-brand border border-brand/40 px-3 py-1.5 rounded-lg transition mobile-full sm:w-auto">
              <i class="fa fa-external-link responsive-icon"></i> 
              <span class="responsive-text">عرض الموقع</span>
            </a>
          </div>
        </div>
      </div>
      <?php
        $lockPath = __DIR__ . '/../maintenance.lock';
        $maintenanceOn = file_exists($lockPath);
      ?>
      <div class="max-w-6xl mx-auto px-2 sm:px-4 pb-3 sm:pb-4">
        <?php if (!empty($_SESSION['admin_flash'])): ?>
          <div class="bg-emerald-600/20 border border-emerald-500/40 text-emerald-300 px-3 sm:px-4 py-2 rounded-lg mb-2 responsive-text">
            <?php echo htmlspecialchars($_SESSION['admin_flash']); unset($_SESSION['admin_flash']); ?>
          </div>
        <?php endif; ?>
        <form method="post" class="flex flex-col sm:flex-row items-start sm:items-center gap-3 bg-card border border-white/10 rounded-xl p-3 responsive-padding">
          <input type="hidden" name="toggle_maintenance" value="1">
          <div class="flex items-center gap-2 text-sm responsive-gap">
            <i class="fa fa-wrench <?php echo $maintenanceOn ? 'text-red-400' : 'text-emerald-400'; ?> responsive-icon"></i>
            <span class="responsive-text">وضع الصيانة: </span>
            <strong class="<?php echo $maintenanceOn ? 'text-red-400' : 'text-emerald-400'; ?> responsive-text">
              <?php echo $maintenanceOn ? 'مفعل' : 'متوقف'; ?>
            </strong>
          </div>
          <button type="submit" class="w-full sm:w-auto sm:ml-auto inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-white/10 <?php echo $maintenanceOn ? 'bg-red-600/30 hover:bg-red-600/40 text-red-200' : 'bg-brand/20 hover:bg-brand/30 text-brand'; ?> responsive-gap">
            <i class="fa <?php echo $maintenanceOn ? 'fa-stop' : 'fa-play'; ?> responsive-icon"></i>
            <span class="responsive-text"><?php echo $maintenanceOn ? 'إيقاف' : 'تفعيل'; ?></span>
          </button>
        </form>
      </div>
    </header>

    <nav class="max-w-6xl mx-auto px-2 sm:px-4 mt-3 sm:mt-4" role="navigation" aria-label="شريط التنقل الإداري">
      <ul class="flex flex-wrap gap-1 sm:gap-2">
        <li class="flex-1 sm:flex-none">
          <a class="inline-flex items-center justify-center gap-1 sm:gap-2 px-2 sm:px-4 py-2 rounded-xl bg-brand text-white responsive-gap mobile-text-sm sm:text-base focusable" href="index.php" aria-current="page">
            <i class="fa fa-dashboard responsive-icon"></i> 
            <span class="responsive-text">الرئيسية</span>
          </a>
        </li>
        <li class="flex-1 sm:flex-none">
          <a class="inline-flex items-center justify-center gap-1 sm:gap-2 px-2 sm:px-4 py-2 rounded-xl bg-card hover:bg-card/80 border border-white/10 responsive-gap mobile-text-sm sm:text-base focusable" href="articles.php" aria-current="false">
            <i class="fa fa-file-text responsive-icon"></i> 
            <span class="responsive-text">المقالات</span>
          </a>
        </li>
        <li class="flex-1 sm:flex-none">
          <a class="inline-flex items-center justify-center gap-1 sm:gap-2 px-2 sm:px-4 py-2 rounded-xl bg-card hover:bg-card/80 border border-white/10 responsive-gap mobile-text-sm sm:text-base focusable" href="users.php" aria-current="false">
            <i class="fa fa-users responsive-icon"></i> 
            <span class="responsive-text">المستخدمون</span>
          </a>
        </li>
        <li class="flex-1 sm:flex-none">
          <a class="inline-flex items-center justify-center gap-1 sm:gap-2 px-2 sm:px-4 py-2 rounded-xl bg-card hover:bg-card/80 border border-white/10 responsive-gap mobile-text-sm sm:text-base focusable" href="notifications.php" aria-current="false">
            <i class="fa fa-bell responsive-icon"></i> 
            <span class="responsive-text">الإشعارات</span>
          </a>
        </li>
        <li class="flex-1 sm:flex-none">
          <a class="inline-flex items-center justify-center gap-1 sm:gap-2 px-2 sm:px-4 py-2 rounded-xl bg-card hover:bg-card/80 border border-white/10 responsive-gap mobile-text-sm sm:text-base focusable" href="export.php" aria-current="false">
            <i class="fa fa-download responsive-icon"></i> 
            <span class="responsive-text">تصدير البيانات</span>
          </a>
        </li>
        <li class="flex-1 sm:flex-none">
          <a class="inline-flex items-center justify-center gap-1 sm:gap-2 px-2 sm:px-4 py-2 rounded-xl bg-card hover:bg-card/80 border border-white/10 responsive-gap mobile-text-sm sm:text-base focusable" href="sitemap.php" aria-current="false">
            <i class="fa fa-sitemap responsive-icon"></i> 
            <span class="responsive-text">Sitemap</span>
          </a>
        </li>
      </ul>
    </nav>

    <main class="max-w-6xl mx-auto px-2 sm:px-4 mt-4 sm:mt-6 space-y-4 sm:space-y-6">
      <section class="grid grid-cols-1 xs:grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-3">
        <div class="bg-card rounded-2xl p-3 sm:p-4 flex items-center gap-2 sm:gap-3 shadow-xl card-hover border-contrast">
          <i class="fa fa-television text-xl sm:text-2xl text-brand responsive-icon"></i>
          <div class="min-w-0 flex-1">
            <div class="text-white/80 responsive-text">الأنميات</div>
            <div class="text-lg sm:text-2xl font-bold responsive-text"><?php echo number_format($stats['animes']); ?></div>
          </div>
        </div>
        <div class="bg-card rounded-2xl p-3 sm:p-4 flex items-center gap-2 sm:gap-3 shadow-xl card-hover border-contrast">
          <i class="fa fa-play-circle text-xl sm:text-2xl text-brand responsive-icon"></i>
          <div class="min-w-0 flex-1">
            <div class="text-white/80 responsive-text">الحلقات</div>
            <div class="text-lg sm:text-2xl font-bold responsive-text"><?php echo number_format($stats['episodes']); ?></div>
          </div>
        </div>
        <div class="bg-card rounded-2xl p-3 sm:p-4 flex items-center gap-2 sm:gap-3 shadow-xl card-hover border-contrast">
          <i class="fa fa-file-text text-xl sm:text-2xl text-brand responsive-icon"></i>
          <div class="min-w-0 flex-1">
            <div class="text-white/80 responsive-text">المقالات</div>
            <div class="text-lg sm:text-2xl font-bold responsive-text"><?php echo number_format($stats['articles']); ?></div>
          </div>
        </div>
        <div class="bg-card rounded-2xl p-3 sm:p-4 flex items-center gap-2 sm:gap-3 shadow-xl card-hover border-contrast">
          <i class="fa fa-users text-xl sm:text-2xl text-brand responsive-icon"></i>
          <div class="min-w-0 flex-1">
            <div class="text-white/80 responsive-text">المستخدمون</div>
            <div class="text-lg sm:text-2xl font-bold responsive-text"><?php echo number_format($stats['users']); ?></div>
          </div>
        </div>
      </section>

      <section class="bg-card rounded-2xl p-3 sm:p-4 shadow-xl card-hover border-contrast">
        <h2 class="mb-3 text-base sm:text-lg font-semibold flex items-center gap-2 responsive-gap">
          <i class="fa fa-bolt text-brand responsive-icon"></i> 
          <span class="responsive-text">النشاط الأخير</span>
        </h2>
        <div class="divide-y divide-white/5">
          <?php foreach ($activities as $act): ?>
          <div class="py-2 sm:py-3 flex items-start gap-2 sm:gap-3">
            <i class="fa fa-<?php echo htmlspecialchars($act['icon']); ?> text-brand mt-0.5 responsive-icon"></i>
            <div class="min-w-0 flex-1">
              <strong class="block responsive-text"><?php echo htmlspecialchars($act['title']); ?></strong>
              <div class="text-xs sm:text-sm text-white/60 responsive-text"><?php echo htmlspecialchars($act['description']); ?> • <?php echo htmlspecialchars($act['time']); ?></div>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if ($lastAnime): ?>
          <div class="py-2 sm:py-3 flex items-start gap-2 sm:gap-3">
            <i class="fa fa-plus text-brand mt-0.5 responsive-icon"></i>
            <div class="min-w-0 flex-1">
              <strong class="block responsive-text">آخر أنمي تم إضافته</strong>
              <div class="text-xs sm:text-sm text-white/60 responsive-text"><?php echo htmlspecialchars($lastAnime['title']); ?> (<?php echo htmlspecialchars($lastAnime['source']); ?>)</div>
            </div>
          </div>
          <?php endif; ?>
          <?php if ($lastEpisode): ?>
          <div class="py-2 sm:py-3 flex items-start gap-2 sm:gap-3">
            <i class="fa fa-play-circle text-brand mt-0.5 responsive-icon"></i>
            <div class="min-w-0 flex-1">
              <strong class="block responsive-text">آخر حلقة تمت إضافتها</strong>
              <div class="text-xs sm:text-sm text-white/60 responsive-text"><?php echo htmlspecialchars($lastEpisode['anime_title']); ?> — حلقة <?php echo htmlspecialchars($lastEpisode['episode_str']); ?></div>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </section>
    </main>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flowbite@2.5.1/dist/flowbite.min.js"></script>
  </body>
</html>


