<?php
session_start();
require_once 'functions.php';

// التحقق من تسجيل الدخول
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);

$error = '';
$success = '';

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        $new_username = trim($_POST['username'] ?? '');
        
        // التحقق من صحة البيانات
        if (empty($new_username)) {
            $error = 'يرجى إدخال اسم المستخدم الجديد';
        } elseif (strlen($new_username) < 3) {
            $error = 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل';
        } elseif ($new_username !== $user['username'] && userExists($new_username, '')) {
            $error = 'اسم المستخدم مستخدم بالفعل';
        } else {
            // تحديث اسم المستخدم
            if (updateUsername($user_id, $new_username)) {
                $_SESSION['username'] = $new_username;
                $success = 'تم تحديث اسم المستخدم بنجاح';
                $user['username'] = $new_username;
            } else {
                $error = 'حدث خطأ أثناء تحديث اسم المستخدم';
            }
        }
    
    // رفع صورة جديدة
    if (empty($error) && isset($_FILES['avatar']) && $_FILES['avatar']['error'] == 0) {
        $upload_result = uploadAvatar($user_id, $_FILES['avatar']);
        if ($upload_result['success']) {
            $success = $success ? $success . ' وتم تحديث الصورة بنجاح' : 'تم تحديث الصورة بنجاح';
        } else {
            $error = $error ? $error . ' - ' . $upload_result['message'] : $upload_result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>بروفايل المستخدم لموقع انمي ديفي | DaVYANimE</title>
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
        
        .auth-avatar {
            margin-bottom: 20px;
            position: relative;
        }
        
        .auth-avatar img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 4px solid rgba(255, 255, 255, 0.3);
            object-fit: cover;
            transition: transform 0.3s ease;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        
        .auth-avatar img:hover {
            transform: scale(1.05);
        }
        
        .avatar-upload {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(0, 172, 193, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            opacity: 0;
            visibility: hidden;
        }
        
        .auth-avatar:hover .avatar-upload {
            opacity: 1;
            visibility: visible;
        }
        
        .avatar-upload:hover {
            background: rgba(0, 172, 193, 1);
            transform: translate(-50%, -50%) scale(1.1);
        }
        
        .avatar-upload input[type="file"] {
            display: none;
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
        
        .auth-links p {
            margin: 0;
            color: #666;
            font-size: 14px;
            font-family: 'DroidKufi-Regular', Arial, sans-serif;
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
        
        .user-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border: 1px solid #e9ecef;
        }
        
        .user-info p {
            margin: 5px 0;
            color: #666;
            font-size: 14px;
        }
        
        .user-info strong {
            color: #00ACC1;
        }
        
        .file-upload-container {
            position: relative;
            margin-bottom: 10px;
        }
        
        .file-input {
            position: absolute;
            opacity: 0;
            width: 100%;
            height: 100%;
            cursor: pointer;
        }
        
        .file-upload-label {
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            padding: 20px;
            border: 2px dashed #00ACC1;
            border-radius: 15px;
            background: rgba(0, 172, 193, 0.05);
            cursor: pointer;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .file-upload-label:hover {
            background: rgba(0, 172, 193, 0.1);
            border-color: #009ec0;
            transform: translateY(-2px);
        }
        
        .file-upload-label i {
            font-size: 24px;
            color: #00ACC1;
            margin-bottom: 8px;
        }
        
        .file-text {
            font-family: 'NeoSansArabic-Bold', Arial, sans-serif;
            color: #00ACC1;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .file-name {
            font-family: 'DroidKufi-Regular', Arial, sans-serif;
            color: #666;
            font-size: 12px;
        }
        
        /* Responsive Styles */
        @media (max-width: 768px) {
            .auth-container {
                background-size: 150px 150px;
            }
            
            .auth-card {
                max-width: 100%;
                margin: 0 10px;
            }
            
            .auth-header {
                padding: 25px 20px;
            }
            
            .auth-header h2 {
                font-size: 20px;
            }
            
            .auth-header p {
                font-size: 14px;
            }
            
            .auth-avatar img {
                width: 70px;
                height: 70px;
            }
            
            .auth-body {
                padding: 25px 20px;
            }
            
            .file-upload-label {
                padding: 15px;
            }
            
            .file-upload-label i {
                font-size: 20px;
            }
            
            .file-text {
                font-size: 13px;
            }
            
            .file-name {
                font-size: 11px;
            }
        }
        
        @media (max-width: 480px) {
            .auth-container {
                background-size: 120px 120px;
            }
            
            .auth-header {
                padding: 20px 15px;
            }
            
            .auth-header h2 {
                font-size: 18px;
            }
            
            .auth-header p {
                font-size: 13px;
            }
            
            .auth-avatar img {
                width: 60px;
                height: 60px;
            }
            
            .auth-body {
                padding: 20px 15px;
            }
            
            .form-control {
                padding: 10px 12px;
                font-size: 13px;
            }
            
            .btn-auth {
                padding: 10px;
                font-size: 14px;
            }
            
            .file-upload-label {
                padding: 12px;
            }
            
            .file-upload-label i {
                font-size: 18px;
            }
            
            .file-text {
                font-size: 12px;
            }
            
            .file-name {
                font-size: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="auth-container">
        <div class="auth-card">
            <div class="auth-header">
                <div class="auth-avatar">
                    <img src="<?php echo getUserAvatar($user_id); ?>" alt="صورة المستخدم" id="avatar-preview">
                    <label class="avatar-upload" for="avatar-input">
                        <i class="fa fa-camera"></i>
                        <input type="file" id="avatar-input" name="avatar" accept="image/*" onchange="previewImage(this)">
                    </label>
                </div>
                <h2>البروفيل</h2>
                <p>إدارة معلوماتك الشخصية</p>
            </div>
            
            <div class="auth-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <div class="user-info">
                    <p><strong>اسم المستخدم الحالي:</strong> <?php echo htmlspecialchars($user['username']); ?></p>
                    <p><strong>البريد الإلكتروني:</strong> <?php echo htmlspecialchars($user['email']); ?></p>
                    <p><strong>تاريخ التسجيل:</strong> <?php echo date('Y-m-d', strtotime($user['created_at'])); ?></p>
                </div>
                
                <form method="POST" action="" enctype="multipart/form-data">
                    <div class="form-group">
                        <label for="username">اسم المستخدم الجديد</label>
                        <input type="text" id="username" name="username" class="form-control" 
                               value="<?php echo htmlspecialchars($user['username']); ?>" required minlength="3">
                    </div>
                    
                    <div class="form-group">
                        <label for="avatar">تغيير الصورة الشخصية</label>
                        <div class="file-upload-container">
                            <input type="file" id="avatar" name="avatar" class="file-input" accept="image/*" onchange="updateFileName(this)">
                            <label for="avatar" class="file-upload-label">
                                <i class="fa fa-cloud-upload"></i>
                                <span class="file-text">اختر صورة جديدة</span>
                                <span class="file-name" id="file-name">No file chosen</span>
                            </label>
                        </div>
                        <small style="color: #666; font-size: 12px;">يمكنك رفع صورة JPG, PNG أو GIF (حد أقصى 2MB)</small>
                    </div>
                    
                    <button type="submit" class="btn-auth">
                        <i class="fa fa-save"></i> حفظ التغييرات
                    </button>
                </form>
                
                <div class="auth-links">
                    <a href="index.php">
                        <i class="fa fa-home"></i> العودة للرئيسية
                    </a>
                    <a href="logout.php">
                        <i class="fa fa-sign-out"></i> تسجيل الخروج
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    document.getElementById('avatar-preview').src = e.target.result;
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        function updateFileName(input) {
            const fileName = input.files[0] ? input.files[0].name : 'No file chosen';
            document.getElementById('file-name').textContent = fileName;
            
            // معاينة الصورة
            previewImage(input);
        }
    </script>
</body>
</html>
