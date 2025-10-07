<?php
http_response_code(404);
session_start();
require_once 'functions.php';
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>404 - الصفحة غير موجودة | DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين</title>
	<meta name="description" content="الصفحة التي تبحث عنها غير موجودة. يمكنك العودة للصفحة الرئيسية أو البحث عن الأنمي المطلوب.">
	<meta name="keywords" content="404, صفحة غير موجودة, انمي, مشاهدة انمي, تحميل انمي">
	<meta name="robots" content="noindex, nofollow">
	<link rel="icon" type="image/png" href="Favicon.png">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/fonts.css">
	<link rel="stylesheet" href="css/style.css">
</head>
<body class="page-404" style="background-color:#161B2A;">
	<div class="header-navbar">
		<div class="container header-navbar-container">
			<div class="row">
				<div class="col-md-3 col-sm-12">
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
				<div class="col-md-3 col-sm-12 col-no-padding-left">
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

    <div class="header" style="background-image: url('images/background-1.png'); background-color:#161B2A;">
        <div class="container">
			<div class="pin-anime-container">
				<div class="header-continer-head">
					<h3>الصفحة غير موجودة</h3>
				</div>
				<p style="text-align:center;">
					<img src="images/no-contents.png" alt="No Content" class="img-responsive" style="margin:auto; max-width:600px; width:90%; filter: brightness(0) invert(1);" />
				</p>
			</div>
		</div>
	</div>
    <div class="content" style="background-color:#0F121E;">
        <div class="triangle-down triangle-down-blue" style="border-top-color:#161B2A;"></div>
	</div>

    <div class="page-content-container content" style="background-color:#0F121E;">
		<div class="container" style="text-align:center;">
			<h3 style="color:#fff;">عذراً، الصفحة التي تبحث عنها غير متوفرة.</h3>
			<p style="color:#fff; margin: 20px 0;">ربما تبحث عن:</p>
			<div style="margin: 20px 0;">
				<a class="btn btn-primary" href="./" style="margin: 5px;">الصفحة الرئيسية</a>
				<a class="btn btn-secondary" href="animes.php" style="margin: 5px;">قائمة الأنمي</a>
				<a class="btn btn-secondary" href="animes.php?filter=airing" style="margin: 5px;">يعرض الآن</a>
				<a class="btn btn-secondary" href="blog.php" style="margin: 5px;">المدونة</a>
			</div>
			<p style="color:#fff; margin-top: 30px;">
				<a class="btn btn-info" href="search.php" style="margin: 5px;">
					<i class="fa fa-search"></i> البحث عن الأنمي
				</a>
			</p>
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
    <script>
        // تفعيل أزرار البحث والقائمة لتعمل مثل الصفحة الرئيسية
        (function($){
            $('#showSearch').on('click', function(e){ e.preventDefault(); $('#searchContent').stop(true,true).slideDown(200); });
            $('#hideSearch').on('click', function(e){ e.preventDefault(); $('#searchContent').stop(true,true).slideUp(200); });
            $('#touch-menu').on('click', function(e){ e.preventDefault(); $('.menu').stop(true,true).slideToggle(200); });
        })(jQuery);
    </script>
    
</body>
</html>
        