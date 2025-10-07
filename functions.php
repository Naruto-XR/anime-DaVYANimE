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

// دالة للحصول على الدومين الثابت للموقع
function getSiteUrl($path = '') {
    $baseUrl = 'https://hokage.shop';
    return $baseUrl . ($path ? '/' . ltrim($path, '/') : '');
}

// دالة لتنظيف المسار من مجلدات التطوير
function cleanPath($path) {
    // إزالة مجلدات التطوير مثل llll, test, dev, etc.
    $path = preg_replace('#^/(llll|test|dev|localhost|staging)/?#', '/', $path);
    return $path;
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

// ===== دوال SEO متقدمة للصفحة الرئيسية =====

// دالة لإنشاء عنوان SEO ديناميكي للصفحة الرئيسية
function generateHomeSEOTitle($currentYear = null, $nextYear = null) {
    if (!$currentYear) $currentYear = date('Y');
    if (!$nextYear) $nextYear = $currentYear + 1;
    
    $titles = [
        "DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين",
        "DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين",
    ];
    
    // اختيار عنوان عشوائي أو حسب الوقت
    $index = date('j') % count($titles);
    return $titles[$index];
}

// دالة لإنشاء وصف SEO ديناميكي للصفحة الرئيسية
function generateHomeSEODescription($currentYear = null, $nextYear = null) {
    if (!$currentYear) $currentYear = date('Y');
    if (!$nextYear) $nextYear = $currentYear + 1;
    
    $descriptions = [
        "موقع انمي ديفي - شاهد وتحميل أحدث الأنمي المترجمة بجودة عالية مجاناً. جميع حلقات الأنمي الجديدة والمكتملة متاحة للعرض المباشر. أفضل موقع انمي عربي مع ترجمة احترافية.",
        "شاهد أحدث الأنمي المترجمة بالعربية بجودة HD مجاناً. موقع انمي ديفي يوفر لك أفضل تجربة مشاهدة مع ترجمة احترافية وواجهة سهلة الاستخدام.",
        "انمي مترجم عربي - شاهد وتحميل الأنمي الجديدة والمكتملة بجودة عالية. موقع انمي ديفي يقدم لك أحدث حلقات الأنمي مع ترجمة عربية احترافية.",
        "أفضل موقع انمي عربي - شاهد الأنمي المترجمة مجاناً بجودة عالية. موقع انمي ديفي يوفر لك تجربة مشاهدة مثالية مع ترجمة احترافية.",
        "انمي اون لاين - شاهد وتحميل الأنمي المترجمة بالعربية. موقع انمي ديفي يقدم لك أحدث حلقات الأنمي مع ترجمة عربية احترافية."
    ];
    
    // اختيار وصف عشوائي أو حسب الوقت
    $index = date('n') % count($descriptions);
    return $descriptions[$index];
}

// دالة لإنشاء كلمات مفتاحية ديناميكية للصفحة الرئيسية
function generateHomeSEOKeywords($currentYear = null, $nextYear = null) {
    if (!$currentYear) $currentYear = date('Y');
    if (!$nextYear) $nextYear = $currentYear + 1;
    
    $baseKeywords = [
        'انمي', 'مشاهدة انمي', 'تحميل انمي', 'انمي مترجم', 'انمي اون لاين', 'انمي عربي',
        'انمي جديد', "انمي {$currentYear}", "انمي {$nextYear}", 'انمي مجاني', 'انمي HD',
        'انمي بجودة عالية', 'انمي مدبلج', 'انمي ياباني', 'انمي كوري', 'انمي صيني',
        'انمي مترجم عربي', 'انمي مدبلج عربي', 'انمي ياباني مترجم', 'انمي كوري مترجم',
        'انمي صيني مترجم', 'انمي تايلندي مترجم', 'انمي هندي مترجم', 'انمي امريكي مترجم',
        'انمي اوروبي مترجم', 'انمي عالمي مترجم', 'انمي اسيوي مترجم', 'انمي شرق اسيوي مترجم',
        'انمي جنوب شرق اسيوي مترجم', 'انمي شرق اوسطي مترجم', 'انمي شمال افريقي مترجم',
        'انمي جنوب افريقي مترجم', 'انمي امريكا الشمالية مترجم', 'انمي امريكا الجنوبية مترجم',
        'انمي استراليا مترجم', 'انمي نيوزيلندا مترجم', 'انمي المحيط الهادئ مترجم',
        'انمي المحيط الاطلسي مترجم', 'انمي المحيط الهندي مترجم', 'انمي البحر المتوسط مترجم',
        'انمي البحر الاحمر مترجم', 'انمي الخليج العربي مترجم', 'انمي الخليج الفارسي مترجم',
        'انمي الخليج العماني مترجم', 'انمي الخليج الكويتي مترجم', 'انمي الخليج القطري مترجم',
        'انمي الخليج البحريني مترجم', 'انمي الخليج الاماراتي مترجم', 'انمي الخليج السعودي مترجم',
        'انمي الخليج اليمني مترجم', 'انمي مجاني مترجم', 'انمي مترجم عربي مجاني',
        'انمي مدبلج عربي مجاني', 'انمي ياباني مترجم مجاني', 'انمي كوري مترجم مجاني',
        'انمي صيني مترجم مجاني', 'انمي تايلندي مترجم مجاني', 'انمي هندي مترجم مجاني',
        'انمي امريكي مترجم مجاني', 'انمي اوروبي مترجم مجاني', 'انمي عالمي مترجم مجاني',
        'انمي اسيوي مترجم مجاني', 'انمي شرق اسيوي مترجم مجاني', 'انمي جنوب شرق اسيوي مترجم مجاني',
        'انمي شرق اوسطي مترجم مجاني', 'انمي شمال افريقي مترجم مجاني', 'انمي جنوب افريقي مترجم مجاني',
        'انمي امريكا الشمالية مترجم مجاني', 'انمي امريكا الجنوبية مترجم مجاني', 'انمي استراليا مترجم مجاني',
        'انمي نيوزيلندا مترجم مجاني', 'انمي المحيط الهادئ مترجم مجاني', 'انمي المحيط الاطلسي مترجم مجاني',
        'انمي المحيط الهندي مترجم مجاني', 'انمي البحر المتوسط مترجم مجاني', 'انمي البحر الاحمر مترجم مجاني',
        'انمي الخليج العربي مترجم مجاني', 'انمي الخليج الفارسي مترجم مجاني', 'انمي الخليج العماني مترجم مجاني',
        'انمي الخليج الكويتي مترجم مجاني', 'انمي الخليج القطري مترجم مجاني', 'انمي الخليج البحريني مترجم مجاني',
        'انمي الخليج الاماراتي مترجم مجاني', 'انمي الخليج السعودي مترجم مجاني', 'انمي الخليج اليمني مترجم مجاني',
        'DaVYANimE', 'انمي ديفي', 'موقع انمي', 'انمي عربي مجاني', 'انمي مترجم مجاني',
        // كلمات مفتاحية جديدة حسب الطلب
        'انمي اكشن', 'انمي دراما', 'انمي مترجم', 'انمي نارونو', 'انمي ون بيس',
        'انمي اكشن مترجم', 'انمي دراما مترجم', 'انمي نارونو مترجم', 'انمي ون بيس مترجم',
        'انمي اكشن عربي', 'انمي دراما عربي', 'انمي نارونو عربي', 'انمي ون بيس عربي',
        'انمي اكشن مجاني', 'انمي دراما مجاني', 'انمي نارونو مجاني', 'انمي ون بيس مجاني',
        'انمي اكشن اون لاين', 'انمي دراما اون لاين', 'انمي نارونو اون لاين', 'انمي ون بيس اون لاين',
        'انمي اكشن HD', 'انمي دراما HD', 'انمي نارونو HD', 'انمي ون بيس HD',
        'انمي اكشن بجودة عالية', 'انمي دراما بجودة عالية', 'انمي نارونو بجودة عالية', 'انمي ون بيس بجودة عالية',
        'انمي اكشن ياباني', 'انمي دراما ياباني', 'انمي نارونو ياباني', 'انمي ون بيس ياباني',
        'انمي اكشن مترجم عربي', 'انمي دراما مترجم عربي', 'انمي نارونو مترجم عربي', 'انمي ون بيس مترجم عربي',
        'انمي اكشن مدبلج', 'انمي دراما مدبلج', 'انمي نارونو مدبلج', 'انمي ون بيس مدبلج',
        'انمي اكشن مجاني مترجم', 'انمي دراما مجاني مترجم', 'انمي نارونو مجاني مترجم', 'انمي ون بيس مجاني مترجم',
        'انمي اكشن مجاني عربي', 'انمي دراما مجاني عربي', 'انمي نارونو مجاني عربي', 'انمي ون بيس مجاني عربي',
        'انمي اكشن مجاني HD', 'انمي دراما مجاني HD', 'انمي نارونو مجاني HD', 'انمي ون بيس مجاني HD',
        'انمي اكشن مجاني بجودة عالية', 'انمي دراما مجاني بجودة عالية', 'انمي نارونو مجاني بجودة عالية', 'انمي ون بيس مجاني بجودة عالية',
        'انمي اكشن مجاني ياباني', 'انمي دراما مجاني ياباني', 'انمي نارونو مجاني ياباني', 'انمي ون بيس مجاني ياباني',
        'انمي اكشن مجاني مترجم عربي', 'انمي دراما مجاني مترجم عربي', 'انمي نارونو مجاني مترجم عربي', 'انمي ون بيس مجاني مترجم عربي',
        'انمي اكشن مجاني مدبلج', 'انمي دراما مجاني مدبلج', 'انمي نارونو مجاني مدبلج', 'انمي ون بيس مجاني مدبلج',
        'انمي اكشن مجاني مترجم', 'انمي دراما مجاني مترجم', 'انمي نارونو مجاني مترجم', 'انمي ون بيس مجاني مترجم',
        'انمي اكشن مجاني عربي', 'انمي دراما مجاني عربي', 'انمي نارونو مجاني عربي', 'انمي ون بيس مجاني عربي',
        'انمي اكشن مجاني HD', 'انمي دراما مجاني HD', 'انمي نارونو مجاني HD', 'انمي ون بيس مجاني HD',
        'انمي اكشن مجاني بجودة عالية', 'انمي دراما مجاني بجودة عالية', 'انمي نارونو مجاني بجودة عالية', 'انمي ون بيس مجاني بجودة عالية',
        'انمي اكشن مجاني ياباني', 'انمي دراما مجاني ياباني', 'انمي نارونو مجاني ياباني', 'انمي ون بيس مجاني ياباني',
        'انمي اكشن مجاني مترجم عربي', 'انمي دراما مجاني مترجم عربي', 'انمي نارونو مجاني مترجم عربي', 'انمي ون بيس مجاني مترجم عربي',
        'انمي اكشن مجاني مدبلج', 'انمي دراما مجاني مدبلج', 'انمي نارونو مجاني مدبلج', 'انمي ون بيس مجاني مدبلج'
    ];
    
    // إضافة كلمات مفتاحية حسب الوقت
    $timeKeywords = [];
    $hour = date('H');
    $day = date('N'); // 1-7 (الاثنين-الأحد)
    $month = date('n');
    
    // كلمات مفتاحية حسب الوقت
    if ($hour >= 6 && $hour < 12) {
        $timeKeywords[] = 'انمي صباحي';
    } elseif ($hour >= 12 && $hour < 18) {
        $timeKeywords[] = 'انمي بعد الظهر';
    } elseif ($hour >= 18 && $hour < 24) {
        $timeKeywords[] = 'انمي مسائي';
    } else {
        $timeKeywords[] = 'انمي ليلي';
    }
    
    // كلمات مفتاحية حسب اليوم
    $dayKeywords = [
        1 => 'انمي الاثنين', 2 => 'انمي الثلاثاء', 3 => 'انمي الاربعاء',
        4 => 'انمي الخميس', 5 => 'انمي الجمعة', 6 => 'انمي السبت', 7 => 'انمي الاحد'
    ];
    if (isset($dayKeywords[$day])) {
        $timeKeywords[] = $dayKeywords[$day];
    }
    
    // كلمات مفتاحية حسب الشهر
    $monthKeywords = [
        1 => 'انمي يناير', 2 => 'انمي فبراير', 3 => 'انمي مارس', 4 => 'انمي ابريل',
        5 => 'انمي مايو', 6 => 'انمي يونيو', 7 => 'انمي يوليو', 8 => 'انمي اغسطس',
        9 => 'انمي سبتمبر', 10 => 'انمي اكتوبر', 11 => 'انمي نوفمبر', 12 => 'انمي ديسمبر'
    ];
    if (isset($monthKeywords[$month])) {
        $timeKeywords[] = $monthKeywords[$month];
    }
    
    // دمج الكلمات المفتاحية
    $allKeywords = array_merge($baseKeywords, $timeKeywords);
    
    // إزالة التكرار
    $allKeywords = array_unique($allKeywords);
    
    return implode(', ', $allKeywords);
}

// دالة لإنشاء JSON-LD متقدم للصفحة الرئيسية
function generateHomeJSONLD($pageUrl, $cleanTitle, $cleanDescription, $currentYear = null) {
    if (!$currentYear) $currentYear = date('Y');
    
    $jsonld = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => 'DaVYANimE',
        'alternateName' => 'DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين',
        'url' => $pageUrl,
        'description' => $cleanDescription,
        'inLanguage' => 'ar',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => getSiteUrl('search.php?s={search_term_string}'),
            'query-input' => 'required name=search_term_string'
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => 'DaVYANimE',
            'url' => getSiteUrl(),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => getSiteUrl('images/logo.png')
            ],
            'contactPoint' => [
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'availableLanguage' => 'Arabic'
            ],
            'sameAs' => [
                'https://t.me/EgyptianHokage',
                'https://youtube.com/@khaled-egyptianhokage'
            ]
        ],
        'mainEntity' => [
            '@type' => 'ItemList',
            'name' => 'قائمة الأنمي المترجمة',
            'description' => 'مجموعة شاملة من الأنمي المترجمة بجودة عالية',
            'numberOfItems' => '1000+',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'الأنمي الجديدة',
                    'url' => getSiteUrl('animes.php?filter=airing')
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => 'أفلام الأنمي',
                    'url' => getSiteUrl('animes.php?filter=movies')
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 3,
                    'name' => 'المدونة',
                    'url' => getSiteUrl('blog.php')
                ]
            ]
        ],
        'breadcrumb' => [
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => 'الرئيسية',
                    'item' => $pageUrl
                ]
            ]
        ],
        'offers' => [
            '@type' => 'Offer',
            'price' => '0',
            'priceCurrency' => 'USD',
            'description' => 'مشاهدة الأنمي مجاناً'
        ]
    ];
    
    return json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

