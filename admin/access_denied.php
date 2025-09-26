<?php
// صفحة منع الوصول إلى الإدارة
// Admin Access Denied Page

// إعادة توجيه إلى الصفحة الرئيسية بعد 5 ثوان
header("refresh:5;url=../index.php");
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تم منع دخولك </title>
    <link rel="icon" type="image/png" href="../Favicon.png">
    <link rel="stylesheet" href="../css/font-awesome.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Tajawal', ui-sans-serif, system-ui; 
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        .pulse-animation {
            animation: pulse 2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }
        .shake-animation {
            animation: shake 0.5s ease-in-out;
        }
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
    </style>
</head>
<body class="bg-gradient-to-br from-red-900 via-red-800 to-red-900 min-h-screen flex items-center justify-center p-4">
    <div class="max-w-md w-full bg-white/10 backdrop-blur-lg rounded-2xl shadow-2xl border border-white/20 p-8 text-center">
        <!-- أيقونة التحذير -->
        <div class="mb-6">
            <i class="fa fa-shield-alt text-6xl text-red-400 pulse-animation"></i>
        </div>
        
        <!-- العنوان الرئيسي -->
        <h1 class="text-2xl font-bold text-white mb-4 shake-animation">
            تم منع دخولك
        </h1>
        
        <!-- الرسالة -->
        <div class="bg-red-500/20 border border-red-400/40 rounded-xl p-4 mb-6">
            <p class="text-red-200 text-lg leading-relaxed">
                عذراً، لا يمكنك الوصول إلى هذه المنطقة مباشرة.<br>
                هذه المنطقة محمية ومخصصة للمديرين فقط.
            </p>
        </div>
        
        <!-- معلومات الاتصال -->
        <div class="bg-white/5 border border-white/10 rounded-xl p-4 mb-6">
            <h2 class="text-white font-semibold mb-3 flex items-center justify-center gap-2">
                <i class="fa fa-user-shield text-blue-400"></i>
                تواصل مع صاحب الموقع
            </h2>
            <div class="space-y-2 text-white/80">
                <p class="flex items-center justify-center gap-2">
                    <i class="fa fa-user text-blue-400"></i>
                    <span>خالد القاضي</span>
                </p>
                <p class="flex items-center justify-center gap-2">
                    <i class="fa fa-envelope text-blue-400"></i>
                    <span>khaledxd000@gmail.com</span>
                </p>
            </div>
        </div>
        
        <!-- زر العودة -->
        <a href="../index.php" 
           class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-xl transition-colors duration-200 shadow-lg hover:shadow-xl">
            <i class="fa fa-home"></i>
            العودة إلى الصفحة الرئيسية
        </a>
        
        <!-- عداد التنقل التلقائي -->
        <div class="mt-6 text-white/60 text-sm">
            <i class="fa fa-clock"></i>
            سيتم توجيهك تلقائياً خلال <span id="countdown" class="font-bold text-blue-400">12</span> ثوان
        </div>
    </div>

    <script>
        // عداد التنقل التلقائي
        let countdown = 12;
        const countdownElement = document.getElementById('countdown');
        
        const timer = setInterval(() => {
            countdown--;
            countdownElement.textContent = countdown;
            
            if (countdown <= 0) {
                clearInterval(timer);
                window.location.href = '../index.php';
            }
        }, 1000);
    </script>
</body>
</html>
