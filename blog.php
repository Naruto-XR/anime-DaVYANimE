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
	// استخدام الدوال المتقدمة للـ SEO
	$seoData = generateHomeSEO();
	
	// استخراج البيانات
	$cleanTitle = 'مدونة انمي ديفي - أخبار ومقالات الأنمي المترجمة | DaVYANimE';
	$cleanDescription = 'مدونة انمي ديفي - اقرأ أحدث المقالات والأخبار عن الأنمي المترجمة، مراجعات الأنمي، وأخبار صناعة الأنمي. محتوى عربي حصري لمحبي الأنمي.';
	$currentYear = date('Y');
	$nextYear = $currentYear + 1;
	$cleanKeywords = 'مدونة انمي, مقالات انمي, أخبار انمي, مراجعات انمي, انمي مترجم, انمي عربي, انمي جديد, انمي ' . $currentYear . ', انمي ' . $nextYear . ', انمي مجاني, انمي HD, انمي بجودة عالية, انمي مدبلج, انمي ياباني, انمي كوري, انمي صيني, انمي اكشن, انمي دراما, انمي نارونو, انمي ون بيس, انمي اكشن مترجم, انمي دراما مترجم, انمي نارونو مترجم, انمي ون بيس مترجم, انمي اكشن عربي, انمي دراما عربي, انمي نارونو عربي, انمي ون بيس عربي, انمي اكشن مجاني, انمي دراما مجاني, انمي نارونو مجاني, انمي ون بيس مجاني, انمي اكشن اون لاين, انمي دراما اون لاين, انمي نارونو اون لاين, انمي ون بيس اون لاين, انمي اكشن HD, انمي دراما HD, انمي نارونو HD, انمي ون بيس HD, انمي اكشن بجودة عالية, انمي دراما بجودة عالية, انمي نارونو بجودة عالية, انمي ون بيس بجودة عالية, انمي اكشن ياباني, انمي دراما ياباني, انمي نارونو ياباني, انمي ون بيس ياباني, انمي اكشن مترجم عربي, انمي دراما مترجم عربي, انمي نارونو مترجم عربي, انمي ون بيس مترجم عربي, انمي اكشن مدبلج, انمي دراما مدبلج, انمي نارونو مدبلج, انمي ون بيس مدبلج, انمي اكشن مجاني مترجم, انمي دراما مجاني مترجم, انمي نارونو مجاني مترجم, انمي ون بيس مجاني مترجم, انمي اكشن مجاني عربي, انمي دراما مجاني عربي, انمي نارونو مجاني عربي, انمي ون بيس مجاني عربي, انمي اكشن مجاني HD, انمي دراما مجاني HD, انمي نارونو مجاني HD, انمي ون بيس مجاني HD, انمي اكشن مجاني بجودة عالية, انمي دراما مجاني بجودة عالية, انمي نارونو مجاني بجودة عالية, انمي ون بيس مجاني بجودة عالية, انمي اكشن مجاني ياباني, انمي دراما مجاني ياباني, انمي نارونو مجاني ياباني, انمي ون بيس مجاني ياباني, انمي اكشن مجاني مترجم عربي, انمي دراما مجاني مترجم عربي, انمي نارونو مجاني مترجم عربي, انمي ون بيس مجاني مترجم عربي, انمي اكشن مجاني مدبلج, انمي دراما مجاني مدبلج, انمي نارونو مجاني مدبلج, انمي ون بيس مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني';
	$pageUrl = getSiteUrl('blog.php');
	?>
	<title><?php echo htmlspecialchars($cleanTitle); ?></title>
	<meta name="description" content="<?php echo htmlspecialchars($cleanDescription); ?>">
	<meta name="keywords" content="<?php echo htmlspecialchars($cleanKeywords); ?>">
	<meta name="author" content="DaVYANimE">
	<meta name="robots" content="index, follow">
	<meta name="googlebot" content="index, follow">
	<link rel="canonical" href="<?php echo htmlspecialchars($pageUrl); ?>">
	
	<!-- Open Graph Meta Tags -->
	<meta property="og:type" content="blog">
	<meta property="og:url" content="<?php echo htmlspecialchars($pageUrl); ?>">
	<meta property="og:title" content="<?php echo htmlspecialchars($cleanTitle); ?>">
	<meta property="og:description" content="<?php echo htmlspecialchars($cleanDescription); ?>">
	<meta property="og:image" content="<?php echo htmlspecialchars(getSiteUrl('images/logo.png')); ?>">
	<meta property="og:image:width" content="1200">
	<meta property="og:image:height" content="630">
	<meta property="og:image:alt" content="DaVYANimE - مدونة انمي ديفي">
	<meta property="og:site_name" content="DaVYANimE - انمي ديفي">
	<meta property="og:locale" content="ar_SA">
	<meta property="og:locale:alternate" content="en_US">
	<meta property="article:author" content="DaVYANimE">
	<meta property="article:section" content="مدونة انمي">
	<meta property="article:tag" content="<?php echo htmlspecialchars($cleanKeywords); ?>">
	
	<!-- Twitter Card Meta Tags -->
	<meta name="twitter:card" content="summary_large_image">
	<meta name="twitter:url" content="<?php echo htmlspecialchars($pageUrl); ?>">
	<meta name="twitter:title" content="<?php echo htmlspecialchars($cleanTitle); ?>">
	<meta name="twitter:description" content="<?php echo htmlspecialchars($cleanDescription); ?>">
	<meta name="twitter:image" content="<?php echo htmlspecialchars(getSiteUrl('images/logo.png')); ?>">
	<meta name="twitter:image:alt" content="DaVYANimE - مدونة انمي ديفي">
	<meta name="twitter:site" content="@DaVYANimE">
	<meta name="twitter:creator" content="@EgyptianHokage">
	<meta name="twitter:domain" content="hokage.shop">
	
	<!-- JSON-LD Structured Data -->
	<script type="application/ld+json">
	{
		"@context": "https://schema.org",
		"@type": "Blog",
		"name": "<?php echo htmlspecialchars($cleanTitle); ?>",
		"url": "<?php echo htmlspecialchars($pageUrl); ?>",
		"description": "<?php echo htmlspecialchars($cleanDescription); ?>",
		"inLanguage": "ar",
		"dateModified": "<?php echo date('c'); ?>",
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
					"name": "المدونة",
					"item": "<?php echo htmlspecialchars($pageUrl); ?>"
				}
			]
		},
		"publisher": {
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
		"mainEntityOfPage": {
			"@type": "WebPage",
			"@id": "<?php echo htmlspecialchars($pageUrl); ?>"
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
			.article-card {
				transition: all 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
				backdrop-filter: blur(10px);
				border: 1px solid rgba(255, 255, 255, 0.1);
			}
			
			.article-card:hover {
				transform: translateY(-16px) scale(1.04);
				box-shadow: 0 40px 80px -12px rgba(0, 172, 193, 0.3), 0 0 0 1px rgba(255, 255, 255, 0.2);
			}
			
			.related-article:hover {
				transform: translateX(-4px);
			}
			
			/* تحسين الخطوط للكمبيوتر */
			.article-content h1, .article-content h2, .article-content h3 {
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
			.article-card {
				transition: all 0.3s ease;
			}
			
			.article-card:hover {
				transform: translateY(-4px);
			}
		}
		
		/* تحسينات للهواتف */
		@media (max-width: 767px) {
			.article-card {
				transition: all 0.2s ease;
			}
			
			.article-card:active {
				transform: scale(0.98);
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
				content: '';
				display: block;
				text-align: center;
				margin-bottom: 15px;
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
		
		/* تحسين خط النص العربي */
		.font-arabic {
			font-family: 'Cairo', 'Tajawal', 'Arial', sans-serif;
			line-height: 1.6;
		}
		
		/* تحسين تأثيرات الـ hover */
		.group:hover .group-hover\:scale-110 {
			transform: scale(1.1);
		}
		
		.group:hover .group-hover\:translate-x-1 {
			transform: translateX(4px);
		}
		
		/* تصميم ترقيم الصفحات */
		#pagination {
			list-style: none;
			padding: 0;
			margin: 0;
		}
		
		#pagination li {
			display: inline-block;
			margin: 0 2px;
		}
		
		.page-link {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 40px;
			height: 40px;
			border-radius: 8px;
			background: #f8f9fa;
			color: #6b7280;
			text-decoration: none;
			font-weight: 500;
			transition: all 0.3s ease;
			border: 1px solid #e5e7eb;
		}
		
		.page-link:hover {
			background: #00ACC1;
			color: white;
			transform: translateY(-2px);
			box-shadow: 0 4px 12px rgba(0, 172, 193, 0.3);
		}
		
		.page-link.active {
			background: #00ACC1;
			color: white;
			border-color: #00ACC1;
			box-shadow: 0 4px 12px rgba(0, 172, 193, 0.3);
		}
		
		.page-ellipsis {
			display: inline-flex;
			align-items: center;
			justify-content: center;
			width: 40px;
			height: 40px;
			color: #9ca3af;
			font-weight: bold;
		}
		
		/* تحسينات للهواتف */
		@media (max-width: 640px) {
			.page-link {
				width: 35px;
				height: 35px;
				font-size: 14px;
			}
			
			.page-ellipsis {
				width: 35px;
				height: 35px;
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
						<li><a href="contact.php">اتصل بنا</a></li>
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
			<h3>المدونة</h3>
		</div>
	</div>

	<div class="page-content-container content" style="background-color:#0F121E; background-image: url('images/background-1.png'); background-size: cover; background-position: center; background-repeat: no-repeat;">
		<div class="container">
			<?php if (isset($_GET['article'])): ?>
				<!-- عرض المقال الفردي -->
				<?php
				$articleSlug = $_GET['article'];
				
                // جلب المقال من API المحلي
                $apiUrl = 'api/get-article.php?slug=' . urlencode($articleSlug);
				$response = file_get_contents($apiUrl);
				$data = json_decode($response, true);
				
				if ($data && $data['success'] && isset($data['article'])):
					$article = $data['article'];
					$relatedArticles = $data['related_articles'] ?? [];
				?>
					<div class="main-widget">
						<div class="main-widget-body">
							<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
								<div class="lg:col-span-2">
									<article class="article-single bg-white rounded-2xl p-6 md:p-8 shadow-xl hover:shadow-2xl transition-all duration-300">
										<?php 
										$imageUrl = getImagePath($article['featured_image'], 'frontend');
										if ($imageUrl !== 'images/thumbnail-default-category.png'): 
										?>
											<div class="article-featured-image mb-6">
												<img src="<?php echo htmlspecialchars($imageUrl); ?>" 
													 alt="<?php echo htmlspecialchars($article['title']); ?>" 
													 class="w-full h-64 md:h-80 lg:h-96 object-cover rounded-xl shadow-lg"
													 onerror="this.src='images/thumbnail-default-category.png'">
											</div>
										<?php endif; ?>
										
										<h1 class="text-2xl md:text-3xl lg:text-4xl font-bold text-gray-800 mb-6 leading-tight font-arabic">
											<?php echo htmlspecialchars($article['title']); ?>
										</h1>
										
										<div class="article-meta mb-6 flex flex-wrap items-center gap-4 text-sm text-gray-600">
											<span class="flex items-center gap-2 bg-gray-100 px-3 py-2 rounded-full">
												<i class="fa fa-user text-primary"></i> 
												<?php echo htmlspecialchars($article['author_name']); ?>
											</span>
											<span class="flex items-center gap-2 bg-gray-100 px-3 py-2 rounded-full">
												<i class="fa fa-calendar text-primary"></i> 
												<?php echo $article['created_at_formatted']; ?>
											</span>
											<span class="flex items-center gap-2 bg-gray-100 px-3 py-2 rounded-full">
												<i class="fa fa-eye text-primary"></i> 
												<?php echo $article['views_formatted']; ?> مشاهدة
											</span>
										</div>
										
										<?php if ($article['excerpt']): ?>
											<div class="article-excerpt mb-6 bg-gradient-to-r from-blue-50 to-cyan-50 p-6 rounded-xl border-r-4 border-primary">
												<p class="text-gray-700 text-lg leading-relaxed italic font-arabic">
													<?php echo nl2br(htmlspecialchars($article['excerpt'])); ?>
												</p>
											</div>
										<?php endif; ?>
										
										<div class="article-content text-gray-800 text-lg leading-relaxed font-arabic">
											<?php echo $article['content']; ?>
										</div>
									</article>
								</div>
								
								<div class="lg:col-span-1">
									<div class="space-y-6">
										<!-- معلومات المقال -->
										<div class="sidebar-widget bg-white rounded-2xl p-6 shadow-xl hover:shadow-2xl transition-all duration-300">
											<h4 class="text-xl font-bold text-gray-800 mb-6 pb-3 border-b-2 border-primary flex items-center gap-2">
												<i class="fa fa-info-circle text-primary"></i>
											معلومات المقال
										</h4>
											<div class="space-y-4">
												<div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
													<i class="fa fa-user text-primary text-lg"></i>
													<div>
														<span class="text-sm text-gray-600">الكاتب</span>
														<p class="font-semibold text-gray-800"><?php echo htmlspecialchars($article['author_name']); ?></p>
													</div>
												</div>
												<div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
													<i class="fa fa-calendar text-primary text-lg"></i>
													<div>
														<span class="text-sm text-gray-600">تاريخ النشر</span>
														<p class="font-semibold text-gray-800"><?php echo $article['created_at_formatted']; ?></p>
													</div>
												</div>
												<div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
													<i class="fa fa-edit text-primary text-lg"></i>
													<div>
														<span class="text-sm text-gray-600">آخر تحديث</span>
														<p class="font-semibold text-gray-800"><?php echo $article['updated_at_formatted']; ?></p>
													</div>
												</div>
												<div class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
													<i class="fa fa-eye text-primary text-lg"></i>
													<div>
														<span class="text-sm text-gray-600">عدد المشاهدات</span>
														<p class="font-semibold text-gray-800"><?php echo $article['views_formatted']; ?></p>
													</div>
												</div>
										</div>
									</div>
									
										<!-- مقالات أخرى -->
										<div class="sidebar-widget bg-white rounded-2xl p-6 shadow-xl hover:shadow-2xl transition-all duration-300">
											<h4 class="text-xl font-bold text-gray-800 mb-6 pb-3 border-b-2 border-primary flex items-center gap-2">
												<i class="fa fa-newspaper-o text-primary"></i>
											مقالات أخرى
										</h4>
											<div id="relatedArticles" class="space-y-4">
											<?php if (!empty($relatedArticles)): ?>
												<?php foreach ($relatedArticles as $relatedArticle): ?>
													<div class="related-article flex items-center gap-4 p-4 bg-gray-50 rounded-xl hover:bg-primary hover:text-white transition-all duration-300 cursor-pointer group">
													<?php 
													$relatedImageUrl = getImagePath($relatedArticle['featured_image'], 'frontend');
													?>
													<img src="<?php echo htmlspecialchars($relatedImageUrl); ?>" 
														 alt="<?php echo htmlspecialchars($relatedArticle['title']); ?>" 
															 class="w-16 h-16 object-cover rounded-lg shadow-md group-hover:shadow-lg transition-all duration-300"
														 onerror="this.src='images/thumbnail-default-category.png'">
														<div class="flex-1 min-w-0">
															<h6 class="font-semibold text-sm leading-tight mb-1 group-hover:text-white text-gray-800 line-clamp-2">
																<a href="<?php echo $relatedArticle['url']; ?>" class="hover:text-white transition-colors duration-300">
																	<?php echo htmlspecialchars($relatedArticle['title']); ?>
																</a>
															</h6>
															<small class="text-gray-500 group-hover:text-gray-200 text-xs">
																<i class="fa fa-clock mr-1"></i><?php echo $relatedArticle['created_at_formatted']; ?>
															</small>
													</div>
												</div>
												<?php endforeach; ?>
											<?php else: ?>
													<div class="text-center py-8">
														<i class="fa fa-newspaper-o text-4xl text-gray-300 mb-4"></i>
														<p class="text-gray-500">لا توجد مقالات أخرى</p>
													</div>
											<?php endif; ?>
											</div>
										</div>
									</div>
								</div>
							</div>
						</div>
					</div>
				<?php else: ?>
					<div class="main-widget">
						<div class="main-widget-body">
							<div class="text-center py-5">
								<h3 style="color: #fff;">المقال غير موجود</h3>
								<p style="color: #ccc;">المقال الذي تبحث عنه غير موجود أو تم حذفه</p>
								<a href="blog.php" class="btn btn-primary">العودة للمدونة</a>
							</div>
						</div>
					</div>
				<?php endif; ?>
			<?php else: ?>
				<!-- عرض قائمة المقالات -->
				<div class="main-widget">
					<div class="main-didget-head mb-8">
						<h3 class="text-white rounded-full px-8 py-4 text-center text-xl font-bold font-arabic shadow-lg" style="background: linear-gradient(135deg, #0EA5E9, #0284C7);">
							<i class="fa fa-newspaper-o mr-2"></i>  مقالات جديدة
						</h3>
					</div>
					<div class="main-widget-body">
						<div id="blogGrid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-3 2xl:grid-cols-3 gap-6 lg:gap-8 xl:gap-10"></div>
						<!-- ترقيم الصفحات -->
						<div id="paginationContainer" class="flex justify-center mt-8">
							<nav aria-label="ترقيم الصفحات">
								<ul id="pagination" class="flex items-center space-x-2 rtl:space-x-reverse">
									<!-- سيتم إدراج أرقام الصفحات هنا -->
								</ul>
							</nav>
						</div>
					</div>
				</div>
			<?php endif; ?>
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
	</script>
	<script>
	(function(){
		// دالة JavaScript للتعامل مع مسارات الصور
		function getImageUrl(imagePath, defaultImage = 'images/thumbnail-default-category.png') {
			if (!imagePath) {
				return defaultImage;
			}
			
			// إذا كان URL كامل، أرجعه كما هو
			if (imagePath.startsWith('http') || imagePath.startsWith('//')) {
				return imagePath;
			}
			
			// تنظيف المسار النسبي
			return imagePath.replace(/^\.?\//, '');
		}
		
		var currentPage = 1;
		var articlesPerPage = 6;
		var totalPages = 1;
		var isLoading = false;
		
		function renderArticles(page = 1){
			var grid = document.getElementById('blogGrid');
			if(!grid) return;
			
			if (isLoading) return;
			isLoading = true;
			currentPage = page;
			
			// إظهار مؤشر التحميل
			grid.innerHTML = '<div class="col-span-full text-center py-8"><i class="fa fa-spinner fa-spin text-4xl text-primary"></i><p class="mt-4 text-gray-600">جاري تحميل المقالات...</p></div>';
			
			// حساب الـ offset
			var offset = (page - 1) * articlesPerPage;
			
			// جلب المقالات من API
			fetch('api/get-articles.php?status=published&limit=' + articlesPerPage + '&offset=' + offset)
				.then(response => {
					if (!response.ok) {
						throw new Error('خطأ في الاتصال بالخادم');
					}
					return response.json();
				})
				.then(data => {
					if(data.success && data.articles.length > 0) {
						var html = '';
						data.articles.forEach(function(article) {
							html += createArticleCard(article);
						});
						
						grid.innerHTML = html;
						
						// حساب عدد الصفحات
						totalPages = Math.ceil(data.total / articlesPerPage);
						
						// إضافة تأثير hover
						var cards = grid.querySelectorAll('.article-card');
						cards.forEach(function(card) {
							card.addEventListener('mouseenter', function() {
								this.style.transform = 'translateY(-5px)';
							});
							card.addEventListener('mouseleave', function() {
								this.style.transform = 'translateY(0)';
							});
						});
						
						// تحديث ترقيم الصفحات
						renderPagination();
                    } else {
                        grid.innerHTML = '<div class="no-content-container" style="text-align:center;width:100%;padding:30px 0;"><img src="images/no-contents.png" alt="لا توجد مقالات" style="max-width:560px;width:80%;height:auto;image-rendering:auto;filter: brightness(0) invert(1) drop-shadow(0 2px 6px rgba(0,0,0,.35));" /></div>';
                    }
					isLoading = false;
				})
                .catch(error => {
                    console.error('خطأ في جلب المقالات:', error);
                    grid.innerHTML = '<div class="no-content-container" style="text-align:center;width:100%;padding:30px 0;"><img src="images/no-contents.png" alt="لا توجد مقالات" style="max-width:560px;width:80%;height:auto;image-rendering:auto;filter: brightness(0) invert(1) drop-shadow(0 2px 6px rgba(0,0,0,.35));" /></div>';
					isLoading = false;
                });
		}
		
		function createArticleCard(article) {
			var imageUrl = getImageUrl(article.featured_image);
			var excerpt = article.excerpt || article.content.substring(0, 120) + '...';
			var date = new Date(article.created_at).toLocaleDateString('en-GB');
			var moreHref = article.external_url ? article.external_url : ('blog.php?article=' + article.slug);
			var moreTarget = article.external_url ? ' target="_blank" rel="noopener"' : '';
			
			var html = '<div class="group">';
			html += '<div class="article-card bg-white rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-2 h-full flex flex-col" data-article-id="' + article.id + '">';
			
			// صورة المقال
			html += '<div class="article-image relative h-56 sm:h-64 lg:h-60 xl:h-64 2xl:h-72 overflow-hidden">';
			html += '<img src="' + imageUrl + '" alt="' + article.title + '" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" onerror="this.src=\'images/thumbnail-default-category.png\'">';
			html += '<div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>';
			html += '<div class="absolute top-4 right-4 bg-gradient-to-r from-primary to-cyan-500 text-white px-4 py-2 rounded-full text-sm font-bold opacity-0 group-hover:opacity-100 transition-all duration-500 max-w-48 truncate shadow-xl backdrop-blur-sm">';
			html += '<i class="fa fa-file-text-o mr-2"></i><span class="truncate">' + article.title + '</span>';
			html += '</div>';
			html += '</div>';
			
			// محتوى المقال
			html += '<div class="article-content p-5 sm:p-6 lg:p-5 xl:p-6 flex flex-col flex-grow">';
			html += '<h4 class="text-lg sm:text-xl lg:text-lg xl:text-xl 2xl:text-2xl font-bold text-gray-800 mb-4 line-clamp-2 group-hover:text-primary transition-colors duration-300 font-arabic leading-tight">' + article.title + '</h4>';
			html += '<p class="text-gray-600 text-base sm:text-lg lg:text-base xl:text-lg leading-relaxed mb-5 flex-grow line-clamp-3">' + excerpt + '</p>';
			
			// معلومات المقال
			html += '<div class="article-meta flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm text-gray-500 mb-5">';
			html += '<span class="flex items-center gap-2 bg-gradient-to-r from-blue-50 to-cyan-50 px-4 py-2 rounded-full border border-blue-200 hover:from-primary hover:to-primary hover:text-white transition-all duration-300 group">';
			html += '<i class="fa fa-calendar text-primary group-hover:text-white text-sm"></i>';
			html += '<span class="font-semibold">' + date + '</span>';
			html += '</span>';
			html += '<span class="flex items-center gap-2 bg-gradient-to-r from-green-50 to-emerald-50 px-4 py-2 rounded-full border border-green-200 hover:from-green-500 hover:to-emerald-500 hover:text-white transition-all duration-300 group">';
			html += '<i class="fa fa-eye text-green-500 group-hover:text-white text-sm"></i>';
			html += '<span class="font-semibold views-count">' + article.views_formatted + '</span>';
			html += '</span>';
			html += '</div>';
			
			// زر اقرأ المزيد
			html += '<a href="' + moreHref + '" class="btn btn-primary w-full text-center py-3 px-6 rounded-full font-bold hover:bg-opacity-90 hover:scale-105 transition-all duration-300 flex items-center justify-center gap-3 group text-lg shadow-lg hover:shadow-xl" onclick="incrementViews(' + article.id + '); return true;"' + moreTarget + '>';
			html += 'اقرأ المزيد <i class="fa fa-arrow-left text-base group-hover:translate-x-1 transition-transform duration-300"></i>';
			html += '</a>';
			
			html += '</div>';
			html += '</div>';
			html += '</div>';
			
			return html;
		}
		
		function renderPagination() {
			var pagination = document.getElementById('pagination');
			if (!pagination || totalPages <= 1) {
				document.getElementById('paginationContainer').style.display = 'none';
				return;
			}
			
			document.getElementById('paginationContainer').style.display = 'flex';
			
			var html = '';
			var startPage = Math.max(1, currentPage - 2);
			var endPage = Math.min(totalPages, currentPage + 2);
			
			// زر الصفحة السابقة
			if (currentPage > 1) {
				html += '<li><a href="#" class="page-link" data-page="' + (currentPage - 1) + '"><i class="fa fa-chevron-right"></i></a></li>';
			}
			
			// الصفحة الأولى
			if (startPage > 1) {
				html += '<li><a href="#" class="page-link" data-page="1">1</a></li>';
				if (startPage > 2) {
					html += '<li><span class="page-ellipsis">...</span></li>';
				}
			}
			
			// صفحات الوسط
			for (var i = startPage; i <= endPage; i++) {
				var activeClass = i === currentPage ? 'active' : '';
				html += '<li><a href="#" class="page-link ' + activeClass + '" data-page="' + i + '">' + i + '</a></li>';
			}
			
			// الصفحة الأخيرة
			if (endPage < totalPages) {
				if (endPage < totalPages - 1) {
					html += '<li><span class="page-ellipsis">...</span></li>';
				}
				html += '<li><a href="#" class="page-link" data-page="' + totalPages + '">' + totalPages + '</a></li>';
			}
			
			// زر الصفحة التالية
			if (currentPage < totalPages) {
				html += '<li><a href="#" class="page-link" data-page="' + (currentPage + 1) + '"><i class="fa fa-chevron-left"></i></a></li>';
			}
			
			pagination.innerHTML = html;
			
			// إضافة مستمعي الأحداث
			var pageLinks = pagination.querySelectorAll('.page-link');
			pageLinks.forEach(function(link) {
				link.addEventListener('click', function(e) {
					e.preventDefault();
					var page = parseInt(this.getAttribute('data-page'));
					if (page && page !== currentPage) {
						renderArticles(page);
					}
				});
                });
		}
		
		function renderRelatedArticles() {
			var container = document.getElementById('relatedArticles');
			if (!container) return;
			
			fetch('api/get-articles.php?status=published&limit=3')
				.then(response => {
					if (!response.ok) {
						throw new Error('خطأ في الاتصال بالخادم');
					}
					return response.json();
				})
				.then(data => {
					if (data.success && data.articles.length > 0) {
						var html = '';
						// عرض أول 3 مقالات
						data.articles.slice(0, 3).forEach(function(article) {
							var imageUrl = getImageUrl(article.featured_image);
							var date = new Date(article.created_at).toLocaleDateString('en-GB');
							
							html += '<div class="related-article flex items-center gap-3 lg:gap-4 p-3 lg:p-4 bg-gray-50 rounded-xl hover:bg-primary hover:text-white transition-all duration-300 cursor-pointer group hover:shadow-lg mb-4">';
							html += '<img src="' + imageUrl + '" alt="' + article.title + '" class="w-12 h-12 lg:w-16 lg:h-16 object-cover rounded-lg shadow-md group-hover:shadow-lg transition-all duration-300" onerror="this.src=\'images/thumbnail-default-category.png\'">';
							html += '<div class="flex-1 min-w-0">';
							html += '<h6 class="font-semibold text-xs lg:text-sm leading-tight mb-1 group-hover:text-white text-gray-800 line-clamp-2">';
							html += '<a href="blog.php?article=' + article.slug + '" class="hover:text-white transition-colors duration-300 group-hover:underline">' + article.title + '</a>';
							html += '</h6>';
							html += '<small class="text-gray-500 group-hover:text-gray-200 text-xs flex items-center gap-1">';
							html += '<i class="fa fa-clock"></i>' + date;
							html += '</small>';
							html += '</div>';
							html += '<div class="opacity-0 group-hover:opacity-100 transition-opacity duration-300">';
							html += '<i class="fa fa-arrow-left text-primary group-hover:text-white"></i>';
							html += '</div>';
							html += '</div>';
						});
						container.innerHTML = html;
						
						// إضافة تأثير hover
						var relatedArticles = container.querySelectorAll('.related-article');
						relatedArticles.forEach(function(item) {
							item.addEventListener('mouseenter', function() {
								this.style.background = '#f8f9fa';
							});
							item.addEventListener('mouseleave', function() {
								this.style.background = 'transparent';
							});
						});
					} else {
						container.innerHTML = '<p style="color: #999; text-align: center;">لا توجد مقالات أخرى</p>';
					}
				})
				.catch(error => {
					console.error('خطأ في جلب المقالات ذات الصلة:', error);
					container.innerHTML = '<p style="color: #999; text-align: center;">خطأ في تحميل المقالات</p>';
				});
		}
		
		
		window.addEventListener('DOMContentLoaded', function() {
			renderArticles();
			renderRelatedArticles();
		});
	})();
	
	// دالة زيادة المشاهدات - خارج IIFE للوصول من HTML
	window.incrementViews = function(articleId) {
		console.log('زيادة المشاهدات للمقال:', articleId);
		
		// تحديث فوري في الواجهة
		var viewsElement = document.querySelector(`[data-article-id="${articleId}"] .views-count`);
		console.log('عنصر المشاهدات:', viewsElement);
		
		if (viewsElement) {
			var currentViews = parseInt(viewsElement.textContent.replace(/,/g, '')) || 0;
			console.log('المشاهدات الحالية:', currentViews);
			viewsElement.textContent = (currentViews + 1).toLocaleString();
			console.log('المشاهدات الجديدة:', viewsElement.textContent);
		}
		
		// إرسال طلب للخادم
		fetch('api/increment-views.php', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
			},
			body: JSON.stringify({
				article_id: articleId
			})
		})
		.then(response => response.json())
		.then(data => {
			if (!data.success) {
				console.error('فشل في تحديث المشاهدات:', data.message);
				// إعادة تعيين العداد إذا فشل الطلب
				if (viewsElement) {
					var currentViews = parseInt(viewsElement.textContent.replace(/,/g, '')) || 0;
					viewsElement.textContent = (currentViews - 1).toLocaleString();
				}
			}
		})
		.catch(error => {
			console.error('خطأ في تحديث المشاهدات:', error);
			// إعادة تعيين العداد إذا فشل الطلب
			if (viewsElement) {
				var currentViews = parseInt(viewsElement.textContent.replace(/,/g, '')) || 0;
				viewsElement.textContent = (currentViews - 1).toLocaleString();
			}
		});
	};
	</script>
	<script>(function(s){s.dataset.zone='9717298',s.src='https://al5sm.com/tag.min.js'})([document.documentElement, document.body].filter(Boolean).pop().appendChild(document.createElement('script')))</script>
</body>
</html>


