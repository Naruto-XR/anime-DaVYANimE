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
	<title>اتصل بنا - انمي ديفي | DaVYANimE</title>
	<meta name="description" content="اتصل بنا في موقع انمي ديفي - تواصل معنا لأي استفسار أو اقتراح حول الأنمي المترجمة. نحن هنا لخدمتك في جميع الأوقات.">
	<meta name="keywords" content="اتصل بنا, تواصل, انمي ديفي, استفسار, اقتراح, دعم فني, خدمة العملاء, انمي مترجم, انمي عربي, انمي جديد, انمي 2024, انمي 2025, انمي مجاني, انمي HD, انمي بجودة عالية, انمي مدبلج, انمي ياباني, انمي كوري, انمي صيني, انمي تايلندي, انمي هندي, انمي امريكي, انمي اوروبي, انمي عالمي, انمي اسيوي">
	<meta name="author" content="DaVYANimE">
	<meta name="robots" content="index, follow">
	<meta name="googlebot" content="index, follow">
	<link rel="canonical" href="https://hokage.shop/contact.php">
	
	<!-- Open Graph Meta Tags -->
	<meta property="og:type" content="website">
	<meta property="og:url" content="https://hokage.shop/contact.php">
	<meta property="og:title" content="اتصل بنا - انمي ديفي | DaVYANimE">
	<meta property="og:description" content="اتصل بنا في موقع انمي ديفي - تواصل معنا لأي استفسار أو اقتراح حول الأنمي المترجمة. نحن هنا لخدمتك في جميع الأوقات.">
	<meta property="og:image" content="https://hokage.shop/images/logo.png">
	<meta property="og:site_name" content="DaVYANimE">
	<meta property="og:locale" content="ar_SA">
	
	<!-- Twitter Card Meta Tags -->
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:url" content="https://hokage.shop/contact.php">
	<meta name="twitter:title" content="اتصل بنا - انمي ديفي | DaVYANimE">
	<meta name="twitter:description" content="اتصل بنا في موقع انمي ديفي - تواصل معنا لأي استفسار أو اقتراح حول الأنمي المترجمة. نحن هنا لخدمتك في جميع الأوقات.">
	<meta name="twitter:image" content="https://hokage.shop/images/logo.png">
	
	<!-- JSON-LD Structured Data -->
	<script type="application/ld+json">
	{
		"@context": "https://schema.org",
		"@type": "ContactPage",
		"name": "اتصل بنا - انمي ديفي",
		"url": "https://hokage.shop/contact.php",
		"description": "اتصل بنا في موقع انمي ديفي - تواصل معنا لأي استفسار أو اقتراح حول الأنمي المترجمة",
		"inLanguage": "ar",
		"mainEntity": {
			"@type": "Organization",
			"name": "DaVYANimE",
			"url": "https://hokage.shop/",
			"logo": {
				"@type": "ImageObject",
				"url": "https://hokage.shop/images/logo.png"
			},
			"contactPoint": {
				"@type": "ContactPoint",
				"contactType": "customer service",
				"availableLanguage": "Arabic"
			}
		}
	}
	</script>
	
	<link rel="icon" type="image/png" href="Favicon.png">
	<link rel="stylesheet" href="css/bootstrap.min.css">
	<link rel="stylesheet" href="css/font-awesome.min.css">
	<link rel="stylesheet" href="css/fonts.css">
	<link rel="stylesheet" href="css/style.css">
	<script src="https://cdn.tailwindcss.com"></script>
	<script>
		tailwind.config = {
			theme: {
				extend: {
					fontFamily: {
						'arabic': ['Cairo', 'Tajawal', 'Arial', 'sans-serif'],
					},
					colors: {
						'primary': '#00ACC1',
						'secondary': '#0F121E',
						'dark': '#0B0D13',
					}
				}
			}
		}
	</script>
	<style>
		/* تحسينات إضافية للكمبيوتر */
		@media (min-width: 1024px) {
			.contact-card {
				transition: all 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
				backdrop-filter: blur(10px);
				border: 1px solid rgba(255, 255, 255, 0.1);
			}
			
			.contact-card:hover {
				transform: translateY(-8px);
				box-shadow: 0 40px 80px -12px rgba(0, 172, 193, 0.3), 0 0 0 1px rgba(255, 255, 255, 0.2);
			}
			
			/* تحسين الخطوط للكمبيوتر */
			.contact-content h1, .contact-content h2, .contact-content h3 {
				font-family: 'Cairo', 'Tajawal', sans-serif;
				font-weight: 700;
			}
			
			/* تحسين المسافات للشاشات الكبيرة */
			@media (min-width: 1536px) {
				.container {
					max-width: 1400px;
				}
			}
		}
		
		/* تحسينات للشاشات المتوسطة */
		@media (min-width: 768px) and (max-width: 1023px) {
			.contact-card {
				transition: all 0.3s ease;
				margin: 0 20px;
			}
			
			.contact-card:hover {
				transform: translateY(-4px);
			}
			
			.contact-form {
				padding: 30px;
			}
		}
		
		/* تحسينات للهواتف */
		@media (max-width: 767px) {
			.contact-card {
				transition: all 0.2s ease;
				margin: 0 10px;
			}
			
			.contact-card:active {
				transform: scale(0.98);
			}
			
			.contact-form {
				padding: 20px 15px;
			}
			
			.contact-form h2 {
				font-size: 1.75rem;
				margin-bottom: 15px;
			}
			
			.contact-form p {
				font-size: 1rem;
				margin-bottom: 25px;
			}
			
			/* تخطيط عمود واحد للهواتف */
			.grid.grid-cols-1.md\:grid-cols-2 {
				grid-template-columns: 1fr;
			}
			
			.btn-submit {
				padding: 12px 30px;
				font-size: 16px;
				width: 100%;
			}
			
			/* إخفاء اللوجو الأصلي على الهواتف */
			.col-md-3 .logo {
				display: none;
			}
			
			/* إظهار اللوجو في منتصف القائمة */
			.col-md-6 {
				position: relative;
			}
			
			.col-md-6::before {
				content: url('images/logo.png');
				display: block;
				text-align: center;
				margin-bottom: 15px;
				max-height: 50px;
			}
		}
		
		/* للتابلت */
		@media (min-width: 768px) and (max-width: 991px) {
			.col-md-3 .logo {
				display: none;
			}
			
			.col-md-6::before {
				content: url('images/logo.png');
				display: block;
				text-align: center;
				margin-bottom: 15px;
				max-height: 60px;
			}
		}
		
		/* تحسينات للهواتف الصغيرة */
		@media (max-width: 480px) {
			.contact-card {
				margin: 0 5px;
			}
			
			.contact-form {
				padding: 15px 10px;
			}
			
			.contact-form h2 {
				font-size: 1.5rem;
			}
			
			.contact-form p {
				font-size: 0.9rem;
			}
			
			.form-control {
				padding: 12px 15px;
				font-size: 14px;
			}
			
			.btn-submit {
				padding: 12px 20px;
				font-size: 14px;
			}
		}
		
		/* تحسين خط النص العربي */
		.font-arabic {
			font-family: 'Cairo', 'Tajawal', 'Arial', sans-serif;
			line-height: 1.6;
		}
		
		/* تصميم النموذج */
		.contact-form {
			background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
			border-radius: 20px;
			box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
			border: 1px solid rgba(0, 172, 193, 0.1);
		}
		
		.form-group {
			margin-bottom: 25px;
		}
		
		.form-group label {
			color: #0F121E;
			font-weight: 600;
			margin-bottom: 8px;
			display: block;
		}
		
		.form-control {
			border: 2px solid #e2e8f0;
			border-radius: 12px;
			padding: 15px 20px;
			font-size: 16px;
			transition: all 0.3s ease;
			background: #ffffff;
			width: 100%;
			font-family: 'Cairo', 'Tajawal', 'Arial', sans-serif;
		}
		
		.form-control:focus {
			border-color: #00ACC1;
			box-shadow: 0 0 0 3px rgba(0, 172, 193, 0.1);
			outline: none;
			background: #f8fafc;
		}
		
		.form-control::placeholder {
			color: #94a3b8;
			font-weight: 400;
			font-family: 'Cairo', 'Tajawal', 'Arial', sans-serif;
		}
		
		.btn-submit {
			background: linear-gradient(135deg, #00ACC1 0%, #0284C7 100%);
			border: none;
			border-radius: 12px;
			padding: 15px 40px;
			font-size: 18px;
			font-weight: 700;
			color: white;
			transition: all 0.3s ease;
			box-shadow: 0 8px 25px rgba(0, 172, 193, 0.3);
			cursor: pointer;
			font-family: 'Cairo', 'Tajawal', 'Arial', sans-serif;
		}
		
		.btn-submit:hover {
			transform: translateY(-2px);
			box-shadow: 0 12px 35px rgba(0, 172, 193, 0.4);
			background: linear-gradient(135deg, #0284C7 0%, #0369A1 100%);
		}
		
		.btn-submit:active {
			transform: translateY(0);
		}
		
		.btn-submit:disabled {
			opacity: 0.7;
			cursor: not-allowed;
			transform: none;
		}
		
		
		/* رسائل النجاح والخطأ */
		.alert {
			border-radius: 12px;
			padding: 15px 20px;
			margin-bottom: 20px;
			border: none;
			font-weight: 500;
		}
		
		.alert-success {
			background: linear-gradient(135deg, #10b981 0%, #059669 100%);
			color: white;
		}
		
		.alert-danger {
			background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
			color: white;
		}
		
		/* تحسينات للهواتف */
		@media (max-width: 640px) {
			.contact-form {
				padding: 20px;
			}
			
			.form-control {
				padding: 12px 15px;
				font-size: 14px;
			}
			
			.btn-submit {
				padding: 12px 30px;
				font-size: 16px;
			}
		}
	</style>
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
						<li><a href="contact.php" class="active">اتصل بنا</a></li>
					</ul>
				</div>
				<div class="col-md-3 col-sm-12">
					<div class="navbar-buttons">
						<a id="showSearch" class="btn btn-secondary" href="#"><i class="fa fa-search" aria-hidden="true"></i> البحث</a>
						<?php if (function_exists('isLoggedIn') && isLoggedIn()): 
							$currentUser = getCurrentUser();
							$userAvatar = $currentUser ? $currentUser['avatar'] : 'images/avatar.jpg';
							$isAdmin = function_exists('isAdmin') && isAdmin();
						?>
							<div class="user-avatar-container">
								<img src="<?php echo htmlspecialchars($userAvatar); ?>" alt="المستخدم" class="user-avatar-icon" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
								<ul class="dropdown-menu">
									<li><a href="profile.php"><i class="fa fa-user" aria-hidden="true"></i> الملف الشخصي</a></li>
									<?php if ($isAdmin): ?>
										<li role="separator" class="divider"></li>
										<li><a href="admin/"><i class="fa fa-cog" aria-hidden="true"></i> لوحة التحكم</a></li>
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
			<h3>اتصل بنا</h3>
		</div>
	</div>

	<div class="page-content-container content" style="background-color:#0F121E; background-image: url('images/background-1.png'); background-size: cover; background-position: center; background-repeat: no-repeat;">
		<div class="container">
			<div class="main-widget">
				<div class="main-widget-body">
					<div class="flex justify-center">
						<!-- نموذج الاتصال -->
						<div class="contact-card max-w-2xl w-full">
							<div class="contact-form p-8">
								<div class="text-center mb-8">
									<div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-r from-primary to-cyan-500 rounded-full mb-6 shadow-lg">
										<i class="fa fa-envelope text-white text-2xl"></i>
									</div>
									<h2 class="text-3xl font-bold text-gray-800 mb-4 font-arabic">
										أرسل لنا رسالة
									</h2>
									<p class="text-gray-600 text-lg font-arabic leading-relaxed">
										نحن هنا لمساعدتك! أرسل لنا رسالة وسنرد عليك في أقرب وقت ممكن
									</p>
								</div>

								<form action="https://formspree.io/f/xkgqonyl" method="POST" id="contactForm">
									<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
										<div class="form-group">
											<label for="name" class="block text-gray-700 font-semibold mb-2 font-arabic">
												<i class="fa fa-user text-primary mr-2"></i>
												الاسم الكامل
											</label>
											<input type="text" 
												   id="name" 
												   name="name" 
												   class="form-control w-full" 
												   placeholder="أدخل اسمك الكامل" 
												   required>
										</div>

										<div class="form-group">
											<label for="email" class="block text-gray-700 font-semibold mb-2 font-arabic">
												<i class="fa fa-envelope text-primary mr-2"></i>
												البريد الإلكتروني
											</label>
											<input type="email" 
												   id="email" 
												   name="email" 
												   class="form-control w-full" 
												   placeholder="أدخل بريدك الإلكتروني" 
												   required>
										</div>
									</div>

									<div class="form-group">
										<label for="subject" class="block text-gray-700 font-semibold mb-2 font-arabic">
											<i class="fa fa-tag text-primary mr-2"></i>
											الموضوع
										</label>
										<input type="text" 
											   id="subject" 
											   name="subject" 
											   class="form-control w-full" 
											   placeholder="أدخل موضوع الرسالة" 
											   required>
									</div>

									<div class="form-group">
										<label for="message" class="block text-gray-700 font-semibold mb-2 font-arabic">
											<i class="fa fa-comment text-primary mr-2"></i>
											الرسالة
										</label>
										<textarea id="message" 
												  name="message" 
												  class="form-control w-full" 
												  rows="6" 
												  placeholder="اكتب رسالتك هنا..." 
												  required></textarea>
									</div>

									<div class="text-center mt-8">
										<button type="submit" class="btn-submit font-arabic inline-flex items-center justify-center gap-3 px-8 py-4 text-lg">
											<i class="fa fa-paper-plane"></i>
											إرسال الرسالة
										</button>
									</div>
								</form>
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
	<script>
		(function($){
			$('#showSearch').on('click', function(e){ e.preventDefault(); $('#searchContent').stop(true,true).slideDown(200); });
			$('#hideSearch').on('click', function(e){ e.preventDefault(); $('#searchContent').stop(true,true).slideUp(200); });
			$('#touch-menu').on('click', function(e){ e.preventDefault(); $('.menu').stop(true,true).slideToggle(200); });
		})(jQuery);

		// معالجة إرسال النموذج
		document.getElementById('contactForm').addEventListener('submit', function(e) {
			e.preventDefault();
			
			const submitBtn = this.querySelector('button[type="submit"]');
			const originalText = submitBtn.innerHTML;
			
			// إظهار حالة التحميل
			submitBtn.innerHTML = '<i class="fa fa-spinner fa-spin mr-2"></i>جاري الإرسال...';
			submitBtn.disabled = true;
			
			// إرسال النموذج
			fetch(this.action, {
				method: 'POST',
				body: new FormData(this),
				headers: {
					'Accept': 'application/json'
				}
			})
			.then(response => response.json())
			.then(data => {
				if (data.ok) {
					// نجح الإرسال
					showAlert('تم إرسال رسالتك بنجاح! سنرد عليك قريباً.', 'success');
					this.reset();
				} else {
					// فشل الإرسال
					showAlert('حدث خطأ في إرسال الرسالة. يرجى المحاولة مرة أخرى.', 'danger');
				}
			})
			.catch(error => {
				console.error('Error:', error);
				showAlert('حدث خطأ في إرسال الرسالة. يرجى المحاولة مرة أخرى.', 'danger');
			})
			.finally(() => {
				// إعادة تعيين الزر
				submitBtn.innerHTML = originalText;
				submitBtn.disabled = false;
			});
		});

		// دالة إظهار التنبيهات
		function showAlert(message, type) {
			// إزالة التنبيهات السابقة
			const existingAlerts = document.querySelectorAll('.alert');
			existingAlerts.forEach(alert => alert.remove());
			
			// إنشاء التنبيه الجديد
			const alertDiv = document.createElement('div');
			alertDiv.className = `alert alert-${type} alert-dismissible`;
			alertDiv.innerHTML = `
				${message}
				<button type="button" class="close" data-dismiss="alert" aria-label="Close">
					<span aria-hidden="true">&times;</span>
				</button>
			`;
			
			// إدراج التنبيه في بداية النموذج
			const form = document.getElementById('contactForm');
			form.parentNode.insertBefore(alertDiv, form);
			
			// إزالة التنبيه تلقائياً بعد 5 ثوان
			setTimeout(() => {
				if (alertDiv.parentNode) {
					alertDiv.remove();
				}
			}, 5000);
		}

		// تحسين تجربة المستخدم
		document.addEventListener('DOMContentLoaded', function() {
			// إضافة تأثيرات hover للبطاقات
			const cards = document.querySelectorAll('.contact-card');
			cards.forEach(card => {
				card.addEventListener('mouseenter', function() {
					this.style.transform = 'translateY(-5px)';
				});
				card.addEventListener('mouseleave', function() {
					this.style.transform = 'translateY(0)';
				});
			});

			// تحسين النموذج
			const formInputs = document.querySelectorAll('.form-control');
			formInputs.forEach(input => {
				input.addEventListener('focus', function() {
					this.parentElement.classList.add('focused');
				});
				input.addEventListener('blur', function() {
					if (!this.value) {
						this.parentElement.classList.remove('focused');
					}
				});
			});
		});
	</script>
</body>
</html>
