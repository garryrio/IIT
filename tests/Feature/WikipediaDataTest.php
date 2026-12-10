<?php

namespace Tests\Feature;

use App\Models\Official;
use App\Models\SiteSetting;
use App\Models\VillageProfile;
use App\Models\VillageStatistic;
use Database\Seeders\VillageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WikipediaDataTest extends TestCase
{
    use RefreshDatabase;

    private function stat(string $cat, string $ind, int $year = 2025): ?float
    {
        return VillageStatistic::where(compact('year') + ['category' => $cat, 'indicator' => $ind])->value('value');
    }

    public function test_seeder_memakai_angka_wikipedia(): void
    {
        $this->seed(VillageSeeder::class);

        $this->assertEquals(7542, $this->stat('Ringkasan Desa', 'Jumlah penduduk'));
        $this->assertEquals(3619 + 3923, $this->stat('Penduduk Menurut Jenis Kelamin', 'Laki-laki') + $this->stat('Penduduk Menurut Jenis Kelamin', 'Perempuan'));
        $this->assertEquals(536, VillageStatistic::where('category', 'Penggunaan Lahan')->sum('value'));
        $this->assertEquals(7542, VillageStatistic::where('category', 'Tingkat Pendidikan Penduduk')->sum('value'));
        $jobs = VillageStatistic::where(['category' => 'Mata Pencaharian Pokok', 'year' => 2025])->orderByDesc('value')->first();
        $this->assertSame('Nelayan', $jobs->indicator);
        $this->assertSame(Official::where('unit', 'Pemerintah Desa')->count(), 7); // kepala desa + 6 aparat

        $this->get('/')->assertOk()->assertSee('7.542');
        $this->get('/profil')->assertOk()->assertSee('Abu Bakar');
    }

    public function test_perintah_memperbarui_basis_data_lama(): void
    {
        $this->seed(VillageSeeder::class);
        VillageStatistic::where(['category' => 'Ringkasan Desa', 'indicator' => 'Jumlah penduduk', 'year' => 2025])->update(['value' => 6842]);
        VillageStatistic::where(['category' => 'Penggunaan Lahan', 'indicator' => 'Tambak'])->delete();
        VillageProfile::query()->update(['rt_count' => 24, 'rw_count' => 6, 'area_hectare' => 425.5]);
        Official::where('position', 'Kepala Desa')->update(['name' => 'Ahmad Suryadi']);
        Official::create(['name' => 'Joko', 'position' => 'Kepala Dusun I', 'unit' => 'Pemerintah Desa', 'status' => 'published', 'display_order' => 99]);
        SiteSetting::query()->update(['demo_notice' => VillageSeeder::OLD_DEMO_NOTICE]);

        $this->artisan('desa:data-wikipedia', ['--force' => true])->assertSuccessful();

        $this->assertEquals(7542, $this->stat('Ringkasan Desa', 'Jumlah penduduk'));
        $this->assertEquals(96.4, $this->stat('Penggunaan Lahan', 'Tambak'));
        $profile = VillageProfile::first();
        $this->assertSame([25, 5], [(int) $profile->rt_count, (int) $profile->rw_count]);
        $this->assertSame('Abu Bakar', Official::where('position', 'Kepala Desa')->value('name'));
        $this->assertSame('draft', Official::where('position', 'Kepala Dusun I')->value('status'));
        $this->assertSame(VillageSeeder::DEMO_NOTICE, SiteSetting::value('demo_notice'));

        // Dijalankan ulang tidak mengubah apa pun.
        $this->artisan('desa:data-wikipedia', ['--force' => true])->assertSuccessful();
    }
}
