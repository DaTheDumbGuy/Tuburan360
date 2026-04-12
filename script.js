// ===== DOM Elements =====
const loginTab = document.getElementById('loginTab');
const registerTab = document.getElementById('registerTab');
const loginForm = document.getElementById('loginForm');
const registerForm = document.getElementById('registerForm');
const messageContainer = document.getElementById('messageContainer');

// ===== Tab Switching =====
function switchTab(tab) {
    if (tab === 'login') {
        loginTab.classList.add('active');
        registerTab.classList.remove('active');
        loginForm.classList.add('active');
        registerForm.classList.remove('active');
    } else {
        registerTab.classList.add('active');
        loginTab.classList.remove('active');
        registerForm.classList.add('active');
        loginForm.classList.remove('active');
    }
    clearMessages();
}

// ===== Toggle Password Visibility =====
document.querySelectorAll('.toggle-password').forEach(icon => {
    icon.addEventListener('click', function() {
        const targetId = this.getAttribute('data-target');
        const input = document.getElementById(targetId);
        
        if (input.type === 'password') {
            input.type = 'text';
            this.classList.remove('fa-eye');
            this.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            this.classList.remove('fa-eye-slash');
            this.classList.add('fa-eye');
        }
    });
});

// ===== Password Strength Indicator =====
const regPassword = document.getElementById('regPassword');
const strengthBar = document.querySelector('.strength-bar');

if (regPassword && strengthBar) {
    regPassword.addEventListener('input', function() {
        const password = this.value;
        let strength = 0;
        
        if (password.length > 6) strength += 25;
        if (password.length > 10) strength += 25;
        if (/[A-Z]/.test(password)) strength += 25;
        if (/[0-9]/.test(password)) strength += 25;
        if (/[^A-Za-z0-9]/.test(password)) strength += 25;
        
        strength = Math.min(strength, 100);
        strengthBar.style.width = strength + '%';
        
        if (strength < 25) {
            strengthBar.style.background = '#ff6b6b';
        } else if (strength < 50) {
            strengthBar.style.background = '#feca57';
        } else if (strength < 75) {
            strengthBar.style.background = '#48dbfb';
        } else {
            strengthBar.style.background = '#1dd1a1';
        }
    });
}

// ===== Password Match Indicator =====
const regConfirmPassword = document.getElementById('regConfirmPassword');
const matchIndicator = document.querySelector('.password-match-indicator');

if (regPassword && regConfirmPassword && matchIndicator) {
    function checkMatch() {
        const password = regPassword.value;
        const confirm = regConfirmPassword.value;
        
        if (confirm.length > 0) {
            if (password === confirm) {
                matchIndicator.classList.add('show', 'match');
                matchIndicator.innerHTML = '<i class="fas fa-check"></i><span>Passwords match</span>';
            } else {
                matchIndicator.classList.add('show');
                matchIndicator.classList.remove('match');
                matchIndicator.innerHTML = '<i class="fas fa-times"></i><span>Passwords don\'t match</span>';
            }
        } else {
            matchIndicator.classList.remove('show', 'match');
        }
    }
    
    regPassword.addEventListener('input', checkMatch);
    regConfirmPassword.addEventListener('input', checkMatch);
}

// ===== Message Display =====
function showMessage(type, text) {
    if (!messageContainer) return;
    
    const icon = type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
    
    messageContainer.innerHTML = `
        <div class="alert alert-${type}">
            <i class="fas ${icon}"></i>
            <span>${text}</span>
        </div>
    `;
    
    setTimeout(() => {
        if (messageContainer.innerHTML) {
            messageContainer.innerHTML = '';
        }
    }, 5000);
}

function clearMessages() {
    if (messageContainer) {
        messageContainer.innerHTML = '';
    }
}

// ===== Loading State =====
function setButtonLoading(button, isLoading) {
    if (!button) return;
    
    if (isLoading) {
        button.classList.add('loading');
        button.disabled = true;
    } else {
        button.classList.remove('loading');
        button.disabled = false;
    }
}

// ===== Handle Register Form Submission =====
document.getElementById('register').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const registerBtn = document.getElementById('registerBtn');
    
    // Client-side validation
    const password = document.getElementById('regPassword').value;
    const confirmPassword = document.getElementById('regConfirmPassword').value;
    const terms = document.getElementById('termsCheckbox').checked;
    
    if (password !== confirmPassword) {
        showMessage('error', 'Passwords do not match!');
        return;
    }
    
    if (password.length < 6) {
        showMessage('error', 'Password must be at least 6 characters!');
        return;
    }
    
    if (!terms) {
        showMessage('error', 'You must accept the Terms and Privacy Policy!');
        return;
    }
    
    setButtonLoading(registerBtn, true);
    clearMessages();
    
    try {
        const response = await fetch('auth/register.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showMessage('success', data.message);
            this.reset();
            
            setTimeout(() => {
                switchTab('login');
                document.getElementById('loginEmail').value = document.getElementById('regEmail').value;
            }, 2000);
        } else {
            showMessage('error', data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        showMessage('error', 'Connection error. Please try again.');
    } finally {
        setButtonLoading(registerBtn, false);
    }
});

// ===== Handle Login Form Submission =====
document.getElementById('login').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const loginBtn = document.getElementById('loginBtn');
    
    setButtonLoading(loginBtn, true);
    clearMessages();
    
    try {
        const response = await fetch('auth/login.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        
        if (data.success) {
            showMessage('success', data.message);
            if (data.redirect) {
                setTimeout(() => {
                    window.location.href = data.redirect;
                }, 1500);
            }
        } else {
            showMessage('error', data.message);
        }
    } catch (error) {
        console.error('Error:', error);
        showMessage('error', 'Connection error. Please try again.');
    } finally {
        setButtonLoading(loginBtn, false);
    }
});

// ===== Tab Click Events =====
loginTab.addEventListener('click', (e) => {
    e.preventDefault();
    switchTab('login');
});

registerTab.addEventListener('click', (e) => {
    e.preventDefault();
    switchTab('register');
});

// ===== Forgot Password =====
document.getElementById('forgotPassword').addEventListener('click', (e) => {
    e.preventDefault();
    const email = document.getElementById('loginEmail').value;
    
    if (email) {
        showMessage('success', `Password reset link sent to ${email}`);
    } else {
        showMessage('error', 'Please enter your email address first');
    }
});

// ===== Initialize Particles =====
function createParticles() {
    const particlesContainer = document.querySelector('.particles');
    if (!particlesContainer) return;
    
    for (let i = 0; i < 20; i++) {
        const particle = document.createElement('div');
        particle.className = 'particle';
        
        const size = Math.random() * 50 + 10;
        const posX = Math.random() * 100;
        const delay = Math.random() * 10;
        const duration = Math.random() * 10 + 10;
        
        particle.style.width = `${size}px`;
        particle.style.height = `${size}px`;
        particle.style.left = `${posX}%`;
        particle.style.animationDelay = `${delay}s`;
        particle.style.animationDuration = `${duration}s`;
        particle.style.opacity = Math.random() * 0.2;
        
        particlesContainer.appendChild(particle);
    }
}

// Initialize particles
createParticles();