// دالة لإنشاء Open Graph متقدم
function generateHomeOpenGraph($pageUrl, $cleanTitle, $cleanDescription, $cleanKeywords) {
    return [
        'og:type' => 'website',
        'og:url' => $pageUrl,
        'og:title' => $cleanTitle,
        'og:description' => $cleanDescription,
        'og:image' => getSiteUrl('images/logo.png'),
        'og:image:width' => '1200',
        'og:image:height' => '630',
        'og:image:alt' => 'DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين',
        'og:site_name' => 'DaVYANimE',
        'og:locale' => 'ar_SA',
        'og:locale:alternate' => 'en_US',
        'article:author' => 'DaVYANimE',
        'article:section' => 'انمي',
        'article:tag' => $cleanKeywords
    ];
}

// دالة لإنشاء Twitter Cards متقدمة
function generateHomeTwitterCards($pageUrl, $cleanTitle, $cleanDescription) {
    return [
        'twitter:card' => 'summary_large_image',
        'twitter:url' => $pageUrl,
        'twitter:title' => $cleanTitle,
        'twitter:description' => $cleanDescription,
        'twitter:image' => getSiteUrl('images/logo.png'),
        'twitter:image:alt' => 'DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين',
        'twitter:site' => '@DaVYANimE',
        'twitter:creator' => '@EgyptianHokage',
        'twitter:domain' => 'hokage.shop'
    ];
}

