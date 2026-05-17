// Active Navigation Link
document.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', function(e) {
        if (!this.classList.contains('active') && !this.querySelector('.fa-chevron-down')) {
            // Remove active class from all links
            document.querySelectorAll('.nav-link.active').forEach(activeLink => {
                activeLink.classList.remove('active');
            });
            
            // Add active class to clicked link
            this.classList.add('active');
        }
    });
});

// Theme Toggle
const themeToggle = document.getElementById('themeToggle');

function enableDarkMode() {
    document.body.classList.add('dark-theme');
    localStorage.setItem('theme', 'dark');
}

function disableDarkMode() {
    document.body.classList.remove('dark-theme');
    localStorage.setItem('theme', 'light');
}

if (themeToggle) {
    themeToggle.addEventListener('change', function() {
        if (this.checked) {
            enableDarkMode();
        } else {
            disableDarkMode();
        }
    });
    
    // Initialize theme
    const prefersDarkScheme = window.matchMedia('(prefers-color-scheme: dark)');
    const savedTheme = localStorage.getItem('theme');
    
    if (savedTheme === 'dark' || (!savedTheme && prefersDarkScheme.matches)) {
        themeToggle.checked = true;
        enableDarkMode();
    } else {
        themeToggle.checked = false;
        disableDarkMode();
    }
    
    // Listen for system theme changes
    prefersDarkScheme.addEventListener('change', (e) => {
        if (!localStorage.getItem('theme')) {
            if (e.matches) {
                themeToggle.checked = true;
                enableDarkMode();
            } else {
                themeToggle.checked = false;
                disableDarkMode();
            }
        }
    });
}

// Smooth scrolling for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
        e.preventDefault();
        const targetId = this.getAttribute('href');
        if (targetId === '#') return;
        
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
            window.scrollTo({
                top: targetElement.offsetTop - 100,
                behavior: 'smooth'
            });
        }
    });
});

