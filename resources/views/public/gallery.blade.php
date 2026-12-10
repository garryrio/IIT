@php
    $data = $items->map(fn ($g) => ['id' => $g->id, 'title' => $g->title, 'description' => $g->description, 'images' => $g->allImages(), 'alt' => $g->alt_text,
        'category' => $g->category, 'categoryLabel' => $g->categoryLabel(), 'date' => $g->event_date?->translatedFormat('d F Y'), 'location' => $g->location])->values();
@endphp
<x-layouts.public title="Galeri" description="Galeri kegiatan, lingkungan, UMKM, dan pembangunan di Desa Marga Mulya.">
    <x-page-hero title="Galeri Desa" eyebrow="Dokumentasi" lead="Potret kegiatan warga, lingkungan, UMKM, pembangunan, dan fasilitas Desa Marga Mulya." :crumbs="['Galeri' => null]" />

    <div class="container-page section pt-10" x-data="gallery(@js($data), {{ (int) $open }})">
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filter kategori galeri">
            <button type="button" class="chip" :aria-pressed="(category === 'all').toString()" @click="category = 'all'">Semua</button>
            @foreach ($categories as $key => $label)
                <button type="button" class="chip" :aria-pressed="(category === '{{ $key }}').toString()" @click="category = '{{ $key }}'">{{ $label }}</button>
            @endforeach
        </div>
        <p class="sr-only" aria-live="polite" x-text="filtered.length + ' foto ditampilkan'"></p>

        @if ($items->isEmpty())
            <x-empty-state class="mt-8" icon="images" title="Belum ada foto di galeri" />
        @else
            <ul class="mt-8 columns-1 gap-5 sm:columns-2 lg:columns-3">
                @foreach ($items as $g)
                    <li class="mb-5 break-inside-avoid" x-show="visible({ category: '{{ $g->category }}' })" x-transition.opacity>
                        <button type="button" @click="showById({{ $g->id }})" class="group block w-full overflow-hidden rounded-[var(--radius-card)] border border-line bg-paper text-left shadow-[var(--shadow-soft)] transition hover:shadow-[var(--shadow-lift)]">
                            @php $count = count($g->allImages()); @endphp
                            <span class="relative block overflow-hidden bg-forest-50">
                                <img src="{{ $g->image_url }}" alt="{{ $g->alt_text }}" loading="lazy" decoding="async" width="1200" height="800" class="w-full object-cover transition duration-500 group-hover:scale-[1.03] {{ $loop->index % 3 === 1 ? 'aspect-[4/5]' : 'aspect-[3/2]' }}">
                                @if ($count > 1)
                                    <span class="absolute top-3 right-3 inline-flex items-center gap-1.5 rounded-full bg-ink/75 px-2.5 py-1 text-sm font-semibold text-white tabular-nums backdrop-blur-sm"><x-lucide-images class="size-4" aria-hidden="true" />{{ $count }} foto</span>
                                @endif
                            </span>
                            <span class="block p-4">
                                <span class="badge bg-forest-50 text-forest-800">{{ $g->categoryLabel() }}</span>
                                <span class="mt-2 block font-bold">{{ $g->title }}</span>
                                @if ($g->event_date)<span class="text-sm text-ink-soft">{{ $g->event_date->translatedFormat('d F Y') }}@if ($g->location) · {{ $g->location }}@endif</span>@endif
                            </span>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- Atribusi foto ilustrasi (wajib menurut lisensi Creative Commons) --}}
        <details id="sumber-foto" class="mt-12 scroll-mt-28 rounded-2xl border border-line bg-paper p-5 text-sm" x-data x-init="if (location.hash === '#sumber-foto') $el.open = true">
            <summary class="cursor-pointer font-semibold">Sumber &amp; lisensi foto ilustrasi</summary>
            <p class="mt-3 text-ink-soft">Foto bertanda "Ilustrasi" bukan foto Desa Marga Mulya. Foto diambil dari Wikimedia Commons, lalu dipotong dan diberi tanda "Ilustrasi"; hasil olahan memakai lisensi yang sama dengan aslinya. Foto asli desa dapat diunggah admin lewat CMS.</p>
            <ul class="mt-3 grid gap-x-8 gap-y-1.5 sm:grid-cols-2">
                @foreach (config('photo_credits') as $credit)
                    <li><a href="{{ $credit['url'] }}" target="_blank" rel="noopener" class="link">{{ \Illuminate\Support\Str::beforeLast($credit['title'], '.') }}</a> oleh {{ $credit['author'] }}, {{ $credit['license'] }}<span class="sr-only"> (tab baru)</span></li>
                @endforeach
            </ul>
        </details>

        <dialog x-ref="dialog" @close="onClose()" @keydown.arrow-right.prevent="key(1)" @keydown.arrow-left.prevent="key(-1)" aria-labelledby="lightbox-judul"
                class="m-auto w-[min(64rem,calc(100vw-1.5rem))] max-w-none overflow-hidden rounded-3xl bg-paper p-0 backdrop:bg-forest-950/80 backdrop:backdrop-blur-sm">
            <template x-if="current">
                <div class="grid grid-cols-1 max-h-[90vh] lg:grid-cols-3">
                    <div class="relative flex flex-col bg-forest-950 lg:col-span-2">
                        <div class="relative min-h-0 flex-1">
                            <img :src="images[photo]" :alt="current.alt + (isAlbum ? ' (foto ' + (photo + 1) + ' dari ' + images.length + ')' : '')" class="max-h-[55vh] w-full object-contain lg:h-full lg:max-h-[78vh]">
                            {{-- Panah di atas foto: hanya untuk berpindah foto di dalam kegiatan yang sama --}}
                            <template x-if="isAlbum">
                                <div>
                                    <button type="button" @click="stepPhoto(-1)" class="absolute top-1/2 left-3 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-paper/90 hover:bg-paper" aria-label="Foto sebelumnya di kegiatan ini"><x-lucide-chevron-left class="size-6" aria-hidden="true" /></button>
                                    <button type="button" @click="stepPhoto(1)" class="absolute top-1/2 right-3 inline-flex size-11 -translate-y-1/2 items-center justify-center rounded-full bg-paper/90 hover:bg-paper" aria-label="Foto berikutnya di kegiatan ini"><x-lucide-chevron-right class="size-6" aria-hidden="true" /></button>
                                    <span class="absolute top-3 left-3 rounded-full bg-ink/75 px-3 py-1 text-sm font-semibold text-white tabular-nums" aria-live="polite" x-text="'Foto ' + (photo + 1) + ' dari ' + images.length"></span>
                                </div>
                            </template>
                        </div>
                        <template x-if="isAlbum">
                            <div class="flex gap-2 overflow-x-auto p-3" role="group" aria-label="Pilih foto">
                                <template x-for="(src, i) in images" :key="src">
                                    <button type="button" @click="photo = i" class="size-14 shrink-0 overflow-hidden rounded-lg ring-2 transition" :class="i === photo ? 'ring-sun-400 opacity-100' : 'ring-transparent opacity-60 hover:opacity-100'" :aria-label="'Lihat foto ' + (i + 1)" :aria-current="i === photo ? 'true' : null">
                                        <img :src="src" alt="" class="size-full object-cover">
                                    </button>
                                </template>
                            </div>
                        </template>
                    </div>
                    <div class="flex flex-col overflow-y-auto p-6">
                        <div class="flex items-start justify-between gap-3">
                            <span class="badge bg-forest-50 text-forest-800" x-text="current.categoryLabel"></span>
                            <button type="button" @click="hide()" class="-mt-2 -mr-2 inline-flex size-11 items-center justify-center rounded-full hover:bg-cream" aria-label="Tutup"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                        </div>
                        <h2 id="lightbox-judul" class="mt-3 font-display text-2xl font-semibold" x-text="current.title"></h2>
                        <p class="mt-2 text-sm text-ink-soft" x-text="[current.date, current.location].filter(Boolean).join(' · ')"></p>
                        <p class="mt-4" x-text="current.description"></p>
                        {{-- Tombol berlabel untuk pindah kegiatan, sengaja berbeda bentuk dari panah foto --}}
                        <div class="mt-auto border-t border-line pt-5">
                            <p class="text-sm text-ink-soft tabular-nums">Kegiatan <span x-text="index + 1"></span> dari <span x-text="filtered.length"></span></p>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                <button type="button" @click="step(-1)" class="btn btn-outline btn-sm"><x-lucide-arrow-left class="size-4" aria-hidden="true" /> Sebelumnya</button>
                                <button type="button" @click="step(1)" class="btn btn-outline btn-sm">Berikutnya <x-lucide-arrow-right class="size-4" aria-hidden="true" /></button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </dialog>
    </div>
</x-layouts.public>