// دالة لإنشاء SEO شامل للصفحة الرئيسية
function generateHomeSEO($currentYear = null, $nextYear = null) {
    if (!$currentYear) $currentYear = date('Y');
    if (!$nextYear) $nextYear = $currentYear + 1;
    
    // إنشاء البيانات الأساسية
    $seoTitle = generateHomeSEOTitle($currentYear, $nextYear);
    $seoDescription = generateHomeSEODescription($currentYear, $nextYear);
    $seoKeywords = generateHomeSEOKeywords($currentYear, $nextYear);
    
    // تنظيف النصوص
    $cleanTitle = cleanSEOText($seoTitle);
    $cleanDescription = cleanSEOText($seoDescription, 160);
    $cleanKeywords = cleanSEOText($seoKeywords, 500);
    
    // إنشاء URL
    $cleanUri = cleanPath($_SERVER['REQUEST_URI']);
    $pageUrl = getSiteUrl($cleanUri);
    
    // إنشاء البيانات المتقدمة
    $openGraph = generateHomeOpenGraph($pageUrl, $cleanTitle, $cleanDescription, $cleanKeywords);
    $twitterCards = generateHomeTwitterCards($pageUrl, $cleanTitle, $cleanDescription);
    $jsonld = generateHomeJSONLD($pageUrl, $cleanTitle, $cleanDescription, $currentYear);
    
    return [
        'title' => $cleanTitle,
        'description' => $cleanDescription,
        'keywords' => $cleanKeywords,
        'url' => $pageUrl,
        'openGraph' => $openGraph,
        'twitterCards' => $twitterCards,
        'jsonld' => $jsonld
    ];
}

