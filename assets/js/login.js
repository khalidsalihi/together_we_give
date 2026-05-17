 // DOM Elements
        const loginForm = document.getElementById('loginForm');
        const emailInput = document.getElementById('email');
        const passwordInput = document.getElementById('password');
        const togglePasswordBtn = document.getElementById('togglePassword');
        const loginBtn = document.getElementById('loginBtn');
        const notification = document.getElementById('notification');
        const forgotPasswordLink = document.getElementById('forgotPassword');
        const googleLoginBtn = document.getElementById('googleLogin');
        const facebookLoginBtn = document.getElementById('facebookLogin');

        // Show notification
        function showNotification(message, type = 'info') {
            notification.textContent = message;
            notification.className = `notification ${type} show`;
            
            setTimeout(() => {
                notification.classList.remove('show');
            }, 4000);
        }

        // Toggle password visibility
        togglePasswordBtn.addEventListener('click', function() {
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        });

        // Form submission
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const email = emailInput.value.trim();
            const password = passwordInput.value;
            const remember = document.getElementById('remember').checked;
            
            // Validation
            if (!email || !password) {
                showNotification('Please fill in all fields.', 'error');
                return;
            }
            
            if (!validateEmail(email)) {
                showNotification('Please enter a valid email address.', 'error');
                return;
            }
            
            // Set loading state
            const originalText = loginBtn.innerHTML;
            loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Signing In...';
            loginBtn.classList.add('loading');
            loginBtn.disabled = true;
            
            try {
                // Simulate API call delay
                await new Promise(resolve => setTimeout(resolve, 1500));
                
                // In real application, this would be an API call
                // Simulate successful login
                showNotification('Login successful! Redirecting to dashboard...');
                
                // Redirect to main website/dashboard
                setTimeout(() => {
                    window.location.href = 'dashboard.html'; // Change to your main page
                }, 1000);
                
            } catch (error) {
                showNotification('Login failed. Please check your credentials.', 'error');
            } finally {
                // Reset button state
                loginBtn.innerHTML = originalText;
                loginBtn.classList.remove('loading');
                loginBtn.disabled = false;
            }
        });

        // Forgot password
        forgotPasswordLink.addEventListener('click', function(e) {
            e.preventDefault();
            
            const email = prompt('Please enter your email address to reset your password:');
            if (email && validateEmail(email)) {
                showNotification(`Password reset link has been sent to ${email}`);
                // In real app: send reset email
            } else if (email) {
                showNotification('Please enter a valid email address.', 'error');
            }
        });

        // Social login
        googleLoginBtn.addEventListener('click', function() {
            showNotification('Google login would be implemented here');
            // Implement Google OAuth
        });

        facebookLoginBtn.addEventListener('click', function() {
            showNotification('Facebook login would be implemented here');
            // Implement Facebook OAuth
        });

        // Guest continue
        document.querySelector('.guest-link a').addEventListener('click', function(e) {
            e.preventDefault();
            // Store guest preference
            localStorage.setItem('isGuest', 'true');
            window.location.href = 'index.html';
        });

        // Helper function to validate email
        function validateEmail(email) {
            const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return re.test(email);
        }

        // Auto-focus email input on page load
        window.addEventListener('load', () => {
            emailInput.focus();
        });

        // Enter key to submit form
        passwordInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                loginForm.dispatchEvent(new Event('submit'));
            }
        });

        // Fix for iOS viewport height
        function setViewportHeight() {
            let vh = window.innerHeight * 0.01;
            document.documentElement.style.setProperty('--vh', `${vh}px`);
        }

        setViewportHeight();
        window.addEventListener('resize', setViewportHeight);
