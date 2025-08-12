</main>

    <!-- فوتر -->
    <footer class="bg-light border-top mt-5 py-4">
        <div class="container-fluid">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">
                        <small>
                            © <?= date('Y') ?> شرکت کیان ورنا - سیستم مدیریت ویتومیکس نسخه 1.0
                        </small>
                    </p>
                </div>
                <div class="col-md-6 text-end">
                    <small class="text-muted">
                        <span id="system-status" class="me-3">
                            <i class="bi bi-circle-fill text-success"></i>
                            سیستم فعال
                        </span>
                        <span id="server-time">
                            <i class="bi bi-clock"></i>
                            <?= jdate('Y/m/d H:i:s') ?>
                        </span>
                    </small>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- اسکریپت سفارشی -->
    <script src="../assets/script.js"></script>
    
    <script>
        // بروزرسانی زمان سرور هر دقیقه
        setInterval(function() {
            updateServerTime();
        }, 60000);

        function updateServerTime() {
            const now = new Date();
            const options = {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                timeZone: 'Asia/Tehran'
            };
            
            const timeString = now.toLocaleDateString('fa-IR', options);
            const serverTimeElement = document.getElementById('server-time');
            if (serverTimeElement) {
                serverTimeElement.innerHTML = '<i class="bi bi-clock"></i> ' + timeString;
            }
        }

        // تابع Toast برای نمایش پیام‌ها
        function showToast(message, type = 'info', duration = 5000) {
            const toastContainer = document.getElementById('toast-container') || createToastContainer();
            
            const toastId = 'toast-' + Date.now();
            const toast = document.createElement('div');
            toast.id = toastId;
            toast.className = `toast align-items-center text-white bg-${type} border-0`;
            toast.setAttribute('role', 'alert');
            toast.setAttribute('aria-live', 'assertive');
            toast.setAttribute('aria-atomic', 'true');
            
            toast.innerHTML = `
                <div class="d-flex">
                    <div class="toast-body">
                        <i class="bi bi-${getToastIcon(type)} me-2"></i>
                        ${message}
                    </div>
                    <button type="button" class="btn-close btn-close-white me-2 m-auto" 
                            data-bs-dismiss="toast" aria-label="بستن"></button>
                </div>
            `;
            
            toastContainer.appendChild(toast);
            
            const bsToast = new bootstrap.Toast(toast, {
                delay: duration,
                autohide: true
            });
            
            bsToast.show();
            
            // حذف toast بعد از بسته شدن
            toast.addEventListener('hidden.bs.toast', function() {
                if (document.getElementById(toastId)) {
                    document.getElementById(toastId).remove();
                }
            });
        }

        function createToastContainer() {
            const container = document.createElement('div');
            container.id = 'toast-container';
            container.className = 'toast-container position-fixed top-0 end-0 p-3';
            container.style.zIndex = '1200';
            document.body.appendChild(container);
            return container;
        }

        function getToastIcon(type) {
            const icons = {
                'success': 'check-circle',
                'danger': 'exclamation-triangle',
                'warning': 'exclamation-triangle',
                'info': 'info-circle',
                'primary': 'info-circle',
                'secondary': 'info-circle'
            };
            return icons[type] || 'info-circle';
        }

        // تابع confirm سفارشی
        function confirmAction(message, callback, title = 'تأیید عملیات') {
            if (confirm(title + '\n\n' + message)) {
                if (typeof callback === 'function') {
                    callback();
                }
                return true;
            }
            return false;
        }

        // تابع loading برای دکمه‌ها
        function showButtonLoading(buttonElement, loadingText = 'در حال پردازش...') {
            if (buttonElement) {
                buttonElement.dataset.originalText = buttonElement.innerHTML;
                buttonElement.innerHTML = `
                    <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>
                    ${loadingText}
                `;
                buttonElement.disabled = true;
            }
        }

        function hideButtonLoading(buttonElement) {
            if (buttonElement && buttonElement.dataset.originalText) {
                buttonElement.innerHTML = buttonElement.dataset.originalText;
                buttonElement.disabled = false;
                delete buttonElement.dataset.originalText;
            }
        }

        // Auto-submit prevention (جلوگیری از ارسال مجدد فرم)
        let formSubmitted = false;
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(function(form) {
                form.addEventListener('submit', function() {
                    if (formSubmitted) {
                        return false;
                    }
                    formSubmitted = true;
                    
                    // بازگردانی حالت بعد از 3 ثانیه
                    setTimeout(function() {
                        formSubmitted = false;
                    }, 3000);
                });
            });
        });

        // اعتبارسنجی فرم‌های Bootstrap
        (function() {
            'use strict';
            window.addEventListener('load', function() {
                var forms = document.getElementsByClassName('needs-validation');
                var validation = Array.prototype.filter.call(forms, function(form) {
                    form.addEventListener('submit', function(event) {
                        if (form.checkValidity() === false) {
                            event.preventDefault();
                            event.stopPropagation();
                        }
                        form.classList.add('was-validated');
                    }, false);
                });
            }, false);
        })();

        // تابع AJAX ساده
        function ajaxRequest(url, options = {}) {
            const defaultOptions = {
                method: 'GET',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };
            
            const finalOptions = { ...defaultOptions, ...options };
            
            return fetch(url, finalOptions)
                .then(response => {
                    if (!response.ok) {
                        throw new Error(`HTTP error! status: ${response.status}`);
                    }
                    return response.json();
                })
                .catch(error => {
                    console.error('AJAX Error:', error);
                    showToast('خطا در ارتباط با سرور', 'danger');
                    throw error;
                });
        }

        // نمایش اطلاعات سیستم
        function showSystemInfo() {
            const info = {
                'زمان سرور': new Date().toLocaleString('fa-IR'),
                'مرورگر': navigator.userAgent.split(' ').pop(),
                'وضوح صفحه': screen.width + 'x' + screen.height,
                'منطقه زمانی': Intl.DateTimeFormat().resolvedOptions().timeZone
            };
            
            let infoText = 'اطلاعات سیستم:\n\n';
            for (const [key, value] of Object.entries(info)) {
                infoText += `${key}: ${value}\n`;
            }
            
            alert(infoText);
        }

        // کلیدهای میانبر
        document.addEventListener('keydown', function(e) {
            // Ctrl + / = نمایش راهنما
            if (e.ctrlKey && e.key === '/') {
                e.preventDefault();
                showKeyboardShortcuts();
            }
            
            // Ctrl + H = بازگشت به داشبورد
            if (e.ctrlKey && e.key === 'h') {
                e.preventDefault();
                window.location.href = 'dashboard.php';
            }
            
            // Ctrl + D = مدیریت دستگاه‌ها
            if (e.ctrlKey && e.key === 'd') {
                e.preventDefault();
                window.location.href = 'devices.php';
            }
        });

        function showKeyboardShortcuts() {
            const shortcuts = `
کلیدهای میانبر:

Ctrl + H = داشبورد
Ctrl + D = دستگاه‌ها  
Ctrl + / = این راهنما
ESC = بستن مودال‌ها
            `.trim();
            
            alert(shortcuts);
        }

        // بستن مودال‌ها با ESC
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                const modals = document.querySelectorAll('.modal.show');
                modals.forEach(modal => {
                    const bsModal = bootstrap.Modal.getInstance(modal);
                    if (bsModal) {
                        bsModal.hide();
                    }
                });
            }
        });

        // حفظ وضعیت فرم در صورت خطا
        function saveFormState(formId) {
            const form = document.getElementById(formId);
            if (!form) return;
            
            const formData = new FormData(form);
            const data = {};
            
            for (let [key, value] of formData.entries()) {
                data[key] = value;
            }
            
            localStorage.setItem(`form_${formId}`, JSON.stringify(data));
        }

        function restoreFormState(formId) {
            const savedData = localStorage.getItem(`form_${formId}`);
            if (!savedData) return;
            
            try {
                const data = JSON.parse(savedData);
                const form = document.getElementById(formId);
                if (!form) return;
                
                for (const [key, value] of Object.entries(data)) {
                    const element = form.querySelector(`[name="${key}"]`);
                    if (element) {
                        element.value = value;
                    }
                }
                
                // حذف داده‌های ذخیره شده بعد از بازگردانی
                localStorage.removeItem(`form_${formId}`);
            } catch (e) {
                console.error('Error restoring form state:', e);
            }
        }

        // اطلاع‌رسانی هنگام خروج از صفحه در صورت تغییر فرم
        let formChanged = false;
        
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                const inputs = form.querySelectorAll('input, textarea, select');
                inputs.forEach(input => {
                    input.addEventListener('change', function() {
                        formChanged = true;
                    });
                });
                
                form.addEventListener('submit', function() {
                    formChanged = false;
                });
            });
        });

        window.addEventListener('beforeunload', function(e) {
            if (formChanged) {
                e.preventDefault();
                e.returnValue = '';
                return 'تغییرات ذخیره نشده‌اند. آیا مطمئن هستید؟';
            }
        });

        console.log('🚀 سیستم ویتومیکس آماده است!');
        console.log('📧 پشتیبانی: support@kianvarna.com');
    </script>

</body>
</html>