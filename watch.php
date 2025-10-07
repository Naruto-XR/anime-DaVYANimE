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
	// جلب معلومات الحلقة من ملفات JSON
	$animeName = extractAnimeNameFromUrl($_SERVER['REQUEST_URI']);
	$episodeNumber = isset($_GET['ep']) ? $_GET['ep'] : (isset($_GET['episode']) ? $_GET['episode'] : '1');
	$episodeData = null;
	
	// جلب البيانات من ملفات JSON
	if ($animeName && $episodeNumber) {
		$episodeData = getEpisodeFromJSON($animeName, $episodeNumber);
	}
	
	// البيانات الافتراضية
	$animeTitle = $episodeData['anime_title'] ?? 'اسم الأنمي';
	$episodeNumber = $episodeData['episode_number'] ?? $episodeNumber;
	$episodeDescription = $episodeData['anime_description'] ?? 'شاهد ' . $animeTitle . ' الحلقة ' . $episodeNumber . ' بجودة عالية مع ترجمة عربية';
	$episodeImage = $episodeData['anime_image'] ?? 'images/thumbnail-default-category.png';
	
	// إنشاء عنوان الحلقة
	$fullEpisodeTitle = $animeTitle . ' - ' . $episodeNumber;
	
	// إنشاء URL المطلق
	$cleanUri = cleanPath($_SERVER['REQUEST_URI']);
	$episodeUrl = getSiteUrl($cleanUri);
	
	// تنظيف النصوص للـ SEO
	$seoTitle = cleanSEOText($fullEpisodeTitle);
	$seoDescription = cleanSEOText($episodeDescription, 160);
	$seoKeywords = 'مشاهدة انمي, انمي عربي, انمي مترجم, حلقة انمي, ' . $animeTitle . ', ' . $episodeNumber . ', DaVYANimE';
	?>
	<title><?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين</title>
	<meta name="description" content="<?php echo htmlspecialchars($seoDescription); ?>">
	<meta name="keywords" content="<?php echo htmlspecialchars($seoKeywords); ?>">
	<meta name="author" content="DaVYANimE - انمي ديفي">
	<meta name="robots" content="index, follow">
	<meta name="googlebot" content="index, follow">
	
	<!-- Open Graph / Facebook -->
	<meta property="og:type" content="video.episode">
	<meta property="og:url" content="<?php echo htmlspecialchars($episodeUrl); ?>">
	<meta property="og:title" content="<?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE">
	<meta property="og:description" content="<?php echo htmlspecialchars($seoDescription); ?>">
	<meta property="og:image" content="<?php echo htmlspecialchars(getSiteUrl($episodeImage)); ?>">
	<meta property="og:site_name" content="DaVYANimE - انمي ديفي">
	<meta property="og:locale" content="ar_AR">
	<meta property="video:series" content="<?php echo htmlspecialchars($animeTitle); ?>">
	<meta property="video:episode" content="<?php echo htmlspecialchars($episodeNumber); ?>">
	
	<!-- Twitter -->
	<meta property="twitter:card" content="player">
	<meta property="twitter:url" content="<?php echo htmlspecialchars($episodeUrl); ?>">
	<meta property="twitter:title" content="<?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE">
	<meta property="twitter:description" content="<?php echo htmlspecialchars($seoDescription); ?>">
	<meta property="twitter:image" content="<?php echo htmlspecialchars(getSiteUrl($episodeImage)); ?>">
	
	<!-- Additional SEO -->
	<link rel="canonical" href="<?php echo htmlspecialchars($episodeUrl); ?>">
	
	<!-- JSON-LD Structured Data -->
	<script type="application/ld+json">
	{
		"@context": "https://schema.org",
		"@type": "TVEpisode",
		"name": "<?php echo htmlspecialchars($seoTitle); ?>",
		"description": "<?php echo htmlspecialchars($seoDescription); ?>",
		"image": "<?php echo htmlspecialchars(getSiteUrl($episodeImage)); ?>",
		"url": "<?php echo htmlspecialchars($episodeUrl); ?>",
		"episodeNumber": "<?php echo htmlspecialchars($episodeNumber); ?>",
		"partOfSeries": {
			"@type": "TVSeries",
			"name": "<?php echo htmlspecialchars($animeTitle); ?>"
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
	<link rel="stylesheet" href="css/fonts.css">
	<link rel="stylesheet" href="css/style.css">
	<link rel="stylesheet" href="css/watch.css">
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

	<div class="episode-watch-conteiner content" style="background-image: url('images/background-1.png'); background-size: cover; background-position: center; background-repeat: no-repeat; background-color:#0F121E;">
		<div class="container">
			<div class="episode-watch-head">
				<h2>اسم الأنمي - الحلقة 1</h2>
			</div>
			<div class="videoWrapper">
				<iframe src="" frameborder="0" allowfullscreen style="display:none;"></iframe>
				<div id="posterPlay" style="position:absolute;inset:0;display:flex;align-items:center;justify-content:center;cursor:pointer;">
					<img id="posterImg" src="images/thumbnail-default-category.png" alt="Poster" style="width:100%;height:100%;object-fit:cover;object-position:center;" />
					<span style="position:absolute;width:78px;height:78px;border-radius:50%;background:#00ACC1;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,0,0,.35);">
						<i class="fa fa-play" style="color:#fff;font-size:28px;margin-left:5px;"></i>
					</span>
				</div>
			</div>

			<div class="episode-watch-links">
				<div class="row">
					<div class="col-md-6 col-sm-12">
						<span class="previous-episode"><a href="#"><i class="fa fa-angle-right"></i> الحلقة السابقة</a></span>
					</div>
					<div class="col-md-6 col-sm-12">
						<span class="next-episode"><a href="#">الحلقة التالية <i class="fa fa-angle-left"></i></a></span>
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
	<script src="assets/js/all_images.js"></script>
	<script src="assets/js/anime-image-loader.js"></script>

	<script src="js/watch.js"></script>
</body>
</html>
