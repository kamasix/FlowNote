const savedTheme = localStorage.getItem('theme') || 'dark';
document.documentElement.setAttribute('data-theme', savedTheme);
const themeToggle = document.getElementById('themeToggle');
if (themeToggle) {
    themeToggle.textContent = savedTheme === 'dark' ? '◑' : '◐';
    themeToggle.addEventListener('click', () => {
        const currentTheme = document.documentElement.getAttribute('data-theme');
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        themeToggle.textContent = newTheme === 'dark' ? '◑' : '◐';
    });
}
const tabBtns = document.querySelectorAll('.tab-btn');
const forms = document.querySelectorAll('.auth-form');
tabBtns.forEach(btn => {
    btn.addEventListener('click', () => {
        const tab = btn.dataset.tab;
        tabBtns.forEach(b => b.classList.remove('active'));
        forms.forEach(f => f.classList.remove('active'));
        btn.classList.add('active');
        document.getElementById(tab + 'Form').classList.add('active');
    });
});
document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    formData.append('action', 'login');
    try {
        const response = await fetch('php/auth.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        showMessage('loginMessage', result.message, result.success);
        if (result.success) {
            setTimeout(() => {
                window.location.href = 'dashboard.html';
            }, 800);
        }
    } catch (error) {
        showMessage('loginMessage', 'Wystapil blad polaczenia', false);
    }
});
document.getElementById('registerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const password = document.getElementById('register-password').value;
    const confirm = document.getElementById('register-confirm').value;
    if (password !== confirm) {
        showMessage('registerMessage', 'Hasla nie sa identyczne', false);
        return;
    }
    const formData = new FormData(e.target);
    formData.append('action', 'register');
    try {
        const response = await fetch('php/auth.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();
        showMessage('registerMessage', result.message, result.success);
        if (result.success) {
            setTimeout(() => {
                window.location.href = 'dashboard.html';
            }, 800);
        }
    } catch (error) {
        showMessage('registerMessage', 'Wystapil blad polaczenia', false);
    }
});
function showMessage(elementId, message, isSuccess) {
    const messageEl = document.getElementById(elementId);
    messageEl.textContent = message;
    messageEl.className = 'message show ' + (isSuccess ? 'success' : 'error');
}
let authCheckInProgress = false;
async function checkAuth() {
    if (authCheckInProgress) return;
    authCheckInProgress = true;
    try {
        const response = await fetch('php/auth.php?action=check');
        const result = await response.json();
        if (result.success && result.loggedIn) {
            window.location.href = 'dashboard.html';
        }
    } catch (error) {
        console.error('Auth check failed:', error);
    } finally {
        authCheckInProgress = false;
    }
}
if (window.location.pathname.includes('login.html')) {
    checkAuth();
}
checkAuth();
