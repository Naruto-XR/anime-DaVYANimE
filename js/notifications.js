// نظام الإشعارات للزوار
class NotificationSystem {
    constructor() {
        this.notifications = [];
        this.container = null;
        this.addStyles();
        this.init();
    }

    addStyles() {
        // إضافة CSS للرسوم المتحركة والتجاوب
        const style = document.createElement('style');
        style.textContent = `
            @keyframes notificationBounce {
                0% { transform: translateX(100%) scale(0.8); opacity: 0; }
                50% { transform: translateX(-10px) scale(1.05); opacity: 1; }
                100% { transform: translateX(0) scale(1); opacity: 1; }
            }
            
            @keyframes progressBar {
                0% { width: 100%; }
                100% { width: 0%; }
            }
            
            @keyframes pulse {
                0%, 100% { transform: scale(1); }
                50% { transform: scale(1.05); }
            }
            
            .notification-item:hover {
                transform: translateX(-5px) scale(1.02) !important;
                box-shadow: 
                    0 25px 50px rgba(0, 0, 0, 0.5),
                    0 12px 24px rgba(0, 0, 0, 0.3),
                    inset 0 1px 0 rgba(255, 255, 255, 0.15) !important;
            }
            
            .notification-item {
                animation-fill-mode: both;
            }
            
            /* تحسينات التجاوب */
            @media (max-width: 768px) {
                .notification-item {
                    margin-bottom: 12px !important;
                    padding: 16px !important;
                    border-radius: 12px !important;
                }
                
                .notification-item .notification-icon {
                    width: 40px !important;
                    height: 40px !important;
                    font-size: 16px !important;
                }
                
                .notification-item .notification-title {
                    font-size: 14px !important;
                }
                
                .notification-item .notification-message {
                    font-size: 13px !important;
                    line-height: 1.4 !important;
                }
                
                .notification-item .notification-meta {
                    font-size: 11px !important;
                }
            }
            
            @media (max-width: 480px) {
                .notification-item {
                    margin-bottom: 10px !important;
                    padding: 14px !important;
                    border-radius: 10px !important;
                }
                
                .notification-item .notification-icon {
                    width: 36px !important;
                    height: 36px !important;
                    font-size: 14px !important;
                }
                
                .notification-item .notification-title {
                    font-size: 13px !important;
                }
                
                .notification-item .notification-message {
                    font-size: 12px !important;
                    line-height: 1.3 !important;
                }
                
                .notification-item .notification-meta {
                    font-size: 10px !important;
                }
            }
            
            /* تحسينات للشاشات الكبيرة */
            @media (min-width: 1200px) {
                .notification-item {
                    padding: 24px !important;
                    border-radius: 20px !important;
                }
                
                .notification-item .notification-icon {
                    width: 56px !important;
                    height: 56px !important;
                    font-size: 24px !important;
                }
                
                .notification-item .notification-title {
                    font-size: 18px !important;
                }
                
                .notification-item .notification-message {
                    font-size: 16px !important;
                }
            }
            
            /* تحسينات للوضع المظلم */
            @media (prefers-color-scheme: dark) {
                .notification-item {
                    background: linear-gradient(135deg, rgba(0, 0, 0, 0.9), rgba(20, 20, 20, 0.9)) !important;
                    border: 1px solid rgba(255, 255, 255, 0.2) !important;
                }
            }
            
            /* تحسينات للوضع المضيء */
            @media (prefers-color-scheme: light) {
                .notification-item {
                    background: linear-gradient(135deg, rgba(255, 255, 255, 0.95), rgba(248, 250, 252, 0.95)) !important;
                    border: 1px solid rgba(0, 0, 0, 0.1) !important;
                    color: #1f2937 !important;
                }
                
                .notification-item .notification-title {
                    color: #111827 !important;
                }
                
                .notification-item .notification-message {
                    color: #374151 !important;
                }
                
                .notification-item .notification-meta {
                    color: #6b7280 !important;
                }
            }
            
            /* تحسينات للوصولية */
            @media (prefers-reduced-motion: reduce) {
                .notification-item {
                    transition: opacity 0.3s ease !important;
                    animation: none !important;
                }
                
                .notification-item:hover {
                    transform: none !important;
                }
            }
            
            /* تحسينات للتباين العالي */
            @media (prefers-contrast: high) {
                .notification-item {
                    border-width: 2px !important;
                }
                
                .notification-item .notification-icon {
                    border-width: 3px !important;
                }
            }
        `;
        document.head.appendChild(style);
    }

    async init() {
        // إنشاء حاوي الإشعارات
        this.createContainer();
        
        // جلب الإشعارات من الخادم
        await this.loadNotifications();
        
        // عرض الإشعارات
        this.displayNotifications();
        
        // تحديث الإشعارات كل 30 ثانية
        setInterval(() => this.loadNotifications(), 30000);
    }

