@php
    $map = [
        'published' => ['Terbit', 'bg-forest-100 text-forest-900'],
        'draft' => ['Draf', 'bg-stone-200 text-stone-700'],
        'pending' => ['Menunggu', 'bg-sun-200 text-ink'],
        'process' => ['Ditindaklanjuti', 'bg-sky-100 text-sky-900'],
        'approved' => ['Selesai', 'bg-forest-100 text-forest-900'],
        'rejected' => ['Ditolak', 'bg-red-100 text-red-800'],
        'unread' => ['Belum dibaca', 'bg-sun-200 text-ink'],
        'read' => ['Dibaca', 'bg-stone-200 text-stone-700'],
        'archived' => ['Selesai', 'bg-stone-100 text-stone-600'],
    ];
    [$label, $cls] = $map[$status] ?? [$status, 'bg-stone-100'];
@endphp
<span class="badge {{ $cls }}">{{ $label }}</span>
