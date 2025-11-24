document.addEventListener('DOMContentLoaded', () => {
    const accepted = localStorage.getItem('cookiesAccepted');
    if (!accepted) {
        showCookieBanner();
    }
});
function showCookieBanner() {
    const banner = document.createElement('div');
    banner.className = 'cookie-banner';
    banner.innerHTML = `
        <div class="cookie-content">
            <p>🍪 Ta strona używa plików cookie do zapewnienia podstawowej funkcjonalności (logowanie, sesje). Kontynuując, akceptujesz ich użycie.</p>
            <button class="btn primary" onclick="acceptCookies()">Rozumiem</button>
        </div>
    `;
    document.body.appendChild(banner);
    setTimeout(() => banner.classList.add('show'), 100);
}
function acceptCookies() {
    localStorage.setItem('cookiesAccepted', 'true');
    const banner = document.querySelector('.cookie-banner');
    if (banner) {
        banner.classList.remove('show');
        setTimeout(() => banner.remove(), 300);
    }
}
