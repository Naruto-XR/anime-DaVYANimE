<?php
// ملف دوال المصادقة وإدارة المستخدمين

// بدء الجلسة إذا لم تكن بدأت
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// إعدادات قاعدة البيانات — يجب أن تكون قبل أي استخدام للدوال التي تعتمد على الاتصال
define('DB_HOST', 'localhost');
define('DB_NAME', 'anime_site');
define('DB_USER', 'root');
define('DB_PASS', '');

// وضع الصيانة العام — باستخدام ملف maintenance.lock في جذر الموقع
// يُسمح بالوصول إلى مسارات الإدارة (/admin/) وصفحة تسجيل الدخول أثناء الصيانة
// الغرض: توجيه الزوار إلى صفحة الصيانة أثناء أعمال الصيانة مع إبقاء لوحة التحكم متاحة
if (isset($_SERVER['REQUEST_URI']) && isset($_SERVER['PHP_SELF'])) {
    $isAdminRoute = (strpos($_SERVER['REQUEST_URI'], '/admin/') !== false);
    $isLoginPage = (basename($_SERVER['PHP_SELF']) === 'login.php');
    $isMaintenancePage = (basename($_SERVER['PHP_SELF']) === 'maintenance.php');
    $isRegisterPage = (basename($_SERVER['PHP_SELF']) === 'register.php');
    $isLogoutPage = (basename($_SERVER['PHP_SELF']) === 'logout.php');
    $lockPath = __DIR__ . '/maintenance.lock';
    
    // إذا كان وضع الصيانة مفعّلًا ولم نكن في صفحات مسموح بها
    // ملاحظة: لا تستخدم دوال تعتمد على قاعدة البيانات هنا لتجنب مشاكل التهيئة المبكرة
    if (file_exists($lockPath) && !$isAdminRoute && !$isLoginPage && !$isMaintenancePage && !$isRegisterPage && !$isLogoutPage) {
        header('Location: maintenance.php');
        exit;
    }
}

// الاتصال بقاعدة البيانات
function getDBConnection() {
    try {
        // محاولة الاتصال مباشرة بقاعدة البيانات المحددة
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch (PDOException $e) {
        // في حال كانت قاعدة البيانات غير موجودة (1049)، قم بإنشائها تلقائياً ثم أعد المحاولة
        if ((int)$e->getCode() === 1049) {
            try {
                // اتصال بدون تحديد قاعدة بيانات
                $rootPdo = new PDO("mysql:host=" . DB_HOST . ";charset=utf8mb4", DB_USER, DB_PASS);
                $rootPdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                // إنشاء قاعدة البيانات إذا لم تكن موجودة
                $dbName = str_replace('`', '``', DB_NAME);
                $rootPdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                // إعادة الاتصال بقاعدة البيانات التي تم إنشاؤها
                $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                return $pdo;
            } catch (PDOException $inner) {
                die("خطأ في إنشاء قاعدة البيانات تلقائياً: " . $inner->getMessage());
            }
        }
        die("خطأ في الاتصال بقاعدة البيانات: " . $e->getMessage());
    }
}

// إنشاء جدول المستخدمين إذا لم يكن موجوداً
function createUsersTable() {
    $pdo = getDBConnection();
    
    $sql = "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        avatar VARCHAR(255) DEFAULT 'images/avatar.jpg',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول المستخدمين: " . $e->getMessage());
    }
}

// تحديث جدول المستخدمين لإضافة حقل الصورة الشخصية
function updateUsersTableForAvatar() {
    $pdo = getDBConnection();
    
    try {
        // التحقق من وجود العمود
        $sql = "SHOW COLUMNS FROM users LIKE 'avatar'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        
        if ($stmt->rowCount() == 0) {
            // إضافة العمود إذا لم يكن موجوداً
            $sql = "ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT 'images/avatar.jpg' AFTER password";
            $pdo->exec($sql);
        }
    } catch(PDOException $e) {
        error_log("خطأ في تحديث جدول المستخدمين: " . $e->getMessage());
    }
}

// تحديث معلومات المستخدم
function updateUserProfile($userId, $username, $avatar = null) {
    $pdo = getDBConnection();
    
    try {
        if ($avatar) {
            $sql = "UPDATE users SET username = ?, avatar = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([$username, $avatar, $userId]);
        } else {
            $sql = "UPDATE users SET username = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            return $stmt->execute([$username, $userId]);
        }
    } catch(PDOException $e) {
        error_log("خطأ في تحديث الملف الشخصي: " . $e->getMessage());
        return false;
    }
}

// رفع صورة المستخدم
function uploadUserAvatar($file, $userId) {
    $uploadDir = 'uploads/avatars/';
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // التحقق من نوع الملف
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($file['type'], $allowedTypes)) {
        return ['success' => false, 'message' => 'نوع الملف غير مدعوم. يرجى رفع صورة JPG, PNG, GIF أو WebP'];
    }
    
    // التحقق من حجم الملف (5MB كحد أقصى)
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً. الحد الأقصى 5MB'];
    }
    
    // إنشاء اسم فريد للملف
    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $fileName = 'avatar_' . $userId . '_' . time() . '.' . $extension;
    $filePath = $uploadDir . $fileName;
    
    // رفع الملف
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return ['success' => true, 'path' => $filePath];
    } else {
        return ['success' => false, 'message' => 'فشل في رفع الملف'];
    }
}

// حذف الصورة القديمة
function deleteOldAvatar($avatarPath) {
    if ($avatarPath && $avatarPath !== 'images/avatar.jpg' && file_exists($avatarPath)) {
        unlink($avatarPath);
    }
}

// التحقق من وجود المستخدم
function userExists($username, $email) {
    $pdo = getDBConnection();
    
    $sql = "SELECT id FROM users WHERE username = ? OR email = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $email]);
    
    return $stmt->rowCount() > 0;
}

