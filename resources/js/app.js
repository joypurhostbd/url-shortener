function initPublicMobileMenu() {
    const btn = document.getElementById('public-mobile-menu-btn');
    const menu = document.getElementById('public-mobile-menu');
    const iconOpen = document.getElementById('public-menu-icon-open');
    const iconClose = document.getElementById('public-menu-icon-close');

    if (!btn || !menu || btn.dataset.menuBound === 'true') {
        return;
    }

    btn.dataset.menuBound = 'true';

    btn.addEventListener('click', () => {
        const isHidden = menu.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');

        if (iconOpen && iconClose) {
            iconOpen.classList.toggle('hidden', !isHidden);
            iconClose.classList.toggle('hidden', isHidden);
        }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initPublicMobileMenu);
} else {
    initPublicMobileMenu();
}

document.addEventListener('livewire:navigated', initPublicMobileMenu);