    createContainer() {
        this.container = document.createElement('div');
        this.container.id = 'notifications-container';
        
        // تحديد حجم الحاوي حسب حجم الشاشة
        const screenWidth = window.innerWidth;
        let containerWidth = '420px';
        let containerPadding = '0 10px';
        let containerTop = '20px';
        let containerRight = '20px';
        
        if (screenWidth <= 480) {
            // موبايل صغير
            containerWidth = 'calc(100vw - 20px)';
            containerPadding = '0 10px';
            containerTop = '10px';
            containerRight = '10px';
        } else if (screenWidth <= 768) {
            // موبايل كبير أو تابلت صغير
            containerWidth = 'calc(100vw - 40px)';
            containerPadding = '0 20px';
            containerTop = '15px';
            containerRight = '20px';
        } else if (screenWidth >= 1200) {
            // شاشة كبيرة
            containerWidth = '480px';
            containerPadding = '0 20px';
            containerTop = '30px';
            containerRight = '30px';
        }
        
        this.container.style.cssText = `
            position: fixed;
            top: ${containerTop};
            right: ${containerRight};
            z-index: 99999;
            max-width: ${containerWidth};
            width: 100%;
            pointer-events: none;
            visibility: visible;
            opacity: 1;
            padding: ${containerPadding};
            backdrop-filter: blur(5px);
        `;
        
        // إضافة مستمع لتحديث الحاوي عند تغيير حجم الشاشة
        window.addEventListener('resize', () => {
            this.updateContainerSize();
        });
        
        document.body.appendChild(this.container);
    }
    
    updateContainerSize() {
        const screenWidth = window.innerWidth;
        let containerWidth = '420px';
        let containerPadding = '0 10px';
        let containerTop = '20px';
        let containerRight = '20px';
        
        if (screenWidth <= 480) {
            containerWidth = 'calc(100vw - 20px)';
            containerPadding = '0 10px';
            containerTop = '10px';
            containerRight = '10px';
        } else if (screenWidth <= 768) {
            containerWidth = 'calc(100vw - 40px)';
            containerPadding = '0 20px';
            containerTop = '15px';
            containerRight = '20px';
        } else if (screenWidth >= 1200) {
            containerWidth = '480px';
            containerPadding = '0 20px';
            containerTop = '30px';
            containerRight = '30px';
        }
        
        this.container.style.maxWidth = containerWidth;
        this.container.style.padding = containerPadding;
        this.container.style.top = containerTop;
        this.container.style.right = containerRight;
    }

    async loadNotifications() {
        try {
            const response = await fetch('api/get-notifications.php');
            if (response.ok) {
                const data = await response.json();
                this.notifications = data.notifications || [];
                // إضافة is_active = 1 لجميع الإشعارات إذا لم تكن موجودة
                this.notifications.forEach(notification => {
                    if (notification.is_active === undefined) {
                        notification.is_active = 1;
                    }
                });
                this.displayNotifications();
            }
        } catch (error) {
            console.log('خطأ في جلب الإشعارات:', error);
        }
    }

    displayNotifications() {
        // مسح الإشعارات الموجودة
        this.container.innerHTML = '';

        // فلترة الإشعارات النشطة وغير منتهية الصلاحية
        const activeNotifications = this.notifications.filter(notification => {
            // التحقق من أن الإشعار نشط (is_active = 1 أو true)
            const isActive = notification.is_active === 1 || notification.is_active === '1' || notification.is_active === true;
            if (!isActive) return false;
            
            // التحقق من انتهاء الصلاحية
            if (notification.expires_at && new Date(notification.expires_at) < new Date()) return false;
            
            return true;
        });

        // عرض الإشعارات
        activeNotifications.forEach((notification, index) => {
            const notificationElement = this.createNotificationElement(notification, index);
            this.container.appendChild(notificationElement);
        });
    }