// إنشاء مستخدم جديد
function createUser($username, $email, $password) {
    $pdo = getDBConnection();
    
    // التأكد من وجود الجدول
    createUsersTable();
    
    // تشفير كلمة المرور
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    $sql = "INSERT INTO users (username, email, password) VALUES (?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    
    try {
        return $stmt->execute([$username, $email, $hashedPassword]);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء المستخدم: " . $e->getMessage());
        return false;
    }
}

// مصادقة المستخدم
function authenticateUser($username, $password) {
    $pdo = getDBConnection();
    
    $sql = "SELECT id, username, email, password FROM users WHERE username = ? OR email = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$username, $username]);
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        return $user;
    }
    
    return false;
}

// التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// الحصول على معلومات المستخدم الحالي
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $pdo = getDBConnection();
    $sql = "SELECT id, username, email, avatar, created_at FROM users WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$_SESSION['user_id']]);
    
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // إصلاح مسار الصورة
    if ($user && $user['avatar'] && file_exists('uploads/avatars/' . $user['avatar'])) {
        $user['avatar'] = 'uploads/avatars/' . $user['avatar'];
    } else {
        $user['avatar'] = 'images/avatar.jpg';
    }
    
    return $user;
}

// تسجيل الخروج
function logout() {
    session_destroy();
    header('Location: index.php');
    exit();
}

// حماية الصفحة (تتطلب تسجيل دخول)
function requireLogin() {
    if (!isLoggedIn()) {
        $currentPage = $_SERVER['REQUEST_URI'];
        header('Location: login.php?redirect=' . urlencode($currentPage));
        exit();
    }
}

// تنظيف البيانات المدخلة
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// إرسال بريد إلكتروني (للمستقبل)
function sendEmail($to, $subject, $message) {
    // يمكن إضافة مكتبة إرسال البريد الإلكتروني هنا
    // مثل PHPMailer أو SwiftMailer
    return true;
}

// إنشاء رمز إعادة تعيين كلمة المرور
function generateResetToken($userId) {
    $token = bin2hex(random_bytes(32));
    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));
    
    $pdo = getDBConnection();
    $sql = "INSERT INTO password_resets (user_id, token, expires_at) VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE token = ?, expires_at = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$userId, $token, $expires, $token, $expires]);
    
    return $token;
}

// التحقق من صحة رمز إعادة تعيين كلمة المرور
function validateResetToken($token) {
    $pdo = getDBConnection();
    $sql = "SELECT user_id FROM password_resets WHERE token = ? AND expires_at > NOW()";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$token]);
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result ? $result['user_id'] : false;
}

// تحديث كلمة المرور
function updatePassword($userId, $newPassword) {
    $pdo = getDBConnection();
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    $sql = "UPDATE users SET password = ? WHERE id = ?";
    $stmt = $pdo->prepare($sql);
    
    if ($stmt->execute([$hashedPassword, $userId])) {
        // حذف رمز إعادة التعيين
        $sql = "DELETE FROM password_resets WHERE user_id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$userId]);
        
        return true;
    }
    
    return false;
}

// إنشاء جدول إعادة تعيين كلمة المرور
function createPasswordResetsTable() {
    $pdo = getDBConnection();
    
    $sql = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(64) NOT NULL,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول إعادة تعيين كلمة المرور: " . $e->getMessage());
    }
}

// تهيئة قاعدة البيانات
function initDatabase() {
    createUsersTable();
    updateUsersTableForAvatar();
    createPasswordResetsTable();
}

// الحصول على معلومات المستخدم بواسطة ID
function getUserById($user_id) {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// تحديث اسم المستخدم
function updateUsername($user_id, $new_username) {
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        return $stmt->execute([$new_username, $user_id]);
    } catch(PDOException $e) {
        error_log("خطأ في تحديث اسم المستخدم: " . $e->getMessage());
        return false;
    }
}

// رفع صورة المستخدم
function uploadAvatar($user_id, $file) {
    $upload_dir = 'uploads/avatars/';
    
    // إنشاء المجلد إذا لم يكن موجوداً
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // التحقق من نوع الملف
    $allowed_types = ['image/jpeg', 'image/png', 'image/gif'];
    if (!in_array($file['type'], $allowed_types)) {
        return ['success' => false, 'message' => 'نوع الملف غير مدعوم. يرجى رفع صورة JPG, PNG أو GIF'];
    }
    
    // التحقق من حجم الملف (2MB)
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['success' => false, 'message' => 'حجم الملف كبير جداً. الحد الأقصى 2MB'];
    }
    
    // الحصول على الصورة القديمة قبل الحذف
    $pdo = getDBConnection();
    $old_avatar = null;
    try {
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($result && $result['avatar']) {
            $old_avatar = $result['avatar'];
        }
    } catch(PDOException $e) {
        error_log("خطأ في الحصول على الصورة القديمة: " . $e->getMessage());
    }
    
    // إنشاء اسم فريد للملف
    $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = 'avatar_' . $user_id . '_' . time() . '.' . $file_extension;
    $upload_path = $upload_dir . $new_filename;
    
    // رفع الملف
    if (move_uploaded_file($file['tmp_name'], $upload_path)) {
        // تحديث قاعدة البيانات
        try {
            $stmt = $pdo->prepare("UPDATE users SET avatar = ? WHERE id = ?");
            if ($stmt->execute([$new_filename, $user_id])) {
                // حذف الصورة القديمة إذا كانت موجودة
                if ($old_avatar && $old_avatar !== 'images/avatar.jpg') {
                    $old_file_path = $upload_dir . $old_avatar;
                    if (file_exists($old_file_path)) {
                        unlink($old_file_path);
                    }
                }
                return ['success' => true, 'filename' => $new_filename];
            } else {
                // إذا فشل تحديث قاعدة البيانات، احذف الملف المرفوع
                if (file_exists($upload_path)) {
                    unlink($upload_path);
                }
                return ['success' => false, 'message' => 'خطأ في تحديث قاعدة البيانات'];
            }
        } catch(PDOException $e) {
            // إذا فشل تحديث قاعدة البيانات، احذف الملف المرفوع
            if (file_exists($upload_path)) {
                unlink($upload_path);
            }
            error_log("خطأ في تحديث الصورة في قاعدة البيانات: " . $e->getMessage());
            return ['success' => false, 'message' => 'خطأ في تحديث قاعدة البيانات'];
        }
    } else {
        return ['success' => false, 'message' => 'خطأ في رفع الملف'];
    }
}

