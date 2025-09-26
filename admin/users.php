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

$pdo = getDBConnection();
$notice = null;

// Handlers: create, delete, upload_avatar, change_password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create_user') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = (string)($_POST['password'] ?? '');
            $is_admin_flag = isset($_POST['is_admin']) ? 1 : 0;
            if ($username && $email && $password) {
                if (userExists($username, $email)) {
                    $notice = ['type' => 'warn', 'text' => 'اسم المستخدم أو البريد مستخدم مسبقاً'];
                } else {
                    if (createUser($username, $email, $password)) {
                        if ($is_admin_flag) {
                            $stmt = $pdo->prepare("UPDATE users SET is_admin = 1 WHERE username = ?");
                            $stmt->execute([$username]);
                        }
                        $notice = ['type' => 'ok', 'text' => 'تم إنشاء المستخدم بنجاح'];
                    } else {
                        $notice = ['type' => 'err', 'text' => 'تعذر إنشاء المستخدم'];
                    }
                }
            } else {
                $notice = ['type' => 'warn', 'text' => 'جميع الحقول مطلوبة'];
            }
        } elseif ($action === 'delete_user') {
            $user_id = (int)($_POST['user_id'] ?? 0);
            if ($user_id > 0) {
                if ($user_id === (int)$_SESSION['user_id']) {
                    $notice = ['type' => 'warn', 'text' => 'لا يمكن حذف حسابك أثناء تسجيل الدخول'];
                } else {
                    deleteUserAvatar($user_id);
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $ok = $stmt->execute([$user_id]);
                    $notice = $ok ? ['type' => 'ok', 'text' => 'تم حذف المستخدم'] : ['type' => 'err', 'text' => 'تعذر حذف المستخدم'];
                }
            }
        } elseif ($action === 'upload_avatar') {
            $user_id = (int)($_POST['user_id'] ?? 0);
            if ($user_id > 0 && isset($_FILES['avatar'])) {
                $res = uploadAvatar($user_id, $_FILES['avatar']);
                $notice = $res['success'] ? ['type' => 'ok', 'text' => 'تم تحديث الصورة'] : ['type' => 'err', 'text' => ($res['message'] ?? 'خطأ في رفع الصورة')];
            }
        } elseif ($action === 'change_password') {
            $user_id = (int)($_POST['user_id'] ?? 0);
            $new_password = (string)($_POST['new_password'] ?? '');
            if ($user_id > 0 && $new_password) {
                $ok = updatePassword($user_id, $new_password);
                $notice = $ok ? ['type' => 'ok', 'text' => 'تم تغيير كلمة السر'] : ['type' => 'err', 'text' => 'تعذر تغيير كلمة السر'];
            } else {
                $notice = ['type' => 'warn', 'text' => 'كلمة السر مطلوبة'];
            }
        } elseif ($action === 'remove_admin') {
            // إزالة صلاحيات الإدارة
            $user_id = (int)($_POST['user_id'] ?? 0);
            if ($user_id > 0) {
                if ($user_id === (int)$_SESSION['user_id']) {
                    $notice = ['type' => 'warn', 'text' => 'لا يمكن إزالة صلاحيات الإدارة من حسابك'];
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET is_admin = 0 WHERE id = ?");
                    $ok = $stmt->execute([$user_id]);
                    $notice = $ok ? ['type' => 'ok', 'text' => 'تم إزالة صلاحيات الإدارة بنجاح'] : ['type' => 'err', 'text' => 'تعذر إزالة صلاحيات الإدارة'];
                }
            }
        } elseif ($action === 'promote_admin') {
            // ترقية المستخدم إلى مدير
            $user_id = (int)($_POST['user_id'] ?? 0);
            if ($user_id > 0) {
                $stmt = $pdo->prepare("UPDATE users SET is_admin = 1 WHERE id = ?");
                $ok = $stmt->execute([$user_id]);
                $notice = $ok ? ['type' => 'ok', 'text' => 'تم ترقية المستخدم إلى مدير بنجاح'] : ['type' => 'err', 'text' => 'تعذر ترقية المستخدم'];
            }
        }
    } catch (Throwable $e) {
        $notice = ['type' => 'err', 'text' => 'حدث خطأ غير متوقع'];
    }
}
$users = [];
try {
    $stmt = $pdo->query("SELECT id, username, email, avatar, is_admin, created_at FROM users ORDER BY created_at DESC LIMIT 100");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=5">
  <title>إدارة المستخدمين</title>
  <link rel="icon" type="image/png" href="../Favicon.png">
  <link rel="stylesheet" href="../css/font-awesome.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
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
    .avatar{
      width:38px;
      height:38px;
      border-radius:50%;
      object-fit:cover;
    }
    
    /* تحسينات التجاوب */
    @media (max-width: 640px) {
      .responsive-text { font-size: 0.875rem; }
      .responsive-icon { font-size: 1rem; }
      .responsive-padding { padding: 0.75rem; }
      .responsive-gap { gap: 0.5rem; }
      .avatar { width: 32px; height: 32px; }
    }
    
    @media (min-width: 641px) and (max-width: 768px) {
      .responsive-text { font-size: 1rem; }
      .responsive-icon { font-size: 1.125rem; }
      .responsive-padding { padding: 1rem; }
      .responsive-gap { gap: 0.75rem; }
      .avatar { width: 36px; height: 36px; }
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
      
      .avatar {
        width: 28px;
        height: 28px;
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
  </style>
</head>
<body class="bg-dark text-white min-h-screen">
  <div class="max-w-6xl mx-auto px-2 sm:px-4 py-4 sm:py-6">
    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4 gap-3 sm:gap-4">
      <h4 class="text-lg sm:text-xl md:text-2xl font-bold flex items-center gap-2 responsive-gap">
        <i class="fa fa-users text-brand responsive-icon"></i> 
        <span class="responsive-text">إدارة المستخدمين</span>
      </h4>
      <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
        <a class="inline-flex items-center gap-2 bg-card hover:bg-card/80 border border-white/10 px-3 py-2 rounded-xl responsive-gap mobile-full sm:w-auto" href="index.php">
          <i class="fa fa-arrow-right responsive-icon"></i> 
          <span class="responsive-text">لوحة التحكم</span>
        </a>
      </div>
    </div>

		<?php if ($notice): ?>
		<div class="mb-4 rounded-xl px-3 sm:px-4 py-2 sm:py-3 border responsive-text <?php echo $notice['type']==='ok'?'bg-emerald-500/15 text-emerald-300 border-emerald-500/30':($notice['type']==='warn'?'bg-yellow-500/15 text-yellow-300 border-yellow-500/30':'bg-red-500/15 text-red-300 border-red-500/30'); ?>"><?php echo htmlspecialchars($notice['text']); ?></div>
		<?php endif; ?>

		<div class="bg-card rounded-2xl p-3 sm:p-4 shadow-xl mb-4 sm:mb-6 card-hover border-contrast">
			<h5 class="mb-3 font-semibold flex items-center gap-2 responsive-gap">
				<i class="fa fa-user-plus text-brand responsive-icon"></i> 
				<span class="responsive-text">إضافة مستخدم</span>
			</h5>
			<form class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-2 sm:gap-3 items-end" method="post">
				<input type="hidden" name="action" value="create_user" />
				<div class="lg:col-span-1">
					<label class="block mb-1 text-white/80 responsive-text">الاسم</label>
					<input name="username" class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 responsive-text" required />
				</div>
				<div class="lg:col-span-2">
					<label class="block mb-1 text-white/80 responsive-text">البريد</label>
					<input type="email" name="email" class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 responsive-text" required />
				</div>
				<div class="lg:col-span-2">
					<label class="block mb-1 text-white/80 responsive-text">كلمة السر</label>
					<input type="text" name="password" class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 responsive-text" required />
				</div>
				<div class="flex items-center gap-2 lg:col-span-1">
					<input id="is_admin" type="checkbox" name="is_admin" class="w-4 h-4 accent-cyan-500" />
					<label for="is_admin" class="text-white/80 responsive-text">مدير</label>
				</div>
				<div class="lg:col-span-6">
					<button class="inline-flex items-center gap-2 bg-brand text-white px-4 py-2 rounded-xl responsive-gap">
						<i class="fa fa-save responsive-icon"></i> 
						<span class="responsive-text">إنشاء</span>
					</button>
				</div>
			</form>
		</div>

		<!-- إحصائيات المستخدمين -->
		<div class="grid grid-cols-1 xs:grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-4 mb-4 sm:mb-6">
			<div class="bg-card rounded-xl p-3 sm:p-4 border border-white/10 hover:border-brand/30 transition card-hover border-contrast">
				<div class="flex items-center justify-between">
					<div class="min-w-0 flex-1">
						<p class="text-white/60 text-xs sm:text-sm responsive-text">إجمالي المستخدمين</p>
						<p class="text-lg sm:text-2xl font-bold text-white responsive-text"><?php echo count($users); ?></p>
						<p class="text-xs text-white/40 mobile-text-sm">جميع المستخدمين</p>
					</div>
					<div class="w-10 h-10 sm:w-12 sm:h-12 bg-brand/20 rounded-xl flex items-center justify-center flex-shrink-0">
						<i class="fa fa-users text-brand text-lg sm:text-xl responsive-icon"></i>
					</div>
				</div>
			</div>
			
			<div class="bg-card rounded-xl p-3 sm:p-4 border border-white/10 hover:border-emerald-500/30 transition card-hover border-contrast">
				<div class="flex items-center justify-between">
					<div class="min-w-0 flex-1">
						<p class="text-white/60 text-xs sm:text-sm responsive-text">المديرين</p>
						<p class="text-lg sm:text-2xl font-bold text-emerald-400 responsive-text"><?php echo count(array_filter($users, fn($u) => $u['is_admin'])); ?></p>
						<p class="text-xs text-emerald-400/60 mobile-text-sm">صلاحيات إدارية</p>
					</div>
					<div class="w-10 h-10 sm:w-12 sm:h-12 bg-emerald-500/20 rounded-xl flex items-center justify-center flex-shrink-0">
						<i class="fa fa-crown text-emerald-400 text-lg sm:text-xl responsive-icon"></i>
					</div>
				</div>
			</div>
			
			<div class="bg-card rounded-xl p-3 sm:p-4 border border-white/10 hover:border-blue-500/30 transition card-hover border-contrast">
				<div class="flex items-center justify-between">
					<div class="min-w-0 flex-1">
						<p class="text-white/60 text-xs sm:text-sm responsive-text">المستخدمين العاديين</p>
						<p class="text-lg sm:text-2xl font-bold text-blue-400 responsive-text"><?php echo count(array_filter($users, fn($u) => !$u['is_admin'])); ?></p>
						<p class="text-xs text-blue-400/60 mobile-text-sm">مستخدمين عاديين</p>
					</div>
					<div class="w-10 h-10 sm:w-12 sm:h-12 bg-blue-500/20 rounded-xl flex items-center justify-center flex-shrink-0">
						<i class="fa fa-user text-blue-400 text-lg sm:text-xl responsive-icon"></i>
					</div>
				</div>
			</div>
			
			<div class="bg-card rounded-xl p-3 sm:p-4 border border-white/10 hover:border-purple-500/30 transition card-hover border-contrast">
				<div class="flex items-center justify-between">
					<div class="min-w-0 flex-1">
						<p class="text-white/60 text-xs sm:text-sm responsive-text">المستخدمين الجدد</p>
						<p class="text-lg sm:text-2xl font-bold text-purple-400 responsive-text"><?php 
							$today = date('Y-m-d');
							echo count(array_filter($users, fn($u) => date('Y-m-d', strtotime($u['created_at'])) === $today));
						?></p>
						<p class="text-xs text-purple-400/60 mobile-text-sm">اليوم</p>
					</div>
					<div class="w-10 h-10 sm:w-12 sm:h-12 bg-purple-500/20 rounded-xl flex items-center justify-center flex-shrink-0">
						<i class="fa fa-user-plus text-purple-400 text-lg sm:text-xl responsive-icon"></i>
					</div>
				</div>
			</div>
		</div>

		<div class="bg-card rounded-2xl p-3 sm:p-4 shadow-xl overflow-x-auto card-hover border-contrast">
			<div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4 gap-3 sm:gap-4">
				<h5 class="text-base sm:text-lg font-semibold text-white responsive-text">قائمة المستخدمين</h5>
				<div class="flex flex-col sm:flex-row items-start sm:items-center gap-2 sm:gap-3 w-full sm:w-auto">
					<!-- شريط البحث -->
					<div class="relative w-full sm:w-auto">
						<input type="text" id="searchUsers" placeholder="البحث في المستخدمين..." 
							   class="bg-dark2 border border-white/10 rounded-xl px-3 sm:px-4 py-2 pr-8 sm:pr-10 text-white placeholder-white/40 focus:border-brand focus:ring-1 focus:ring-brand w-full sm:w-64 responsive-text">
						<i class="fa fa-search absolute right-2 sm:right-3 top-1/2 transform -translate-y-1/2 text-white/40 responsive-icon"></i>
					</div>
					<div class="text-xs sm:text-sm text-white/60 responsive-text">
						عرض <span id="visibleCount"><?php echo count($users); ?></span> من <?php echo count($users); ?> مستخدم
					</div>
				</div>
			</div>
			<table class="min-w-full text-sm align-top">
        <thead class="text-white/70 bg-white/5">
					<tr class="border-b border-white/10">
						<th class="text-right py-3 px-4 font-semibold">#</th>
						<th class="text-right py-3 px-4 font-semibold">المستخدم</th>
						<th class="text-right py-3 px-4 font-semibold">البريد</th>
						<th class="text-right py-3 px-4 font-semibold">الدور</th>
						<th class="text-right py-3 px-4 font-semibold">تاريخ الانضمام</th>
						<th class="text-right py-3 px-4 font-semibold">إجراءات</th>
					</tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr class="border-b border-white/5 hover:bg-white/5 transition-colors">
            <td class="py-3 px-4 align-top">
              <span class="text-xs bg-white/10 text-white/60 px-2 py-1 rounded-full"><?php echo (int)$u['id']; ?></span>
            </td>
            <td class="py-3 px-4 align-top">
              <div class="flex items-center gap-3">
                <div class="relative">
                  <img class="avatar ring-2 ring-white/10" src="<?php echo htmlspecialchars(($u['avatar'] && file_exists(__DIR__ . '/../uploads/avatars/' . $u['avatar'])) ? ('../uploads/avatars/' . $u['avatar']) : '../images/avatar.jpg'); ?>" alt="">
                  <?php if ($u['is_admin']): ?>
                    <div class="absolute -top-1 -right-1 w-4 h-4 bg-emerald-500 rounded-full flex items-center justify-center">
                      <i class="fa fa-crown text-white text-xs"></i>
                    </div>
                  <?php endif; ?>
                </div>
                <div>
                  <span class="font-medium text-white"><?php echo htmlspecialchars($u['username']); ?></span>
                  <?php if ($u['is_admin']): ?>
                    <div class="text-xs text-emerald-400">مدير النظام</div>
                  <?php endif; ?>
                </div>
              </div>
            </td>
            <td class="py-3 px-4 align-top">
              <div class="text-white/80"><?php echo htmlspecialchars($u['email']); ?></div>
            </td>
            <td class="py-3 px-4 align-top">
              <span class="inline-flex items-center gap-1 text-xs px-3 py-1 rounded-full <?php echo $u['is_admin']? 'bg-emerald-500/15 text-emerald-300 border border-emerald-500/30':'bg-blue-500/15 text-blue-300 border border-blue-500/30'; ?>">
                <i class="fa <?php echo $u['is_admin']? 'fa-crown' : 'fa-user'; ?>"></i>
                <?php echo $u['is_admin']? 'مدير':'مستخدم'; ?>
              </span>
            </td>
            <td class="py-3 px-4 align-top">
              <div class="text-white/60 text-sm"><?php echo htmlspecialchars(date('Y-m-d', strtotime($u['created_at']))); ?></div>
              <div class="text-xs text-white/40"><?php echo htmlspecialchars(date('H:i', strtotime($u['created_at']))); ?></div>
              <div class="text-xs text-white/30 mt-1">
                <?php 
                $days_ago = floor((time() - strtotime($u['created_at'])) / (60 * 60 * 24));
                if ($days_ago == 0) echo 'اليوم';
                elseif ($days_ago == 1) echo 'أمس';
                elseif ($days_ago < 7) echo "منذ $days_ago أيام";
                elseif ($days_ago < 30) echo "منذ " . floor($days_ago / 7) . " أسابيع";
                else echo "منذ " . floor($days_ago / 30) . " أشهر";
                ?>
              </div>
            </td>
						<td class="py-3 px-4 align-top">
							<div class="flex flex-wrap gap-2">
								<!-- حذف المستخدم -->
								<form method="post" class="inline" onsubmit="return confirm('تأكيد حذف المستخدم <?php echo htmlspecialchars($u['username']); ?>؟');">
									<input type="hidden" name="action" value="delete_user" />
									<input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>" />
									<button type="submit" class="inline-flex items-center gap-1 bg-red-500/20 text-red-300 border border-red-500/30 hover:bg-red-500/30 px-3 py-2 rounded-lg transition text-xs">
										<i class="fa fa-trash"></i>
										<span class="hidden sm:inline">حذف</span>
									</button>
								</form>
								
								<!-- رفع صورة -->
								<form method="post" enctype="multipart/form-data" class="inline">
									<input type="hidden" name="action" value="upload_avatar" />
									<input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>" />
									<label class="inline-flex items-center gap-1 bg-blue-500/20 text-blue-300 border border-blue-500/30 hover:bg-blue-500/30 px-3 py-2 rounded-lg cursor-pointer transition text-xs">
										<i class="fa fa-upload"></i>
										<span class="hidden sm:inline">صورة</span>
										<input type="file" name="avatar" accept="image/*" class="hidden" onchange="this.form.submit()" />
									</label>
								</form>
								
								<!-- تغيير كلمة السر -->
								<button onclick="togglePasswordModal(<?php echo (int)$u['id']; ?>, '<?php echo htmlspecialchars($u['username']); ?>')" class="inline-flex items-center gap-1 bg-yellow-500/20 text-yellow-300 border border-yellow-500/30 hover:bg-yellow-500/30 px-3 py-2 rounded-lg transition text-xs">
									<i class="fa fa-key"></i>
									<span class="hidden sm:inline">كلمة سر</span>
								</button>
								
								<?php if ($u['is_admin']): ?>
									<!-- إزالة الإدارة -->
									<form method="post" class="inline" onsubmit="return confirm('تأكيد إزالة صلاحيات الإدارة من <?php echo htmlspecialchars($u['username']); ?>؟');">
										<input type="hidden" name="action" value="remove_admin" />
										<input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>" />
										<button type="submit" class="inline-flex items-center gap-1 bg-orange-500/20 text-orange-300 border border-orange-500/30 hover:bg-orange-500/30 px-3 py-2 rounded-lg transition text-xs">
											<i class="fa fa-user-minus"></i>
											<span class="hidden sm:inline">إزالة إدارة</span>
										</button>
									</form>
								<?php else: ?>
									<!-- ترقية إلى مدير -->
									<form method="post" class="inline" onsubmit="return confirm('تأكيد ترقية <?php echo htmlspecialchars($u['username']); ?> إلى مدير؟');">
										<input type="hidden" name="action" value="promote_admin" />
									<input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>" />
										<button type="submit" class="inline-flex items-center gap-1 bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 hover:bg-emerald-500/30 px-3 py-2 rounded-lg transition text-xs">
											<i class="fa fa-crown"></i>
											<span class="hidden sm:inline">ترقية</span>
										</button>
								</form>
								<?php endif; ?>
							</div>
						</td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- نافذة منبثقة لتغيير كلمة السر -->
  <div id="passwordModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50">
    <div class="bg-card rounded-2xl p-6 max-w-md w-full mx-4 border border-white/10">
      <div class="flex items-center justify-between mb-4">
        <h5 class="text-xl font-bold text-white">تغيير كلمة السر</h5>
        <button onclick="togglePasswordModal()" class="text-white/60 hover:text-white">
          <i class="fa fa-times text-xl"></i>
        </button>
      </div>
      
      <form method="post" class="space-y-4">
        <input type="hidden" name="action" value="change_password" />
        <input type="hidden" name="user_id" id="passwordUserId" />
        
        <div>
          <label class="block text-sm text-white/80 mb-2">المستخدم: <span id="passwordUsername" class="text-brand"></span></label>
          <input type="password" name="new_password" placeholder="كلمة السر الجديدة" required 
                 class="w-full bg-dark2 border border-white/10 rounded-xl px-3 py-2 text-white focus:border-brand focus:ring-1 focus:ring-brand">
        </div>
        
        <div class="flex gap-3">
          <button type="submit" class="flex-1 bg-brand text-white px-4 py-2 rounded-xl hover:bg-brand/80 transition">
            <i class="fa fa-key mr-2"></i> تغيير كلمة السر
          </button>
          <button type="button" onclick="togglePasswordModal()" class="px-4 py-2 border border-white/20 rounded-xl hover:bg-white/10 transition">
            إلغاء
          </button>
        </div>
      </form>
    </div>
  </div>


  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script>
    function togglePasswordModal(userId = null, username = '') {
      const modal = document.getElementById('passwordModal');
      if (userId) {
        document.getElementById('passwordUserId').value = userId;
        document.getElementById('passwordUsername').textContent = username;
      }
      modal.classList.toggle('hidden');
      modal.classList.toggle('flex');
    }
    
    // إغلاق النوافذ عند النقر خارجها
    document.getElementById('passwordModal').addEventListener('click', function(e) {
      if (e.target === this) {
        togglePasswordModal();
      }
    });
    
    // تأثيرات تفاعلية للأزرار
    document.querySelectorAll('button, a').forEach(btn => {
      btn.addEventListener('click', function() {
        this.style.transform = 'scale(0.95)';
        setTimeout(() => {
          this.style.transform = '';
        }, 150);
      });
    });
    
    // تحسين تجربة المستخدم
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('[id$="Modal"]').forEach(modal => {
          if (!modal.classList.contains('hidden')) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
          }
        });
      }
    });
    
    // وظيفة البحث في المستخدمين
    document.getElementById('searchUsers').addEventListener('input', function() {
      const searchTerm = this.value.toLowerCase();
      const rows = document.querySelectorAll('tbody tr');
      let visibleCount = 0;
      
      rows.forEach(row => {
        const username = row.querySelector('td:nth-child(2) span').textContent.toLowerCase();
        const email = row.querySelector('td:nth-child(3)').textContent.toLowerCase();
        const role = row.querySelector('td:nth-child(4)').textContent.toLowerCase();
        
        if (username.includes(searchTerm) || email.includes(searchTerm) || role.includes(searchTerm)) {
          row.style.display = '';
          visibleCount++;
        } else {
          row.style.display = 'none';
        }
      });
      
      document.getElementById('visibleCount').textContent = visibleCount;
    });
    
    // تأثيرات إضافية للجدول
    document.querySelectorAll('tbody tr').forEach(row => {
      row.addEventListener('mouseenter', function() {
        this.style.backgroundColor = 'rgba(255, 255, 255, 0.05)';
      });
      
      row.addEventListener('mouseleave', function() {
        this.style.backgroundColor = '';
      });
    });
  </script>
</body>
</html>


