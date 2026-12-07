const menu = document.querySelector('#mobile-menu');
const menuButton = document.querySelector('.menu-button');

menuButton.addEventListener('click', () => menu.showModal());
menu.addEventListener('click', (event) => {
    if (event.target === menu) {
        menu.close();
    }
});

const desktop = window.matchMedia('(min-width: 800px)');
desktop.addEventListener('change', (event) => {
    if (event.matches && menu.open) {
        menu.close();
    }
});