// الحصول على صورة المستخدم
function getUserAvatar($user_id) {
    $pdo = getDBConnection();
    
    $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result && $result['avatar'] && file_exists('uploads/avatars/' . $result['avatar'])) {
        return 'uploads/avatars/' . $result['avatar'];
    } else {
        return 'images/avatar.jpg'; // الصورة الافتراضية
    }
}

// تنظيف الصور القديمة غير المستخدمة
function cleanupOldAvatars() {
    $upload_dir = 'uploads/avatars/';
    
    if (!is_dir($upload_dir)) {
        return;
    }
    
    $pdo = getDBConnection();
    
    // الحصول على جميع أسماء الصور المستخدمة في قاعدة البيانات
    $used_avatars = [];
    try {
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE avatar IS NOT NULL AND avatar != '' AND avatar != 'images/avatar.jpg'");
        $stmt->execute();
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($results as $result) {
            $used_avatars[] = $result['avatar'];
        }
    } catch(PDOException $e) {
        error_log("خطأ في الحصول على الصور المستخدمة: " . $e->getMessage());
        return;
    }
    
    // حذف الملفات غير المستخدمة
    $files = glob($upload_dir . '*');
    foreach ($files as $file) {
        if (is_file($file)) {
            $filename = basename($file);
            if (!in_array($filename, $used_avatars)) {
                unlink($file);
            }
        }
    }
}

// دالة لحذف صورة مستخدم محدد (عند حذف الحساب)
function deleteUserAvatar($user_id) {
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && $result['avatar'] && $result['avatar'] !== 'images/avatar.jpg') {
            $file_path = 'uploads/avatars/' . $result['avatar'];
            if (file_exists($file_path)) {
                unlink($file_path);
            }
        }
    } catch(PDOException $e) {
        error_log("خطأ في حذف صورة المستخدم: " . $e->getMessage());
    }
}

// التحقق من صلاحيات الإدارة
function isAdmin() {
    if (!isLoggedIn()) {
        return false;
    }
    
    $user_id = $_SESSION['user_id'];
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare("SELECT is_admin FROM users WHERE id = ?");
        $stmt->execute([$user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result && $result['is_admin'] == 1;
    } catch(PDOException $e) {
        error_log("خطأ في التحقق من صلاحيات الإدارة: " . $e->getMessage());
        return false;
    }
}

// إحصائيات لوحة التحكم
function getAnimeCount() {
    // احسب من ملفات JSON في مجلدات الأنميات
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    $total = 0;
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        foreach (glob($dir . '/*.json') as $file) {
            if (basename($file) === 'summary.json') continue;
            $json = @file_get_contents($file);
            if ($json === false) continue;
            $data = json_decode($json, true);
            if (is_array($data)) {
                // إذا كانت مصفوفة عناصر أنمي
                $total += count($data);
            }
        }
    }
    return $total;
}

function getEpisodesCount() {
    // احسب عدد الحلقات من حقول episodes داخل عناصر الأنمي لو وجدت
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    $total = 0;
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        foreach (glob($dir . '/*.json') as $file) {
            if (basename($file) === 'summary.json') continue;
            $json = @file_get_contents($file);
            if ($json === false) continue;
            $data = json_decode($json, true);
            if (is_array($data)) {
                foreach ($data as $item) {
                    if (isset($item['episodes']) && is_array($item['episodes'])) {
                        $total += count($item['episodes']);
                    }
                }
            }
        }
    }
    return $total;
}

function getArticlesCount() {
    $pdo = getDBConnection();
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM articles");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch(PDOException $e) {
        return 0;
    }
}

function getUsersCount() {
    $pdo = getDBConnection();
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM users");
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch(PDOException $e) {
        return 0;
    }
}

// النشاط الأخير
function getRecentActivities() {
    // استبدل بنشاطات حقيقية من الملفات: آخر حلقات مضافة
    $recent = getFsRecentEpisodes(6);
    $list = [];
    foreach ($recent as $ep) {
        $list[] = [
            'type' => 'add',
            'icon' => 'video-camera',
            'title' => isset($ep['anime_title']) ? $ep['anime_title'] : 'حلقة جديدة',
            'description' => isset($ep['label']) ? $ep['label'] : (isset($ep['episode']) ? ('حلقة ' . $ep['episode']) : 'حلقة'),
            'time' => isset($ep['time']) ? $ep['time'] : ''
        ];
    }
    if (empty($list)) {
        // رجوع افتراضي بسيط
        return [
            [ 'type'=>'info','icon'=>'info','title'=>'لا توجد بيانات حلقات','description'=>'', 'time'=>'' ]
        ];
    }
    return $list;
}

// جلب آخر حلقات من ملفات JSON (تقريبية حسب توفر الحقول)
function getFsRecentEpisodes($limit = 6) {
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    $files = [];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        foreach (glob($dir . '/*.json') as $file) {
            if (basename($file) === 'summary.json') continue;
            $files[] = [ 'path'=>$file, 'mtime'=>filemtime($file) ?: 0 ];
        }
    }
    // الأحدث أولاً
    usort($files, function($a,$b){ return $b['mtime'] <=> $a['mtime']; });

    $episodes = [];
    foreach ($files as $f) {
        if (count($episodes) >= $limit) break;
        $json = @file_get_contents($f['path']);
        if ($json === false) continue;
        $data = json_decode($json, true);
        if (!is_array($data)) continue;
        // إعادة فهرسة لضمان مفاتيح رقمية متسلسلة
        $items = array_values($data);
        // خذ آخر العناصر من الملف
        for ($i = count($items)-1; $i >= 0 && count($episodes) < $limit; $i--) {
            $item = $items[$i] ?? null;
            if (!$item || !is_array($item)) continue;
            if (isset($item['episodes']) && is_array($item['episodes']) && count($item['episodes']) > 0) {
                $lastEp = $item['episodes'][count($item['episodes'])-1];
                $episodes[] = [
                    'anime_title' => $item['title'] ?? ($item['name'] ?? 'Anime'),
                    'episode' => $lastEp['number'] ?? ($lastEp['episode'] ?? null),
                    'label' => (isset($lastEp['title']) ? $lastEp['title'] : null),
                    'time' => ''
                ];
            }
        }
    }
    return array_slice($episodes, 0, $limit);
}