// Mobile menu functionality - FIXED VERSION
document.addEventListener('DOMContentLoaded', function() {
    const mobileToggle = document.querySelector('.mobile-toggle');
    const navCenter = document.querySelector('.nav-center');
    
    console.log('DOM Loaded - Mobile toggle:', !!mobileToggle);
    console.log('DOM Loaded - Nav center:', !!navCenter);
    
    // تخزين العناصر الديناميكية
    let mobileControls = null;
    let isMenuOpen = false;
    
    // إنشاء عناصر إضافية للقائمة المتنقلة
    function createMobileControls() {
        if (window.innerWidth <= 1200 && navCenter && !mobileControls) {
            mobileControls = document.createElement('div');
            mobileControls.className = 'mobile-controls';
            
            // إضافة قسم التسجيل والدخول
            const mobileAuthSection = document.createElement('div');
            mobileAuthSection.className = 'mobile-auth-section';
            mobileAuthSection.innerHTML = `
                <a href="../auth/login.html" class="auth-btn btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Login
                </a>
                <a href="../auth/SignUp.html" class="auth-btn btn-signup">
                    <i class="fas fa-user-plus"></i>
                    Sign Up
                </a>
            `;
            
            // إضافة زر الوضع الداكن
            const mobileThemeToggle = document.createElement('div');
            mobileThemeToggle.className = 'mobile-theme-toggle';
            mobileThemeToggle.innerHTML = `
                <span>Light Mode</span>
                <div class="theme-toggle">
                    <input type="checkbox" id="mobileThemeToggle" class="theme-checkbox">
                    <label for="mobileThemeToggle" class="theme-slider"></label>
                </div>
            `;
            
            // إضافة زر تغيير اللغة
            const mobileLangSelector = document.createElement('div');
            mobileLangSelector.className = 'mobile-lang-selector';
            mobileLangSelector.innerHTML = `
                <button class="lang-toggle mobile-lang-toggle">
                    <div class="lang-flag us">EN</div>
                    <span>English</span>
                    <i class="fas fa-chevron-down"></i>
                </button>
                <div class="lang-dropdown">
                    <div class="lang-option" data-lang="ar">
                        <div class="lang-flag ma">AR</div>
                        <span>العربية</span>
                    </div>
                    <div class="lang-option" data-lang="en">
                        <div class="lang-flag us">EN</div>
                        <span>English</span>
                    </div>
                    <div class="lang-option" data-lang="fr">
                        <div class="lang-flag fr">FR</div>
                        <span>Français</span>
                    </div>
                </div>
            `;
            
            // إضافة العناصر إلى القائمة
            mobileControls.appendChild(mobileAuthSection);
            mobileControls.appendChild(mobileThemeToggle);
            mobileControls.appendChild(mobileLangSelector);
            
            // إضافة عناصر التحكم إلى القائمة المتنقلة
            navCenter.appendChild(mobileControls);
            
            // نسخ حالة الوضع الداكن
            const mainThemeToggle = document.getElementById('themeToggle');
            const mobileThemeCheckbox = mobileThemeToggle.querySelector('.theme-checkbox');
            
            if (mainThemeToggle && mobileThemeCheckbox) {
                mobileThemeCheckbox.checked = mainThemeToggle.checked;
                
                mobileThemeCheckbox.addEventListener('change', function() {
                    mainThemeToggle.checked = this.checked;
                    mainThemeToggle.dispatchEvent(new Event('change'));
                });
                
                mainThemeToggle.addEventListener('change', function() {
                    mobileThemeCheckbox.checked = this.checked;
                });
            }
            
            // إدارة dropdown اللغة في القائمة المتنقلة
            const mobileLangButton = mobileLangSelector.querySelector('.mobile-lang-toggle');
            const mobileLangDropdown = mobileLangSelector.querySelector('.lang-dropdown');
            
            if (mobileLangButton && mobileLangDropdown) {
                // تأكد من إخفاء الـ dropdown في البداية
                mobileLangDropdown.style.display = 'none';
                
                mobileLangButton.addEventListener('click', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    
                    // تبديل عرض الـ dropdown
                    if (mobileLangDropdown.style.display === 'block') {
                        mobileLangDropdown.style.display = 'none';
                    } else {
                        mobileLangDropdown.style.display = 'block';
                    }
                });
                
                // إغلاق dropdown عند النقر خارجها
                document.addEventListener('click', function(e) {
                    if (!mobileLangSelector.contains(e.target)) {
                        mobileLangDropdown.style.display = 'none';
                    }
                });
                
                // إضافة معالج الأحداث للغة في القائمة المتنقلة
                const langOptions = mobileLangSelector.querySelectorAll('.lang-option');
                langOptions.forEach(option => {
                    option.addEventListener('click', function() {
                        const lang = this.getAttribute('data-lang');
                        changeLanguage(lang);
                        
                        // إغلاق dropdown
                        mobileLangDropdown.style.display = 'none';
                        
                        // إغلاق القائمة المتنقلة
                        if (window.innerWidth <= 1200 && isMenuOpen) {
                            setTimeout(closeMobileMenu, 300);
                        }
                    });
                });
            }
            
            // إضافة معالج الأحداث لأزرار المصادقة في القائمة المتنقلة
            const authButtons = mobileAuthSection.querySelectorAll('.auth-btn');
            authButtons.forEach(btn => {
                btn.addEventListener('click', function() {
                    if (window.innerWidth <= 1200 && isMenuOpen) {
                        setTimeout(closeMobileMenu, 300);
                    }
                });
            });
            
            console.log('Mobile controls created');
        }
    }
    
    // إزالة عناصر التحكم المتنقلة
    function removeMobileControls() {
        if (mobileControls && navCenter.contains(mobileControls)) {
            navCenter.removeChild(mobileControls);
            mobileControls = null;
        }
    }
    
    // إدارة القائمة المتنقلة
    if (mobileToggle && navCenter) {
        console.log('Setting up mobile menu...');
        
        // Toggle mobile menu
        mobileToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            e.preventDefault();
            
            console.log('Mobile toggle clicked');
            
            isMenuOpen = !isMenuOpen;
            
            if (isMenuOpen) {
                // فتح القائمة
                navCenter.classList.add('mobile-open');
                document.body.style.overflow = 'hidden';
                
                // إنشاء عناصر التحكم إذا كانت الشاشة صغيرة
                if (window.innerWidth <= 1200 && !mobileControls) {
                    createMobileControls();
                }
                
                // تغيير الأيقونة
                const icon = this.querySelector('i');
                icon.classList.remove('fa-bars');
                icon.classList.add('fa-times');
                
                console.log('Menu opened');
            } else {
                // إغلاق القائمة
                closeMobileMenu();
            }
        });
        
        // إغلاق القائمة عند النقر خارجها
        document.addEventListener('click', function(e) {
            if (isMenuOpen && 
                !navCenter.contains(e.target) && 
                !mobileToggle.contains(e.target)) {
                closeMobileMenu();
            }
        });
        
        // إغلاق القائمة عند الضغط على زر Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && isMenuOpen) {
                closeMobileMenu();
            }
        });
        
        // إغلاق القائمة عند تغيير حجم النافذة
        window.addEventListener('resize', function() {
            // التحكم في عناصر القائمة المتنقلة بناءً على حجم الشاشة
            if (window.innerWidth <= 1200) {
                if (!mobileControls && isMenuOpen) {
                    createMobileControls();
                }
            } else {
                removeMobileControls();
                closeMobileMenu();
            }
            
            // إدارة dropdowns عند تغيير الحجم
            if (window.innerWidth <= 1200) {
                setupDropdowns();
            } else {
                closeAllDropdowns();
            }
        });
        
        // دالة إغلاق القائمة
        function closeMobileMenu() {
            navCenter.classList.remove('mobile-open');
            document.body.style.overflow = '';
            
            const icon = mobileToggle.querySelector('i');
            icon.classList.remove('fa-times');
            icon.classList.add('fa-bars');
            
            isMenuOpen = false;
            
            // إغلاق جميع dropdowns
            closeAllDropdowns();
            
            console.log('Menu closed');
        }
        
        // إغلاق جميع dropdowns
        function closeAllDropdowns() {
            // إغلاق dropdowns التنقل
            const dropdowns = document.querySelectorAll('.dropdown-content');
            dropdowns.forEach(dropdown => {
                dropdown.style.display = 'none';
            });
            
            // إغلاق dropdown اللغة في القائمة المتنقلة
            if (mobileControls) {
                const mobileLangDropdown = mobileControls.querySelector('.lang-dropdown');
                if (mobileLangDropdown) {
                    mobileLangDropdown.style.display = 'none';
                }
            }
        }
        
        // إعداد dropdowns في الشاشات الصغيرة
        function setupDropdowns() {
            const dropdowns = document.querySelectorAll('.nav-item');
            
            dropdowns.forEach(dropdown => {
                const dropdownContent = dropdown.querySelector('.dropdown-content');
                if (dropdownContent) {
                    const link = dropdown.querySelector('.nav-link');
                    
                    // إزالة أي أحداث سابقة
                    const newLink = link.cloneNode(true);
                    link.parentNode.replaceChild(newLink, link);
                    
                    // إضافة حدث النقر
                    newLink.addEventListener('click', function(e) {
                        if (this.querySelector('.fa-chevron-down')) {
                            e.preventDefault();
                            e.stopPropagation();
                            
                            // إغلاق جميع dropdowns الأخرى
                            dropdowns.forEach(otherDropdown => {
                                if (otherDropdown !== dropdown) {
                                    const otherContent = otherDropdown.querySelector('.dropdown-content');
                                    if (otherContent) {
                                        otherContent.style.display = 'none';
                                    }
                                }
                            });
                            
                            // تبديل display للـ dropdown الحالي
                            if (dropdownContent.style.display === 'block') {
                                dropdownContent.style.display = 'none';
                            } else {
                                dropdownContent.style.display = 'block';
                            }
                        }
                    });
                }
            });
        }
        
        // إغلاق القائمة عند النقر على رابط التنقل
        function setupNavigationClickHandlers() {
            const navLinks = document.querySelectorAll('.nav-link:not([href="#"])');
            const dropdownLinks = document.querySelectorAll('.dropdown-link');
            
            navLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 1200 && isMenuOpen) {
                        setTimeout(closeMobileMenu, 300);
                    }
                });
            });
            
            dropdownLinks.forEach(link => {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 1200 && isMenuOpen) {
                        setTimeout(closeMobileMenu, 300);
                    }
                });
            });
        }
        
        // إعداد dropdowns الأولي
        if (window.innerWidth <= 1200) {
            setupDropdowns();
            setupNavigationClickHandlers();
        }
        
        // إعداد معالج النقر لزر Get Involved
        const donateBtn = document.querySelector('.donate-btn');
        if (donateBtn) {
            donateBtn.addEventListener('click', function() {
                if (window.innerWidth <= 1200 && isMenuOpen) {
                    setTimeout(closeMobileMenu, 300);
                }
            });
        }
        
        console.log('Mobile menu setup complete');
    } else {
        console.error('Mobile menu elements not found!');
        console.error('mobileToggle:', mobileToggle);
        console.error('navCenter:', navCenter);
    }
});

