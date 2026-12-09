<?php

namespace Tests\Feature;

use App\Models\Potential;
use Database\Seeders\VillageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PotentialCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VillageSeeder::class);
    }

    public function test_alamat_spesifik_dan_deskripsi_tidak_berulang(): void
    {
        $items = Potential::all();
        $this->assertSame(0, $items->where('address', 'Desa Marga Mulya')->count());
        $this->assertSame($items->count(), $items->pluck('description')->unique()->count());
        $this->assertSame($items->count(), $items->pluck('address')->unique()->count());
    }

    public function test_halaman_potensi_menonjolkan_unggulan_sektor_dan_harga(): void
    {
        $featured = Potential::where('is_featured', true)->orderBy('name')->firstOrFail();

        $this->get('/potensi')->assertOk()
            ->assertSee('Unggulan Marga Mulya')
            ->assertSee('role="tablist"', false)
            ->assertSee($featured->name)
            ->assertSee('Jelajah per sektor')
            ->assertSee('196,4 ha sawah')            // angka sektor dari Data Desa
            ->assertSee('Data Desa</a> tahun 2025', false)
            ->assertSee('Beras Rp13.000–Rp15.000/kg') // harga tampil di kartu katalog
            ->assertSee(route('contact', ['kategori' => 'potensi']).'#kontribusi', false);
    }

    public function test_formulir_kontribusi_memilih_kategori_dari_tautan(): void
    {
        $this->get('/kontak?kategori=potensi')->assertOk()->assertSee('<option value="potensi" selected>', false);
    }

    public function test_perintah_rapikan_potensi_hanya_mengganti_teks_templat(): void
    {
        $tani = Potential::where('slug', 'kelompok-tani-marga-makmur')->firstOrFail();
        $tani->update(['address' => 'Desa Marga Mulya', 'price_range' => 'Gabah & beras: menyesuaikan musim',
            'description' => '<p>Teks.</p><p>Deskripsi ini merupakan <strong>data contoh</strong>.</p>']);
        $bambu = Potential::where('slug', 'anyaman-bambu-warga')->firstOrFail();
        $bambu->update(['address' => 'Alamat yang sudah diisi admin']);

        $this->artisan('desa:rapikan-potensi', ['--force' => true])->assertSuccessful();

        $tani->refresh();
        $this->assertStringContainsString('RT 03/RW 04', $tani->address);
        $this->assertSame('Beras Rp13.000–Rp15.000/kg', $tani->price_range);
        $this->assertStringNotContainsString('data contoh', $tani->description);
        $this->assertSame('Alamat yang sudah diisi admin', $bambu->fresh()->address);
    }
}