// آخر أنمي تمت إضافته
function getFsLastAnimeAdded() {
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    $latestFile = null; $latestMtime = 0;
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        foreach (glob($dir . '/*.json') as $file) {
            if (basename($file) === 'summary.json') continue;
            $mt = filemtime($file) ?: 0;
            if ($mt > $latestMtime) { $latestMtime = $mt; $latestFile = $file; }
        }
    }
    if (!$latestFile) return null;
    $json = @file_get_contents($latestFile);
    if ($json === false) return null;
    $data = json_decode($json, true);
    if (!is_array($data) || empty($data)) return null;
    $items = array_values($data);
    if (empty($items)) return null;
    $lastItem = $items[count($items)-1];
    return [
        'title' => $lastItem['title'] ?? ($lastItem['name'] ?? 'Anime'),
        'source' => basename(dirname($latestFile)),
        'file' => basename($latestFile)
    ];
}

// آخر حلقة تمت إضافتها
function getFsLastEpisodeAdded() {
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    $files = [];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        foreach (glob($dir . '/*.json') as $file) {
            if (basename($file) === 'summary.json') continue;
            $files[] = [ 'path'=>$file, 'mtime'=>filemtime($file) ?: 0 ];
        }
    }
    if (empty($files)) return null;
    usort($files, function($a,$b){ return $b['mtime'] <=> $a['mtime']; });

    foreach ($files as $f) {
        $json = @file_get_contents($f['path']);
        if ($json === false) continue;
        $data = json_decode($json, true);
        if (!is_array($data) || empty($data)) continue;
        $items = array_values($data);
        for ($i = count($items)-1; $i >= 0; $i--) {
            $item = $items[$i] ?? null;
            if (!$item || !is_array($item)) continue;
            if (isset($item['episodes']) && is_array($item['episodes']) && count($item['episodes']) > 0) {
                $eps = array_values($item['episodes']);
                $lastEp = $eps[count($eps)-1];
                $epNumber = $lastEp['number'] ?? ($lastEp['episode'] ?? null);
                $label = $lastEp['title'] ?? '';
                // محاولة استخراج رقم الحلقة من العنوان إذا لم يتوفر
                if (($epNumber === null || $epNumber === '') && is_string($label)) {
                    if (preg_match('/(\d{1,4})/u', $label, $m)) {
                        $epNumber = $m[1];
                    }
                }
                $episodeStr = $epNumber !== null && $epNumber !== '' ? (string)$epNumber : (is_string($label) && $label !== '' ? $label : 'غير متوفر');
                return [
                    'anime_title' => $item['title'] ?? ($item['name'] ?? 'Anime'),
                    'episode' => $epNumber,
                    'episode_str' => $episodeStr,
                    'label' => $label ?: null,
                    'source' => basename(dirname($f['path'])),
                    'file' => basename($f['path'])
                ];
            }
        }
    }
    return null;
}

// إنشاء جداول الإدارة
function createAdminTables() {
    $pdo = getDBConnection();
    
    // جدول الأنميات
    $sql = "CREATE TABLE IF NOT EXISTS animes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        title_english VARCHAR(255),
        description TEXT,
        image VARCHAR(255),
        status ENUM('airing', 'completed', 'upcoming') DEFAULT 'upcoming',
        type ENUM('TV', 'Movie', 'OVA', 'ONA', 'Special') DEFAULT 'TV',
        episodes INT DEFAULT 0,
        duration INT DEFAULT 24,
        rating DECIMAL(3,1) DEFAULT 0.0,
        genres TEXT,
        season VARCHAR(50),
        year YEAR,
        studio VARCHAR(255),
        source VARCHAR(100),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول الأنميات: " . $e->getMessage());
    }
    
    // جدول الحلقات
    $sql = "CREATE TABLE IF NOT EXISTS episodes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        anime_id INT NOT NULL,
        episode_number VARCHAR(20) NOT NULL,
        title VARCHAR(255),
        description TEXT,
        duration INT DEFAULT 24,
        air_date DATE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (anime_id) REFERENCES animes(id) ON DELETE CASCADE
    )";
    
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول الحلقات: " . $e->getMessage());
    }
    
    // جدول سيرفرات المشاهدة
    $sql = "CREATE TABLE IF NOT EXISTS watch_servers (
        id INT AUTO_INCREMENT PRIMARY KEY,
        episode_id INT NOT NULL,
        server_name VARCHAR(100) NOT NULL,
        server_url TEXT NOT NULL,
        quality VARCHAR(20) DEFAULT 'HD',
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (episode_id) REFERENCES episodes(id) ON DELETE CASCADE
    )";
    
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول سيرفرات المشاهدة: " . $e->getMessage());
    }
    
    // جدول المقالات
    $sql = "CREATE TABLE IF NOT EXISTS articles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) UNIQUE NOT NULL,
        content TEXT NOT NULL,
        excerpt TEXT,
        featured_image VARCHAR(255),
        author_id INT NOT NULL,
        status ENUM('draft', 'published', 'archived') DEFAULT 'draft',
        views INT DEFAULT 0,
        keywords TEXT,
        meta_description TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    try {
        $pdo->exec($sql);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء جدول المقالات: " . $e->getMessage());
    }
    
    // إضافة الأعمدة الجديدة إذا لم تكن موجودة
    try {
        $pdo->exec("ALTER TABLE articles ADD COLUMN keywords TEXT AFTER views");
    } catch (PDOException $e) {
        // العمود موجود بالفعل
    }
    
    try {
        $pdo->exec("ALTER TABLE articles ADD COLUMN meta_description TEXT AFTER keywords");
    } catch (PDOException $e) {
        // العمود موجود بالفعل
    }
    
    // إضافة عمود is_admin لجدول المستخدمين
    try {
        $sql = "ALTER TABLE users ADD COLUMN is_admin BOOLEAN DEFAULT FALSE";
        $pdo->exec($sql);
    } catch(PDOException $e) {
        // العمود موجود بالفعل
    }
}

