/**
 * Tab yang dapat dipakai dengan keyboard sesuai pola WAI-ARIA:
 * panah kiri/kanan/atas/bawah berpindah tab, Home/End ke tab pertama/terakhir.
 */
export default (count = 0) => ({
    active: 0,
    count,
    select(index, focus = false) {
        this.active = (index + this.count) % this.count;
        if (focus) this.$nextTick(() => this.$refs.tablist.querySelectorAll('[role="tab"]')[this.active]?.focus());
    },
    onKey(e) {
        const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[e.key];
        if (step) {
            e.preventDefault();
            this.select(this.active + step, true);
        } else if (e.key === 'Home' || e.key === 'End') {
            e.preventDefault();
            this.select(e.key === 'Home' ? 0 : this.count - 1, true);
        }
    },
});
