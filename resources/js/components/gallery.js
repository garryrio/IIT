/**
 * Galeri: filter kategori + lightbox dialog yang dapat dipakai dengan keyboard.
 * Dua tingkat navigasi yang dibedakan jelas:
 * - panah di atas foto & thumbnail: berpindah antarfoto dalam satu kegiatan (album);
 * - tombol berlabel di panel samping: berpindah ke kegiatan sebelumnya/berikutnya.
 * Tombol panah keyboard menelusuri foto dulu, lalu lanjut ke kegiatan berikutnya.
 */
export default (items = [], openId = 0) => ({
    items,
    category: 'all',
    index: null,
    photo: 0,
    get filtered() {
        return this.category === 'all' ? this.items : this.items.filter((i) => i.category === this.category);
    },
    get current() {
        return this.index === null ? null : this.filtered[this.index];
    },
    get images() {
        return this.current?.images ?? [];
    },
    get isAlbum() {
        return this.images.length > 1;
    },
    init() {
        if (openId) {
            const i = this.filtered.findIndex((x) => x.id === openId);
            if (i >= 0) this.$nextTick(() => this.show(i));
        }
    },
    visible(item) {
        return this.category === 'all' || item.category === this.category;
    },
    showById(id) {
        this.show(this.filtered.findIndex((x) => x.id === id));
    },
    show(i) {
        this.index = i;
        this.photo = 0;
        this.$refs.dialog.showModal();
        document.body.style.overflow = 'hidden';
    },
    hide() {
        this.$refs.dialog.close();
    },
    onClose() {
        this.index = null;
        document.body.style.overflow = '';
    },
    /** Pindah kegiatan (n = -1 / 1). */
    step(n) {
        if (this.index === null) return;
        this.index = (this.index + n + this.filtered.length) % this.filtered.length;
        this.photo = 0;
    },
    /** Pindah foto di dalam kegiatan, berputar di dalam album. */
    stepPhoto(n) {
        if (!this.isAlbum) return;
        this.photo = (this.photo + n + this.images.length) % this.images.length;
    },
    /** Keyboard: telusuri foto album dulu; di ujung album lanjut ke kegiatan berikutnya/sebelumnya. */
    key(n) {
        const next = this.photo + n;
        if (this.isAlbum && next >= 0 && next < this.images.length) {
            this.photo = next;
            return;
        }
        this.step(n);
        if (n < 0 && this.isAlbum) this.photo = this.images.length - 1;
    },
});