// إنشاء حساب المدير الافتراضي
function createDefaultAdmin() {
    $pdo = getDBConnection();
    
    $username = 'admin';
    $email = 'khaledxd000@gmail.com';
    $password = 'khaled1234@#$';
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        // التحقق من وجود المستخدم
        $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$username, $email]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // تحديث المستخدم الموجود ليكون مدير
            $stmt = $pdo->prepare('UPDATE users SET password = ?, is_admin = 1 WHERE id = ?');
            $result = $stmt->execute([$hashed_password, $existing['id']]);
            
            if ($result) {
                error_log("تم تحديث حساب المدير بنجاح");
            }
        } else {
            // إنشاء مستخدم جديد كمدير
            $stmt = $pdo->prepare('INSERT INTO users (username, email, password, is_admin) VALUES (?, ?, ?, 1)');
            $result = $stmt->execute([$username, $email, $hashed_password]);
            
            if ($result) {
                error_log("تم إنشاء حساب المدير بنجاح");
            }
        }
        
        return true;
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء/تحديث حساب المدير: " . $e->getMessage());
        return false;
    }
}

// دالة للتحقق من وجود مدير في النظام
function hasAdmin() {
    $pdo = getDBConnection();
    
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) as count FROM users WHERE is_admin = 1');
        $stmt->execute();
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['count'] > 0;
    } catch(PDOException $e) {
        error_log("خطأ في التحقق من وجود مدير: " . $e->getMessage());
        return false;
    }
}

// دوال إدارة المقالات

// إنشاء slug من العنوان
function createSlug($title) {
    // تحويل النص إلى أحرف صغيرة
    $slug = strtolower($title);
    
    // استبدال المسافات والرموز الخاصة بشرطات
    $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
    $slug = preg_replace('/[\s\-]+/', '-', $slug);
    
    // إزالة الشرطات من البداية والنهاية
    $slug = trim($slug, '-');
    
    return $slug;
}

// إنشاء مقال جديد
function createArticle($title, $slug, $content, $excerpt, $authorId, $status = 'draft', $keywords = '', $metaDescription = '') {
    $pdo = getDBConnection();
    
    try {
        $sql = "INSERT INTO articles (title, slug, content, excerpt, author_id, status, keywords, meta_description) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$title, $slug, $content, $excerpt, $authorId, $status, $keywords, $metaDescription]);
    } catch(PDOException $e) {
        error_log("خطأ في إنشاء المقال: " . $e->getMessage());
        return false;
    }
}

// تحديث مقال موجود
function updateArticle($articleId, $title, $slug, $content, $excerpt, $status, $keywords = '', $metaDescription = '') {
    $pdo = getDBConnection();
    
    try {
        $sql = "UPDATE articles SET title = ?, slug = ?, content = ?, excerpt = ?, status = ?, keywords = ?, meta_description = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$title, $slug, $content, $excerpt, $status, $keywords, $metaDescription, $articleId]);
    } catch(PDOException $e) {
        error_log("خطأ في تحديث المقال: " . $e->getMessage());
        return false;
    }
}

// حذف مقال
function deleteArticle($articleId) {
    $pdo = getDBConnection();
    
    try {
        $sql = "DELETE FROM articles WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$articleId]);
    } catch(PDOException $e) {
        error_log("خطأ في حذف المقال: " . $e->getMessage());
        return false;
    }
}

// جلب مقال بواسطة ID
function getArticleById($articleId) {
    $pdo = getDBConnection();
    
    try {
        $sql = "SELECT a.*, u.username as author_name FROM articles a 
                LEFT JOIN users u ON a.author_id = u.id 
                WHERE a.id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$articleId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("خطأ في جلب المقال: " . $e->getMessage());
        return false;
    }
}

// جلب جميع المقالات
function getAllArticles($limit = null, $offset = 0, $status = null) {
    $pdo = getDBConnection();
    
    try {
        $sql = "SELECT a.*, u.username as author_name FROM articles a 
                LEFT JOIN users u ON a.author_id = u.id";
        
        $params = [];
        if ($status) {
            $sql .= " WHERE a.status = ?";
            $params[] = $status;
        }
        
        $sql .= " ORDER BY a.created_at DESC";
        
        if ($limit !== null) {
            $limit = max(0, (int)$limit);
            $offset = max(0, (int)$offset);
            $sql .= " LIMIT {$limit} OFFSET {$offset}";
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("خطأ في جلب المقالات: " . $e->getMessage());
        return [];
    }
}

// جلب المقالات المنشورة
function getPublishedArticles($limit = null, $offset = 0) {
    return getAllArticles($limit, $offset, 'published');
}

// حساب إجمالي عدد المقالات
function getTotalArticlesCount($status = null) {
    $pdo = getDBConnection();
    
    try {
        $sql = "SELECT COUNT(*) as total FROM articles";
        $params = [];
        
        if ($status) {
            $sql .= " WHERE status = ?";
            $params[] = $status;
        }
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total'];
    } catch(PDOException $e) {
        error_log("خطأ في حساب عدد المقالات: " . $e->getMessage());
        return 0;
    }
}

// جلب مقال بواسطة slug
function getArticleBySlug($slug) {
    $pdo = getDBConnection();
    
    try {
        $sql = "SELECT a.*, u.username as author_name FROM articles a 
                LEFT JOIN users u ON a.author_id = u.id 
                WHERE a.slug = ? AND a.status = 'published'";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$slug]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("خطأ في جلب المقال بالـ slug: " . $e->getMessage());
        return false;
    }
}

// زيادة عدد المشاهدات
function incrementArticleViews($articleId) {
    $pdo = getDBConnection();
    
    try {
        $sql = "UPDATE articles SET views = views + 1 WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        return $stmt->execute([$articleId]);
    } catch(PDOException $e) {
        error_log("خطأ في زيادة المشاهدات: " . $e->getMessage());
        return false;
    }
}

// البحث في المقالات
function searchArticles($query, $limit = 20, $offset = 0) {
    $pdo = getDBConnection();
    
    try {
        $sql = "SELECT a.*, u.username as author_name FROM articles a 
                LEFT JOIN users u ON a.author_id = u.id 
                WHERE (a.title LIKE ? OR a.content LIKE ? OR a.excerpt LIKE ?) 
                AND a.status = 'published'
                ORDER BY a.created_at DESC
                LIMIT ? OFFSET ?";
        
        $searchTerm = "%$query%";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $limit, $offset]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("خطأ في البحث في المقالات: " . $e->getMessage());
        return [];
    }
}

