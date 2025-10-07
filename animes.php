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
	// جلب نوع الفلتر من URL
	$filter = isset($_GET['filter']) ? trim($_GET['filter']) : '';
	$pageTitle = 'قائمة الانمي';
	$pageDescription = 'شاهد جميع الأنمي المترجمة بجودة عالية في موقع انمي ديفي';
	$cleanUri = cleanPath($_SERVER['REQUEST_URI']);
	$pageUrl = getSiteUrl($cleanUri);
	
	// تحديد العنوان والوصف حسب الفلتر
	switch ($filter) {
		case 'airing':
			$pageTitle = ' يعرض الآن';
			$pageDescription = 'شاهد أحدث الأنمي التي تعرض حالياً مترجمة بالعربية بجودة عالية';
			break;
		case 'movies':
			$pageTitle = 'أفلام الأنمي';
			$pageDescription = 'شاهد أفضل أفلام الأنمي المترجمة بالعربية بجودة عالية';
			break;
		case 'completed':
			$pageTitle = 'الأنمي المكتملة';
			$pageDescription = 'شاهد الأنمي المكتملة مترجمة بالعربية بجودة عالية';
			break;
		default:
			$pageTitle = 'قائمة الانمي';
			$pageDescription = 'شاهد جميع الأنمي المترجمة بجودة عالية في موقع انمي ديفي';
			break;
	}
	
	// تنظيف النصوص للـ SEO
	$seoTitle = cleanSEOText($pageTitle);
	$seoDescription = cleanSEOText($pageDescription, 160);
	
	// كلمات مفتاحية متقدمة حسب الفلتر
	$currentYear = date('Y');
	$nextYear = $currentYear + 1;
	
	$baseKeywords = 'انمي, مشاهدة انمي, انمي عربي, انمي مترجم, انمي اونلاين, انمي مجاني, انمي HD, انمي بجودة عالية, انمي مدبلج, انمي ياباني, انمي كوري, انمي صيني, انمي اكشن, انمي دراما, انمي نارونو, انمي ون بيس, انمي مترجم عربي, انمي مدبلج عربي, انمي ياباني مترجم, انمي كوري مترجم, انمي صيني مترجم, انمي اكشن مترجم, انمي دراما مترجم, انمي نارونو مترجم, انمي ون بيس مترجم, انمي اكشن عربي, انمي دراما عربي, انمي نارونو عربي, انمي ون بيس عربي, انمي اكشن مجاني, انمي دراما مجاني, انمي نارونو مجاني, انمي ون بيس مجاني, انمي اكشن اون لاين, انمي دراما اون لاين, انمي نارونو اون لاين, انمي ون بيس اون لاين, انمي اكشن HD, انمي دراما HD, انمي نارونو HD, انمي ون بيس HD, انمي اكشن بجودة عالية, انمي دراما بجودة عالية, انمي نارونو بجودة عالية, انمي ون بيس بجودة عالية, انمي اكشن ياباني, انمي دراما ياباني, انمي نارونو ياباني, انمي ون بيس ياباني, انمي اكشن مترجم عربي, انمي دراما مترجم عربي, انمي نارونو مترجم عربي, انمي ون بيس مترجم عربي, انمي اكشن مدبلج, انمي دراما مدبلج, انمي نارونو مدبلج, انمي ون بيس مدبلج, انمي اكشن مجاني مترجم, انمي دراما مجاني مترجم, انمي نارونو مجاني مترجم, انمي ون بيس مجاني مترجم, انمي اكشن مجاني عربي, انمي دراما مجاني عربي, انمي نارونو مجاني عربي, انمي ون بيس مجاني عربي, انمي اكشن مجاني HD, انمي دراما مجاني HD, انمي نارونو مجاني HD, انمي ون بيس مجاني HD, انمي اكشن مجاني بجودة عالية, انمي دراما مجاني بجودة عالية, انمي نارونو مجاني بجودة عالية, انمي ون بيس مجاني بجودة عالية, انمي اكشن مجاني ياباني, انمي دراما مجاني ياباني, انمي نارونو مجاني ياباني, انمي ون بيس مجاني ياباني, انمي اكشن مجاني مترجم عربي, انمي دراما مجاني مترجم عربي, انمي نارونو مجاني مترجم عربي, انمي ون بيس مجاني مترجم عربي, انمي اكشن مجاني مدبلج, انمي دراما مجاني مدبلج, انمي نارونو مجاني مدبلج, انمي ون بيس مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني';
	
	// إضافة كلمات مفتاحية حسب الفلتر
	switch ($filter) {
		case 'airing':
			$seoKeywords = $baseKeywords . ', انمي يعرض الان, انمي جديد, انمي ' . $currentYear . ', انمي ' . $nextYear . ', انمي اكشن يعرض الان, انمي دراما يعرض الان, انمي نارونو يعرض الان, انمي ون بيس يعرض الان, انمي اكشن جديد, انمي دراما جديد, انمي نارونو جديد, انمي ون بيس جديد, انمي اكشن ' . $currentYear . ', انمي دراما ' . $currentYear . ', انمي نارونو ' . $currentYear . ', انمي ون بيس ' . $currentYear . ', انمي اكشن ' . $nextYear . ', انمي دراما ' . $nextYear . ', انمي نارونو ' . $nextYear . ', انمي ون بيس ' . $nextYear;
			break;
		case 'movies':
			$seoKeywords = $baseKeywords . ', افلام انمي, انمي فيلم, انمي سينما, افلام انمي مترجم, افلام انمي عربي, افلام انمي مجاني, افلام انمي HD, افلام انمي بجودة عالية, افلام انمي ياباني, افلام انمي كوري, افلام انمي صيني, افلام انمي مترجم عربي, افلام انمي مدبلج, افلام انمي مجاني مترجم, افلام انمي مجاني عربي, افلام انمي مجاني HD, افلام انمي مجاني بجودة عالية, افلام انمي مجاني ياباني, افلام انمي مجاني مترجم عربي, افلام انمي مجاني مدبلج';
			break;
		case 'completed':
			$seoKeywords = $baseKeywords . ', انمي مكتمل, انمي انتهى, انمي مكتمل مترجم, انمي مكتمل عربي, انمي مكتمل مجاني, انمي مكتمل HD, انمي مكتمل بجودة عالية, انمي مكتمل ياباني, انمي مكتمل كوري, انمي مكتمل صيني, انمي مكتمل مترجم عربي, انمي مكتمل مدبلج, انمي مكتمل مجاني مترجم, انمي مكتمل مجاني عربي, انمي مكتمل مجاني HD, انمي مكتمل مجاني بجودة عالية, انمي مكتمل مجاني ياباني, انمي مكتمل مجاني مترجم عربي, انمي مكتمل مجاني مدبلج';
			break;
		default:
			$seoKeywords = $baseKeywords;
			break;
	}
	?>
	<title><?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE</title>
	<meta name="description" content="<?php echo htmlspecialchars($seoDescription); ?>">
	<meta name="keywords" content="<?php echo htmlspecialchars($seoKeywords); ?>">
	<meta name="author" content="DaVYANimE - انمي ديفي">
	<meta name="robots" content="index, follow">
	<meta name="googlebot" content="index, follow">
	
	<!-- Open Graph / Facebook -->
	<meta property="og:type" content="website">
	<meta property="og:url" content="<?php echo htmlspecialchars($pageUrl); ?>">
	<meta property="og:title" content="<?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE">
	<meta property="og:description" content="<?php echo htmlspecialchars($seoDescription); ?>">
	<meta property="og:image" content="<?php echo htmlspecialchars(getSiteUrl('images/thumbnail-default-category.png')); ?>">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">
	<meta property="og:image:alt" content="DaVYANimE - موقع انمي ديفي">
	<meta property="og:site_name" content="DaVYANimE - انمي ديفي">
	<meta property="og:locale" content="ar_SA">
	<meta property="og:locale:alternate" content="en_US">
	<meta property="article:author" content="DaVYANimE">
	<meta property="article:section" content="انمي">
	<meta property="article:tag" content="<?php echo htmlspecialchars($seoKeywords); ?>">
	
	<!-- Twitter -->
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:url" content="<?php echo htmlspecialchars($pageUrl); ?>">
	<meta name="twitter:title" content="<?php echo htmlspecialchars($seoTitle); ?> - DaVYANimE">
	<meta name="twitter:description" content="<?php echo htmlspecialchars($seoDescription); ?>">
	<meta name="twitter:image" content="<?php echo htmlspecialchars(getSiteUrl('images/thumbnail-default-category.png')); ?>">
	<meta name="twitter:image:alt" content="DaVYANimE - موقع انمي ديفي">
	<meta name="twitter:site" content="@DaVYANimE">
	<meta name="twitter:creator" content="@EgyptianHokage">
	<meta name="twitter:domain" content="hokage.shop">
	
	<!-- Additional SEO -->
	<link rel="canonical" href="<?php echo htmlspecialchars($pageUrl); ?>">
	
	<!-- JSON-LD Structured Data -->
	<script type="application/ld+json">
	{
		"@context": "https://schema.org",
		"@type": "CollectionPage",
		"name": "<?php echo htmlspecialchars($seoTitle); ?>",
		"description": "<?php echo htmlspecialchars($seoDescription); ?>",
		"url": "<?php echo htmlspecialchars($pageUrl); ?>",
		"inLanguage": "ar",
		"dateModified": "<?php echo date('c'); ?>",
		"mainEntity": {
			"@type": "ItemList",
			"name": "<?php echo htmlspecialchars($seoTitle); ?>",
			"description": "<?php echo htmlspecialchars($seoDescription); ?>"
		},
		"breadcrumb": {
			"@type": "BreadcrumbList",
			"itemListElement": [
				{
					"@type": "ListItem",
					"position": 1,
					"name": "الرئيسية",
					"item": "<?php echo getSiteUrl(); ?>"
				},
				{
					"@type": "ListItem",
					"position": 2,
					"name": "<?php echo htmlspecialchars($seoTitle); ?>",
					"item": "<?php echo htmlspecialchars($pageUrl); ?>"
				}
			]
		},
		"provider": {
			"@type": "Organization",
			"name": "DaVYANimE",
			"url": "<?php echo getSiteUrl(); ?>",
			"logo": {
				"@type": "ImageObject",
				"url": "<?php echo getSiteUrl('images/logo.png'); ?>"
			},
			"sameAs": [
				"https://t.me/EgyptianHokage",
				"https://youtube.com/@khaled-egyptianhokage"
			]
		},
		"potentialAction": {
			"@type": "SearchAction",
			"target": "<?php echo getSiteUrl('search.php?s={search_term_string}'); ?>",
			"query-input": "required name=search_term_string"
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
						<li><a href="animes.php">قائمة الانمي</a></li>
						<li><a href="animes.php?filter=airing"> يعرض الآن</a></li>
						<li><a href="animes.php?filter=movies">أفلام الأنمي</a></li>
						<li><a href="blog.php">المدونة</a></li>
						<li><a href="#">اتصل بنا</a></li>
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
			<h3 id="pageHeading"><?php echo htmlspecialchars($seoTitle); ?></h3>
		</div>
	</div>

	<div class="page-content-container content" style="background-color:#0F121E; background-image: url('images/background-1.png'); background-size: cover; background-position: center; background-repeat: no-repeat;">
		<div class="container">
			<div class="main-widget">
				<div class="main-didget-head" style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
		
				</div>
				<div class="main-widget-body" style="margin-top: 30px;">
					<div id="resultsGrid" class="row display-flex"></div>
					<div id="infiniteSentinel" style="height:1px;width:100%"></div>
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
	<script src="assets/js/animes-page.js"></script>
	<script>(function(s){s.dataset.zone='9717298',s.src='https://al5sm.com/tag.min.js'})([document.documentElement, document.body].filter(Boolean).pop().appendChild(document.createElement('script')))</script>
</body>
</html>
