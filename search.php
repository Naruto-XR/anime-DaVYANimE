<?php
session_start();
require_once 'functions.php';
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php
    // جلب كلمة البحث من URL
    $searchQuery = isset($_GET['s']) ? trim($_GET['s']) : '';
    $searchTitle = 'نتائج البحث';
    $searchDescription = 'ابحث عن الأنمي المفضل لديك في موقع انمي ديفي';
    $cleanUri = cleanPath($_SERVER['REQUEST_URI']);
    $searchUrl = getSiteUrl($cleanUri);
    
    if (!empty($searchQuery)) {
        $searchTitle = 'نتائج البحث عن: ' . htmlspecialchars($searchQuery);
        $searchDescription = 'نتائج البحث عن ' . htmlspecialchars($searchQuery) . ' في موقع انمي ديفي - شاهد أحدث الأنمي بجودة عالية';
    }
    
    // تنظيف النصوص للـ SEO
    $seoTitle = cleanSEOText($searchTitle);
    $seoDescription = cleanSEOText($searchDescription, 160);
    $seoKeywords = 'بحث انمي, انمي عربي, انمي مترجم, انمي اونلاين';
    if (!empty($searchQuery)) {
        $seoKeywords .= ', ' . htmlspecialchars($searchQuery);
    }
    $seoKeywords .= ', DaVYANimE';
    ?>
    <title><?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE</title>
    <meta name="description" content="<?php echo htmlspecialchars($seoDescription); ?>">
    <meta name="keywords" content="<?php echo htmlspecialchars($seoKeywords); ?>">
    <meta name="author" content="DaVYANimE - انمي ديفي">
    <meta name="robots" content="index, follow">
    <meta name="googlebot" content="index, follow">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo htmlspecialchars($searchUrl); ?>">
    <meta property="og:title" content="<?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE">
    <meta property="og:description" content="<?php echo htmlspecialchars($seoDescription); ?>">
    <meta property="og:image" content="<?php echo htmlspecialchars(getSiteUrl('images/thumbnail-default-category.png')); ?>">
    <meta property="og:site_name" content="DaVYANimE - انمي ديفي">
    <meta property="og:locale" content="ar_AR">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?php echo htmlspecialchars($searchUrl); ?>">
    <meta property="twitter:title" content="<?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE">
    <meta property="twitter:description" content="<?php echo htmlspecialchars($seoDescription); ?>">
    <meta property="twitter:image" content="<?php echo htmlspecialchars(getSiteUrl('images/thumbnail-default-category.png')); ?>">
    
    <!-- Additional SEO -->
    <link rel="canonical" href="<?php echo htmlspecialchars($searchUrl); ?>">
    
    <!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    {
        "@context": "https://schema.org",
        "@type": "SearchResultsPage",
        "name": "<?php echo htmlspecialchars($seoTitle); ?>",
        "description": "<?php echo htmlspecialchars($seoDescription); ?>",
        "url": "<?php echo htmlspecialchars($searchUrl); ?>",
        "mainEntity": {
            "@type": "ItemList",
            "name": "نتائج البحث عن الأنمي"
        },
        "provider": {
            "@type": "Organization",
            "name": "DaVYANimE",
            "url": "<?php echo getSiteUrl(); ?>"
        }
    }
    </script>
    
    <link rel="icon" type="image/png" href="Favicon.png">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="plugins/owlcarousel/owl.carousel.min.css">
    <link rel="stylesheet" href="plugins/owlcarousel/owl.theme.default.min.css">
    <link rel="stylesheet" href="css/fonts.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="header-navbar">
        <div class="container header-navbar-container">
            <div class="row">
                <div class="col-md-3 col-sm-12 col-no-padding-left">
                    <div class="logo">
                        <a href="./"><img src="images/logo.png" alt="Logo" /></a>
                    </div>
                </div>
                <div class="col-md-6 col-sm-12 col-no-padding">
                    <a id="touch-menu" class="mobile-menu" href="#"><i class="fa fa-bars"></i> القائمة</a>
                    <ul class="menu">
                        <li><a href="./">الرئيسية</a></li>
                        <li><a href="animes.php">قائمة الأنمي</a></li>
                        <li><a href="animes.php?filter=airing"> يعرض الآن</a></li>
                        <li><a href="animes.php?filter=movies">أفلام الأنمي</a></li>
                        <li><a href="blog.php">المدونة</a></li>
                        <li><a href="contact.php">اتصل بنا</a></li>
                    </ul>
                </div>
                <div class="col-md-3 col-sm-12">
                    <div class="navbar-buttons">
                        <a id="showSearch" class="btn btn-secondary" href="#"><i class="fa fa-search" aria-hidden="true"></i> البحث</a>
                        <?php if (function_exists('isLoggedIn') && isLoggedIn()): 
                            $currentUser = getCurrentUser();
                            $userAvatar = $currentUser ? $currentUser['avatar'] : 'images/avatar.jpg';
                        ?>
                            <div class="user-avatar-container">
                                <img src="<?php echo htmlspecialchars($userAvatar); ?>" alt="المستخدم" class="user-avatar-icon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                <ul class="dropdown-menu">
                                    <li><a href="profile.php"><i class="fa fa-user" aria-hidden="true"></i> الملف الشخصي</a></li>
                                    <?php if (function_exists('isAdmin') && isAdmin()): ?>
                                    <li role="separator" class="divider"></li>
                                    <li><a href="admin/index.php" target="_blank"><i class="fa fa-cog" aria-hidden="true"></i> لوحة التحكم</a></li>
                                    <?php endif; ?>
                                    <li role="separator" class="divider"></li>
                                    <li><a href="logout.php"><i class="fa fa-sign-out" aria-hidden="true"></i> تسجيل الخروج</a></li>
                                </ul>
                            </div>
                        <?php else: ?>
                            <div class="btn-group">
                                <button type="button" class="btn btn-primary dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false"><i class="fa fa-user-circle-o" aria-hidden="true"></i> الحساب <i class="fa fa-angle-down" aria-hidden="true"></i></button>
                                <ul class="dropdown-menu">
                                    <li><a href="login.php"><i class="fa fa-sign-in" aria-hidden="true"></i> تسجيل الدخول</a></li>
                                    <li role="separator" class="divider"></li>
                                    <li><a href="register.php"><i class="fa fa-user-plus" aria-hidden="true"></i> إنشاء حساب</a></li>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SEARCH CONTENT -->
    <div class="main-section search-content" id="searchContent">
        <div class="row">
            <div class="col-md-1 col-sm-12 col-no-padding-left">
                <a id="hideSearch"><i class="fa fa-times" aria-hidden="true"></i> إغلاق</a>
            </div>
            <div class="col-md-11 col-sm-12 col-no-padding-right">
                <div class="header-search-form">
                    <form action="search.php" method="get">
                        <div class="input-group stylish-input-group">
                            <input type="text" name="s" class="form-control" placeholder="ابحث..." />
                            <span class="input-group-addon">
                                <button type="submit"><span class="fa fa-search"></span></button>
                            </span>
                                        </div>
                    </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>
    <!-- END SEARCH CONTENT -->

    <div class="second-section page-heading-white">
        <div class="container">
            <h3 id="searchTitle"><?php echo htmlspecialchars($seoTitle); ?></h3>
        </div>
    </div>

    <div class="page-content-container content" style="background-color:#0F121E; background-image: url('images/background-1.png'); background-size: cover; background-position: center; background-repeat: no-repeat;">
        <div class="container">
            <div class="main-widget">
                <div class="main-didget-head">
                    <h3 style="background-color: #00ACC1; color: #ffffff; margin-top: 10px;">النتائج</h3>
                </div>
                <div class="main-widget-body">
                    <div id="resultsGrid" class="row display-flex"></div>
                    <div id="noResults" class="no-content-container" style="display:none; text-align:center; width:100%; padding: 20px 0;">
                        <img src="images/no-contents.png" alt="لا توجد نتائج" />
                    </div>
                    <div id="listPager" class="category-pagination-content"></div>
                </div>
            </div>
        </div>
    </div>

    <div class="footer" style="background-color: #0B0D13;">
        <div class="container">
            <div class="row">
                <div class="col-md-4 col-sm-12">
                    <div class="site-copyrights">
                        <p>جميع الحقوق محفوظة لموقع انمي ديفي | <a href="https://t.me/EgyptianHokage" style="color: #00ACC1; text-decoration: none;">DaVYANimE</a></p>
                    </div>
                </div>
                <div class="col-md-4 col-sm-12">
                    <ul class="footer-social">
                        <li><a target="_blank" href="#" class="facebook-share"><i class="fa fa-facebook-square" aria-hidden="true"></i></a></li>
                        <li><a target="_blank" href="#" class="twitter-share"><i class="fa fa-twitter-square" aria-hidden="true"></i></a></li>
                        <li><a target="_blank" href="https://youtube.com/@khaled-egyptianhokage?si=ZT6lypA4s7o8pWBt" class="youtube-share"><i class="fa fa-youtube-square" aria-hidden="true"></i></a></li>
                        <li><a target="_blank" href="#" class="instagram-share"><i class="fa fa-instagram" aria-hidden="true"></i></a></li>
                    </ul>
                </div>
                <div class="col-md-4 col-sm-12">
                    <div class="developer-copyrights">
                        <p>تصميم وتطوير | <a href="https://t.me/EgyptianHokage" style="color: #00ACC1; text-decoration: none;">KHALED AL QADI</a></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js" crossorigin="anonymous"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="plugins/owlcarousel/owl.carousel.min.js"></script>
    <script src="assets/js/all_images.js"></script>
    <script src="assets/js/anime-image-loader.js"></script>
    <script src="js/search.js"></script>
    <script>(function(s){s.dataset.zone='9717298',s.src='https://al5sm.com/tag.min.js'})([document.documentElement, document.body].filter(Boolean).pop().appendChild(document.createElement('script')))</script>
</body>
<!-- search.php styled to match index.php -->
</html>