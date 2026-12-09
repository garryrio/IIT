@props(['code'])
{{-- Kode pelacakan yang baru dibuat: ditampilkan sekali setelah warga mengirim formulir. --}}
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-dashed border-forest-400 bg-paper p-4']) }} x-data="{ copied: false }">
    <p class="text-sm font-semibold text-ink-soft">Kode pelacakan Anda</p>
    <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-2">
        <span class="font-mono text-2xl font-bold tracking-[0.14em] text-forest-900 tabular-nums">{{ $code }}</span>
        <div class="flex flex-wrap gap-2">
            <button type="button" class="btn btn-outline btn-sm" @click="navigator.clipboard && navigator.clipboard.writeText(@js($code)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })">
                <x-lucide-copy class="size-4" aria-hidden="true" x-show="!copied" />
                <x-lucide-check class="size-4" aria-hidden="true" x-show="copied" x-cloak />
                <span x-text="copied ? 'Tersalin' : 'Salin kode'">Salin kode</span>
            </button>
            <a href="{{ route('contact', ['kode' => $code]) }}#cek-status" class="btn btn-ghost btn-sm">Cek status <x-lucide-arrow-right class="size-4" aria-hidden="true" /></a>
        </div>
    </div>
    <p class="mt-2 text-sm text-ink-soft">Simpan kode ini, misalnya dengan foto layar. Gunakan untuk melihat tahap pemeriksaan dan balasan petugas desa.</p>
</div>
