<?php

namespace App\Console\Commands;

use App\Models\GalleryItem;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Mengganti gambar vektor bawaan data contoh (/images/seed/*.svg) dengan foto ilustrasi berlisensi bebas
 * (/images/foto/*.webp, bertanda "Ilustrasi"). Gambar yang sudah diunggah admin lewat CMS tidak disentuh.
 */
class SwapIllustrations extends Command
{
    protected $signature = 'desa:ganti-ilustrasi {--force : Terapkan tanpa konfirmasi}';

    protected $description = 'Ganti gambar vektor contoh dengan foto ilustrasi bertanda "Ilustrasi"';

    /** @var array<string, list<string>> tabel => kolom berisi satu URL gambar */
    private const COLUMNS = [
        'site_settings' => ['hero_image_url'],
        'village_profiles' => ['image_url'],
        'facilities' => ['image_url'],
        'potentials' => ['image_url'],
        'information_posts' => ['cover_image_url'],
        'gallery_items' => ['image_url'],
    ];

    public function handle(): int
    {
        $map = [];
        foreach (array_keys(config('photo_credits', [])) as $name) {
            $map['/images/seed/'.$name.'.svg'] = '/images/foto/'.$name.'.webp';
        }

        $plan = [];
        foreach (self::COLUMNS as $table => $columns) {
            foreach ($columns as $column) {
                $count = DB::table($table)->whereIn($column, array_keys($map))->count();
                if ($count) {
                    $plan[] = [$table, $column, $count];
                }
            }
        }
        $albums = GalleryItem::whereNotNull('photos')->get()
            ->filter(fn (GalleryItem $g) => array_intersect((array) $g->photos, array_keys($map)));
        if ($albums->isNotEmpty()) {
            $plan[] = ['gallery_items', 'photos (album)', $albums->count()];
        }

        if (! $plan) {
            $this->info('Tidak ada gambar contoh yang perlu diganti.');

            return self::SUCCESS;
        }

        $this->table(['Tabel', 'Kolom', 'Jumlah gambar'], $plan);
        if (! $this->option('force') && ! $this->confirm('Ganti gambar-gambar ini dengan foto ilustrasi?', true)) {
            $this->warn('Dibatalkan, tidak ada yang diubah.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($map, $albums) {
            foreach (self::COLUMNS as $table => $columns) {
                foreach ($columns as $column) {
                    foreach ($map as $old => $new) {
                        DB::table($table)->where($column, $old)->update([$column => $new]);
                    }
                }
            }
            foreach ($albums as $g) {
                $g->update(['photos' => array_map(fn ($url) => $map[$url] ?? $url, (array) $g->photos)]);
            }
        });
        $this->info('Selesai. Gambar contoh sudah diganti dengan foto ilustrasi.');

        return self::SUCCESS;
    }
}
