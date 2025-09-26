<?php
// صفحة وضع الصيانة
session_start();

// التحقق من وجود ملف الصيانة
$lockPath = __DIR__ . '/maintenance.lock';
if (!file_exists($lockPath)) {
    // إذا لم يكن وضع الصيانة مفعلاً، توجيه للصفحة الرئيسية
    header('Location: index.php');
    exit;
}

// تحميل الدوال فقط بعد التحقق من وجود ملف الصيانة
require_once 'functions.php';

// ملاحظة: لا يتم توجيه المدير تلقائياً؛ ليتمكن من عرض صفحة الصيانة أيضاً

// إرسال رؤوس HTTP للصيانة
header('HTTP/1.1 503 Service Unavailable');
header('Retry-After: 3600');
?>
<!DOCTYPE html>
<html dir="rtl" lang="ar">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>الموقع قيد الصيانة</title>
    <link rel="icon" type="image/png" href="Favicon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
              brand: '#00ACC1',
              darkBg1: '#0F121E',
              darkBg2: '#0B0D13',
              card: '#15192B'
            },
            keyframes: {
              float: {
                '0%, 100%': { transform: 'translateY(0)' },
                '50%': { transform: 'translateY(-6px)' }
              },
              spinSlow: {
                '0%': { transform: 'rotate(0deg)' },
                '100%': { transform: 'rotate(360deg)' }
              },
              pulseGlow: {
                '0%, 100%': { boxShadow: '0 0 0 0 rgba(0,172,193,.35)' },
                '50%': { boxShadow: '0 0 0 8px rgba(0,172,193,.08)' }
              },
              gradientMove: {
                '0%': { backgroundPosition: '0% 50%' },
                '50%': { backgroundPosition: '100% 50%' },
                '100%': { backgroundPosition: '0% 50%' }
              }
            },
            animation: {
              float: 'float 4s ease-in-out infinite',
              spinSlow: 'spinSlow 10s linear infinite',
              glow: 'pulseGlow 3s ease-in-out infinite',
              gradient: 'gradientMove 12s ease infinite'
            }
          }
        }
      }
    </script>
    <style>
        html, body { height: 100%; }
    </style>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen text-white" style="font-family: 'Tajawal', Tahoma, Arial, sans-serif;">
    <div class="relative min-h-screen overflow-hidden">
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-darkBg1 via-[#0E1321] to-darkBg2 bg-[length:200%_200%] animate-gradient"></div>
        <div class="pointer-events-none absolute -top-24 -right-24 h-[420px] w-[420px] rounded-full bg-brand/10 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-24 h-[420px] w-[420px] rounded-full bg-brand/10 blur-3xl"></div>

        <div class="px-5 py-10 flex items-center justify-center">
            <div class="w-full max-w-3xl">
                <div class="mx-auto mb-6 flex items-center justify-center">
                <?php if (file_exists(__DIR__ . '/images/logo.png')): ?>
                        <img src="images/logo.png" alt="Logo" class="h-10 opacity-95" />
                <?php endif; ?>
                </div>

                <div class="rounded-2xl border border-white/10 bg-white/5 backdrop-blur-md shadow-xl p-6 sm:p-8 text-center">
                    <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-xl border border-brand/40 bg-brand/10 text-brand animate-glow">
                        <svg class="h-8 w-8 animate-spinSlow" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M12 2v3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M12 19v3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M4.93 4.93l2.12 2.12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M16.95 16.95l2.12 2.12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M2 12h3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M19 12h3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M4.93 19.07l2.12-2.12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            <path d="M16.95 7.05l2.12-2.12" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold mt-2">الموقع قيد الصيانة</h1>
                    <p class="mt-2 text-white/70 leading-relaxed max-w-2xl mx-auto">
                        نقوم حالياً بأعمال تحديث وتحسين للأداء وتجربة المستخدم. نشكرك على صبرك وتفهمك.
                        سنعود للعمل قريباً جداً بإذن الله.
                    </p>

                    <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                        <a href="./" class="inline-flex items-center gap-2 rounded-xl border border-brand/50 bg-brand/20 px-4 py-2 text-brand hover:bg-brand/30 transition">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M21 12a9 9 0 11-9-9" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                <path d="M21 3v6h-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            إعادة المحاولة
                        </a>
                        <a href="https://t.me/EgyptianHokage" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/10 px-4 py-2 hover:bg-white/15 transition">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm4.64 6.8c-.15 1.58-.8 5.42-1.13 7.19-.14.75-.42 1-.68 1.03-.58.05-1.02-.38-1.58-.75-.88-.58-1.38-.94-2.23-1.5-.99-.65-.35-1.01.22-1.59.15-.15 2.71-2.48 2.76-2.69a.2.2 0 00-.05-.18c-.06-.05-.14-.03-.21-.02-.09.02-1.49.95-4.22 2.79-.4.27-.76.41-1.08.4-.36-.01-1.04-.2-1.55-.37-.63-.2-1.12-.31-1.08-.66.02-.18.27-.36.74-.55 2.92-1.27 4.86-2.11 5.83-2.51 2.78-1.16 3.35-1.36 3.73-1.36.08 0 .27.02.39.12.1.08.13.19.14.27-.01.06.01.24 0 .38z" fill="currentColor"/>
                            </svg>
                            تليجرام
                        </a>
                        <a href="https://youtube.com/@khaled-egyptianhokage?si=ZT6lypA4s7o8pWBt" target="_blank" class="inline-flex items-center gap-2 rounded-xl border border-white/10 bg-white/10 px-4 py-2 hover:bg-white/15 transition">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z" fill="currentColor"/>
                            </svg>
                            يوتيوب
                        </a>
                    </div>

                    <div class="mt-4 text-xs text-white/60">
                        503 Service Unavailable • Retry-After: 3600
                    </div>
                </div>

                <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4 animate-float">
                        <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-lg bg-brand/15 text-brand">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M12 3v18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                <path d="M5 7h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                <path d="M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                                <path d="M5 17h14" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="text-sm text-white/70">تحديثات بنية النظام</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4 animate-float [animation-delay:0.2s]">
                        <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-lg bg-brand/15 text-brand">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M12 6l7 12H5L12 6z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                            </svg>
                        </div>
                        <div class="text-sm text-white/70">تحسين الأداء والسرعة</div>
                    </div>
                    <div class="rounded-xl border border-white/10 bg-white/5 p-4 animate-float [animation-delay:0.4s]">
                        <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-lg bg-brand/15 text-brand">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                <path d="M12 2a10 10 0 100 20 10 10 0 000-20z" stroke="currentColor" stroke-width="2"/>
                                <path d="M12 6v6l4 2" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                            </svg>
                        </div>
                        <div class="text-sm text-white/70">عودة قريبة جداً</div>
                    </div>
            </div>
            </div>
        </div>
    </div>
</body>
</html>