    createNotificationElement(notification, index) {
        // تحديد حجم الشاشة الحالي
        const screenWidth = window.innerWidth;
        
        // تحديد الألوان والأحجام حسب حجم الشاشة
        const isLightMode = window.matchMedia('(prefers-color-scheme: light)').matches;
        
        // تحديد الأحجام حسب حجم الشاشة
        const iconSize = screenWidth <= 480 ? '36px' : screenWidth <= 768 ? '40px' : '48px';
        const iconFontSize = screenWidth <= 480 ? '14px' : screenWidth <= 768 ? '16px' : '20px';
        const titleFontSize = screenWidth <= 480 ? '13px' : screenWidth <= 768 ? '14px' : '16px';
        const messageFontSize = screenWidth <= 480 ? '12px' : screenWidth <= 768 ? '13px' : '14px';
        const metaFontSize = screenWidth <= 480 ? '10px' : screenWidth <= 768 ? '11px' : '12px';
        const borderRadius = screenWidth <= 480 ? '10px' : screenWidth <= 768 ? '12px' : '16px';
        
        // تحديد الألوان حسب الوضع
        const titleColor = isLightMode ? '#111827' : '#ffffff';
        const messageColor = isLightMode ? '#374151' : '#e5e7eb';
        const metaColor = isLightMode ? '#6b7280' : '#9ca3af';
        
        const div = document.createElement('div');
        div.className = 'notification-item';
        div.style.cssText = `
            background: linear-gradient(135deg, rgba(15, 23, 42, 0.95), rgba(30, 41, 59, 0.95));
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: ${borderRadius};
            padding: ${screenWidth <= 480 ? '14px' : screenWidth <= 768 ? '16px' : '20px'};
            margin-bottom: ${screenWidth <= 480 ? '12px' : '16px'};
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.4),
                0 8px 16px rgba(0, 0, 0, 0.2),
                inset 0 1px 0 rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(20px);
            color: white;
            font-family: 'Tajawal', Arial, sans-serif;
            pointer-events: auto;
            transform: translateX(100%) scale(0.8);
            transition: all 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            position: relative;
            overflow: hidden;
            opacity: 0;
            cursor: pointer;
        `;

        // تحديد لون الإشعار والأيقونة حسب النوع
        const notificationTypes = {
            'info': {
                color: '#3B82F6',
                icon: 'ℹ️',
                gradient: 'linear-gradient(135deg, rgba(59, 130, 246, 0.2), rgba(147, 197, 253, 0.1))',
                background: 'rgba(59, 130, 246, 0.1)',
                border: 'rgba(59, 130, 246, 0.3)'
            },
            'success': {
                color: '#10B981',
                icon: '✅',
                gradient: 'linear-gradient(135deg, rgba(16, 185, 129, 0.2), rgba(110, 231, 183, 0.1))',
                background: 'rgba(16, 185, 129, 0.1)',
                border: 'rgba(16, 185, 129, 0.3)'
            },
            'warning': {
                color: '#F59E0B',
                icon: '⚠️',
                gradient: 'linear-gradient(135deg, rgba(245, 158, 11, 0.2), rgba(251, 191, 36, 0.1))',
                background: 'rgba(245, 158, 11, 0.1)',
                border: 'rgba(245, 158, 11, 0.3)'
            },
            'error': {
                color: '#EF4444',
                icon: '❌',
                gradient: 'linear-gradient(135deg, rgba(239, 68, 68, 0.2), rgba(252, 165, 165, 0.1))',
                background: 'rgba(239, 68, 68, 0.1)',
                border: 'rgba(239, 68, 68, 0.3)'
            }
        };

        const typeConfig = notificationTypes[notification.type] || notificationTypes.info;

        // تحديد الأيقونة المختارة أو الافتراضية
        let selectedIcon = typeConfig.icon;
        if (notification.icon && notification.icon.trim() !== '') {
            // استخدام الأيقونة المختارة من FontAwesome
            selectedIcon = `<i class="fa ${notification.icon}"></i>`;
        }

        // إضافة خط ملون في الأعلى مع تأثير متدرج
        div.style.borderTop = `4px solid ${typeConfig.color}`;
        div.style.background = `${typeConfig.gradient}, ${div.style.background}`;

        // محتوى الإشعار المتجاوب
        div.innerHTML = `
            <div style="display: flex; align-items: flex-start; gap: ${screenWidth <= 480 ? '12px' : screenWidth <= 768 ? '14px' : '16px'};">
                <!-- أيقونة الإشعار -->
                <div class="notification-icon" style="
                    width: ${iconSize}; 
                    height: ${iconSize}; 
                    border-radius: ${screenWidth <= 480 ? '8px' : screenWidth <= 768 ? '10px' : '12px'}; 
                    background: ${typeConfig.background};
                    border: 2px solid ${typeConfig.border};
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: ${iconFontSize};
                    flex-shrink: 0;
                    backdrop-filter: blur(10px);
                    box-shadow: 0 4px 12px ${typeConfig.color}30;
                    transition: all 0.3s ease;
                ">
                    ${selectedIcon}
                </div>
                
                <!-- محتوى الإشعار -->
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: ${screenWidth <= 480 ? '6px' : '8px'};">
                        <h4 class="notification-title" style="
                            margin: 0; 
                            font-size: ${titleFontSize}; 
                            font-weight: 700;
                            color: ${titleColor};
                            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.3);
                            line-height: 1.3;
                        ">${this.escapeHtml(notification.title)}</h4>
                        <button onclick="this.parentElement.parentElement.parentElement.parentElement.remove()" style="
                            background: ${isLightMode ? 'rgba(0, 0, 0, 0.1)' : 'rgba(255, 255, 255, 0.1)'};
                            border: none;
                            color: ${isLightMode ? 'rgba(0, 0, 0, 0.7)' : 'rgba(255, 255, 255, 0.7)'};
                            cursor: pointer;
                            padding: ${screenWidth <= 480 ? '4px' : '6px'};
                            border-radius: ${screenWidth <= 480 ? '6px' : '8px'};
                            transition: all 0.2s ease;
                            font-size: ${screenWidth <= 480 ? '12px' : '14px'};
                            width: ${screenWidth <= 480 ? '24px' : '28px'};
                            height: ${screenWidth <= 480 ? '24px' : '28px'};
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            backdrop-filter: blur(10px);
                        " onmouseover="this.style.background='${isLightMode ? 'rgba(0,0,0,0.2)' : 'rgba(255,255,255,0.2)'}'; this.style.color='${isLightMode ? 'black' : 'white'}'" onmouseout="this.style.background='${isLightMode ? 'rgba(0,0,0,0.1)' : 'rgba(255,255,255,0.1)'}'; this.style.color='${isLightMode ? 'rgba(0,0,0,0.7)' : 'rgba(255,255,255,0.7)'}'">
                            ✕
                        </button>
                    </div>
                    
                    <p class="notification-message" style="
                        margin: 0 0 ${screenWidth <= 480 ? '8px' : '12px'} 0; 
                        font-size: ${messageFontSize}; 
                        color: ${messageColor};
                        line-height: ${screenWidth <= 480 ? '1.3' : screenWidth <= 768 ? '1.4' : '1.5'};
                        text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
                    ">${this.escapeHtml(notification.message)}</p>
                    
                    <div class="notification-meta" style="
                        display: flex; 
                        align-items: center; 
                        justify-content: space-between;
                        font-size: ${metaFontSize};
                        color: ${metaColor};
                        margin-top: ${screenWidth <= 480 ? '6px' : '8px'};
                        flex-wrap: wrap;
                        gap: 4px;
                    ">
                        <span style="
                            background: ${isLightMode ? 'rgba(0, 0, 0, 0.1)' : 'rgba(255, 255, 255, 0.1)'};
                            padding: ${screenWidth <= 480 ? '2px 6px' : '4px 8px'};
                            border-radius: ${screenWidth <= 480 ? '4px' : '6px'};
                            backdrop-filter: blur(10px);
                            font-size: ${screenWidth <= 480 ? '9px' : metaFontSize};
                        ">${this.getTimeAgo(notification.created_at)}</span>
                        <div style="
                            display: flex;
                            align-items: center;
                            gap: 4px;
                            background: ${typeConfig.background};
                            padding: ${screenWidth <= 480 ? '2px 6px' : '4px 8px'};
                            border-radius: ${screenWidth <= 480 ? '4px' : '6px'};
                            border: 1px solid ${typeConfig.border};
                            font-size: ${screenWidth <= 480 ? '9px' : metaFontSize};
                        ">
                            <span style="font-size: ${screenWidth <= 480 ? '8px' : '10px'};">${selectedIcon}</span>
                            <span style="text-transform: uppercase; font-weight: 600;">${notification.type}</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- شريط التقدم -->
            <div style="
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                height: ${screenWidth <= 480 ? '2px' : '3px'};
                background: linear-gradient(90deg, ${typeConfig.color}, ${typeConfig.color}80);
                border-radius: 0 0 ${borderRadius} ${borderRadius};
                animation: progressBar 10s linear forwards;
            "></div>
        `;

        // إضافة تأثير الظهور مع انبثاق
        setTimeout(() => {
            div.style.transform = 'translateX(0) scale(1)';
            div.style.opacity = '1';
            
            // إضافة تأثير اهتزاز خفيف عند الظهور
            div.style.animation = 'notificationBounce 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55)';
        }, index * 150);

        // إضافة تأثير الاختفاء التلقائي بعد 10 ثوان
        setTimeout(() => {
            div.style.transform = 'translateX(100%) scale(0.8)';
            div.style.opacity = '0';
            setTimeout(() => {
                if (div.parentNode) {
                    div.parentNode.removeChild(div);
                }
            }, 400);
        }, 10000);

        return div;
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    getTimeAgo(dateString) {
        const now = new Date();
        const date = new Date(dateString);
        const diffInSeconds = Math.floor((now - date) / 1000);

        if (diffInSeconds < 60) return 'الآن';
        if (diffInSeconds < 3600) return `منذ ${Math.floor(diffInSeconds / 60)} دقيقة`;
        if (diffInSeconds < 86400) return `منذ ${Math.floor(diffInSeconds / 3600)} ساعة`;
        return `منذ ${Math.floor(diffInSeconds / 86400)} يوم`;
    }
}

// تشغيل نظام الإشعارات عند تحميل الصفحة
document.addEventListener('DOMContentLoaded', () => {
    new NotificationSystem();
});
