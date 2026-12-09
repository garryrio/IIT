<?php

namespace App\Console\Commands;

use App\Models\Potential;
use Database\Seeders\VillageSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Merapikan katalog potensi yang masih memakai teks templat data contoh: alamat "Desa Marga Mulya",
 * deskripsi yang berulang di setiap usaha, dan harga yang tidak menyebut angka.
 * Isian yang sudah diubah admin lewat CMS tidak disentuh.
 */
class TidyPotentials extends Command
{
    protected $signature = 'desa:rapikan-potensi {--force : Terapkan tanpa konfirmasi}';

    protected $description = 'Ganti alamat umum, deskripsi templat, dan harga samar pada potensi contoh dengan teks spesifik per usaha';

    /** Penanda deskripsi templat lama yang sama di semua potensi. */
    private const TEMPLATE_MARK = 'merupakan <strong>data contoh</strong>';

    /** Isian lama yang samar (nilai bawaan data contoh sebelumnya). */
    private const VAGUE = [
        'address' => ['Desa Marga Mulya'],
        'owner_or_manager' => ['BUMDes (contoh)'],
        'price_range' => ['Gabah & beras: menyesuaikan musim', 'Sesuai paket pelatihan', 'Sesuai harga jenis sampah', 'Bervariasi'],
    ];

    public function handle(): int
    {
        $plan = [];
        foreach (VillageSeeder::potentialRows() as $row) {
            $potential = Potential::where('slug', Str::slug($row['name']))->first();
            if (! $potential) {
                continue;
            }
            $new = ['address' => $row['address'], 'owner_or_manager' => $row['owner'], 'price_range' => $row['price']];
            $changes = [];
            foreach (self::VAGUE as $field => $vague) {
                if (in_array(trim((string) $potential->{$field}), $vague, true)) {
                    $changes[$field] = $new[$field];
                }
            }
            if (str_contains((string) $potential->description, self::TEMPLATE_MARK)) {
                $changes['description'] = $row['description'];
            }
            if ($changes) {
                $plan[] = [$potential, $changes];
            }
        }

        if (! $plan) {
            $this->info('Tidak ada potensi yang perlu dirapikan.');

            return self::SUCCESS;
        }

        $this->table(['Potensi', 'Isian yang diperbarui'], array_map(fn ($p) => [$p[0]->name, implode(', ', array_keys($p[1]))], $plan));
        if (! $this->option('force') && ! $this->confirm('Terapkan perubahan di atas ke basis data "'.config('database.connections.'.config('database.default').'.database').'"?')) {
            $this->warn('Dibatalkan, tidak ada yang diubah.');

            return self::FAILURE;
        }

        foreach ($plan as [$potential, $changes]) {
            $potential->update($changes);
        }
        $this->info(count($plan).' potensi diperbarui.');

        return self::SUCCESS;
    }
}
