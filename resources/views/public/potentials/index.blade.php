<x-layouts.public title="Potensi Desa" description="Jelajahi potensi Desa Marga Mulya: pertanian, UMKM, kuliner, kerajinan, wisata, dan jasa — lengkap dengan harga, peta, dan kontak pengelola.">
    <x-page-hero title="Jelajah Potensi Desa" eyebrow="Katalog & peta potensi" lead="Temukan produk, usaha, dan ruang publik yang dikelola warga Marga Mulya. Hubungi pengelola langsung melalui WhatsApp." :crumbs="['Potensi Desa' => null]">
        @if ($items->isNotEmpty())
            <p class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm font-semibold text-forest-900" data-reveal data-reveal-delay="0.12">
                <span class="inline-flex items-center gap-2"><x-lucide-store class="size-4 text-forest-700" aria-hidden="true" /> {{ $items->count() }} potensi terdaftar</span>
                <span class="inline-flex items-center gap-2"><x-lucide-layout-grid class="size-4 text-forest-700" aria-hidden="true" /> {{ $categories->count() }} sektor</span>
                <span class="inline-flex items-center gap-2"><x-lucide-message-circle class="size-4 text-forest-700" aria-hidden="true" /> Kontak langsung ke pengelola</span>
            </p>
        @endif
    </x-page-hero>

    @if ($items->isEmpty())
        <div class="container-page section"><x-empty-state icon="sprout" title="Belum ada potensi yang diterbitkan" /></div>
    @else
        {{-- UNGGULAN: tab interaktif, satu potensi tampil lengkap dengan harga & kontak --}}
        @if ($featured->isNotEmpty())
            <section class="container-page pt-14" aria-labelledby="unggulan-judul" x-data="tabs({{ $featured->count() }})">
                <h2 id="unggulan-judul" class="section-title">Unggulan Marga Mulya</h2>
                <p class="section-lead">Potensi yang paling sering dicari pengunjung. Pilih salah satu untuk melihat harga, jam buka, dan kontak pengelolanya.</p>

                <div class="mt-8 grid grid-cols-1 gap-5 lg:grid-cols-[19rem_minmax(0,1fr)] lg:gap-6">
                    <div role="tablist" aria-label="Potensi unggulan" x-ref="tablist" @keydown="onKey($event)"
                         class="-mx-4 flex snap-x scroll-px-4 gap-3 overflow-x-auto px-4 pb-1 scrollbar-none sm:mx-0 sm:scroll-px-0 sm:px-0 lg:flex-col lg:overflow-visible lg:pb-0">
                        @foreach ($featured as $i => $p)
                            <button type="button" role="tab" id="tab-unggulan-{{ $i }}" aria-controls="panel-unggulan-{{ $i }}"
                                    aria-selected="{{ $i === 0 ? 'true' : 'false' }}" :aria-selected="(active === {{ $i }}).toString()"
                                    tabindex="{{ $i === 0 ? 0 : -1 }}" :tabindex="active === {{ $i }} ? 0 : -1" @click="select({{ $i }})" class="spot-tab">
                                <span class="spot-thumb">@if ($p->image_url)<img src="{{ $p->image_url }}" alt="" width="112" height="112" loading="lazy" decoding="async">@endif</span>
                                <span class="min-w-0">
                                    <span class="flex items-center gap-1.5 text-xs font-bold text-ink-soft"><span class="size-2 shrink-0 rounded-full" style="background: {{ $p->color() }}"></span>{{ $p->categoryLabel() }}</span>
                                    <span class="mt-0.5 block leading-snug font-bold text-ink">{{ $p->name }}</span>
                                </span>
                            </button>
                        @endforeach
                    </div>

                    <div class="grid">
                        @foreach ($featured as $i => $p)
                            @php $wa = $p->whatsappLink(); @endphp
                            <article role="tabpanel" id="panel-unggulan-{{ $i }}" aria-labelledby="tab-unggulan-{{ $i }}" tabindex="0"
                                     x-show="active === {{ $i }}" @if ($i > 0) x-cloak @endif
                                     x-transition:enter="spot-enter" x-transition:enter-start="spot-enter-from" x-transition:enter-end="spot-enter-to"
                                     x-transition:leave="spot-leave" x-transition:leave-start="spot-enter-to" x-transition:leave-end="spot-leave-to"
                                     class="card grid grid-cols-1 overflow-hidden [grid-area:1/1] md:grid-cols-[minmax(0,1.05fr)_minmax(0,1fr)]">
                                <div class="spot-media relative aspect-[16/10] overflow-hidden bg-forest-50 md:aspect-auto md:min-h-[26rem]">
                                    @if ($p->image_url)<img src="{{ $p->image_url }}" alt="Gambar {{ $p->name }}" width="1200" height="800" loading="lazy" decoding="async" class="absolute inset-0 size-full object-cover">@endif
                                </div>
                                <div class="flex flex-col p-6 sm:p-8">
                                    <span class="badge self-start bg-sand/70 text-ink"><span class="size-2 rounded-full" style="background: {{ $p->color() }}"></span>{{ $p->categoryLabel() }}</span>
                                    <h3 class="mt-3 font-display text-3xl leading-tight font-semibold">{{ $p->name }}</h3>
                                    {{-- Paragraf pertama deskripsi: kalimat utuh, bukan potongan acak --}}
                                    <p class="mt-3 text-ink-soft">{{ \App\Support\Html::excerpt(\Illuminate\Support\Str::before($p->description ?? '', '</p>'), 240) ?: $p->summary }}</p>
                                    <dl class="mt-5 grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-2.5 border-t border-line pt-5 text-sm">
                                        @foreach ([['wallet', 'Harga', $p->price_range], ['clock', 'Jam buka', $p->operating_hours], ['users', 'Pengelola', $p->owner_or_manager], ['map-pin', 'Alamat', $p->address]] as [$icon, $label, $value])
                                            @if (filled($value))
                                                <div class="contents">
                                                    <dt class="flex items-center gap-2 text-ink-soft"><x-dynamic-component :component="'lucide-'.$icon" class="size-4 shrink-0 text-forest-700" aria-hidden="true" />{{ $label }}</dt>
                                                    <dd class="font-semibold text-ink tabular-nums">{{ $value }}</dd>
                                                </div>
                                            @endif
                                        @endforeach
                                    </dl>
                                    <div class="mt-auto grid gap-2 pt-7 sm:flex sm:flex-wrap">
                                        <a href="{{ $p->url() }}" class="btn btn-primary">Lihat detail <x-lucide-arrow-right class="size-5" aria-hidden="true" /></a>
                                        @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-message-circle class="size-5" aria-hidden="true" /> WhatsApp <span class="sr-only">(tab baru)</span></a>@endif
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </div>
            </section>
        @endif

        {{-- KATALOG: sektor sebagai filter + pencarian, tersinkron dengan peta --}}
        <section id="katalog" class="container-page section scroll-mt-24" aria-labelledby="katalog-judul" x-data="catalog({{ $items->count() }})">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div>
                    <h2 id="katalog-judul" class="section-title">Jelajah per sektor</h2>
                    <p class="section-lead">Pilih sektor untuk menyaring katalog dan peta, atau cari nama usaha, produk, dan pengelolanya.</p>
                </div>
                <div class="relative w-full lg:max-w-sm">
                    <label for="cari-potensi" class="sr-only">Cari potensi</label>
                    <x-lucide-search class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-ink-soft" aria-hidden="true" />
                    <input id="cari-potensi" type="search" x-model.debounce.200ms="q" placeholder="Cari nama, produk, atau pengelola…" class="input !rounded-full !pl-12">
                </div>
            </div>

            <div class="-mx-4 mt-7 flex snap-x scroll-px-4 gap-3 overflow-x-auto px-4 pb-2 scrollbar-none sm:mx-0 sm:scroll-px-0 sm:grid sm:grid-cols-3 sm:overflow-visible sm:px-0 sm:pb-0 xl:grid-cols-6" role="group" aria-label="Filter sektor">
                @foreach ($categories as $key => $label)
                    <button type="button" class="sector" style="--sector: {{ \App\Models\Potential::COLORS[$key] ?? '#2f6b3a' }}"
                            aria-pressed="false" :aria-pressed="(category === '{{ $key }}').toString()" @click="category = category === '{{ $key }}' ? 'all' : '{{ $key }}'">
                        <span class="sector-icon" aria-hidden="true"><x-dynamic-component :component="'lucide-'.(\App\Models\Potential::ICONS[$key] ?? 'sprout')" class="size-5" /></span>
                        <span class="mt-3 block leading-snug font-bold text-ink">{{ $label }}</span>
                        <span class="mt-0.5 block text-sm text-ink-soft tabular-nums">{{ $items->where('category', $key)->count() }} terdaftar</span>
                        @if (! empty($facts['sectors'][$key]))
                            <span class="mt-2 grid text-sm font-semibold text-ink tabular-nums">@foreach ($facts['sectors'][$key] as $fact)<span>{{ $fact }}</span>@endforeach</span>
                        @endif
                    </button>
                @endforeach
            </div>
            @if ($facts['year'])
                <p class="mt-3 text-sm text-ink-soft">Angka sektor bersumber dari <a href="{{ route('data') }}" class="link">Data Desa</a> tahun {{ $facts['year'] }}.</p>
            @endif

            <div class="mt-8 flex flex-wrap items-center justify-between gap-3">
                <p class="text-ink-soft" aria-live="polite">
                    <span class="font-bold text-ink tabular-nums" x-text="shown">{{ $items->count() }}</span> potensi ditampilkan<span x-show="category !== 'all'" x-cloak> dalam sektor <b class="text-ink" x-text="{{ \Illuminate\Support\Js::from($categories) }}[category]"></b></span>
                </p>
                <button type="button" class="btn btn-ghost btn-sm" x-show="category !== 'all' || q" x-cloak @click="reset()"><x-lucide-rotate-ccw class="size-4" aria-hidden="true" /> Tampilkan semua</button>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($items as $item)
                    <x-potential-card :item="$item" data-item data-category="{{ $item->category }}"
                        data-search="{{ \Illuminate\Support\Str::lower($item->name.' '.$item->summary.' '.$item->owner_or_manager.' '.$item->categoryLabel().' '.$item->price_range) }}" />
                @endforeach
            </div>
            <div x-show="shown === 0" x-cloak class="mt-6">
                <x-empty-state icon="search-x" title="Tidak ada potensi yang cocok" text="Coba kata kunci lain atau tampilkan semua sektor.">
                    <button type="button" class="btn btn-outline mt-4" @click="reset()">Atur ulang pencarian</button>
                </x-empty-state>
            </div>
        </section>

        <section class="container-page" aria-labelledby="peta-potensi-judul">
            <h2 id="peta-potensi-judul" class="section-title">Peta potensi</h2>
            <p class="section-lead mb-6">Penanda di peta mengikuti sektor yang dipilih. Klik penanda untuk melihat ringkasan dan tautan detail.</p>
            <x-village-map :markers="$markers" :layers="['potensi' => 'Potensi']" height="h-[480px]" label="Peta potensi Desa Marga Mulya" />
        </section>
    @endif

    {{-- AJAKAN: potensi baru masuk lewat kontribusi warga --}}
    <section class="section">
        <div class="container-page">
            <div class="relative overflow-hidden rounded-[2rem] bg-forest-800 px-6 py-12 text-white sm:px-12" data-reveal>
                <svg aria-hidden="true" class="absolute -right-10 -bottom-16 h-64 w-96 text-forest-700" viewBox="0 0 400 260" fill="none">
                    @for ($i = 0; $i < 6; $i++)<path d="M0 {{ 260 - $i * 30 }} Q200 {{ 180 - $i * 32 }} 400 {{ 240 - $i * 28 }}" stroke="currentColor" stroke-width="12" />@endfor
                </svg>
                <div class="relative grid grid-cols-1 items-center gap-8 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <h2 class="font-display text-3xl font-semibold text-white sm:text-4xl">Punya usaha atau potensi yang belum tercantum?</h2>
                        <p class="mt-3 max-w-2xl text-lg text-forest-100">Kirim lewat Laporkan Desa (pilih "Artikel potensi &amp; UMKM"). Admin desa memeriksa datanya, lalu menambahkannya ke katalog agar mudah ditemukan pembeli dan pengunjung.</p>
                    </div>
                    <div class="flex flex-wrap gap-3 lg:justify-end">
                        <a href="{{ route('contact', ['kategori' => 'potensi']) }}#kontribusi" class="btn btn-accent">Daftarkan potensi <x-lucide-arrow-right class="size-5" aria-hidden="true" /></a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.public>
