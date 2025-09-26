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

// إنشاء جدول الإشعارات إذا لم يكن موجوداً
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
        icon VARCHAR(100) DEFAULT NULL,
        target ENUM('all', 'logged_in', 'guests') DEFAULT 'all',
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        expires_at TIMESTAMP NULL,
        created_by INT,
        FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
    )");
    
    // إضافة حقل الأيقونة إذا لم يكن موجوداً
    try {
        $pdo->exec("ALTER TABLE notifications ADD COLUMN icon VARCHAR(100) DEFAULT NULL AFTER type");
    } catch (PDOException $e) {
        // الحقل موجود بالفعل
    }
} catch (PDOException $e) {
    error_log("خطأ في إنشاء جدول الإشعارات: " . $e->getMessage());
}

// معالجة الطلبات
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'create_notification') {
            $title = trim($_POST['title'] ?? '');
            $message = trim($_POST['message'] ?? '');
            $type = $_POST['type'] ?? 'info';
            $icon = $_POST['icon'] ?? '';
            $target = $_POST['target'] ?? 'all';
            $expires_at = !empty($_POST['expires_at']) ? $_POST['expires_at'] : null;
            
            if ($title && $message) {
                $stmt = $pdo->prepare("INSERT INTO notifications (title, message, type, icon, target, expires_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $ok = $stmt->execute([$title, $message, $type, $icon, $target, $expires_at, $_SESSION['user_id']]);
                $notice = $ok ? ['type' => 'ok', 'text' => 'تم إنشاء الإشعار بنجاح'] : ['type' => 'err', 'text' => 'تعذر إنشاء الإشعار'];
            } else {
                $notice = ['type' => 'warn', 'text' => 'العنوان والرسالة مطلوبان'];
            }
        } elseif ($action === 'toggle_notification') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare("UPDATE notifications SET is_active = NOT is_active WHERE id = ?");
                $ok = $stmt->execute([$id]);
                $notice = $ok ? ['type' => 'ok', 'text' => 'تم تحديث حالة الإشعار'] : ['type' => 'err', 'text' => 'تعذر تحديث الإشعار'];
            }
        } elseif ($action === 'delete_notification') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
                $ok = $stmt->execute([$id]);
                $notice = $ok ? ['type' => 'ok', 'text' => 'تم حذف الإشعار'] : ['type' => 'err', 'text' => 'تعذر حذف الإشعار'];
            }
        }
    } catch (Throwable $e) {
        $notice = ['type' => 'err', 'text' => 'حدث خطأ غير متوقع'];
    }
}

