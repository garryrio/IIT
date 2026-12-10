@php
    $site = \App\Models\SiteSetting::current();
    $wa = $site->whatsappLink('Halo admin Desa Marga Mulya');
@endphp
<x-layouts.public title="Kontak & Laporkan Desa" description="Hubungi kantor Desa Marga Mulya, laporkan masalah di lingkungan Anda, atau kirim artikel untuk website desa.">
    <x-page-hero title="Kontak & Laporkan Desa" eyebrow="Hubungi desa" lead="Laporkan masalah di lingkungan Anda, sampaikan pertanyaan atau aspirasi, atau kirim artikel kegiatan warga. Setiap laporan mendapat kode untuk melihat hasil tindak lanjutnya." :crumbs="['Kontak' => null]" />

    <div class="container-page section pt-10">
        {{-- CEK STATUS: warga mengikuti kiriman sampai selesai --}}
        <section id="cek-status" class="card mb-10 scroll-mt-28 p-5 sm:p-7" aria-labelledby="cek-status-judul">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-2xl">
                    <h2 id="cek-status-judul" class="flex items-center gap-2.5 font-display text-2xl font-semibold"><x-lucide-search-check class="size-6 text-forest-700" aria-hidden="true" /> Cek hasil laporan</h2>
                    <p class="mt-1 text-ink-soft">Sudah pernah melapor? Masukkan kode yang Anda terima untuk melihat apakah laporan sudah diperiksa dan apa hasil tindak lanjutnya.</p>
                </div>
                <form method="GET" action="{{ route('contact') }}#cek-status" class="flex w-full gap-2 lg:max-w-md" role="search" aria-label="Cek hasil laporan">
                    <label for="kode" class="sr-only">Kode pelacakan</label>
                    <input id="kode" name="kode" value="{{ $lookup['input'] ?? '' }}" placeholder="Contoh: LD-7K3QPX" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="20" required
                           class="input font-mono tracking-[0.12em] uppercase placeholder:font-sans placeholder:tracking-normal placeholder:normal-case" @if ($lookup && $lookup['error']) aria-invalid="true" aria-describedby="kode-error" @endif>
                    <button class="btn btn-primary shrink-0"><x-lucide-search class="size-5" aria-hidden="true" /> Cek</button>
                </form>
            </div>
            @if ($lookup && $lookup['error'])
                <div class="mt-6 border-t border-line pt-6" role="status" tabindex="-1" x-data x-init="$el.focus({ preventScroll: true })">
                    <p id="kode-error" class="flex items-start gap-2 font-semibold text-red-800"><x-lucide-circle-alert class="mt-0.5 size-5 shrink-0" aria-hidden="true" /> {{ $lookup['error'] }}</p>
                </div>
            @elseif ($lookup)
                {{-- Hasil ditampilkan sebagai pop-up; tetap bisa dibuka lagi bila ditutup --}}
                <div x-data x-init="$nextTick(() => $refs.hasil.showModal())" class="mt-5 border-t border-line pt-5">
                    <button type="button" class="btn btn-outline btn-sm" @click="$refs.hasil.showModal()"><x-lucide-eye class="size-4" aria-hidden="true" /> Lihat lagi hasil {{ $lookup['input'] }}</button>
                    <dialog x-ref="hasil" aria-labelledby="hasil-judul" class="m-auto w-[min(56rem,calc(100vw-1.5rem))] max-w-none rounded-3xl bg-paper p-0 backdrop:bg-forest-950/70 backdrop:backdrop-blur-sm">
                        <div class="max-h-[88vh] overflow-y-auto p-6 sm:p-8">
                            <div class="mb-5 flex items-start justify-between gap-3">
                                <h2 id="hasil-judul" class="font-display text-2xl font-semibold">Hasil laporan Anda</h2>
                                <button type="button" @click="$refs.hasil.close()" class="-mt-2 -mr-2 inline-flex size-11 shrink-0 items-center justify-center rounded-full hover:bg-cream" aria-label="Tutup"><x-lucide-x class="size-5" aria-hidden="true" /></button>
                            </div>
                            @include('partials.tracking-status', ['item' => $lookup['item']])
                        </div>
                    </dialog>
                </div>
            @endif
        </section>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4" data-stagger>
            @foreach ([
                ['map-pin', 'Alamat kantor', $site->address, null],
                ['phone', 'Telepon', $site->phone, $site->phone ? 'tel:'.preg_replace('/[^\d+]/', '', $site->phone) : null],
                ['mail', 'Email', $site->email, $site->email ? 'mailto:'.$site->email : null],
                ['clock', 'Jam layanan', $site->service_hours, null],
            ] as [$icon, $label, $value, $href])
                @if ($value)
                    <div class="card p-5">
                        <span class="flex size-11 items-center justify-center rounded-2xl bg-forest-50 text-forest-800"><x-dynamic-component :component="'lucide-'.$icon" class="size-5" aria-hidden="true" /></span>
                        <h2 class="mt-3 text-sm font-semibold text-ink-soft">{{ $label }}</h2>
                        @if ($href)<a href="{{ $href }}" class="mt-1 block font-bold break-words hover:underline">{{ $value }}</a>@else<p class="mt-1 font-bold">{{ $value }}</p>@endif
                    </div>
                @endif
            @endforeach
        </div>

        <div class="mt-6 flex flex-wrap gap-3">
            @if ($wa)<a href="{{ $wa }}" target="_blank" rel="noopener" class="btn btn-primary"><x-lucide-message-circle class="size-5" aria-hidden="true" /> Chat WhatsApp <span class="sr-only">(tab baru)</span></a>@endif
            @if ($site->latitude)
                <a href="https://www.google.com/maps/dir/?api=1&destination={{ $site->latitude }},{{ $site->longitude }}" target="_blank" rel="noopener" class="btn btn-outline"><x-lucide-navigation class="size-5" aria-hidden="true" /> Navigasi ke kantor desa <span class="sr-only">(tab baru)</span></a>
            @endif
            @foreach ($site->socials() as $k => $url)
                <a href="{{ $url }}" target="_blank" rel="noopener" class="chip"><x-social-icon :name="$k" class="size-4" /> {{ ucfirst($k) }} <span class="sr-only">(tab baru)</span></a>
            @endforeach
        </div>

        <section class="mt-10" aria-label="Peta lokasi kantor desa">
            <x-village-map :markers="$markers" :layers="['fasilitas' => 'Fasilitas']" :show-center="true" center-label="Kantor Desa Marga Mulya" height="h-[380px]" :list="false" label="Peta lokasi kantor desa dan fasilitas umum" />
        </section>

        {{-- LAPORKAN DESA: satu formulir untuk laporan masalah, aspirasi, dan artikel warga --}}
        <section id="kontribusi" class="mt-14 grid scroll-mt-28 grid-cols-1 gap-8 rounded-[var(--radius-card)] border border-forest-200 bg-forest-50 p-6 sm:p-8 lg:grid-cols-[minmax(0,0.8fr)_minmax(0,1.2fr)] lg:gap-12" aria-labelledby="kontribusi-judul">
            <div>
                <p class="eyebrow"><x-lucide-megaphone class="size-4" aria-hidden="true" /> Citizen to Village</p>
                <h2 id="kontribusi-judul" class="mt-2 font-display text-3xl font-semibold">Laporkan Desa</h2>
                <p class="mt-2 text-ink-soft">Lingkungan kotor, jalan rusak, pertanyaan soal layanan, atau kabar kegiatan warga: semuanya lewat satu formulir ini.</p>
                <ol class="mt-6 grid gap-4" aria-label="Alur Laporkan Desa">
                    <li class="flex gap-3"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-forest-800 text-sm font-bold text-white">1</span><div><p class="font-bold">Anda mengirim laporan & mendapat kode</p><p class="text-sm text-ink-soft">Simpan kodenya, misalnya LD-7K3QPX.</p></div></li>
                    <li class="flex gap-3"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-forest-800 text-sm font-bold text-white">2</span><div><p class="font-bold">Admin memeriksa dan menindaklanjuti</p><p class="text-sm text-ink-soft">Laporan diteruskan ke petugas yang menangani.</p></div></li>
                    <li class="flex gap-3"><span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-forest-800 text-sm font-bold text-white">3</span><div><p class="font-bold">Anda memastikan hasil tindak lanjut</p><p class="text-sm text-ink-soft">Masukkan kode di "Cek hasil laporan". Untuk artikel, hasilnya berupa tautan ke berita yang terbit.</p></div></li>
                </ol>
            </div>
            <div class="rounded-2xl border border-line bg-paper p-5 sm:p-7">
                <x-flash key="contribution_sent" class="mt-5" />
                @if (session('contribution_sent') && session('tracking_code'))<x-tracking-code :code="session('tracking_code')" class="mt-3" />@endif
                @php $isCon = old('_form') === 'kontribusi'; @endphp
                @if ($isCon && $errors->any())<div class="mt-4 rounded-2xl border border-red-300 bg-red-50 p-4 text-red-900" role="alert" tabindex="-1" x-data x-init="$el.focus()"><p class="font-bold">Formulir belum dapat dikirim. Periksa {{ $errors->count() }} isian berikut:</p><ul class="mt-1 list-disc pl-5 text-sm">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
                <form method="POST" action="{{ route('contact.contribute') }}" enctype="multipart/form-data" class="mt-6 grid gap-5" x-data="publicForm()" @submit="sending = true" novalidate>
                    @csrf
                    <input type="hidden" name="_form" value="kontribusi">
                    <input type="hidden" name="_ts" :value="ts">
                    <div class="hidden" aria-hidden="true"><label>Situs web <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <x-form-field :show="$isCon" name="submitter_name" label="Nama pengirim" :required="true">
                            <input id="f-submitter_name" name="submitter_name" value="{{ $isCon ? old('submitter_name') : '' }}" required maxlength="100" autocomplete="name" class="input" @if ($isCon && $errors->has('submitter_name')) aria-invalid="true" aria-describedby="f-submitter_name-error" @endif>
                        </x-form-field>
                        <x-form-field :show="$isCon" name="contact" id="f-con-contact" label="Nomor WhatsApp atau email" help="Agar petugas bisa menghubungi Anda. Tidak ditampilkan ke publik.">
                            <input id="f-con-contact" name="contact" value="{{ $isCon ? old('contact') : '' }}" maxlength="120" class="input" aria-describedby="f-con-contact-help">
                        </x-form-field>
                    </div>
                    <x-form-field :show="$isCon" name="category" label="Apa yang ingin Anda sampaikan?" :required="true">
                        @php $picked = $isCon ? old('category') : request('kategori'); $articles = \App\Models\CitizenSubmission::ARTICLE_CATEGORIES; @endphp
                        <select id="f-category" name="category" required class="input" @if ($isCon && $errors->has('category')) aria-invalid="true" aria-describedby="f-category-error" @endif>
                            <option value="">Pilih jenis laporan</option>
                            <optgroup label="Laporan &amp; aspirasi (ditindaklanjuti petugas)">
                                @foreach (\App\Models\CitizenSubmission::CATEGORIES as $k => $l)@unless (in_array($k, $articles, true))<option value="{{ $k }}" @selected($picked === $k)>{{ $l }}</option>@endunless @endforeach
                            </optgroup>
                            <optgroup label="Artikel untuk website (diterbitkan di Berita)">
                                @foreach ($articles as $k)<option value="{{ $k }}" @selected($picked === $k)>{{ \App\Models\CitizenSubmission::CATEGORIES[$k] }}</option>@endforeach
                            </optgroup>
                        </select>
                    </x-form-field>
                    <x-form-field :show="$isCon" name="title" label="Judul" :required="true">
                        <input id="f-title" name="title" value="{{ $isCon ? old('title') : '' }}" required maxlength="150" class="input" @if ($isCon && $errors->has('title')) aria-invalid="true" aria-describedby="f-title-error" @endif>
                    </x-form-field>
                    <x-form-field :show="$isCon" name="description" label="Isi laporan" :required="true" help="Ceritakan apa yang terjadi, kapan, dan di mana. Minimal 10 karakter.">
                        <textarea id="f-description" name="description" rows="4" required minlength="10" maxlength="3000" class="input" aria-describedby="f-description-help{{ $isCon && $errors->has('description') ? ' f-description-error' : '' }}" @if ($isCon && $errors->has('description')) aria-invalid="true" @endif>{{ $isCon ? old('description') : '' }}</textarea>
                    </x-form-field>
                    <x-form-field :show="$isCon" name="photo" label="Foto" help="Foto kondisi di lapangan atau foto kegiatan. JPG, PNG, atau WebP, maksimal 2 MB.">
                        <input id="f-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" @change="onFile($event)" class="input file:mr-3 file:rounded-full file:border-0 file:bg-forest-800 file:px-4 file:py-1.5 file:font-semibold file:text-white" aria-describedby="f-photo-help">
                        <p x-show="fileError" x-text="fileError" class="field-error" role="alert"></p>
                        <img x-show="preview" :src="preview" alt="Pratinjau foto yang dipilih" class="mt-3 max-h-48 rounded-2xl object-cover">
                    </x-form-field>
                    <x-form-field :show="$isCon" name="location" label="Lokasi">
                        <input id="f-location" name="location" value="{{ $isCon ? old('location') : '' }}" maxlength="200" placeholder="mis. Dekat balai desa, RT 02/RW 03" class="input">
                    </x-form-field>
                    <div>
                        <input type="hidden" name="latitude" :value="lat">
                        <input type="hidden" name="longitude" :value="lng">
                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" class="btn btn-outline btn-sm" @click="locate()" :disabled="locating"><x-lucide-locate-fixed class="size-4" aria-hidden="true" /> <span x-text="locating ? 'Mengambil lokasi…' : 'Tambahkan lokasi saya (opsional)'">Tambahkan lokasi saya (opsional)</span></button>
                            <button type="button" x-show="lat" x-cloak class="btn btn-ghost btn-sm" @click="clearLocation()">Hapus lokasi</button>
                        </div>
                        <p class="field-help" x-show="geoMessage" x-text="geoMessage + (lat ? ' (' + lat + ', ' + lng + ')' : '')" aria-live="polite"></p>
                    </div>
                    <p class="text-sm text-ink-soft">Nama dan kontak Anda tidak pernah ditampilkan di website. Setelah terkirim, simpan kode yang muncul untuk melihat hasil tindak lanjutnya.</p>
                    <button class="btn btn-primary justify-self-start" :disabled="sending"><x-lucide-send class="size-5" aria-hidden="true" /> <span x-text="sending ? 'Mengirim…' : 'Kirim laporan'">Kirim laporan</span></button>
                </form>
            </div>
        </section>
    </div>
</x-layouts.public>
