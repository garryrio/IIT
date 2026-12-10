<?php

namespace App\Console\Commands;

use App\Models\GalleryItem;
use Illuminate\Console\Command;

/**
 * Mengisi album (foto tambahan) kegiatan galeri bawaan dengan foto ilustrasi berlisensi bebas.
 * Hanya kegiatan yang sampulnya masih foto ilustrasi bawaan dan albumnya masih kosong yang diisi,
 * jadi album yang sudah diatur admin lewat CMS tidak disentuh.
 */
class FillGalleryAlbums extends Command
{
    protected $signature = 'desa:isi-album {--force : Terapkan tanpa konfirmasi}';

    protected $description = 'Isi album galeri bawaan dengan foto ilustrasi tambahan';

    public function handle(): int
    {
        $plan = [];
        foreach (config('photo_albums', []) as $cover => $names) {
            $items = GalleryItem::where('image_url', '/images/foto/'.$cover.'.webp')->get()
                ->filter(fn (GalleryItem $g) => empty($g->photos));
            foreach ($items as $item) {
                $plan[] = [$item, array_map(fn ($n) => '/images/foto/'.$n.'.webp', $names)];
            }
        }

        if (! $plan) {
            $this->info('Tidak ada album galeri yang perlu diisi.');

            return self::SUCCESS;
        }

        $this->table(['Kegiatan', 'Foto tambahan'], array_map(fn ($p) => [$p[0]->title, count($p[1])], $plan));
        if (! $this->option('force') && ! $this->confirm('Tambahkan foto-foto ini ke album kegiatan di atas?', true)) {
            $this->warn('Dibatalkan, tidak ada yang diubah.');

            return self::SUCCESS;
        }

        foreach ($plan as [$item, $photos]) {
            $item->update(['photos' => $photos]);
        }
        $this->info('Selesai. '.count($plan).' kegiatan sekarang punya album foto.');

        return self::SUCCESS;
    }
}