// جلب المقالات الأكثر مشاهدة
function getPopularArticles($limit = 10) {
    $pdo = getDBConnection();
    
    try {
        $sql = "SELECT a.*, u.username as author_name FROM articles a 
                LEFT JOIN users u ON a.author_id = u.id 
                WHERE a.status = 'published'
                ORDER BY a.views DESC
                LIMIT ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("خطأ في جلب المقالات الشائعة: " . $e->getMessage());
        return [];
    }
}

// جلب المقالات الأخيرة
function getRecentArticles($limit = 10) {
    return getPublishedArticles($limit, 0);
}

// إحصائيات المقالات
function getArticleStats() {
    $pdo = getDBConnection();
    
    try {
        $stats = [];
        
        // إجمالي المقالات
        $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM articles");
        $stmt->execute();
        $stats['total'] = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        // المقالات المنشورة
        $stmt = $pdo->prepare("SELECT COUNT(*) as published FROM articles WHERE status = 'published'");
        $stmt->execute();
        $stats['published'] = $stmt->fetch(PDO::FETCH_ASSOC)['published'];
        
        // المسودات
        $stmt = $pdo->prepare("SELECT COUNT(*) as drafts FROM articles WHERE status = 'draft'");
        $stmt->execute();
        $stats['drafts'] = $stmt->fetch(PDO::FETCH_ASSOC)['drafts'];
        
        // إجمالي المشاهدات
        $stmt = $pdo->prepare("SELECT SUM(views) as total_views FROM articles");
        $stmt->execute();
        $stats['total_views'] = $stmt->fetch(PDO::FETCH_ASSOC)['total_views'] ?? 0;
        
        return $stats;
    } catch(PDOException $e) {
        error_log("خطأ في جلب إحصائيات المقالات: " . $e->getMessage());
        return [
            'total' => 0,
            'published' => 0,
            'drafts' => 0,
            'total_views' => 0
        ];
    }
}

// دالة مساعدة للتعامل مع مسارات الصور
function getImageUrl($imagePath, $defaultImage = 'images/thumbnail-default-category.png') {
    if (empty($imagePath)) {
        return $defaultImage;
    }
    
    // إذا كان URL كامل، أرجعه كما هو
    if (filter_var($imagePath, FILTER_VALIDATE_URL)) {
        return $imagePath;
    }
    
    // تنظيف المسار النسبي
    $cleanPath = ltrim($imagePath, './');
    
    // التحقق من وجود الملف
    if (file_exists($cleanPath)) {
        return $cleanPath;
    }
    
    // إذا لم يوجد الملف، أرجح الصورة الافتراضية
    return $defaultImage;
}

// دالة للحصول على مسار الصورة مع إضافة المسار الصحيح حسب السياق
function getImagePath($imagePath, $context = 'frontend', $defaultImage = 'images/thumbnail-default-category.png') {
    if (empty($imagePath)) {
        return $defaultImage;
    }
    
    // إذا كان URL كامل، أرجعه كما هو
    if (filter_var($imagePath, FILTER_VALIDATE_URL)) {
        return $imagePath;
    }
    
    // تنظيف المسار النسبي
    $cleanPath = ltrim($imagePath, './');
    
    // إضافة المسار الصحيح حسب السياق
    if ($context === 'admin') {
        $fullPath = '../' . $cleanPath;
    } else {
        $fullPath = $cleanPath;
    }
    
    // التحقق من وجود الملف
    if (file_exists($cleanPath)) {
        return $fullPath;
    }
    
    // إذا لم يوجد الملف، أرجح الصورة الافتراضية
    return $defaultImage;
}

// استدعاء تهيئة قاعدة البيانات عند تحميل الملف
initDatabase();
createAdminTables();

// إنشاء حساب المدير الافتراضي إذا لم يكن موجوداً
if (!hasAdmin()) {
    createDefaultAdmin();
}

// ===== دوال SEO الديناميكية للأنمي =====

