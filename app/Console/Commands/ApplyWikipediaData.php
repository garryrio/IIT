<?php

namespace App\Console\Commands;

use App\Models\Official;
use App\Models\SiteSetting;
use App\Models\StatCategory;
use App\Models\VillageProfile;
use App\Models\VillageStatistic;
use Database\Seeders\VillageSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Menyamakan basis data yang sudah berjalan dengan angka artikel Wikipedia desa
 * (penduduk 7.542 jiwa, 25 RT / 5 RW, luas 536 ha, kepala desa Abu Bakar, mayoritas nelayan).
 * Aman dijalankan berulang: hanya baris yang nilainya berbeda yang diubah.
 */
class ApplyWikipediaData extends Command
{
    protected $signature = 'desa:data-wikipedia {--force : Terapkan tanpa konfirmasi}';

    protected $description = 'Perbarui statistik, profil, dan perangkat desa sesuai artikel Wikipedia Marga Mulya, Mauk';

    /** Jabatan yang tidak dihitung sebagai 6 aparat desa menurut Wikipedia, sehingga disembunyikan. */
    private const HIDDEN_POSITIONS = ['Kepala Dusun I', 'Kepala Dusun II'];

    public function handle(): int
    {
        $db = config('database.connections.'.config('database.default').'.database');
        $this->line('Basis data: '.$db);
        if (! $this->option('force') && ! $this->confirm('Terapkan angka Wikipedia ke basis data "'.$db.'"?')) {
            $this->warn('Dibatalkan, tidak ada yang diubah.');

            return self::FAILURE;
        }

        $counts = DB::transaction(fn () => [
            'statistik' => $this->statistics(),
            'profil' => $this->profile(),
            'perangkat' => $this->officials(),
            'catatan footer' => $this->notice(),
        ]);

        $this->table(['Bagian', 'Baris diubah'], collect($counts)->map(fn ($n, $k) => [$k, $n])->values()->all());

        return self::SUCCESS;
    }

    private function statistics(): int
    {
        $changed = 0;
        foreach (VillageSeeder::wikipediaStats() as $row) {
            [$cat, $ind, $val, $unit, $year, $chart, $order] = $row;
            $stat = VillageStatistic::firstOrNew(['category' => $cat, 'indicator' => $ind, 'year' => $year]);
            if (! $stat->exists) {
                $stat->fill(['unit' => $unit, 'chart_type' => $chart, 'display_order' => $order,
                    'is_highlight' => $row[7] ?? false, 'is_published' => true]);
            }
            $stat->value = $val;
            $stat->source = VillageSeeder::sourceFor($cat);
            if ($stat->isDirty()) {
                $stat->save();
                $changed++;
            }
            StatCategory::firstOrCreate(['name' => $cat], ['display_order' => StatCategory::max('display_order') + 1]);
        }

        return $changed;
    }

    private function profile(): int
    {
        $profile = VillageProfile::first();
        if (! $profile) {
            return 0;
        }
        $profile->fill(['area_hectare' => VillageSeeder::AREA_HA, 'rw_count' => VillageSeeder::RW, 'rt_count' => VillageSeeder::RT,
            'description' => VillageSeeder::PROFILE_DESCRIPTION, 'geography_notes' => VillageSeeder::GEOGRAPHY_NOTES]);
        $dirty = $profile->isDirty();
        $profile->save();

        return (int) $dirty;
    }

    private function officials(): int
    {
        $n = Official::where('position', 'Kepala Desa')->where('name', '!=', VillageSeeder::HEAD_OF_VILLAGE)
            ->update(['name' => VillageSeeder::HEAD_OF_VILLAGE]);

        return $n + Official::whereIn('position', self::HIDDEN_POSITIONS)->where('status', 'published')->update(['status' => 'draft']);
    }

    private function notice(): int
    {
        return SiteSetting::where('demo_notice', VillageSeeder::OLD_DEMO_NOTICE)->update(['demo_notice' => VillageSeeder::DEMO_NOTICE]);
    }
}
