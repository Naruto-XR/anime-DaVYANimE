<?php
session_start();
require_once 'functions.php';

// إذا كان المستخدم مسجل دخول بالفعل، توجيهه للصفحة الرئيسية
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // التحقق من صحة البيانات
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'يرجى ملء جميع الحقول';
    } elseif (strlen($username) < 3) {
        $error = 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صحيح';
    } elseif (strlen($password) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل';
    } elseif ($password !== $confirm_password) {
        $error = 'كلمات المرور غير متطابقة';
    } elseif (userExists($username, $email)) {
        $error = 'اسم المستخدم أو البريد الإلكتروني مستخدم بالفعل';
    } else {
        // إنشاء الحساب
        if (createUser($username, $email, $password)) {
            $success = 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول';
            // إعادة توجيه لصفحة تسجيل الدخول بعد 3 ثوان
            header('refresh:3;url=login.php');
        } else {
            $error = 'حدث خطأ أثناء إنشاء الحساب. يرجى المحاولة مرة أخرى';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب لموقع انمي ديفي | DaVYANimE</title>
    <meta name="description" content="أنشئ حسابك في موقع انمي ديفي لمشاهدة وتحميل الأنمي المترجمة بجودة عالية. استمتع بتجربة مشاهدة مخصصة مع قائمة المتابعة.">
    <meta name="keywords" content="إنشاء حساب, تسجيل, انمي ديفي, حساب مستخدم, انمي مترجم, انمي عربي, انمي جديد, انمي 2024, انمي 2025, انمي مجاني, انمي HD, انمي بجودة عالية, انمي مدبلج, انمي ياباني, انمي كوري, انمي صيني, انمي تايلندي, انمي هندي, انمي امريكي, انمي اوروبي, انمي عالمي, انمي اسيوي">
    <meta name="author" content="DaVYANimE">
    <meta name="robots" content="noindex, nofollow">
    <meta name="googlebot" content="noindex, nofollow">
    <link rel="canonical" href="https://hokage.shop/register.php">
    
    <!-- Open Graph Meta Tags -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://hokage.shop/register.php">
    <meta property="og:title" content="إنشاء حساب لموقع انمي ديفي | DaVYANimE">
    <meta property="og:description" content="أنشئ حسابك في موقع انمي ديفي لمشاهدة وتحميل الأنمي المترجمة بجودة عالية. استمتع بتجربة مشاهدة مخصصة مع قائمة المتابعة.">
    <meta property="og:image" content="https://hokage.shop/images/logo.png">
    <meta property="og:site_name" content="DaVYANimE">
    <meta property="og:locale" content="ar_SA">
    
    <!-- Twitter Card Meta Tags -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="https://hokage.shop/register.php">
    <meta name="twitter:title" content="إنشاء حساب لموقع انمي ديفي | DaVYANimE">
    <meta name="twitter:description" content="أنشئ حسابك في موقع انمي ديفي لمشاهدة وتحميل الأنمي المترجمة بجودة عالية. استمتع بتجربة مشاهدة مخصصة مع قائمة المتابعة.">
    <meta name="twitter:image" content="https://hokage.shop/images/logo.png">
    
    <link rel="icon" type="image/png" href="Favicon.png">
    <link rel="stylesheet" href="css/bootstrap.min.css">
    <link rel="stylesheet" href="css/font-awesome.min.css">
    <link rel="stylesheet" href="css/fonts.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .auth-container {
            min-height: 100vh;
            background: linear-gradient(135deg, #0F121E 0%, #161B2A 100%);
            background-image: url('images/logen.png');
            background-size: 200px 200px;
            background-repeat: no-repeat;
            background-position: center center;
            background-attachment: fixed;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
        }
        
        .auth-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.3);
            z-index: 1;
        }
        
        .auth-card {
            background: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
            position: relative;
            z-index: 2;
        }
        
        .auth-header {
            background: linear-gradient(135deg, #00ACC1 0%, #009ec0 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        
        .auth-header h2 {
            margin: 0;
            font-family: 'NeoSansArabic-Bold', Arial, sans-serif;
            font-size: 24px;
        }
        
        .auth-header p {
            margin: 10px 0 0 0;
            opacity: 0.9;
            font-size: 16px;
        }
        
        .auth-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-family: 'NeoSansArabic-Bold', Arial, sans-serif;
            color: #1c1e20;
            font-size: 14px;
        }
        
        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 14px;
            font-family: 'DroidKufi-Regular', Arial, sans-serif;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #00ACC1;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(0, 172, 193, 0.1);
        }
        
        .btn-auth {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #00ACC1 0%, #009ec0 100%);
            color: white;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-family: 'NeoSansArabic-Bold', Arial, sans-serif;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        
        .btn-auth:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 172, 193, 0.4);
        }
        
        .auth-links {
            text-align: center;
            margin-top: 20px;
        }
        
        .auth-links a {
            color: #00ACC1;
            text-decoration: none;
            font-family: 'NeoSansArabic-Bold', Arial, sans-serif;
            font-size: 14px;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 8px 15px;
            border-radius: 20px;
            display: inline-block;
            margin-top: 8px;
            background: rgba(0, 172, 193, 0.1);
            border: 1px solid rgba(0, 172, 193, 0.2);
        }
        
        .auth-links a:hover {
            color: white;
            background: #00ACC1;
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0, 172, 193, 0.3);
        }
        
        .alert {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-family: 'DroidKufi-Regular', Arial, sans-serif;
            font-size: 14px;
        }
        
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .back-home {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #00ACC1;
            font-size: 14px;
            text-decoration: none;
            font-family: 'NeoSansArabic-Bold', Arial, sans-serif;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 8px 15px;
            border-radius: 20px;
            background: rgba(0, 172, 193, 0.1);
            border: 1px solid rgba(0, 172, 193, 0.2);
        }
        
        .back-home:hover {
            color: white;
            background: #00ACC1;
            transform: translateY(-2px);
            box-shadow: 0 3px 10px rgba(0, 172, 193, 0.3);
        }
        
        .password-strength {
            margin-top: 5px;
            font-size: 12px;
            font-family: 'DroidKufi-Regular', Arial, sans-serif;
        }
        
        .strength-weak { color: #dc3545; }
        .strength-medium { color: #ffc107; }
        .strength-strong { color: #28a745; }
        
        /* Desktop Styles (1200px+) */
        @media (min-width: 1200px) {
            .auth-card {
                max-width: 500px;
            }
            
            .auth-header {
                padding: 40px 30px;
            }
            
            .auth-header h2 {
                font-size: 28px;
            }
            
            .auth-header p {
                font-size: 18px;
            }
            
            .auth-body {
                padding: 40px 30px;
            }
            
            .form-control {
                padding: 15px 20px;
                font-size: 16px;
            }
            
            .btn-auth {
                padding: 15px;
                font-size: 17px;
            }
            
            .auth-links p {
                font-size: 16px;
            }
            
            .auth-links a {
                font-size: 16px;
                padding: 10px 18px;
                border-radius: 25px;
                margin-top: 10px;
            }
            
            .back-home {
                font-size: 16px;
                padding: 10px 18px;
                border-radius: 25px;
                margin-top: 15px;
            }
        }
        
        /* Large Tablets (992px - 1199px) */
        @media (min-width: 992px) and (max-width: 1199px) {
            .auth-card {
                max-width: 480px;
            }
            
            .auth-header {
                padding: 35px 25px;
            }
            
            .auth-header h2 {
                font-size: 26px;
            }
            
            .auth-body {
                padding: 35px 25px;
            }
            
            .auth-links p {
                font-size: 15px;
            }
            
            .auth-links a {
                font-size: 15px;
                padding: 9px 16px;
                border-radius: 22px;
                margin-top: 9px;
            }
            
            .back-home {
                font-size: 15px;
                padding: 9px 16px;
                border-radius: 22px;
                margin-top: 14px;
            }
        }
        
        /* Tablets (768px - 991px) */
        @media (min-width: 768px) and (max-width: 991px) {
            .auth-container {
                padding: 15px;
            }
            
            .auth-container {
                background-size: 150px 150px;
            }
            
            .auth-card {
                max-width: 450px;
            }
            
            .auth-header {
                padding: 30px 20px;
            }
            
            .auth-header h2 {
                font-size: 22px;
            }
            
            .auth-header p {
                font-size: 14px;
            }
            
            .auth-body {
                padding: 30px 20px;
            }
            
            .form-control {
                padding: 12px 15px;
                font-size: 14px;
            }
            
            .btn-auth {
                padding: 12px;
                font-size: 15px;
            }
            
            .auth-links p {
                font-size: 14px;
            }
            
            .auth-links a {
                font-size: 14px;
                padding: 8px 14px;
                border-radius: 20px;
                margin-top: 8px;
            }
            
            .back-home {
                font-size: 14px;
                padding: 8px 14px;
                border-radius: 20px;
                margin-top: 13px;
            }
        }
        
        /* Mobile Landscape (576px - 767px) */
        @media (min-width: 576px) and (max-width: 767px) {
            .auth-container {
                padding: 10px;
                background-size: 120px 120px;
            }
            
            .auth-card {
                max-width: 100%;
                margin: 0 5px;
            }
            
            .auth-header {
                padding: 25px 15px;
            }
            
            .auth-header h2 {
                font-size: 20px;
            }
            
            .auth-header p {
                font-size: 13px;
            }
            
            .auth-body {
                padding: 25px 15px;
            }
            
            .form-group {
                margin-bottom: 18px;
            }
            
            .form-group label {
                font-size: 13px;
                margin-bottom: 6px;
            }
            
            .form-control {
                padding: 10px 12px;
                font-size: 13px;
            }
            
            .btn-auth {
                padding: 10px;
                font-size: 14px;
            }
            
            .auth-links p {
                font-size: 13px;
            }
            
            .auth-links a {
                font-size: 13px;
                padding: 7px 12px;
                border-radius: 18px;
                margin-top: 7px;
            }
            
            .back-home {
                font-size: 12px;
                padding: 6px 10px;
                border-radius: 15px;
                margin-top: 10px;
            }
        }
        
        /* Mobile Portrait (up to 575px) */
        @media (max-width: 575px) {
            .auth-container {
                padding: 5px;
                background-size: 100px 100px;
            }
            
            .auth-card {
                max-width: 100%;
                margin: 0;
                border-radius: 12px;
            }
            
            .auth-header {
                padding: 20px 12px;
            }
            
            .auth-header h2 {
                font-size: 18px;
            }
            
            .auth-header p {
                font-size: 12px;
            }
            
            .auth-body {
                padding: 20px 12px;
            }
            
            .form-group {
                margin-bottom: 15px;
            }
            
            .form-group label {
                font-size: 12px;
                margin-bottom: 5px;
            }
            
            .form-control {
                padding: 8px 10px;
                font-size: 12px;
                border-radius: 20px;
            }
            
            .btn-auth {
                padding: 8px;
                font-size: 13px;
                border-radius: 20px;
            }
            
            .auth-links p {
                font-size: 12px;
            }
            
            .auth-links a {
                font-size: 12px;
                padding: 6px 12px;
                border-radius: 15px;
                margin-top: 6px;
            }
            
            .alert {
                padding: 8px 10px;
                font-size: 12px;
            }
            
            .password-strength {
                font-size: 10px;
            }
            
            .back-home {
                font-size: 11px;
                padding: 5px 8px;
                border-radius: 12px;
                margin-top: 8px;
            }
        }
        
        /* Extra Small Mobile (up to 375px) */
        @media (max-width: 375px) {
            .auth-container {
                background-size: 80px 80px;
            }
            
            .auth-header {
                padding: 15px 10px;
            }
            
            .auth-header h2 {
                font-size: 16px;
            }
            
            .auth-header p {
                font-size: 11px;
            }
            
            .auth-body {
                padding: 15px 10px;
            }
            
            .form-control {
                padding: 6px 8px;
                font-size: 11px;
            }
            
            .btn-auth {
                padding: 6px;
                font-size: 12px;
            }
            
            .auth-links p {
                font-size: 11px;
            }
            
            .auth-links a {
                font-size: 11px;
                padding: 5px 8px;
                border-radius: 12px;
                margin-top: 5px;
            }
            
            .back-home {
                font-size: 10px;
                padding: 4px 6px;
                border-radius: 10px;
                margin-top: 6px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <h2>إنشاء حساب جديد</h2>
                <p>انضم إلى مجتمع انمي ديفي</p>
            </div>
            
            <div class="auth-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" id="registerForm">
                    <div class="form-group">
                        <label for="username">اسم المستخدم</label>
                        <input type="text" id="username" name="username" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" 
                               required minlength="3">
                    </div>
                    
                    <div class="form-group">
                        <label for="email">البريد الإلكتروني</label>
                        <input type="email" id="email" name="email" class="form-control" 
                               value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="password">كلمة المرور</label>
                        <input type="password" id="password" name="password" class="form-control" 
                               required minlength="6">
                        <div id="passwordStrength" class="password-strength"></div>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">تأكيد كلمة المرور</label>
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control" 
                               required minlength="6">
                    </div>
                    
                    <button type="submit" class="btn-auth">
                        <i class="fa fa-user-plus"></i> إنشاء الحساب
                    </button>
                </form>
                
                <div class="auth-links">
                    <p>لديك حساب بالفعل؟ <a href="login.php">تسجيل الدخول</a></p>
                    <?php if (isLoggedIn()): ?>
                        <a href="profile.php" class="back-home">
                            <i class="fa fa-user"></i> البروفيل
                        </a>
                    <?php endif; ?>
                    <a href="index.php" class="back-home">
                        <i class="fa fa-home"></i> العودة للرئيسية
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        // فحص قوة كلمة المرور
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');
            
            if (password.length === 0) {
                strengthDiv.textContent = '';
                return;
            }
            
            let strength = 0;
            if (password.length >= 6) strength++;
            if (password.match(/[a-z]/)) strength++;
            if (password.match(/[A-Z]/)) strength++;
            if (password.match(/[0-9]/)) strength++;
            if (password.match(/[^a-zA-Z0-9]/)) strength++;
            
            if (strength < 2) {
                strengthDiv.textContent = 'كلمة مرور ضعيفة';
                strengthDiv.className = 'password-strength strength-weak';
            } else if (strength < 4) {
                strengthDiv.textContent = 'كلمة مرور متوسطة';
                strengthDiv.className = 'password-strength strength-medium';
            } else {
                strengthDiv.textContent = 'كلمة مرور قوية';
                strengthDiv.className = 'password-strength strength-strong';
            }
        });
        
        // التحقق من تطابق كلمات المرور
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (confirmPassword && password !== confirmPassword) {
                this.style.borderColor = '#dc3545';
            } else {
                this.style.borderColor = '#e0e0e0';
            }
        });
    </script>
</body>
</html>
