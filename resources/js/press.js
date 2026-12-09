/**
 * Umpan balik tombol (dipakai situs publik & CMS):
 * - ikon di dalam .btn diberi penanda posisi (awal/akhir) agar bisa bergerak sesuai arah saat hover;
 * - riak lembut dari titik sentuh saat tombol ditekan.
 * Riak dimatikan bila pengguna memilih prefers-reduced-motion.
 */
const PRESSABLE = '.btn, .chip, .sector, .spot-tab';

export function markButtonIcons(root = document) {
    root.querySelectorAll('.btn > svg:not([data-icon])').forEach((svg) => {
        const nodes = [...svg.parentElement.childNodes].filter((n) => n.nodeType === Node.ELEMENT_NODE ? !n.classList.contains('sr-only') : n.textContent.trim());
        svg.dataset.icon = nodes[0] === svg ? 'start' : nodes.at(-1) === svg ? 'end' : 'mid';
    });
}

export function initPressFeedback() {
    markButtonIcons();

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

    document.addEventListener('pointerdown', (e) => {
        if (e.button !== 0) return;
        const el = e.target.closest(PRESSABLE);
        if (!el || el.disabled || el.getAttribute('aria-disabled') === 'true') return;
        const r = el.getBoundingClientRect();
        el.style.setProperty('--ripple-x', `${e.clientX - r.left}px`);
        el.style.setProperty('--ripple-y', `${e.clientY - r.top}px`);
        el.style.setProperty('--ripple-size', `${Math.ceil(Math.hypot(r.width, r.height) * 2)}px`);
        el.classList.remove('is-rippling');
        void el.offsetWidth; // mulai ulang animasi bila ditekan beruntun
        el.classList.add('is-rippling');
    }, { passive: true });

    document.addEventListener('animationend', (e) => {
        if (e.animationName === 'press-ripple') e.target.classList.remove('is-rippling');
    });
}
