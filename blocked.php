<?php
// صفحة الحظر - تم حظرك انتهاك الحقوق
header('HTTP/1.1 403 Forbidden');
header('Content-Type: text/html; charset=UTF-8');

// منع التخزين المؤقت لهذه الصفحة
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// إضافة معلومات إضافية للأمان
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('X-XSS-Protection: 1; mode=block');
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تم حظرك - انتهاك الحقوق - Hokage Shop</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #333;
        }
        
        .container {
            background: rgba(255, 255, 255, 0.95);
            padding: 3rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
            text-align: center;
            max-width: 700px;
            width: 90%;
            backdrop-filter: blur(10px);
            border: 3px solid #e74c3c;
        }
        
        .blocked-icon {
            font-size: 5rem;
            color: #e74c3c;
            margin-bottom: 1rem;
            animation: shake 0.5s infinite;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
        
        h1 {
            color: #e74c3c;
            font-size: 3rem;
            margin-bottom: 1rem;
            font-weight: 900;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .subtitle {
            color: #666;
            font-size: 1.3rem;
            margin-bottom: 2rem;
            line-height: 1.6;
            font-weight: 600;
        }
        
        .violation-message {
            background: #fff5f5;
            padding: 2rem;
            border-radius: 15px;
            border-left: 6px solid #e74c3c;
            margin: 2rem 0;
            text-align: right;
            box-shadow: 0 5px 15px rgba(231, 76, 60, 0.1);
        }
        
        .violation-message h3 {
            color: #e74c3c;
            margin-bottom: 1.5rem;
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .violation-message p {
            color: #666;
            line-height: 2;
            margin-bottom: 1rem;
            font-size: 1.1rem;
        }
        
        .violation-list {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 1.5rem 0;
            text-align: right;
        }
        
        .violation-list h4 {
            color: #e74c3c;
            margin-bottom: 1rem;
            font-size: 1.2rem;
        }
        
        .violation-list ul {
            list-style: none;
            padding: 0;
        }
        
        .violation-list li {
            color: #666;
            margin-bottom: 0.8rem;
            padding-right: 1.5rem;
            position: relative;
            font-size: 1rem;
        }
        
        .violation-list li:before {
            content: "⚠️";
            position: absolute;
            right: 0;
            top: 0;
        }
        
        .blocked-info {
            background: #e8f4f8;
            padding: 1.5rem;
            border-radius: 10px;
            border-left: 4px solid #3498db;
            margin: 2rem 0;
        }
        
        .blocked-info h4 {
            color: #2980b9;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }
        
        .blocked-info p {
            color: #666;
            line-height: 1.8;
            margin-bottom: 0.5rem;
        }
        
        .actions {
            margin-top: 2rem;
        }
        
        .btn {
            display: inline-block;
            padding: 15px 35px;
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white;
            text-decoration: none;
            border-radius: 30px;
            font-weight: 700;
            transition: all 0.3s ease;
            margin: 0 10px;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(231, 76, 60, 0.4);
        }
        
        .btn-secondary {
            background: linear-gradient(45deg, #95a5a6, #7f8c8d);
        }
        
        .footer {
            margin-top: 2rem;
            padding-top: 1.5rem;
            border-top: 2px solid #eee;
            color: #999;
            font-size: 0.9rem;
        }
        
        .footer p {
            margin-bottom: 0.5rem;
        }
        
        .warning-banner {
            background: linear-gradient(45deg, #e74c3c, #c0392b);
            color: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            font-weight: 700;
            font-size: 1.2rem;
            text-shadow: 1px 1px 2px rgba(0, 0, 0, 0.3);
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 2rem;
                margin: 1rem;
            }
            
            h1 {
                font-size: 2.5rem;
            }
            
            .subtitle {
                font-size: 1.1rem;
            }
            
            .btn {
                display: block;
                margin: 15px 0;
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="blocked-icon">🚫</div>
        <h1>تم حظرك</h1>
        <p class="subtitle">انتهاك الحقوق - تم اكتشاف نشاط مشبوه</p>
        
        <div class="warning-banner">
            ⚠️ تحذير: تم حظر وصولك للموقع بسبب انتهاك القوانين
        </div>
        
        <div class="violation-message">
            <h3>🚨 تم اكتشاف انتهاك خطير</h3>
            <p>تم حظر وصولك للموقع بسبب:</p>
            <p>• إرسال طلبات مفرطة (200+ طلب في لحظة واحدة)</p>
            <p>• محاولات الوصول غير المصرح بها</p>
            <p>• انتهاك شروط الاستخدام</p>
            <p>• نشاط مشبوه أو ضار</p>
        </div>
        
        <div class="violation-list">
            <h4>📋 قائمة الانتهاكات المكتشفة:</h4>
            <ul>
                <li>إرسال طلبات مفرطة (200+ طلب)</li>
                <li>محاولات الوصول المتكررة</li>
                <li>نشاط مشبوه أو تلقائي</li>
                <li>انتهاك حدود معدل الطلبات</li>
                <li>محاولات الوصول للملفات الحساسة</li>
            </ul>
        </div>
        
        <div class="blocked-info">
            <h4>ℹ️ معلومات الحظر</h4>
            <p>• تم حظر وصولك فوراً بسبب انتهاك القوانين</p>
            <p>• الحظر ساري المفعول حتى إشعار آخر</p>
            <p>• لا يمكن إلغاء الحظر تلقائياً</p>
            <p>• يرجى التواصل معنا لمراجعة طلبك</p>
        </div>
        
        <div class="actions">
            <a href="javascript:history.back()" class="btn btn-secondary">العودة للصفحة السابقة</a>
            <a href="contact.php" class="btn">التواصل معنا</a>
        </div>
        
        <div class="footer">
            <p>© 2024 Hokage Shop - جميع الحقوق محفوظة</p>
            <p>تم حظر وصولك بسبب انتهاك القوانين - يرجى التواصل معنا</p>
        </div>
    </div>
    
    <script>
        // منع محاولات التلاعب بالصفحة
        document.addEventListener('contextmenu', function(e) {
            e.preventDefault();
        });
        
        document.addEventListener('keydown', function(e) {
            // منع F12, Ctrl+Shift+I, Ctrl+U
            if (e.key === 'F12' || 
                (e.ctrlKey && e.shiftKey && e.key === 'I') ||
                (e.ctrlKey && e.key === 'u')) {
                e.preventDefault();
            }
        });
        
        // إضافة تأثيرات بصرية
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(50px)';
            
            setTimeout(() => {
                container.style.transition = 'all 0.8s ease';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);
        });
        
        // إضافة تأثيرات صوتية (اختيارية)
        function playWarningSound() {
            // يمكن إضافة صوت تحذير هنا
            console.log('تم حظر الوصول - انتهاك الحقوق');
        }
        
        // تشغيل الصوت عند تحميل الصفحة
        setTimeout(playWarningSound, 1000);
    </script>
</body>
</html>