// ===== دوال SEO متقدمة لصفحة animes.php =====

// دالة لإنشاء SEO لصفحة قائمة الأنمي
function generateAnimesSEO($filter = '') {
    $currentYear = date('Y');
    $nextYear = $currentYear + 1;
    
    // تحديد العنوان والوصف حسب الفلتر
    $titles = [
        'airing' => ' يعرض الآن - DaVYANimE',
        'movies' => 'أفلام الأنمي - DaVYANimE',
        'completed' => 'الأنمي المكتملة - DaVYANimE',
        'default' => 'قائمة الأنمي - DaVYANimE'
    ];
    
    $descriptions = [
        'airing' => "شاهد أحدث الأنمي التي تعرض حالياً مترجمة بالعربية بجودة عالية. DaVYANimE يقدم لك أفضل تجربة مشاهدة مع ترجمة احترافية.",
        'movies' => "شاهد أفضل أفلام الأنمي المترجمة بالعربية بجودة عالية. DaVYANimE يقدم لك مجموعة شاملة من أفلام الأنمي مع ترجمة عربية احترافية.",
        'completed' => "شاهد الأنمي المكتملة مترجمة بالعربية بجودة عالية. DaVYANimE يقدم لك مجموعة شاملة من الأنمي المكتملة مع ترجمة عربية احترافية.",
        'default' => "شاهد جميع الأنمي المترجمة بجودة عالية في DaVYANimE. مجموعة شاملة من الأنمي مع ترجمة عربية احترافية."
    ];
    
    $keywords = [
        'airing' => "انمي يعرض الان, انمي جديد, انمي {$currentYear}, انمي {$nextYear}, انمي اكشن, انمي دراما, انمي مترجم, انمي عربي, انمي مجاني, انمي HD, انمي بجودة عالية, انمي ياباني, انمي كوري, انمي صيني, انمي نارونو, انمي ون بيس, انمي اكشن مترجم, انمي دراما مترجم, انمي نارونو مترجم, انمي ون بيس مترجم, انمي اكشن عربي, انمي دراما عربي, انمي نارونو عربي, انمي ون بيس عربي, انمي اكشن مجاني, انمي دراما مجاني, انمي نارونو مجاني, انمي ون بيس مجاني, انمي اكشن اون لاين, انمي دراما اون لاين, انمي نارونو اون لاين, انمي ون بيس اون لاين, انمي اكشن HD, انمي دراما HD, انمي نارونو HD, انمي ون بيس HD, انمي اكشن بجودة عالية, انمي دراما بجودة عالية, انمي نارونو بجودة عالية, انمي ون بيس بجودة عالية, انمي اكشن ياباني, انمي دراما ياباني, انمي نارونو ياباني, انمي ون بيس ياباني, انمي اكشن مترجم عربي, انمي دراما مترجم عربي, انمي نارونو مترجم عربي, انمي ون بيس مترجم عربي, انمي اكشن مدبلج, انمي دراما مدبلج, انمي نارونو مدبلج, انمي ون بيس مدبلج, انمي اكشن مجاني مترجم, انمي دراما مجاني مترجم, انمي نارونو مجاني مترجم, انمي ون بيس مجاني مترجم, انمي اكشن مجاني عربي, انمي دراما مجاني عربي, انمي نارونو مجاني عربي, انمي ون بيس مجاني عربي, انمي اكشن مجاني HD, انمي دراما مجاني HD, انمي نارونو مجاني HD, انمي ون بيس مجاني HD, انمي اكشن مجاني بجودة عالية, انمي دراما مجاني بجودة عالية, انمي نارونو مجاني بجودة عالية, انمي ون بيس مجاني بجودة عالية, انمي اكشن مجاني ياباني, انمي دراما مجاني ياباني, انمي نارونو مجاني ياباني, انمي ون بيس مجاني ياباني, انمي اكشن مجاني مترجم عربي, انمي دراما مجاني مترجم عربي, انمي نارونو مجاني مترجم عربي, انمي ون بيس مجاني مترجم عربي, انمي اكشن مجاني مدبلج, انمي دراما مجاني مدبلج, انمي نارونو مجاني مدبلج, انمي ون بيس مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني",
        'movies' => "افلام انمي, انمي فيلم, انمي سينما, افلام انمي مترجم, افلام انمي عربي, افلام انمي مجاني, افلام انمي HD, افلام انمي بجودة عالية, افلام انمي ياباني, افلام انمي كوري, افلام انمي صيني, افلام انمي مترجم عربي, افلام انمي مدبلج, افلام انمي مجاني مترجم, افلام انمي مجاني عربي, افلام انمي مجاني HD, افلام انمي مجاني بجودة عالية, افلام انمي مجاني ياباني, افلام انمي مجاني مترجم عربي, افلام انمي مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني",
        'completed' => "انمي مكتمل, انمي انتهى, انمي مكتمل مترجم, انمي مكتمل عربي, انمي مكتمل مجاني, انمي مكتمل HD, انمي مكتمل بجودة عالية, انمي مكتمل ياباني, انمي مكتمل كوري, انمي مكتمل صيني, انمي مكتمل مترجم عربي, انمي مكتمل مدبلج, انمي مكتمل مجاني مترجم, انمي مكتمل مجاني عربي, انمي مكتمل مجاني HD, انمي مكتمل مجاني بجودة عالية, انمي مكتمل مجاني ياباني, انمي مكتمل مجاني مترجم عربي, انمي مكتمل مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني",
        'default' => "انمي, مشاهدة انمي, تحميل انمي, انمي مترجم, انمي اون لاين, انمي عربي, انمي جديد, انمي {$currentYear}, انمي {$nextYear}, انمي مجاني, انمي HD, انمي بجودة عالية, انمي مدبلج, انمي ياباني, انمي كوري, انمي صيني, انمي اكشن, انمي دراما, انمي نارونو, انمي ون بيس, انمي مترجم عربي, انمي مدبلج عربي, انمي ياباني مترجم, انمي كوري مترجم, انمي صيني مترجم, انمي اكشن مترجم, انمي دراما مترجم, انمي نارونو مترجم, انمي ون بيس مترجم, انمي اكشن عربي, انمي دراما عربي, انمي نارونو عربي, انمي ون بيس عربي, انمي اكشن مجاني, انمي دراما مجاني, انمي نارونو مجاني, انمي ون بيس مجاني, انمي اكشن اون لاين, انمي دراما اون لاين, انمي نارونو اون لاين, انمي ون بيس اون لاين, انمي اكشن HD, انمي دراما HD, انمي نارونو HD, انمي ون بيس HD, انمي اكشن بجودة عالية, انمي دراما بجودة عالية, انمي نارونو بجودة عالية, انمي ون بيس بجودة عالية, انمي اكشن ياباني, انمي دراما ياباني, انمي نارونو ياباني, انمي ون بيس ياباني, انمي اكشن مترجم عربي, انمي دراما مترجم عربي, انمي نارونو مترجم عربي, انمي ون بيس مترجم عربي, انمي اكشن مدبلج, انمي دراما مدبلج, انمي نارونو مدبلج, انمي ون بيس مدبلج, انمي اكشن مجاني مترجم, انمي دراما مجاني مترجم, انمي نارونو مجاني مترجم, انمي ون بيس مجاني مترجم, انمي اكشن مجاني عربي, انمي دراما مجاني عربي, انمي نارونو مجاني عربي, انمي ون بيس مجاني عربي, انمي اكشن مجاني HD, انمي دراما مجاني HD, انمي نارونو مجاني HD, انمي ون بيس مجاني HD, انمي اكشن مجاني بجودة عالية, انمي دراما مجاني بجودة عالية, انمي نارونو مجاني بجودة عالية, انمي ون بيس مجاني بجودة عالية, انمي اكشن مجاني ياباني, انمي دراما مجاني ياباني, انمي نارونو مجاني ياباني, انمي ون بيس مجاني ياباني, انمي اكشن مجاني مترجم عربي, انمي دراما مجاني مترجم عربي, انمي نارونو مجاني مترجم عربي, انمي ون بيس مجاني مترجم عربي, انمي اكشن مجاني مدبلج, انمي دراما مجاني مدبلج, انمي نارونو مجاني مدبلج, انمي ون بيس مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني"
    ];
    
    $title = $titles[$filter] ?? $titles['default'];
    $description = $descriptions[$filter] ?? $descriptions['default'];
    $keywordString = $keywords[$filter] ?? $keywords['default'];
    
    // تنظيف النصوص
    $cleanTitle = cleanSEOText($title);
    $cleanDescription = cleanSEOText($description, 160);
    $cleanKeywords = cleanSEOText($keywordString, 500);
    
    // إنشاء URL
    $cleanUri = cleanPath($_SERVER['REQUEST_URI']);
    $pageUrl = getSiteUrl($cleanUri);
    
    // إنشاء Open Graph
    $openGraph = [
        'og:type' => 'website',
        'og:url' => $pageUrl,
        'og:title' => $cleanTitle,
        'og:description' => $cleanDescription,
        'og:image' => getSiteUrl('images/thumbnail-default-category.png'),
        'og:image:width' => '1200',
        'og:image:height' => '630',
        'og:image:alt' => 'DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين',
        'og:site_name' => 'DaVYANimE',
        'og:locale' => 'ar_SA',
        'og:locale:alternate' => 'en_US',
        'article:author' => 'DaVYANimE',
        'article:section' => 'انمي',
        'article:tag' => $cleanKeywords
    ];
    
    // إنشاء Twitter Cards
    $twitterCards = [
        'twitter:card' => 'summary_large_image',
        'twitter:url' => $pageUrl,
        'twitter:title' => $cleanTitle,
        'twitter:description' => $cleanDescription,
        'twitter:image' => getSiteUrl('images/thumbnail-default-category.png'),
        'twitter:image:alt' => 'DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين',
        'twitter:site' => '@DaVYANimE',
        'twitter:creator' => '@EgyptianHokage',
        'twitter:domain' => 'hokage.shop'
    ];
    
    // إنشاء JSON-LD
    $jsonld = [
        '@context' => 'https://schema.org',
        '@type' => 'CollectionPage',
        'name' => $cleanTitle,
        'description' => $cleanDescription,
        'url' => $pageUrl,
        'mainEntity' => [
            '@type' => 'ItemList',
            'name' => $cleanTitle
        ],
        'provider' => [
            '@type' => 'Organization',
            'name' => 'DaVYANimE',
            'url' => getSiteUrl()
        ]
    ];
    
    return [
        'title' => $cleanTitle,
        'description' => $cleanDescription,
        'keywords' => $cleanKeywords,
        'url' => $pageUrl,
        'openGraph' => $openGraph,
        'twitterCards' => $twitterCards,
        'jsonld' => json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    ];
}