// دالة لجلب معلومات الأنمي من ملفات JSON
function getAnimeFromJSON($animeName) {
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        
        $files = glob($dir . '/*.json');
        foreach ($files as $file) {
            $json = @file_get_contents($file);
            if ($json === false) continue;
            
            $data = json_decode($json, true);
            if (!$data || !is_array($data)) continue;
            
            foreach ($data as $title => $anime) {
                // البحث المطابق الدقيق أولاً
                if (isset($anime['name']) && $anime['name'] === $animeName) {
                    return [
                        'title' => $anime['name'],
                        'description' => $anime['story'] ?? 'شاهد ' . $anime['name'] . ' بجودة عالية مع ترجمة عربية',
                        'image' => $anime['image'] ?: 'images/thumbnail-default-category.png',
                        'type' => $anime['النوع'] ?? 'TV',
                        'status' => $anime['حالة الأنمي'] ?? 'غير متوفر',
                        'episodes_count' => $anime['عدد الحلقات'] ?? count($anime['episodes'] ?? []),
                        'duration' => $anime['مدة الحلقة'] ?? 'غير متوفر',
                        'rating' => $anime['التقييم'] ?? 'غير متوفر',
                        'season' => $anime['الموسم'] ?? 'غير متوفر',
                        'source' => $anime['المصدر'] ?? 'غير متوفر',
                        'year' => $anime['بداية العرض'] ?? 'غير متوفر',
                        'episodes' => $anime['episodes'] ?? []
                    ];
                }
                
                // البحث المطابق للعنوان أيضاً
                if ($title === $animeName) {
                    return [
                        'title' => $anime['name'],
                        'description' => $anime['story'] ?? 'شاهد ' . $anime['name'] . ' بجودة عالية مع ترجمة عربية',
                        'image' => $anime['image'] ?: 'images/thumbnail-default-category.png',
                        'type' => $anime['النوع'] ?? 'TV',
                        'status' => $anime['حالة الأنمي'] ?? 'غير متوفر',
                        'episodes_count' => $anime['عدد الحلقات'] ?? count($anime['episodes'] ?? []),
                        'duration' => $anime['مدة الحلقة'] ?? 'غير متوفر',
                        'rating' => $anime['التقييم'] ?? 'غير متوفر',
                        'season' => $anime['الموسم'] ?? 'غير متوفر',
                        'source' => $anime['المصدر'] ?? 'غير متوفر',
                        'year' => $anime['بداية العرض'] ?? 'غير متوفر',
                        'episodes' => $anime['episodes'] ?? []
                    ];
                }
            }
        }
    }
    
    return null;
}

// دالة لجلب معلومات الحلقة من ملفات JSON
function getEpisodeFromJSON($animeName, $episodeNumber) {
    $animeData = getAnimeFromJSON($animeName);
    
    if (!$animeData || !isset($animeData['episodes'])) {
        return null;
    }
    
    foreach ($animeData['episodes'] as $episode) {
        if (isset($episode['episode_number']) && 
            (strpos($episode['episode_number'], $episodeNumber) !== false || 
             $episode['episode_number'] === $episodeNumber)) {
            return [
                'anime_title' => $animeData['title'],
                'episode_number' => $episode['episode_number'],
                'episode_url' => $episode['episode_url'] ?? '',
                'watch_servers' => $episode['watch_servers'] ?? [],
                'anime_description' => $animeData['description'],
                'anime_image' => $animeData['image']
            ];
        }
    }
    
    return null;
}

// دالة لإنشاء URL المطلق
function getAbsoluteUrl($path = '') {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $script = $_SERVER['SCRIPT_NAME'];
    $dir = dirname($script);
    
    if ($dir === '\\' || $dir === '/') {
        $dir = '';
    }
    
    return $protocol . '://' . $host . $dir . ($path ? '/' . ltrim($path, '/') : '');
}

// دالة لتنظيف النص للـ SEO
function cleanSEOText($text, $maxLength = 160) {
    $text = strip_tags($text);
    $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
    $text = preg_replace('/\s+/', ' ', $text);
    $text = trim($text);
    
    if (mb_strlen($text) > $maxLength) {
        $text = mb_substr($text, 0, $maxLength - 3) . '...';
    }
    
    return $text;
}

// دالة لاستخراج اسم الأنمي من URL
function extractAnimeNameFromUrl($url = null) {
    // استخراج اسم الأنمي من URL مثل anime.php?name=Anime+Name
    if (isset($_GET['name'])) {
        return urldecode($_GET['name']);
    }
    
    // أو من URL مثل anime.php?id=123&name=Anime+Name
    if (isset($_GET['id']) && isset($_GET['name'])) {
        return urldecode($_GET['name']);
    }
    
    // أو من URL مثل anime.php?title=Anime+Name
    if (isset($_GET['title'])) {
        return urldecode($_GET['title']);
    }
    
    // أو من URL مثل anime.php?anime=Anime+Name
    if (isset($_GET['anime'])) {
        return urldecode($_GET['anime']);
    }
    
    // محاولة استخراج من URL مباشرة
    if ($url) {
        $parsedUrl = parse_url($url);
        if (isset($parsedUrl['query'])) {
            parse_str($parsedUrl['query'], $queryParams);
            if (isset($queryParams['name'])) {
                return urldecode($queryParams['name']);
            }
            if (isset($queryParams['title'])) {
                return urldecode($queryParams['title']);
            }
            if (isset($queryParams['anime'])) {
                return urldecode($queryParams['anime']);
            }
        }
    }
    
    return null;
}

// دالة للبحث عن الأنمي بالـ ID
function findAnimeById($animeId) {
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        
        $files = glob($dir . '/*.json');
        foreach ($files as $file) {
            $json = @file_get_contents($file);
            if ($json === false) continue;
            
            $data = json_decode($json, true);
            if (!$data || !is_array($data)) continue;
            
            foreach ($data as $title => $anime) {
                if (isset($anime['id']) && $anime['id'] == $animeId) {
                    return [
                        'title' => $anime['name'],
                        'description' => $anime['story'] ?? 'شاهد ' . $anime['name'] . ' بجودة عالية مع ترجمة عربية',
                        'image' => $anime['image'] ?: 'images/thumbnail-default-category.png',
                        'type' => $anime['النوع'] ?? 'TV',
                        'status' => $anime['حالة الأنمي'] ?? 'غير متوفر',
                        'episodes_count' => $anime['عدد الحلقات'] ?? count($anime['episodes'] ?? []),
                        'duration' => $anime['مدة الحلقة'] ?? 'غير متوفر',
                        'rating' => $anime['التقييم'] ?? 'غير متوفر',
                        'season' => $anime['الموسم'] ?? 'غير متوفر',
                        'source' => $anime['المصدر'] ?? 'غير متوفر',
                        'year' => $anime['بداية العرض'] ?? 'غير متوفر',
                        'episodes' => $anime['episodes'] ?? []
                    ];
                }
            }
        }
    }
    
    return null;
}

