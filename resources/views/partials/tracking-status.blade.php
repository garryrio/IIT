{{-- Hasil cek status kiriman warga. Tidak pernah menampilkan nama atau kontak pengirim. --}}
@php
    [$headline, $tone] = $item->trackingHeadline();
    $toneClass = ['done' => 'bg-forest-100 text-forest-900', 'wait' => 'bg-sun-200 text-ink', 'stop' => 'bg-red-100 text-red-800'][$tone] ?? 'bg-stone-100';
    $isReport = $item instanceof \App\Models\CitizenSubmission;
    $isArticle = $isReport && $item->isArticle();
    $steps = $item->trackingSteps();
    $article = collect($steps)->firstWhere('url');
@endphp
<div class="grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
    <div>
        <p class="font-mono text-sm tracking-[0.14em] text-ink-soft">{{ $item->tracking_code }}</p>
        <h3 class="mt-1 text-xl leading-snug font-bold">{{ $item->trackingTitle() }}</h3>
        <p class="mt-1 text-sm text-ink-soft">{{ $isReport ? 'Laporan Desa · '.$item->categoryLabel() : 'Pesan / aspirasi' }} · dikirim {{ $item->created_at->translatedFormat('d F Y') }}</p>
        <p class="mt-3"><span class="badge px-3 py-1 text-sm {{ $toneClass }}">{{ $headline }}</span></p>
        @if ($reply = $item->trackingReply())
            <figure class="mt-5 rounded-2xl border border-forest-200 bg-forest-50 p-4">
                <figcaption class="flex items-center gap-2 text-sm font-bold text-forest-900"><x-lucide-message-square-reply class="size-4" aria-hidden="true" /> {{ $isArticle ? 'Catatan admin desa' : 'Hasil tindak lanjut petugas' }}</figcaption>
                <blockquote class="mt-2 whitespace-pre-line text-ink">{{ $reply }}</blockquote>
            </figure>
        @elseif ($tone === 'wait')
            <p class="mt-5 text-sm text-ink-soft">{{ $isArticle ? 'Admin sedang memeriksa artikel Anda. Cek lagi dengan kode yang sama nanti.' : 'Belum ada hasil tindak lanjut. Cek lagi dengan kode yang sama nanti; hasilnya akan muncul di sini.' }}</p>
        @endif
        @if ($article)
            <a href="{{ $article['url'] }}" class="btn btn-primary mt-5"><x-lucide-newspaper class="size-5" aria-hidden="true" /> Baca artikelnya <x-lucide-arrow-right class="size-5" aria-hidden="true" /></a>
        @endif
    </div>

    <ol class="track" aria-label="Tahapan laporan">
        @foreach ($steps as $step)
            <li class="track-step" data-state="{{ $step['state'] }}">
                <span class="track-dot" aria-hidden="true">
                    @switch($step['state'])
                        @case('done')<x-lucide-check class="size-3.5" />@break
                        @case('stopped')<x-lucide-x class="size-3.5" />@break
                        @default
                    @endswitch
                </span>
                <div class="min-w-0">
                    <p class="font-semibold">{{ $step['label'] }}<span class="sr-only"> ({{ ['done' => 'selesai', 'current' => 'sedang berlangsung', 'upcoming' => 'belum', 'stopped' => 'dihentikan'][$step['state']] }})</span></p>
                    @if (! empty($step['note']))<p class="text-sm font-semibold text-clay-700">{{ $step['note'] }}</p>@endif
                    @if (! empty($step['date']))<p class="text-sm text-ink-soft tabular-nums">{{ $step['date']->translatedFormat('d M Y, H.i') }}</p>@endif
                </div>
            </li>
        @endforeach
    </ol>
</div>
