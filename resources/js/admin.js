import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import collapse from '@alpinejs/collapse';
import 'trix';
import 'trix/dist/trix.css';
import villageChart from './components/chart';
import { initPressFeedback } from './press';

Alpine.plugin(focus);
Alpine.plugin(collapse);
Alpine.data('villageChart', villageChart);

// Nonaktifkan lampiran file di Trix (gambar dikelola melalui field gambar terpisah)
document.addEventListener('trix-file-accept', (e) => e.preventDefault());

/**
 * Isian rupiah: titik pemisah ribuan muncul otomatis saat mengetik ("2500000" menjadi "2.500.000"),
 * kursor tetap di antara digit yang sama. Server menyimpan angkanya saja.
 */
const rupiah = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
Alpine.magic('money', () => (input) => {
    const caret = input.selectionStart ?? input.value.length;
    const digitsAfterCaret = input.value.slice(caret).replace(/\D/g, '').length;
    const digits = input.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 15);
    const formatted = digits ? rupiah.format(Number(digits)) : '';
    if (formatted === input.value) return;
    input.value = formatted;
    let pos = formatted.length;
    for (let seen = 0; pos > 0 && seen < digitsAfterCaret; pos--) {
        if (/\d/.test(formatted[pos - 1])) seen++;
    }
    input.setSelectionRange(pos, pos);
});

Alpine.data('adminShell', () => ({
    nav: false,
    confirm: { message: '', form: null },
    init() {
        document.addEventListener('submit', (e) => {
            const form = e.target;
            if (form.dataset.confirm && !form.dataset.confirmed) {
                e.preventDefault();
                this.confirm = { message: form.dataset.confirm, form };
                this.$refs.confirmDialog.showModal();
            }
        });

        // Roda mouse di atas sidebar selalu menggulir menu (bukan halaman) selama menu masih bisa digulir.
        const nav = document.querySelector('[data-sidebar-scroll]');
        nav?.addEventListener('wheel', (e) => {
            const max = nav.scrollHeight - nav.clientHeight;
            if (max <= 0 || e.ctrlKey) return;
            const delta = e.deltaMode === 1 ? e.deltaY * 16 : e.deltaY;
            const next = Math.min(max, Math.max(0, nav.scrollTop + delta));
            if (next !== nav.scrollTop) {
                nav.scrollTop = next;
                e.preventDefault();
            }
        }, { passive: false });

        // Pertahankan posisi gulir menu antarhalaman agar tidak "ketarik" ke atas setelah klik sub-menu.
        if (nav) {
            const KEY = 'cms-sidebar-scroll';
            try {
                const saved = Number(sessionStorage.getItem(KEY));
                if (saved > 0) nav.scrollTop = saved;
            } catch { /* penyimpanan tidak tersedia: abaikan */ }

            // Pastikan menu yang sedang aktif tetap terlihat.
            const active = nav.querySelector('[aria-current="page"]');
            if (active) {
                const a = active.getBoundingClientRect();
                const n = nav.getBoundingClientRect();
                if (a.top < n.top || a.bottom > n.bottom - 40) active.scrollIntoView({ block: 'center' });
            }

            const save = () => {
                try { sessionStorage.setItem(KEY, String(Math.round(nav.scrollTop))); } catch { /* abaikan */ }
            };
            nav.addEventListener('click', save);
            window.addEventListener('pagehide', save);
        }
    },
    accept() {
        const form = this.confirm.form;
        this.$refs.confirmDialog.close();
        if (form) {
            form.dataset.confirmed = '1';
            form.requestSubmit();
        }
    },
}));

/** Field gambar: pratinjau + perkecil otomatis di browser (maks 1920px, WebP/JPEG) sebelum diunggah. */
Alpine.data('imageField', (current = null, maxKb = 2048) => ({
    preview: current,
    removed: false,
    busy: false,
    error: '',
    async onChange(e) {
        const input = e.target;
        const file = input.files[0];
        this.error = '';
        if (!file) return;
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            this.error = 'Format harus JPG, PNG, atau WebP.';
            input.value = '';
            return;
        }
        this.busy = true;
        try {
            const resized = await resize(file, 1920, 0.82);
            const out = resized && resized.size < file.size ? resized : file;
            if (out.size > maxKb * 1024) {
                this.error = `Ukuran gambar masih di atas ${Math.round(maxKb / 1024)} MB setelah diperkecil.`;
                input.value = '';
                return;
            }
            const dt = new DataTransfer();
            dt.items.add(out);
            input.files = dt.files;
            this.preview = URL.createObjectURL(out);
            this.removed = false;
        } finally {
            this.busy = false;
        }
    },
    remove() {
        this.preview = null;
        this.removed = true;
        this.$refs.file.value = '';
    },
}));