// دالة للبحث عن الأنمي بطريقة أكثر مرونة
function findAnimeInJSON($searchTerm) {
    $dirs = [__DIR__ . '/anime_airing', __DIR__ . '/anime_completed'];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) continue;
        
        $files = glob($dir . '/*.json');
        foreach ($files as $file) {
            $json = @file_get_contents($file);
            if ($json === false) continue;
            
            $data = json_decode($json, true);
            if (!$data || !is_array($data)) continue;
            
            foreach ($data as $title => $anime) {
                // البحث المطابق الدقيق
                if (isset($anime['name']) && $anime['name'] === $searchTerm) {
                    return [
                        'title' => $anime['name'],
                        'description' => $anime['story'] ?? 'شاهد ' . $anime['name'] . ' بجودة عالية مع ترجمة عربية',
                        'image' => $anime['image'] ?: 'images/thumbnail-default-category.png',
                        'type' => $anime['النوع'] ?? 'TV',
                        'status' => $anime['حالة الأنمي'] ?? 'غير متوفر',
                        'episodes_count' => $anime['عدد الحلقات'] ?? count($anime['episodes'] ?? []),
                        'duration' => $anime['مدة الحلقة'] ?? 'غير متوفر',
                        'rating' => $anime['التقييم'] ?? 'غير متوفر',
                        'season' => $anime['الموسم'] ?? 'غير متوفر',
                        'source' => $anime['المصدر'] ?? 'غير متوفر',
                        'year' => $anime['بداية العرض'] ?? 'غير متوفر',
                        'episodes' => $anime['episodes'] ?? []
                    ];
                }
                
                // البحث المطابق للعنوان
                if ($title === $searchTerm) {
                    return [
                        'title' => $anime['name'],
                        'description' => $anime['story'] ?? 'شاهد ' . $anime['name'] . ' بجودة عالية مع ترجمة عربية',
                        'image' => $anime['image'] ?: 'images/thumbnail-default-category.png',
                        'type' => $anime['النوع'] ?? 'TV',
                        'status' => $anime['حالة الأنمي'] ?? 'غير متوفر',
                        'episodes_count' => $anime['عدد الحلقات'] ?? count($anime['episodes'] ?? []),
                        'duration' => $anime['مدة الحلقة'] ?? 'غير متوفر',
                        'rating' => $anime['التقييم'] ?? 'غير متوفر',
                        'season' => $anime['الموسم'] ?? 'غير متوفر',
                        'source' => $anime['المصدر'] ?? 'غير متوفر',
                        'year' => $anime['بداية العرض'] ?? 'غير متوفر',
                        'episodes' => $anime['episodes'] ?? []
                    ];
                }
                
                // البحث الجزئي (يحتوي على النص)
                if (isset($anime['name']) && stripos($anime['name'], $searchTerm) !== false) {
                    return [
                        'title' => $anime['name'],
                        'description' => $anime['story'] ?? 'شاهد ' . $anime['name'] . ' بجودة عالية مع ترجمة عربية',
                        'image' => $anime['image'] ?: 'images/thumbnail-default-category.png',
                        'type' => $anime['النوع'] ?? 'TV',
                        'status' => $anime['حالة الأنمي'] ?? 'غير متوفر',
                        'episodes_count' => $anime['عدد الحلقات'] ?? count($anime['episodes'] ?? []),
                        'duration' => $anime['مدة الحلقة'] ?? 'غير متوفر',
                        'rating' => $anime['التقييم'] ?? 'غير متوفر',
                        'season' => $anime['الموسم'] ?? 'غير متوفر',
                        'source' => $anime['المصدر'] ?? 'غير متوفر',
                        'year' => $anime['بداية العرض'] ?? 'غير متوفر',
                        'episodes' => $anime['episodes'] ?? []
                    ];
                }
            }
        }
    }
    
    return null;
}

// دالة لإنشاء عنوان SEO محسن للأنمي
function generateAnimeSEOTitle($animeData, $animeName = null) {
    if (!$animeData) {
        return 'تفاصيل الأنمي - DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين';
    }
    
    $title = $animeData['title'] ?? $animeName ?? 'تفاصيل الأنمي';
    $episodesCount = $animeData['episodes_count'] ?? 0;
    $status = $animeData['status'] ?? '';
    
    // إنشاء عنوان محسن
    if ($episodesCount > 0) {
        if ($status === 'يعرض الان' || $status === 'يعرض الآن') {
            return "جميع حلقات انمي {$title} مترجمة اون لاين - DaVYANimE";
        } else {
            return "جميع حلقات انمي {$title} مترجمة اون لاين - DaVYANimE";
        }
    } else {
        return "انمي {$title} مترجم اون لاين - DaVYANimE";
    }
}

// دالة لإنشاء وصف SEO محسن للأنمي
function generateAnimeSEODescription($animeData, $animeName = null) {
    if (!$animeData) {
        return 'شاهد أحدث حلقات الأنمي بجودة عالية مع ترجمة عربية';
    }
    
    $title = $animeData['title'] ?? $animeName ?? 'الأنمي';
    $description = $animeData['description'] ?? '';
    $episodesCount = $animeData['episodes_count'] ?? 0;
    $status = $animeData['status'] ?? '';
    $year = $animeData['year'] ?? '';
    $type = $animeData['type'] ?? 'TV';
    
    // إنشاء وصف محسن
    $seoDescription = "شاهد انمي {$title}";
    
    if ($episodesCount > 0) {
        $seoDescription .= " جميع الحلقات ({$episodesCount} حلقة)";
    }
    
    if ($year && $year !== 'غير متوفر') {
        $seoDescription .= " من سنة {$year}";
    }
    
    if ($type && $type !== 'TV') {
        $seoDescription .= " ({$type})";
    }
    
    $seoDescription .= " مترجم بالعربية بجودة عالية اون لاين";
    
    if ($status === 'يعرض الان' || $status === 'يعرض الآن') {
        $seoDescription .= " - يعرض حالياً";
    } elseif ($status === 'مكتمل') {
        $seoDescription .= " - مكتمل";
    }
    
    // إضافة جزء من القصة إذا كانت متوفرة
    if ($description && strlen($description) > 50) {
        $shortDesc = mb_substr(strip_tags($description), 0, 100);
        $seoDescription .= ". {$shortDesc}...";
    }
    
    return $seoDescription;
}
?>
