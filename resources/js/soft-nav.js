/**
 * Navigasi tanpa muat ulang untuk filter di halaman yang sama (Informasi, Data Desa).
 * Wilayah bertanda [data-soft-region][id]: tautan & formulir GET di dalamnya yang menuju halaman
 * yang sama diambil lewat fetch, lalu hanya isi wilayah itu yang diganti. Posisi scroll tetap,
 * URL tetap bisa dibagikan (history.pushState), tombol Kembali tetap berfungsi.
 * Bila ada kegagalan, jatuh kembali ke navigasi biasa.
 */
let busy = null;

export function initSoftNav({ onSwap } = {}) {
    if (!document.querySelector('[data-soft-region]')) return;
    history.replaceState({ soft: true }, '', location.href);

    document.addEventListener('click', (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        const link = e.target.closest('a[href]');
        const region = link?.closest('[data-soft-region]');
        if (!region || link.target || link.hasAttribute('download') || !samePage(link.href)) return;
        e.preventDefault();
        // Paginasi berada di bawah daftar: setelah ganti halaman, bawa pembaca ke awal hasil.
        const toTop = Boolean(link.closest('[data-soft-top], nav[aria-label="Navigasi halaman"]'));
        swap(region.id, link.href, { push: true, toTop, focusHref: link.getAttribute('href'), onSwap });
    });

    document.addEventListener('submit', (e) => {
        const form = e.target;
        const region = form.closest('[data-soft-region]');
        if (!region || (form.method || 'get').toLowerCase() !== 'get') return;
        const url = new URL(form.action || location.href);
        url.search = new URLSearchParams(new FormData(form)).toString();
        if (!samePage(url.href)) return;
        e.preventDefault();
        swap(region.id, url.href, { push: true, onSwap });
    });

    window.addEventListener('popstate', (e) => {
        const region = document.querySelector('[data-soft-region]');
        if (e.state?.soft && region) swap(region.id, location.href, { push: false, onSwap });
    });
}

function samePage(href) {
    const url = new URL(href, location.href);
    return url.origin === location.origin && url.pathname === location.pathname;
}

async function swap(id, href, { push, toTop = false, focusHref = null, onSwap }) {
    const region = document.getElementById(id);
    if (!region) return location.assign(href);
    busy?.abort();
    const controller = (busy = new AbortController());
    region.setAttribute('aria-busy', 'true');
    region.classList.add('is-loading');
    try {
        const res = await fetch(href, { headers: { Accept: 'text/html', 'X-Soft-Nav': '1' }, signal: controller.signal });
        if (!res.ok) throw new Error(res.status);
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        const next = doc.getElementById(id);
        if (!next) throw new Error('region missing');
        if (push) history.pushState({ soft: true }, '', href);
        document.title = doc.title;
        region.innerHTML = next.innerHTML;
        onSwap?.(region);
        if (toTop) region.scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
        // Fokus kembali ke kontrol yang baru dipilih agar pengguna keyboard tidak "terlempar" ke atas halaman.
        const target = (focusHref && [...region.querySelectorAll('a[href]')].find((a) => a.getAttribute('href') === focusHref))
            || region.querySelector('[aria-current="page"]');
        target?.focus({ preventScroll: true });
    } catch (err) {
        if (err.name !== 'AbortError') location.assign(href);
    } finally {
        if (busy === controller) {
            region.removeAttribute('aria-busy');
            region.classList.remove('is-loading');
        }
    }
}
