const menu = document.getElementById('menu');
const menuButton = document.querySelector('[data-bs-target="#menu"]');

function closeMenu() {
    if (menu.classList.contains('show')) {
        bootstrap.Collapse.getOrCreateInstance(menu, { toggle: false }).hide();
    }
}

document.addEventListener('click', (event) => {
    if (!menu.contains(event.target) && !menuButton.contains(event.target)) {
        closeMenu();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.classList.contains('show')) {
        closeMenu();
        menuButton.focus();
    }
});