// جلب الإشعارات
$notifications = [];
try {
    $stmt = $pdo->query("SELECT n.*, u.username as created_by_name FROM notifications n 
                        LEFT JOIN users u ON n.created_by = u.id 
                        ORDER BY n.created_at DESC");
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log("خطأ في جلب الإشعارات: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>إدارة الإشعارات</title>
  <link rel="icon" type="image/png" href="../Favicon.png">
  <link rel="stylesheet" href="../css/font-awesome.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
  <script>
    tailwind.config = { 
      theme: { 
        extend: { 
          fontFamily: { tajawal: ['Tajawal','ui-sans-serif','system-ui'] }, 
          colors:{ dark:'#0F121E', dark2:'#0B0D13', card:'#15192B', brand:'#00ACC1' } 
        } 
      } 
    }
  </script>
  <style> 
    body{font-family:'Tajawal',ui-sans-serif,system-ui} 
    
    /* تحسينات التجاوب الأساسية */
    .container-responsive {
      max-width: 100%;
      margin: 0 auto;
      padding: 0 1rem;
    }
    
    @media (min-width: 640px) {
      .container-responsive { padding: 0 1.5rem; }
    }
    
    @media (min-width: 1024px) {
      .container-responsive { padding: 0 2rem; }
    }
    
    @media (min-width: 1280px) {
      .container-responsive { padding: 0 2.5rem; }
    }
    
    /* تحسين البطاقات */
    .notification-card { 
      transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
      backdrop-filter: blur(10px);
      width: 100%;
    }
    
    @media (min-width: 768px) {
      .notification-card:hover { 
        transform: translateY(-4px) scale(1.02);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.3);
      }
    }
    
    /* تحسين الشبكة */
    .grid-responsive {
      display: grid;
      gap: 1rem;
      grid-template-columns: 1fr;
    }
    
    @media (min-width: 640px) {
      .grid-responsive { 
        grid-template-columns: repeat(2, 1fr);
        gap: 1.5rem;
      }
    }
    
    @media (min-width: 1024px) {
      .grid-responsive { 
        grid-template-columns: repeat(4, 1fr);
        gap: 2rem;
      }
    }
    
    /* تحسين النصوص */
    .text-responsive-xs { font-size: 0.75rem; }
    .text-responsive-sm { font-size: 0.875rem; }
    .text-responsive-base { font-size: 1rem; }
    .text-responsive-lg { font-size: 1.125rem; }
    .text-responsive-xl { font-size: 1.25rem; }
    .text-responsive-2xl { font-size: 1.5rem; }
    .text-responsive-3xl { font-size: 1.875rem; }
    .text-responsive-4xl { font-size: 2.25rem; }
    
    @media (min-width: 640px) {
      .text-responsive-xs { font-size: 0.875rem; }
      .text-responsive-sm { font-size: 1rem; }
      .text-responsive-base { font-size: 1.125rem; }
      .text-responsive-lg { font-size: 1.25rem; }
      .text-responsive-xl { font-size: 1.5rem; }
      .text-responsive-2xl { font-size: 1.875rem; }
      .text-responsive-3xl { font-size: 2.25rem; }
      .text-responsive-4xl { font-size: 3rem; }
    }
    
    @media (min-width: 1024px) {
      .text-responsive-xs { font-size: 1rem; }
      .text-responsive-sm { font-size: 1.125rem; }
      .text-responsive-base { font-size: 1.25rem; }
      .text-responsive-lg { font-size: 1.5rem; }
      .text-responsive-xl { font-size: 1.875rem; }
      .text-responsive-2xl { font-size: 2.25rem; }
      .text-responsive-3xl { font-size: 3rem; }
      .text-responsive-4xl { font-size: 4rem; }
    }
    
    /* تحسين الأزرار */
    .btn-responsive {
      padding: 0.75rem 1rem;
      font-size: 0.875rem;
      border-radius: 0.75rem;
    }
    
    @media (min-width: 640px) {
      .btn-responsive {
        padding: 1rem 1.5rem;
        font-size: 1rem;
        border-radius: 1rem;
      }
    }
    
    @media (min-width: 1024px) {
      .btn-responsive {
        padding: 1.25rem 2rem;
        font-size: 1.125rem;
        border-radius: 1.25rem;
      }
    }
    
    /* تحسين الأيقونات */
    .icon-responsive-sm { font-size: 1rem; }
    .icon-responsive-base { font-size: 1.25rem; }
    .icon-responsive-lg { font-size: 1.5rem; }
    .icon-responsive-xl { font-size: 2rem; }
    .icon-responsive-2xl { font-size: 2.5rem; }
    
    @media (min-width: 640px) {
      .icon-responsive-sm { font-size: 1.25rem; }
      .icon-responsive-base { font-size: 1.5rem; }
      .icon-responsive-lg { font-size: 2rem; }
      .icon-responsive-xl { font-size: 2.5rem; }
      .icon-responsive-2xl { font-size: 3rem; }
    }
    
    @media (min-width: 1024px) {
      .icon-responsive-sm { font-size: 1.5rem; }
      .icon-responsive-base { font-size: 2rem; }
      .icon-responsive-lg { font-size: 2.5rem; }
      .icon-responsive-xl { font-size: 3rem; }
      .icon-responsive-2xl { font-size: 4rem; }
    }
    
    /* تحسين المسافات */
    .spacing-responsive-xs { margin: 0.5rem; }
    .spacing-responsive-sm { margin: 1rem; }
    .spacing-responsive-base { margin: 1.5rem; }
    .spacing-responsive-lg { margin: 2rem; }
    .spacing-responsive-xl { margin: 3rem; }
    
    @media (min-width: 640px) {
      .spacing-responsive-xs { margin: 0.75rem; }
      .spacing-responsive-sm { margin: 1.5rem; }
      .spacing-responsive-base { margin: 2rem; }
      .spacing-responsive-lg { margin: 3rem; }
      .spacing-responsive-xl { margin: 4rem; }
    }
    
    @media (min-width: 1024px) {
      .spacing-responsive-xs { margin: 1rem; }
      .spacing-responsive-sm { margin: 2rem; }
      .spacing-responsive-base { margin: 3rem; }
      .spacing-responsive-lg { margin: 4rem; }
      .spacing-responsive-xl { margin: 6rem; }
    }
    
    .glass-effect {
      background: rgba(21, 25, 43, 0.8);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 255, 255, 0.1);
    }
    
    .gradient-border {
      position: relative;
      background: linear-gradient(135deg, rgba(15, 23, 42, 0.9), rgba(30, 41, 59, 0.9));
      border-radius: 16px;
    }
    
    @media (max-width: 640px) {
      .gradient-border { border-radius: 12px; }
    }
    
    .gradient-border::before {
      content: '';
      position: absolute;
      inset: 0;
      padding: 2px;
      background: linear-gradient(135deg, #00ACC1, #3B82F6, #10B981);
      border-radius: inherit;
      mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
      mask-composite: exclude;
      -webkit-mask-composite: xor;
    }
    
    .pulse-animation {
      animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.7; }
    }
    
    .slide-in {
      animation: slideIn 0.5s ease-out;
    }
    
    @keyframes slideIn {
      from { transform: translateX(100%); opacity: 0; }
      to { transform: translateX(0); opacity: 1; }
    }
    
    .notification-type-badge {
      position: relative;
      overflow: hidden;
    }
    
    .notification-type-badge::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
      transition: left 0.5s;
    }
    
    @media (min-width: 768px) {
      .notification-type-badge:hover::before {
        left: 100%;
      }
    }
    
    /* تحسين النافذة المنبثقة */
    .modal-responsive {
      padding: 1rem;
      margin: 0.5rem;
      max-height: 95vh;
      overflow-y: auto;
      max-width: 95vw;
    }
    
    @media (min-width: 640px) {
      .modal-responsive {
        padding: 1.5rem;
        margin: 1rem;
        max-height: 90vh;
        max-width: 90vw;
      }
    }
    
    @media (min-width: 768px) {
      .modal-responsive {
        padding: 2rem;
        margin: 2rem;
        max-height: 85vh;
        max-width: 80vw;
      }
    }
    
    @media (min-width: 1024px) {
      .modal-responsive {
        padding: 2.5rem;
        margin: 3rem;
        max-height: 80vh;
        max-width: 70vw;
      }
    }
    
    @media (min-width: 1280px) {
      .modal-responsive {
        padding: 3rem;
        margin: 4rem;
        max-height: 75vh;
        max-width: 60vw;
      }
    }
    
    /* تحسين النماذج */
    .form-responsive {
      gap: 0.75rem;
    }
    
    @media (min-width: 640px) {
      .form-responsive { gap: 1rem; }
    }
    
    @media (min-width: 1024px) {
      .form-responsive { gap: 1.5rem; }
    }
    
    /* تحسين الشبكة الداخلية */
    .grid-form-responsive {
      display: grid;
      gap: 0.75rem;
      grid-template-columns: 1fr;
    }
    
    @media (min-width: 768px) {
      .grid-form-responsive {
        grid-template-columns: repeat(2, 1fr);
        gap: 1rem;
      }
    }
    
    /* تحسين أيقونات النموذج */
    .icon-grid-responsive {
      display: grid;
      gap: 0.5rem;
      grid-template-columns: repeat(4, 1fr);
    }
    
    @media (min-width: 640px) {
      .icon-grid-responsive {
        grid-template-columns: repeat(6, 1fr);
        gap: 0.75rem;
      }
    }
    
    @media (min-width: 1024px) {
      .icon-grid-responsive {
        grid-template-columns: repeat(8, 1fr);
        gap: 1rem;
      }
    }
    
    /* تحسين النصوص الطويلة */
    .text-truncate-responsive {
      overflow: hidden;
      text-overflow: ellipsis;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
    }
    
    @media (min-width: 640px) {
      .text-truncate-responsive {
        -webkit-line-clamp: 3;
      }
    }
    
    /* تحسين التمرير */
    .scroll-smooth {
      scroll-behavior: smooth;
    }
    
    /* تحسين اللمس للأجهزة المحمولة */
    @media (max-width: 768px) {
      .touch-target {
        min-height: 44px;
        min-width: 44px;
      }
    }
  </style>
