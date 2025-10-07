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
	// جلب معلومات الأنمي من ملفات JSON
	$animeName = extractAnimeNameFromUrl($_SERVER['REQUEST_URI']);
	$animeData = null;
	
	// جلب البيانات من ملفات JSON
	if ($animeName) {
		// محاولة البحث المطابق الدقيق أولاً
		$animeData = getAnimeFromJSON($animeName);
		
		// إذا لم توجد، جرب البحث المرن
		if (!$animeData) {
			$animeData = findAnimeInJSON($animeName);
		}
	}
	
	// إذا لم توجد بالاسم، جرب البحث بالـ ID
	if (!$animeData && isset($_GET['id'])) {
		$animeData = findAnimeById($_GET['id']);
	}
	
	// إنشاء عنوان ووصف SEO محسن
	$seoTitle = generateAnimeSEOTitle($animeData, $animeName);
	$seoDescription = generateAnimeSEODescription($animeData, $animeName);
	
	// البيانات الإضافية
	$animeImage = $animeData['image'] ?? 'images/thumbnail-default-category.png';
	$animeType = $animeData['type'] ?? 'TV';
	$animeStatus = $animeData['status'] ?? 'غير متوفر';
	$animeEpisodes = $animeData['episodes_count'] ?? 0;
	$animeDuration = $animeData['duration'] ?? 'غير متوفر';
	$animeRating = $animeData['rating'] ?? 'غير متوفر';
	$animeSeason = $animeData['season'] ?? 'غير متوفر';
	$animeSource = $animeData['source'] ?? 'غير متوفر';
	$animeYear = $animeData['year'] ?? 'غير متوفر';
	
	// إنشاء URL المطلق
	$cleanUri = cleanPath($_SERVER['REQUEST_URI']);
	$animeUrl = getSiteUrl($cleanUri);
	
	// تنظيف النصوص للـ SEO
	$cleanTitle = cleanSEOText($seoTitle);
	$cleanDescription = cleanSEOText($seoDescription, 160);
	$seoKeywords = 'انمي, مشاهدة انمي, انمي عربي, انمي مترجم, ' . ($animeData['title'] ?? $animeName ?? 'انمي') . ', DaVYANimE';
	
	// إضافة معلومات إضافية للكلمات المفتاحية
	if ($animeType !== 'TV') {
		$seoKeywords .= ', ' . $animeType;
	}
	if (is_int($animeYear) && $animeYear > 1900) {
		$seoKeywords .= ', انمي ' . $animeYear;
	}
	?>
	<title><?php echo htmlspecialchars($cleanTitle); ?></title>
	<meta name="description" content="<?php echo htmlspecialchars($cleanDescription); ?>">
	<meta name="keywords" content="<?php echo htmlspecialchars($seoKeywords); ?>">
	<meta name="author" content="DaVYANimE - انمي ديفي">
	<meta name="robots" content="index, follow">
	<meta name="googlebot" content="index, follow">
	
	<!-- Open Graph / Facebook -->
	<meta property="og:type" content="video.tv_show">
	<meta property="og:url" content="<?php echo htmlspecialchars($animeUrl); ?>">
	<meta property="og:title" content="<?php echo htmlspecialchars($cleanTitle); ?>">
	<meta property="og:description" content="<?php echo htmlspecialchars($cleanDescription); ?>">
	<meta property="og:image" content="<?php echo htmlspecialchars(getSiteUrl($animeImage)); ?>">
	<meta property="og:site_name" content="DaVYANimE - انمي ديفي">
	<meta property="og:locale" content="ar_AR">
	<?php if ($animeType): ?>
	<meta property="video:type" content="<?php echo htmlspecialchars($animeType); ?>">
	<?php endif; ?>
	<?php if ($animeEpisodes > 0): ?>
	<meta property="video:episode_count" content="<?php echo $animeEpisodes; ?>">
	<?php endif; ?>
	
	<!-- Twitter -->
	<meta property="twitter:card" content="summary_large_image">
	<meta property="twitter:url" content="<?php echo htmlspecialchars($animeUrl); ?>">
	<meta property="twitter:title" content="<?php echo htmlspecialchars($cleanTitle); ?>">
	<meta property="twitter:description" content="<?php echo htmlspecialchars($cleanDescription); ?>">
	<meta property="twitter:image" content="<?php echo htmlspecialchars(getSiteUrl($animeImage)); ?>">
	
	<!-- Additional SEO -->
	<link rel="canonical" href="<?php echo htmlspecialchars($animeUrl); ?>">
	
	<!-- JSON-LD Structured Data -->
	<?php
		$structured = [
			'@context' => 'https://schema.org',
			'@type' => 'TVSeries',
			'name' => $cleanTitle,
			'description' => $cleanDescription,
			'image' => getSiteUrl($animeImage),
			'url' => $animeUrl,
			'genre' => $animeType,
			'inLanguage' => 'ar',
			'provider' => [
				'@type' => 'Organization',
				'name' => 'DaVYANimE',
				'url' => getSiteUrl()
			]
		];
		if (is_int($animeEpisodes) && $animeEpisodes > 0) {
			$structured['numberOfEpisodes'] = $animeEpisodes;
		}
		if (is_int($animeYear) && $animeYear > 1900) {
			$structured['datePublished'] = (string)$animeYear;
		}
	?>
	<script type="application/ld+json"><?php echo json_encode($structured, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); ?></script>
	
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

	<div class="page-content-container content" style="background-color:#0F121E; background-image: url('images/background-1.png'); background-size: cover; background-position: center; background-repeat: no-repeat;">
		<div class="container">
			<div class="anime-info-container">
				<div class="row">
					<div class="anime-info-right">
						<div class="anime-thumbnail">
							<div class="thumbnail">
								<img id="animePoster" src="images/thumbnail-default-category.png" alt="Anime Poster" onerror="this.src='images/thumbnail-default-category.png'" />
							</div>
						</div>
					</div>
					<div class="anime-info-left">
						<div class="anime-details">
							<h1 class="anime-details-title" style="color:#fff;">عنوان الأنمي</h1>
							<ul class="anime-genres">
								<li><a href="#">أكشن</a></li>
								<li><a href="#">مغامرات</a></li>
								<li><a href="#">خيال</a></li>
							</ul>
							<p class="anime-story" style="color:#ddd;">وصف الأنمي يظهر هنا. هذا نص تجريبي يوضح مكان ظهور القصة/الملخص الخاص بالأنمي.</p>
							<div class="anime-info" style="color:#ccc;">
								<span>الحالة: يعرض الان</span> | 
								<span>النوع: TV</span> | 
								<span>عدد الحلقات: غير معروف</span>
							</div>
							<div class="anime-external-links">
								<a href="#" class="anime-trailer">مشاهدة العرض الدعائي</a>
								<a href="#" class="anime-mal">صفحة MAL</a>
							</div>
						</div>
					</div>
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
	<script src="assets/js/anime-page.js"></script>
	<script>(function(s){s.dataset.zone='9717298',s.src='https://al5sm.com/tag.min.js'})([document.documentElement, document.body].filter(Boolean).pop().appendChild(document.createElement('script')))</script>
</body>
</html>