// ===== دوال SEO متقدمة لصفحة search.php =====

// دالة لإنشاء SEO لصفحة البحث
function generateSearchSEO($searchQuery = '') {
    $currentYear = date('Y');
    $nextYear = $currentYear + 1;
    
    if (!empty($searchQuery)) {
        $title = 'نتائج البحث عن: ' . htmlspecialchars($searchQuery) . ' - DaVYANimE';
        $description = 'نتائج البحث عن ' . htmlspecialchars($searchQuery) . ' في DaVYANimE - شاهد أحدث الأنمي بجودة عالية مع ترجمة عربية احترافية';
        $keywords = 'بحث انمي, انمي عربي, انمي مترجم, انمي اونلاين, ' . htmlspecialchars($searchQuery) . ', انمي اكشن, انمي دراما, انمي نارونو, انمي ون بيس, انمي اكشن مترجم, انمي دراما مترجم, انمي نارونو مترجم, انمي ون بيس مترجم, انمي اكشن عربي, انمي دراما عربي, انمي نارونو عربي, انمي ون بيس عربي, انمي اكشن مجاني, انمي دراما مجاني, انمي نارونو مجاني, انمي ون بيس مجاني, انمي اكشن اون لاين, انمي دراما اون لاين, انمي نارونو اون لاين, انمي ون بيس اون لاين, انمي اكشن HD, انمي دراما HD, انمي نارونو HD, انمي ون بيس HD, انمي اكشن بجودة عالية, انمي دراما بجودة عالية, انمي نارونو بجودة عالية, انمي ون بيس بجودة عالية, انمي اكشن ياباني, انمي دراما ياباني, انمي نارونو ياباني, انمي ون بيس ياباني, انمي اكشن مترجم عربي, انمي دراما مترجم عربي, انمي نارونو مترجم عربي, انمي ون بيس مترجم عربي, انمي اكشن مدبلج, انمي دراما مدبلج, انمي نارونو مدبلج, انمي ون بيس مدبلج, انمي اكشن مجاني مترجم, انمي دراما مجاني مترجم, انمي نارونو مجاني مترجم, انمي ون بيس مجاني مترجم, انمي اكشن مجاني عربي, انمي دراما مجاني عربي, انمي نارونو مجاني عربي, انمي ون بيس مجاني عربي, انمي اكشن مجاني HD, انمي دراما مجاني HD, انمي نارونو مجاني HD, انمي ون بيس مجاني HD, انمي اكشن مجاني بجودة عالية, انمي دراما مجاني بجودة عالية, انمي نارونو مجاني بجودة عالية, انمي ون بيس مجاني بجودة عالية, انمي اكشن مجاني ياباني, انمي دراما مجاني ياباني, انمي نارونو مجاني ياباني, انمي ون بيس مجاني ياباني, انمي اكشن مجاني مترجم عربي, انمي دراما مجاني مترجم عربي, انمي نارونو مجاني مترجم عربي, انمي ون بيس مجاني مترجم عربي, انمي اكشن مجاني مدبلج, انمي دراما مجاني مدبلج, انمي نارونو مجاني مدبلج, انمي ون بيس مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني';
    } else {
        $title = 'البحث عن الأنمي - DaVYANimE';
        $description = 'ابحث عن الأنمي المفضل لديك في DaVYANimE - شاهد أحدث الأنمي بجودة عالية مع ترجمة عربية احترافية';
        $keywords = 'بحث انمي, انمي عربي, انمي مترجم, انمي اونلاين, انمي اكشن, انمي دراما, انمي نارونو, انمي ون بيس, انمي اكشن مترجم, انمي دراما مترجم, انمي نارونو مترجم, انمي ون بيس مترجم, انمي اكشن عربي, انمي دراما عربي, انمي نارونو عربي, انمي ون بيس عربي, انمي اكشن مجاني, انمي دراما مجاني, انمي نارونو مجاني, انمي ون بيس مجاني, انمي اكشن اون لاين, انمي دراما اون لاين, انمي نارونو اون لاين, انمي ون بيس اون لاين, انمي اكشن HD, انمي دراما HD, انمي نارونو HD, انمي ون بيس HD, انمي اكشن بجودة عالية, انمي دراما بجودة عالية, انمي نارونو بجودة عالية, انمي ون بيس بجودة عالية, انمي اكشن ياباني, انمي دراما ياباني, انمي نارونو ياباني, انمي ون بيس ياباني, انمي اكشن مترجم عربي, انمي دراما مترجم عربي, انمي نارونو مترجم عربي, انمي ون بيس مترجم عربي, انمي اكشن مدبلج, انمي دراما مدبلج, انمي نارونو مدبلج, انمي ون بيس مدبلج, انمي اكشن مجاني مترجم, انمي دراما مجاني مترجم, انمي نارونو مجاني مترجم, انمي ون بيس مجاني مترجم, انمي اكشن مجاني عربي, انمي دراما مجاني عربي, انمي نارونو مجاني عربي, انمي ون بيس مجاني عربي, انمي اكشن مجاني HD, انمي دراما مجاني HD, انمي نارونو مجاني HD, انمي ون بيس مجاني HD, انمي اكشن مجاني بجودة عالية, انمي دراما مجاني بجودة عالية, انمي نارونو مجاني بجودة عالية, انمي ون بيس مجاني بجودة عالية, انمي اكشن مجاني ياباني, انمي دراما مجاني ياباني, انمي نارونو مجاني ياباني, انمي ون بيس مجاني ياباني, انمي اكشن مجاني مترجم عربي, انمي دراما مجاني مترجم عربي, انمي نارونو مجاني مترجم عربي, انمي ون بيس مجاني مترجم عربي, انمي اكشن مجاني مدبلج, انمي دراما مجاني مدبلج, انمي نارونو مجاني مدبلج, انمي ون بيس مجاني مدبلج, DaVYANimE, انمي ديفي, موقع انمي, انمي عربي مجاني, انمي مترجم مجاني';
    }
    
    // تنظيف النصوص
    $cleanTitle = cleanSEOText($title);
    $cleanDescription = cleanSEOText($description, 160);
    $cleanKeywords = cleanSEOText($keywords, 500);
    
    // إنشاء URL
    $cleanUri = cleanPath($_SERVER['REQUEST_URI']);
    $pageUrl = getSiteUrl($cleanUri);
    
    // إنشاء Open Graph
    $openGraph = [
        'og:type' => 'website',
        'og:url' => $pageUrl,
        'og:title' => $cleanTitle,
        'og:description' => $cleanDescription,
        'og:image' => getSiteUrl('images/thumbnail-default-category.png'),
        'og:image:width' => '1200',
        'og:image:height' => '630',
        'og:image:alt' => 'DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين',
        'og:site_name' => 'DaVYANimE',
        'og:locale' => 'ar_SA',
        'og:locale:alternate' => 'en_US',
        'article:author' => 'DaVYANimE',
        'article:section' => 'انمي',
        'article:tag' => $cleanKeywords
    ];
    
    // إنشاء Twitter Cards
    $twitterCards = [
        'twitter:card' => 'summary_large_image',
        'twitter:url' => $pageUrl,
        'twitter:title' => $cleanTitle,
        'twitter:description' => $cleanDescription,
        'twitter:image' => getSiteUrl('images/thumbnail-default-category.png'),
        'twitter:image:alt' => 'DaVYANimE - مشاهدة وتحميل الانمي المترجم اون لاين',
        'twitter:site' => '@DaVYANimE',
        'twitter:creator' => '@EgyptianHokage',
        'twitter:domain' => 'hokage.shop'
    ];
    
    // إنشاء JSON-LD
    $jsonld = [
        '@context' => 'https://schema.org',
        '@type' => 'SearchResultsPage',
        'name' => $cleanTitle,
        'description' => $cleanDescription,
        'url' => $pageUrl,
        'mainEntity' => [
            '@type' => 'ItemList',
            'name' => 'نتائج البحث عن الأنمي'
        ],
        'provider' => [
            '@type' => 'Organization',
            'name' => 'DaVYANimE',
            'url' => getSiteUrl()
        ]
    ];
    
    return [
        'title' => $cleanTitle,
        'description' => $cleanDescription,
        'keywords' => $cleanKeywords,
        'url' => $pageUrl,
        'openGraph' => $openGraph,
        'twitterCards' => $twitterCards,
        'jsonld' => json_encode($jsonld, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
    ];
}
?>