</head>
<body class="bg-dark text-white min-h-screen scroll-smooth">
  <div class="container-responsive py-4 sm:py-6">
    <!-- الهيدر المحسن -->
    <div class="gradient-border p-4 sm:p-6 mb-6 sm:mb-8 slide-in">
      <div class="flex flex-col lg:flex-row items-start lg:items-center justify-between gap-4 lg:gap-0">
        <div class="flex items-center gap-3 sm:gap-4">
          <div class="w-12 h-12 sm:w-16 sm:h-16 bg-gradient-to-br from-brand to-blue-500 rounded-xl sm:rounded-2xl flex items-center justify-center shadow-lg">
            <i class="fa fa-bell text-white icon-responsive-lg"></i>
          </div>
          <div>
            <h4 class="text-responsive-2xl sm:text-responsive-3xl lg:text-responsive-4xl font-bold text-white mb-1 sm:mb-2">إدارة الإشعارات</h4>
            <p class="text-white/60 text-responsive-sm sm:text-responsive-base">إدارة وإرسال الإشعارات للمستخدمين</p>
          </div>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3 w-full lg:w-auto">
          <button onclick="toggleCreateModal()" class="group inline-flex items-center justify-center gap-2 sm:gap-3 bg-gradient-to-r from-brand to-blue-500 text-white btn-responsive hover:from-brand/80 hover:to-blue-500/80 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:scale-105 touch-target">
            <i class="fa fa-plus icon-responsive-sm group-hover:rotate-90 transition-transform duration-300"></i>
            <span class="font-semibold text-responsive-sm sm:text-responsive-base">إشعار جديد</span>
          </button>
          <a class="group inline-flex items-center justify-center gap-2 glass-effect hover:bg-white/10 border border-white/10 btn-responsive transition-all duration-300 touch-target" href="index.php">
            <i class="fa fa-arrow-right icon-responsive-sm group-hover:translate-x-1 transition-transform duration-300"></i>
            <span class="text-responsive-sm sm:text-responsive-base">لوحة التحكم</span>
          </a>
        </div>
      </div>
    </div>

    <?php if ($notice): ?>
    <div class="mb-4 sm:mb-6 glass-effect rounded-xl sm:rounded-2xl px-4 sm:px-6 py-3 sm:py-4 border slide-in <?php echo $notice['type']==='ok'?'bg-emerald-500/10 text-emerald-300 border-emerald-500/30':($notice['type']==='warn'?'bg-yellow-500/10 text-yellow-300 border-yellow-500/30':'bg-red-500/10 text-red-300 border-red-500/30'); ?>">
      <div class="flex items-center gap-2 sm:gap-3">
        <div class="w-6 h-6 sm:w-8 sm:h-8 rounded-full flex items-center justify-center <?php echo $notice['type']==='ok'?'bg-emerald-500/20':($notice['type']==='warn'?'bg-yellow-500/20':'bg-red-500/20'); ?>">
          <i class="fa <?php echo $notice['type']==='ok'?'fa-check':($notice['type']==='warn'?'fa-exclamation-triangle':'fa-times'); ?> icon-responsive-xs"></i>
        </div>
        <span class="font-medium text-responsive-sm sm:text-responsive-base"><?php echo htmlspecialchars($notice['text']); ?></span>
      </div>
    </div>
    <?php endif; ?>

    <!-- إحصائيات الإشعارات المحسنة -->
    <div class="grid-responsive mb-6 sm:mb-8">
      <div class="glass-effect rounded-xl sm:rounded-2xl p-4 sm:p-6 border border-white/10 hover:border-brand/30 transition-all duration-300 group slide-in">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-white/60 text-responsive-xs sm:text-responsive-sm font-medium mb-1">إجمالي الإشعارات</p>
            <p class="text-responsive-xl sm:text-responsive-2xl lg:text-responsive-3xl font-bold text-white group-hover:text-brand transition-colors duration-300"><?php echo count($notifications); ?></p>
          </div>
          <div class="w-10 h-10 sm:w-14 sm:h-14 bg-gradient-to-br from-brand/20 to-brand/10 rounded-xl sm:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
            <i class="fa fa-bell text-brand icon-responsive-lg"></i>
          </div>
        </div>
        <div class="mt-3 sm:mt-4 h-1 bg-white/10 rounded-full overflow-hidden">
          <div class="h-full bg-gradient-to-r from-brand to-blue-500 rounded-full w-full"></div>
        </div>
      </div>
      
      <div class="glass-effect rounded-xl sm:rounded-2xl p-4 sm:p-6 border border-white/10 hover:border-emerald-500/30 transition-all duration-300 group slide-in">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-white/60 text-responsive-xs sm:text-responsive-sm font-medium mb-1">نشطة</p>
            <p class="text-responsive-xl sm:text-responsive-2xl lg:text-responsive-3xl font-bold text-emerald-400 group-hover:text-emerald-300 transition-colors duration-300"><?php echo count(array_filter($notifications, fn($n) => $n['is_active'])); ?></p>
          </div>
          <div class="w-10 h-10 sm:w-14 sm:h-14 bg-gradient-to-br from-emerald-500/20 to-emerald-500/10 rounded-xl sm:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
            <i class="fa fa-check-circle text-emerald-400 icon-responsive-lg"></i>
          </div>
        </div>
        <div class="mt-3 sm:mt-4 h-1 bg-white/10 rounded-full overflow-hidden">
          <div class="h-full bg-gradient-to-r from-emerald-500 to-green-500 rounded-full w-full"></div>
        </div>
      </div>
      
      <div class="glass-effect rounded-xl sm:rounded-2xl p-4 sm:p-6 border border-white/10 hover:border-yellow-500/30 transition-all duration-300 group slide-in">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-white/60 text-responsive-xs sm:text-responsive-sm font-medium mb-1">منتهية الصلاحية</p>
            <p class="text-responsive-xl sm:text-responsive-2xl lg:text-responsive-3xl font-bold text-yellow-400 group-hover:text-yellow-300 transition-colors duration-300"><?php 
              $expired = count(array_filter($notifications, fn($n) => $n['expires_at'] && strtotime($n['expires_at']) < time()));
              echo $expired;
            ?></p>
          </div>
          <div class="w-10 h-10 sm:w-14 sm:h-14 bg-gradient-to-br from-yellow-500/20 to-yellow-500/10 rounded-xl sm:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
            <i class="fa fa-clock text-yellow-400 icon-responsive-lg"></i>
          </div>
        </div>
        <div class="mt-3 sm:mt-4 h-1 bg-white/10 rounded-full overflow-hidden">
          <div class="h-full bg-gradient-to-r from-yellow-500 to-orange-500 rounded-full w-full"></div>
        </div>
      </div>
      
      <div class="glass-effect rounded-xl sm:rounded-2xl p-4 sm:p-6 border border-white/10 hover:border-blue-500/30 transition-all duration-300 group slide-in">
        <div class="flex items-center justify-between">
          <div>
            <p class="text-white/60 text-responsive-xs sm:text-responsive-sm font-medium mb-1">لجميع الزوار</p>
            <p class="text-responsive-xl sm:text-responsive-2xl lg:text-responsive-3xl font-bold text-blue-400 group-hover:text-blue-300 transition-colors duration-300"><?php echo count(array_filter($notifications, fn($n) => $n['target'] === 'all')); ?></p>
          </div>
          <div class="w-10 h-10 sm:w-14 sm:h-14 bg-gradient-to-br from-blue-500/20 to-blue-500/10 rounded-xl sm:rounded-2xl flex items-center justify-center group-hover:scale-110 transition-transform duration-300">
            <i class="fa fa-globe text-blue-400 icon-responsive-lg"></i>
          </div>
        </div>
        <div class="mt-3 sm:mt-4 h-1 bg-white/10 rounded-full overflow-hidden">
          <div class="h-full bg-gradient-to-r from-blue-500 to-purple-500 rounded-full w-full"></div>
        </div>
      </div>
    </div>

    <!-- قائمة الإشعارات المحسنة -->
    <div class="glass-effect rounded-xl sm:rounded-2xl p-4 sm:p-6 lg:p-8 shadow-xl slide-in">
      <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-6 sm:mb-8 gap-4 sm:gap-0">
        <h5 class="text-responsive-xl sm:text-responsive-2xl font-bold text-white flex items-center gap-2 sm:gap-3">
          <i class="fa fa-list text-brand icon-responsive-base"></i>
          قائمة الإشعارات
        </h5>
        <div class="flex items-center gap-2 sm:gap-3">
          <div class="glass-effect px-3 sm:px-4 py-2 rounded-lg sm:rounded-xl border border-white/10">
            <span class="text-white/60 text-responsive-xs sm:text-responsive-sm">إجمالي: </span>
            <span class="text-brand font-semibold text-responsive-sm sm:text-responsive-base"><?php echo count($notifications); ?></span>
          </div>
        </div>
      </div>
      
      <?php if (empty($notifications)): ?>
        <div class="text-center py-8 sm:py-12 lg:py-16">
          <div class="w-16 h-16 sm:w-20 sm:h-20 lg:w-24 lg:h-24 bg-gradient-to-br from-brand/20 to-brand/10 rounded-2xl sm:rounded-3xl flex items-center justify-center mx-auto mb-4 sm:mb-6">
            <i class="fa fa-bell-slash text-brand icon-responsive-2xl"></i>
          </div>
          <h3 class="text-responsive-xl sm:text-responsive-2xl font-bold text-white mb-2 sm:mb-3">لا توجد إشعارات بعد</h3>
          <p class="text-white/60 text-responsive-sm sm:text-responsive-base lg:text-responsive-lg mb-4 sm:mb-6">ابدأ بإنشاء أول إشعار للمستخدمين</p>
          <button onclick="toggleCreateModal()" class="inline-flex items-center gap-2 bg-gradient-to-r from-brand to-blue-500 text-white btn-responsive hover:from-brand/80 hover:to-blue-500/80 transition-all duration-300 shadow-lg hover:shadow-xl transform hover:scale-105 touch-target">
            <i class="fa fa-plus icon-responsive-sm"></i>
            <span class="text-responsive-sm sm:text-responsive-base">إنشاء إشعار جديد</span>
          </button>
        </div>
      <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
          <?php foreach ($notifications as $index => $notification): ?>
          <div class="notification-card glass-effect rounded-xl sm:rounded-2xl p-4 sm:p-6 border border-white/10 slide-in" style="animation-delay: <?php echo $index * 0.1; ?>s;">
            <!-- الهيدر -->
            <div class="flex items-start justify-between mb-3 sm:mb-4">
              <div class="flex items-center gap-3 sm:gap-4">
                <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl flex items-center justify-center <?php 
                  echo $notification['type'] === 'error' ? 'bg-red-500/20 border-2 border-red-500/30' : 
                       ($notification['type'] === 'warning' ? 'bg-yellow-500/20 border-2 border-yellow-500/30' : 
                       ($notification['type'] === 'success' ? 'bg-emerald-500/20 border-2 border-emerald-500/30' : 'bg-blue-500/20 border-2 border-blue-500/30')); 
                ?>">
                  <?php if (!empty($notification['icon'])): ?>
                    <i class="fa <?php echo htmlspecialchars($notification['icon']); ?> icon-responsive-sm <?php 
                      echo $notification['type'] === 'error' ? 'text-red-400' : 
                           ($notification['type'] === 'warning' ? 'text-yellow-400' : 
                           ($notification['type'] === 'success' ? 'text-emerald-400' : 'text-blue-400')); 
                    ?>"></i>
                  <?php else: ?>
                    <i class="fa <?php 
                      echo $notification['type'] === 'error' ? 'fa-times text-red-400' : 
                           ($notification['type'] === 'warning' ? 'fa-exclamation-triangle text-yellow-400' : 
                           ($notification['type'] === 'success' ? 'fa-check text-emerald-400' : 'fa-info text-blue-400')); 
                    ?> icon-responsive-sm"></i>
                  <?php endif; ?>
                </div>
                <div class="flex-1 min-w-0">
                  <h6 class="font-bold text-white text-responsive-sm sm:text-responsive-base lg:text-responsive-lg mb-1 truncate"><?php echo htmlspecialchars($notification['title']); ?></h6>
                  <div class="flex flex-wrap items-center gap-1 sm:gap-2">
                    <span class="notification-type-badge text-responsive-xs px-2 sm:px-3 py-1 rounded-full <?php 
                      echo $notification['type'] === 'error' ? 'bg-red-500/20 text-red-300' : 
                           ($notification['type'] === 'warning' ? 'bg-yellow-500/20 text-yellow-300' : 
                           ($notification['type'] === 'success' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-blue-500/20 text-blue-300')); 
                    ?>">
                      <?php echo ucfirst($notification['type']); ?>
                    </span>
                    <span class="text-responsive-xs px-2 sm:px-3 py-1 rounded-full <?php 
                      echo $notification['is_active'] ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-gray-500/20 text-gray-300 border border-gray-500/30';
                    ?>">
                      <i class="fa <?php echo $notification['is_active'] ? 'fa-play' : 'fa-pause'; ?> mr-1"></i>
                      <?php echo $notification['is_active'] ? 'نشط' : 'غير نشط'; ?>
                    </span>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- المحتوى -->
            <p class="text-white/80 text-responsive-xs sm:text-responsive-sm mb-3 sm:mb-4 text-truncate-responsive leading-relaxed"><?php echo htmlspecialchars($notification['message']); ?></p>
            
            <!-- المعلومات الإضافية -->
            <div class="space-y-2 sm:space-y-3 mb-3 sm:mb-4">
              <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 sm:gap-0 text-responsive-xs text-white/60">
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-2 sm:gap-4">
                  <span class="flex items-center gap-1 sm:gap-2 glass-effect px-2 sm:px-3 py-1 sm:py-2 rounded-lg">
                    <i class="fa fa-user text-brand icon-responsive-xs"></i>
                    <span class="truncate"><?php echo htmlspecialchars($notification['created_by_name'] ?? 'غير محدد'); ?></span>
                  </span>
                  <span class="flex items-center gap-1 sm:gap-2 glass-effect px-2 sm:px-3 py-1 sm:py-2 rounded-lg">
                    <i class="fa fa-calendar text-brand icon-responsive-xs"></i>
                    <span><?php echo date('Y-m-d H:i', strtotime($notification['created_at'])); ?></span>
                  </span>
                </div>
                <span class="glass-effect px-2 sm:px-3 py-1 sm:py-2 rounded-lg border border-white/10">
                  <i class="fa fa-users mr-1 icon-responsive-xs"></i>
                  <?php 
                  echo $notification['target'] === 'all' ? 'جميع الزوار' : 
                       ($notification['target'] === 'logged_in' ? 'المسجلين فقط' : 'الزوار فقط');
                  ?>
                </span>
              </div>
              
              <?php if ($notification['expires_at']): ?>
                <div class="flex items-center gap-1 sm:gap-2 text-responsive-xs text-yellow-400 glass-effect px-2 sm:px-3 py-1 sm:py-2 rounded-lg border border-yellow-500/20">
                  <i class="fa fa-clock icon-responsive-xs"></i>
                  <span>ينتهي في: <?php echo date('Y-m-d H:i', strtotime($notification['expires_at'])); ?></span>
                </div>
              <?php endif; ?>
            </div>
            
            <!-- أزرار التحكم -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-3">
              <form method="post" class="flex-1">
                <input type="hidden" name="action" value="toggle_notification" />
                <input type="hidden" name="id" value="<?php echo $notification['id']; ?>" />
                <button type="submit" class="w-full inline-flex items-center justify-center gap-1 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-lg sm:rounded-xl text-responsive-xs sm:text-responsive-sm font-medium transition-all duration-300 touch-target <?php 
                  echo $notification['is_active'] ? 'bg-yellow-500/20 text-yellow-300 hover:bg-yellow-500/30 border border-yellow-500/30' : 'bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 border border-emerald-500/30';
                ?>">
                  <i class="fa <?php echo $notification['is_active'] ? 'fa-pause' : 'fa-play'; ?> icon-responsive-xs"></i>
                  <span><?php echo $notification['is_active'] ? 'إيقاف' : 'تفعيل'; ?></span>
                </button>
              </form>
              
              <form method="post" class="flex-1" onsubmit="return confirm('تأكيد حذف هذا الإشعار؟');">
                <input type="hidden" name="action" value="delete_notification" />
                <input type="hidden" name="id" value="<?php echo $notification['id']; ?>" />
                <button type="submit" class="w-full inline-flex items-center justify-center gap-1 sm:gap-2 px-3 sm:px-4 py-2 sm:py-2.5 rounded-lg sm:rounded-xl text-responsive-xs sm:text-responsive-sm font-medium bg-red-500/20 text-red-300 hover:bg-red-500/30 border border-red-500/30 transition-all duration-300 touch-target">
                  <i class="fa fa-trash icon-responsive-xs"></i>
                  <span>حذف</span>
                </button>
              </form>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- نافذة إنشاء إشعار جديد المحسنة -->
  <div id="createModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm hidden items-center justify-center z-50 p-2 sm:p-4">
    <div class="glass-effect rounded-xl sm:rounded-2xl modal-responsive w-full border border-white/10 shadow-2xl">
      <div class="flex items-center justify-between mb-4 sm:mb-6">
        <div class="flex items-center gap-2 sm:gap-3">
          <div class="w-8 h-8 sm:w-10 sm:h-10 bg-gradient-to-br from-brand to-blue-500 rounded-lg sm:rounded-xl flex items-center justify-center">
            <i class="fa fa-bell text-white icon-responsive-sm"></i>
          </div>
          <div>
            <h5 class="text-responsive-lg sm:text-responsive-xl font-bold text-white">إشعار جديد</h5>
            <p class="text-white/60 text-responsive-xs">إنشاء إشعار جديد للمستخدمين</p>
          </div>
        </div>
        <button onclick="toggleCreateModal()" class="w-7 h-7 sm:w-8 sm:h-8 glass-effect rounded-lg flex items-center justify-center text-white/60 hover:text-white hover:bg-white/10 transition-all duration-300 touch-target">
          <i class="fa fa-times icon-responsive-xs"></i>
        </button>
      </div>
      
      <form method="post" class="form-responsive">
        <input type="hidden" name="action" value="create_notification" />
        
        <div class="grid-form-responsive">
          <div class="space-y-2">
            <label class="block text-responsive-xs sm:text-responsive-sm font-semibold text-white/80 mb-2 sm:mb-3 flex items-center gap-1 sm:gap-2">
              <i class="fa fa-heading text-brand icon-responsive-xs"></i>
              عنوان الإشعار
            </label>
            <input type="text" name="title" placeholder="مثال: إعلان مهم" required 
                   class="w-full glass-effect border border-white/10 rounded-xl sm:rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 text-white placeholder-white/40 focus:border-brand focus:ring-2 focus:ring-brand/20 transition-all duration-300 text-responsive-sm sm:text-responsive-base touch-target">
          </div>
          
          <div class="space-y-2">
            <label class="block text-responsive-xs sm:text-responsive-sm font-semibold text-white/80 mb-2 sm:mb-3 flex items-center gap-1 sm:gap-2">
              <i class="fa fa-tag text-brand icon-responsive-xs"></i>
              نوع الإشعار
            </label>
            <select name="type" class="w-full glass-effect border border-white/10 rounded-xl sm:rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 text-white focus:border-brand focus:ring-2 focus:ring-brand/20 transition-all duration-300 text-responsive-sm sm:text-responsive-base touch-target">
              <option value="info">معلومات</option>
              <option value="success">نجاح</option>
              <option value="warning">تحذير</option>
              <option value="error">خطأ</option>
            </select>
          </div>
        </div>
        
        <!-- حقل اختيار الأيقونة -->
        <div class="space-y-2">
          <label class="block text-responsive-xs sm:text-responsive-sm font-semibold text-white/80 mb-2 sm:mb-3 flex items-center gap-1 sm:gap-2">
            <i class="fa fa-image text-brand icon-responsive-xs"></i>
            أيقونة الإشعار (اختياري)
          </label>
          <div class="glass-effect border border-white/10 rounded-xl sm:rounded-2xl p-3 sm:p-4">
            <div class="icon-grid-responsive mb-3 sm:mb-4">
              <!-- أيقونات المعلومات -->
              <div class="icon-option touch-target" data-icon="fa-info-circle" data-type="info">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-blue-500/20 border-2 border-blue-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-blue-500/30 transition-all duration-300">
                  <i class="fa fa-info-circle text-blue-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">معلومات</p>
              </div>
              
              <!-- أيقونات النجاح -->
              <div class="icon-option touch-target" data-icon="fa-check-circle" data-type="success">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-emerald-500/20 border-2 border-emerald-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-emerald-500/30 transition-all duration-300">
                  <i class="fa fa-check-circle text-emerald-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">نجاح</p>
              </div>
              
              <div class="icon-option touch-target" data-icon="fa-thumbs-up" data-type="success">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-emerald-500/20 border-2 border-emerald-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-emerald-500/30 transition-all duration-300">
                  <i class="fa fa-thumbs-up text-emerald-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">إعجاب</p>
              </div>
              
              <!-- أيقونات التحذير -->
              <div class="icon-option touch-target" data-icon="fa-exclamation-triangle" data-type="warning">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-yellow-500/20 border-2 border-yellow-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-yellow-500/30 transition-all duration-300">
                  <i class="fa fa-exclamation-triangle text-yellow-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">تحذير</p>
              </div>
              
              <div class="icon-option touch-target" data-icon="fa-clock" data-type="warning">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-yellow-500/20 border-2 border-yellow-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-yellow-500/30 transition-all duration-300">
                  <i class="fa fa-clock text-yellow-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">وقت</p>
              </div>
              
              <!-- أيقونات الخطأ -->
              <div class="icon-option touch-target" data-icon="fa-times-circle" data-type="error">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-red-500/20 border-2 border-red-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-red-500/30 transition-all duration-300">
                  <i class="fa fa-times-circle text-red-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">خطأ</p>
              </div>
              
              <!-- أيقونات إضافية -->
              <div class="icon-option touch-target" data-icon="fa-bell" data-type="info">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-blue-500/20 border-2 border-blue-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-blue-500/30 transition-all duration-300">
                  <i class="fa fa-bell text-blue-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">إشعار</p>
              </div>
              
              <div class="icon-option touch-target" data-icon="fa-star" data-type="success">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-emerald-500/20 border-2 border-emerald-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-emerald-500/30 transition-all duration-300">
                  <i class="fa fa-star text-emerald-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">نجمة</p>
              </div>
              
              <div class="icon-option touch-target" data-icon="fa-heart" data-type="success">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-emerald-500/20 border-2 border-emerald-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-emerald-500/30 transition-all duration-300">
                  <i class="fa fa-heart text-emerald-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">حب</p>
              </div>
              
              <div class="icon-option touch-target" data-icon="fa-gift" data-type="success">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-emerald-500/20 border-2 border-emerald-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-emerald-500/30 transition-all duration-300">
                  <i class="fa fa-gift text-emerald-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">هدية</p>
              </div>
              
              <div class="icon-option touch-target" data-icon="fa-fire" data-type="warning">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-yellow-500/20 border-2 border-yellow-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-yellow-500/30 transition-all duration-300">
                  <i class="fa fa-fire text-yellow-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">نار</p>
              </div>
              
              <div class="icon-option touch-target" data-icon="fa-ban" data-type="error">
                <div class="w-6 h-6 sm:w-8 sm:h-8 bg-red-500/20 border-2 border-red-500/30 rounded-lg flex items-center justify-center cursor-pointer hover:bg-red-500/30 transition-all duration-300">
                  <i class="fa fa-ban text-red-400 icon-responsive-xs"></i>
                </div>
                <p class="text-responsive-xs text-white/60 text-center mt-1">منع</p>
              </div>
            </div>
            
            <div class="flex items-center gap-2 sm:gap-3">
              <input type="text" name="icon" id="selectedIcon" placeholder="أو اكتب اسم الأيقونة يدوياً" 
                     class="flex-1 glass-effect border border-white/10 rounded-lg sm:rounded-xl px-2 sm:px-3 py-2 text-white placeholder-white/40 focus:border-brand focus:ring-2 focus:ring-brand/20 transition-all duration-300 text-responsive-xs sm:text-responsive-sm touch-target">
              <button type="button" onclick="clearIcon()" class="px-3 sm:px-4 py-2 glass-effect border border-white/10 rounded-lg sm:rounded-xl hover:bg-white/10 transition-all duration-300 text-white/60 hover:text-white touch-target">
                <i class="fa fa-times icon-responsive-xs"></i>
              </button>
            </div>
          </div>
        </div>
        
        <div class="space-y-2">
          <label class="block text-responsive-xs sm:text-responsive-sm font-semibold text-white/80 mb-2 sm:mb-3 flex items-center gap-1 sm:gap-2">
            <i class="fa fa-comment text-brand icon-responsive-xs"></i>
            رسالة الإشعار
          </label>
          <textarea name="message" rows="3" placeholder="اكتب رسالة الإشعار هنا..." required 
                    class="w-full glass-effect border border-white/10 rounded-xl sm:rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 text-white placeholder-white/40 focus:border-brand focus:ring-2 focus:ring-brand/20 resize-none transition-all duration-300 text-responsive-sm sm:text-responsive-base touch-target"></textarea>
        </div>
        
        <div class="grid-form-responsive">
          <div class="space-y-2">
            <label class="block text-responsive-xs sm:text-responsive-sm font-semibold text-white/80 mb-2 sm:mb-3 flex items-center gap-1 sm:gap-2">
              <i class="fa fa-users text-brand icon-responsive-xs"></i>
              الفئة المستهدفة
            </label>
            <select name="target" class="w-full glass-effect border border-white/10 rounded-xl sm:rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 text-white focus:border-brand focus:ring-2 focus:ring-brand/20 transition-all duration-300 text-responsive-sm sm:text-responsive-base touch-target">
              <option value="all">جميع الزوار</option>
              <option value="logged_in">المستخدمين المسجلين فقط</option>
              <option value="guests">الزوار غير المسجلين فقط</option>
            </select>
          </div>
          
          <div class="space-y-2">
            <label class="block text-responsive-xs sm:text-responsive-sm font-semibold text-white/80 mb-2 sm:mb-3 flex items-center gap-1 sm:gap-2">
              <i class="fa fa-clock text-brand icon-responsive-xs"></i>
              تاريخ انتهاء الصلاحية (اختياري)
            </label>
            <input type="datetime-local" name="expires_at" 
                   class="w-full glass-effect border border-white/10 rounded-xl sm:rounded-2xl px-3 sm:px-4 py-2.5 sm:py-3 text-white focus:border-brand focus:ring-2 focus:ring-brand/20 transition-all duration-300 text-responsive-sm sm:text-responsive-base touch-target">
          </div>
        </div>
        
        <div class="flex flex-col sm:flex-row gap-2 sm:gap-3 pt-3 sm:pt-4">
          <button type="submit" class="flex-1 bg-gradient-to-r from-brand to-blue-500 text-white px-4 py-2.5 sm:px-6 sm:py-3 rounded-lg sm:rounded-xl hover:from-brand/80 hover:to-blue-500/80 transition-all duration-300 font-semibold shadow-lg hover:shadow-xl transform hover:scale-105 touch-target">
            <i class="fa fa-bell mr-1 sm:mr-2 icon-responsive-xs"></i> 
            <span class="text-responsive-xs sm:text-responsive-sm">إنشاء الإشعار</span>
          </button>
          <button type="button" onclick="toggleCreateModal()" class="px-4 sm:px-6 py-2.5 sm:py-3 glass-effect border border-white/20 rounded-lg sm:rounded-xl hover:bg-white/10 transition-all duration-300 font-semibold touch-target">
            <span class="text-responsive-xs sm:text-responsive-sm">إلغاء</span>
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    // تأثيرات تفاعلية محسنة
    function toggleCreateModal() {
      const modal = document.getElementById('createModal');
      modal.classList.toggle('hidden');
      modal.classList.toggle('flex');
      
      if (!modal.classList.contains('hidden')) {
        // إضافة تأثير الظهور
        modal.style.opacity = '0';
        modal.style.transform = 'scale(0.9)';
        setTimeout(() => {
          modal.style.transition = 'all 0.3s ease';
          modal.style.opacity = '1';
          modal.style.transform = 'scale(1)';
        }, 10);
        
        // منع التمرير في الخلفية على الأجهزة المحمولة
        document.body.style.overflow = 'hidden';
      } else {
        // إعادة تفعيل التمرير
        document.body.style.overflow = '';
      }
    }
    
    // إغلاق النافذة عند النقر خارجها
    document.getElementById('createModal').addEventListener('click', function(e) {
      if (e.target === this) {
        toggleCreateModal();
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
      
      // تأثير hover للأزرار (فقط على الأجهزة غير المحمولة)
      if (window.innerWidth > 768) {
        btn.addEventListener('mouseenter', function() {
          if (!this.classList.contains('no-hover')) {
            this.style.transform = 'translateY(-2px)';
          }
        });
        
        btn.addEventListener('mouseleave', function() {
          if (!this.classList.contains('no-hover')) {
            this.style.transform = '';
          }
        });
      }
    });
    
    // إغلاق بـ ESC
    document.addEventListener('keydown', function(e) {
      if (e.key === 'Escape') {
        document.querySelectorAll('[id$="Modal"]').forEach(modal => {
          if (!modal.classList.contains('hidden')) {
            toggleCreateModal();
          }
        });
      }
    });
    
    // تأثيرات الظهور التدريجي للعناصر
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };
    
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.opacity = '1';
          entry.target.style.transform = 'translateY(0)';
        }
      });
    }, observerOptions);
    
    // مراقبة العناصر للظهور التدريجي
    document.querySelectorAll('.slide-in').forEach(el => {
      el.style.opacity = '0';
      el.style.transform = 'translateY(20px)';
      el.style.transition = 'all 0.6s ease';
      observer.observe(el);
    });
    
    // تأثير الكتابة في النماذج
    document.querySelectorAll('input, textarea, select').forEach(input => {
      input.addEventListener('focus', function() {
        this.parentElement.style.transform = 'scale(1.02)';
      });
      
      input.addEventListener('blur', function() {
        this.parentElement.style.transform = '';
      });
    });
    
    // تأثيرات إضافية للبطاقات (فقط على الأجهزة غير المحمولة)
    if (window.innerWidth > 768) {
      document.querySelectorAll('.notification-card').forEach(card => {
        card.addEventListener('mouseenter', function() {
          this.style.boxShadow = '0 25px 50px rgba(0, 0, 0, 0.4)';
        });
        
        card.addEventListener('mouseleave', function() {
          this.style.boxShadow = '';
        });
      });
    }
    
    // وظائف اختيار الأيقونات
    document.querySelectorAll('.icon-option').forEach(option => {
      option.addEventListener('click', function() {
        const icon = this.dataset.icon;
        const type = this.dataset.type;
        
        // إزالة التحديد من جميع الأيقونات
        document.querySelectorAll('.icon-option').forEach(opt => {
          opt.classList.remove('selected');
          opt.style.transform = '';
          opt.style.boxShadow = '';
        });
        
        // تحديد الأيقونة المختارة
        this.classList.add('selected');
        this.style.transform = 'scale(1.1)';
        this.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.3)';
        
        // تعيين القيمة في حقل الإدخال
        document.getElementById('selectedIcon').value = icon;
        
        // تحديث نوع الإشعار تلقائياً
        const typeSelect = document.querySelector('select[name="type"]');
        if (typeSelect) {
          typeSelect.value = type;
        }
      });
    });
    
    // وظيفة مسح الأيقونة
    function clearIcon() {
      document.getElementById('selectedIcon').value = '';
      document.querySelectorAll('.icon-option').forEach(opt => {
        opt.classList.remove('selected');
        opt.style.transform = '';
        opt.style.boxShadow = '';
      });
    }
    
    // تحديث الأيقونات عند تغيير نوع الإشعار
    document.querySelector('select[name="type"]').addEventListener('change', function() {
      const selectedType = this.value;
      const selectedIcon = document.getElementById('selectedIcon').value;
      
      // إذا لم تكن هناك أيقونة مختارة، اختر أيقونة افتراضية
      if (!selectedIcon) {
        const defaultIcons = {
          'info': 'fa-info-circle',
          'success': 'fa-check-circle',
          'warning': 'fa-exclamation-triangle',
          'error': 'fa-times-circle'
        };
        
        const defaultIcon = defaultIcons[selectedType];
        if (defaultIcon) {
          document.getElementById('selectedIcon').value = defaultIcon;
          
          // تحديد الأيقونة الافتراضية بصرياً
          document.querySelectorAll('.icon-option').forEach(opt => {
            opt.classList.remove('selected');
            opt.style.transform = '';
            opt.style.boxShadow = '';
            
            if (opt.dataset.icon === defaultIcon) {
              opt.classList.add('selected');
              opt.style.transform = 'scale(1.1)';
              opt.style.boxShadow = '0 8px 25px rgba(0, 0, 0, 0.3)';
            }
          });
        }
      }
    });
    
    // تحسينات إضافية للتجاوب
    function handleResize() {
      const isMobile = window.innerWidth <= 768;
      
      // تحديث تأثيرات hover بناءً على حجم الشاشة
      document.querySelectorAll('button, a').forEach(btn => {
        if (isMobile) {
          btn.removeEventListener('mouseenter', handleMouseEnter);
          btn.removeEventListener('mouseleave', handleMouseLeave);
        } else {
          btn.addEventListener('mouseenter', handleMouseEnter);
          btn.addEventListener('mouseleave', handleMouseLeave);
        }
      });
      
      // تحديث تأثيرات البطاقات
      document.querySelectorAll('.notification-card').forEach(card => {
        if (isMobile) {
          card.removeEventListener('mouseenter', handleCardMouseEnter);
          card.removeEventListener('mouseleave', handleCardMouseLeave);
        } else {
          card.addEventListener('mouseenter', handleCardMouseEnter);
          card.addEventListener('mouseleave', handleCardMouseLeave);
        }
      });
    }
    
    function handleMouseEnter() {
      if (!this.classList.contains('no-hover')) {
        this.style.transform = 'translateY(-2px)';
      }
    }
    
    function handleMouseLeave() {
      if (!this.classList.contains('no-hover')) {
        this.style.transform = '';
      }
    }
    
    function handleCardMouseEnter() {
      this.style.boxShadow = '0 25px 50px rgba(0, 0, 0, 0.4)';
    }
    
    function handleCardMouseLeave() {
      this.style.boxShadow = '';
    }
    
    // مراقبة تغيير حجم الشاشة
    window.addEventListener('resize', handleResize);
    
    // تهيئة التجاوب عند تحميل الصفحة
    handleResize();
    
    // تحسين التمرير على الأجهزة المحمولة
    if (window.innerWidth <= 768) {
      document.body.style.webkitOverflowScrolling = 'touch';
    }
  </script>
</body>
</html>