// Album foto: pertahankan foto lama, tambahkan beberapa foto baru (diperkecil di peramban sebelum diunggah).
Alpine.data('imagesField', (current = [], maxKb = 2048, max = 12) => ({
    kept: [...current],
    added: [],
    max,
    busy: false,
    error: '',
    drop(i) {
        this.kept.splice(i, 1);
    },
    clearNew() {
        this.added.forEach((p) => URL.revokeObjectURL(p.url));
        this.added = [];
        this.$refs.files.value = '';
        this.error = '';
    },
    async onChange(e) {
        const input = e.target;
        const files = [...input.files];
        this.clearNew();
        if (!files.length) return;
        if (files.some((f) => !['image/jpeg', 'image/png', 'image/webp'].includes(f.type))) {
            this.error = 'Semua foto harus berformat JPG, PNG, atau WebP.';
            return;
        }
        if (files.length > 6) {
            this.error = 'Pilih paling banyak 6 foto sekali simpan. Simpan dulu, lalu tambahkan lagi.';
            return;
        }
        if (this.kept.length + files.length > this.max) {
            this.error = `Total foto tambahan paling banyak ${this.max}. Hapus beberapa foto lama dulu.`;
            return;
        }
        this.busy = true;
        try {
            const dt = new DataTransfer();
            let total = 0;
            for (const file of files) {
                const resized = await resize(file, 1920, 0.82);
                const out = resized && resized.size < file.size ? resized : file;
                if (out.size > maxKb * 1024) {
                    this.clearNew();
                    this.error = `"${file.name}" masih di atas ${Math.round(maxKb / 1024)} MB setelah diperkecil.`;
                    return;
                }
                total += out.size;
                dt.items.add(out);
                this.added.push({ url: URL.createObjectURL(out) });
            }
            // Batas unggah server (Vercel) sekitar 4,5 MB per kiriman.
            if (total > 4 * 1024 * 1024) {
                this.clearNew();
                this.error = 'Ukuran foto terlalu besar untuk sekali simpan. Pilih lebih sedikit foto, simpan, lalu tambahkan lagi.';
                return;
            }
            input.files = dt.files;
        } finally {
            this.busy = false;
        }
    },
}));

async function resize(file, max, quality) {
    try {
        const bitmap = await createImageBitmap(file);
        const scale = Math.min(1, max / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const type = 'image/webp';
        const blob = await new Promise((r) => canvas.toBlob(r, type, quality));
        if (!blob) return null;
        return new File([blob], file.name.replace(/\.\w+$/, '') + '.webp', { type });
    } catch {
        return null;
    }
}

/** Pemilih koordinat: klik/geser penanda pada peta untuk mengisi latitude & longitude. */
Alpine.data('mapPicker', (lat, lng, center) => ({
    lat: lat ?? '',
    lng: lng ?? '',
    map: null,
    marker: null,
    failed: false,
    async init() {
        try {
            const [{ default: L }] = await Promise.all([import('leaflet'), import('leaflet/dist/leaflet.css')]);
            const start = this.lat && this.lng ? [Number(this.lat), Number(this.lng)] : center;
            this.map = L.map(this.$refs.map, { scrollWheelZoom: false }).setView(start, 16);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; Kontributor OpenStreetMap',
            }).addTo(this.map);
            const icon = L.divIcon({ className: '', html: '<div class="village-pin" style="background:#c46a16"><span></span></div>', iconSize: [30, 30], iconAnchor: [15, 30] });
            this.marker = L.marker(start, { draggable: true, icon });
            if (this.lat && this.lng) this.marker.addTo(this.map);
            this.marker.on('dragend', () => this.set(this.marker.getLatLng()));
            this.map.on('click', (e) => this.set(e.latlng));
            this.$watch('lat', () => this.sync());
            this.$watch('lng', () => this.sync());
        } catch {
            this.failed = true;
        }
    },
    set(p) {
        this.lat = p.lat.toFixed(7);
        this.lng = p.lng.toFixed(7);
    },
    sync() {
        if (!this.map) return;
        const la = Number(this.lat);
        const ln = Number(this.lng);
        if (this.lat !== '' && this.lng !== '' && Number.isFinite(la) && Number.isFinite(ln)) {
            this.marker.setLatLng([la, ln]).addTo(this.map);
        } else {
            this.marker.remove();
        }
    },
    clear() {
        this.lat = this.lng = '';
    },
}));

window.Alpine = Alpine;
Alpine.start();
initPressFeedback();
