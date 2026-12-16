import './bootstrap';
import { createIcons } from 'lucide';
import icons from './icons.generated';

/* Iconos Lucide: se renderizan en cualquier <i data-lucide="nombre">. */
const renderIcons = () => createIcons({ icons, attrs: { 'aria-hidden': 'true' } });
window.renderIcons = renderIcons;

/* Tema claro / oscuro (persistido). El script inline del <head> evita el parpadeo. */
window.toggleTheme = () => {
    const dark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', dark ? 'dark' : 'light');
    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark } }));
};

/* Aparición suave de secciones al hacer scroll. */
const observeReveals = () => {
    const io = new IntersectionObserver((entries) => {
        entries.forEach((e) => {
            if (e.isIntersecting) { e.target.classList.add('is-visible'); io.unobserve(e.target); }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('.reveal:not(.is-visible)').forEach((el) => io.observe(el));
};

document.addEventListener('DOMContentLoaded', () => { renderIcons(); observeReveals(); });
document.addEventListener('livewire:navigated', () => { renderIcons(); observeReveals(); });
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('morphed', () => queueMicrotask(renderIcons));
});

/* Chart.js sólo se carga en las vistas que lo necesitan (panel). */
window.loadCharts = async () => (await import('chart.js/auto')).default;

/* Íconos insertados dinámicamente por Alpine (x-for / x-if): se renderizan al aparecer. */
let iconQueued = false;
new MutationObserver(() => {
    if (iconQueued || !document.querySelector('i[data-lucide]')) return;
    iconQueued = true;
    requestAnimationFrame(() => { iconQueued = false; renderIcons(); });
}).observe(document.documentElement, { childList: true, subtree: true });
