    <?php
session_start();
require_once 'functions.php';
?><!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php
	// استخدام الدوال المتقدمة للـ SEO
	$seoData = generateHomeSEO();
	
	// استخراج البيانات
	$cleanTitle = $seoData['title'];
	$cleanDescription = $seoData['description'];
	$cleanKeywords = $seoData['keywords'];
	$pageUrl = $seoData['url'];
	$openGraph = $seoData['openGraph'];
	$twitterCards = $seoData['twitterCards'];
	$jsonld = $seoData['jsonld'];
	?>
	<title><?php echo htmlspecialchars($cleanTitle); ?></title>
	<meta name="description" content="<?php echo htmlspecialchars($cleanDescription); ?>">
	<meta name="keywords" content="<?php echo htmlspecialchars($cleanKeywords); ?>">
	<meta name="author" content="DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين">
	<meta name="robots" content="index, follow">
	<meta name="googlebot" content="index, follow">
	<link rel="canonical" href="<?php echo htmlspecialchars($pageUrl); ?>">
	
	<!-- Open Graph Meta Tags -->
	<?php foreach ($openGraph as $property => $content): ?>
	<meta property="<?php echo htmlspecialchars($property); ?>" content="<?php echo htmlspecialchars($content); ?>">
	<?php endforeach; ?>
	
	<!-- Twitter Card Meta Tags -->
	<?php foreach ($twitterCards as $name => $content): ?>
	<meta name="<?php echo htmlspecialchars($name); ?>" content="<?php echo htmlspecialchars($content); ?>">
	<?php endforeach; ?>
	
	<!-- JSON-LD Structured Data -->
	<script type="application/ld+json">
	<?php echo $jsonld; ?>
	</script>
	<link rel="shortcut icon" href="favicon.ico" type="favicon.png">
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

    <div class="anime-slider-section" style="background-color: #161B2A;">
        <div class="owl-carousel owl-theme owl-carousel-lucodeia-slider" id="animeSlider">
            <!-- سيتم إضافة المحتوى الديناميكي هنا من JavaScript -->
        </div>
    </div>
	<!-- Pinned Animes Section below slider -->
    <div class="page-content-container content" style="background-color: #161B2A;">
        <div class="container">
            <div class="main-widget">
                <div class="main-didget-head" style="padding-top: 20px;">
                    <h3 style="background-color: #00ACC1; color: white; padding: 10px 20px; border-radius: 25px; display: inline-block; margin: 0;">الأنميات المثبتة</h3>
                </div>
                <div class="main-widget-body" style="margin-top: 20px;">
                    <div class="owl-carousel owl-animes" id="pinned-animes">
                        <!-- سيتم إضافة المحتوى الديناميكي هنا من JavaScript -->
                    </div>
                </div>
            </div>
        </div>
    </div>
	<div class="content" style="background-color:#0F121E;">
		<div class="triangle-down" style="border-top:45px solid #161B2A"></div>
	</div>
	<div class="page-content-container content" style="background-color: #0F121E;">
		<div class="container">
			<div class="main-widget">
				<div class="main-didget-head">
					<h3 style="background-color: #00ACC1; color: white; padding: 10px 20px; border-radius: 25px; display: inline-block; margin: 0;">آخر الحلقات المضافة</h3>
				</div>
				<div class="main-widget-body" style="margin-top: 20px;">
					<div class="owl-carousel owl-latest-episodes" id="latest-episodes">
						<!-- سيتم إضافة المحتوى الديناميكي هنا من JavaScript -->
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="content" style="background-color:#161B2A;">
		<div class="triangle-down" style="border-top:45px solid #0F121E"></div>
	</div>

	<!-- Most Watched Section -->
	<div class="page-content-container content" style="background-color: #161B2A;">
		<div class="container">
			<div class="main-widget">
				<div class="main-didget-head">
					<h3 style="background-color: #00ACC1; color: white; padding: 10px 20px; border-radius: 25px; display: inline-block; margin: 0;">أكثر أنميات الموسم مشاهدة</h3>
				</div>
				<div class="main-widget-body" style="margin-top: 20px;">
					<div class="owl-carousel owl-animes" id="most-watched">
						<!-- سيتم إضافة المحتوى الديناميكي هنا من JavaScript -->
					</div>
				</div>
			</div>
		</div>
	</div>

	<div class="content" style="background-color:#0F121E;">
		<div class="triangle-down" style="border-top:45px solid #161B2A"></div>
	</div>

	<!-- Most Popular Anime Section -->
	<div class="page-content-container content" style="background-color: #0F121E;">
		<div class="container">
			<div class="main-widget">
				<div class="main-didget-head">
					<h3 style="background-color: #00ACC1; color: white; padding: 10px 20px; border-radius: 25px; display: inline-block; margin: 0;">أكثر الأنميات مشاهدة</h3>
				</div>
				<div class="main-widget-body" style="margin-top: 20px;">
					<div class="owl-carousel owl-animes" id="most-popular">
						<!-- سيتم إضافة المحتوى الديناميكي هنا من JavaScript -->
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

	<script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
	<script src="js/bootstrap.min.js"></script>
	<script src="plugins/owlcarousel/owl.carousel.min.js"></script>
	<script src="assets/js/all_images.js"></script>
	<script src="assets/js/anime-image-loader.js"></script>
	<script src="assets/js/app.js"></script>
	<script src="js/notifications.js"></script>
	<script>(function(s){s.dataset.zone='9717298',s.src='https://al5sm.com/tag.min.js'})([document.documentElement, document.body].filter(Boolean).pop().appendChild(document.createElement('script')))</script>
	
</body>
</html>