// footer of file Templet_8/pages/header.html
// JavaScript for Footer functionality
document.addEventListener('DOMContentLoaded', function() {
    // Set current year in copyright
    const currentYear = new Date().getFullYear();
    document.getElementById('currentYear').textContent = currentYear;
    
    // Animate stats counter
    function animateStats() {
        const statNumbers = document.querySelectorAll('.stat-number');
        
        statNumbers.forEach(stat => {
            const target = parseInt(stat.getAttribute('data-count'));
            const duration = 2000; // 2 seconds
            const increment = target / (duration / 16); // 60fps
            let current = 0;
            
            const timer = setInterval(() => {
                current += increment;
                if (current >= target) {
                    current = target;
                    clearInterval(timer);
                }
                stat.textContent = Math.floor(current).toLocaleString();
            }, 16);
        });
    }
    
    // Initialize stats animation when footer is in viewport
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                animateStats();
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.5 });
    
    const footerStats = document.querySelector('.footer-stats');
    if (footerStats) {
        observer.observe(footerStats);
    }
    
    // Back to top button
    const backToTop = document.querySelector('.back-to-top');
    if (backToTop) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                backToTop.style.opacity = '1';
                backToTop.style.visibility = 'visible';
                backToTop.style.transform = 'translateY(0)';
            } else {
                backToTop.style.opacity = '0';
                backToTop.style.visibility = 'hidden';
                backToTop.style.transform = 'translateY(10px)';
            }
        });
        
        backToTop.addEventListener('click', (e) => {
            e.preventDefault();
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
    
    // Newsletter form submission
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const emailInput = this.querySelector('input[type="email"]');
            const email = emailInput.value.trim();
            
            if (email) {
                // Here you would typically send the email to your server
                console.log('Subscribed email:', email);
                
                // Show success message
                emailInput.value = '';
                emailInput.placeholder = 'Thank you for subscribing!';
                emailInput.style.backgroundColor = 'rgba(42, 157, 143, 0.2)';
                
                // Reset after 3 seconds
                setTimeout(() => {
                    emailInput.placeholder = 'Your email address';
                    emailInput.style.backgroundColor = '';
                }, 3000);
            }
        });
    }
    
    // Smooth scroll for footer links
    document.querySelectorAll('.footer-menu a').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && href.startsWith('#')) {
                e.preventDefault();
                const targetElement = document.querySelector(href);
                if (targetElement) {
                    window.scrollTo({
                        top: targetElement.offsetTop - 100,
                        behavior: 'smooth'
                    });
                }
            }
        });
    });
});

// End of file Templet_8/js/main.js
