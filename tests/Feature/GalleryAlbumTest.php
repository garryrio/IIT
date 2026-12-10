<?php

namespace Tests\Feature;

use App\Models\GalleryItem;
use App\Models\Media;
use App\Models\User;
use Database\Seeders\VillageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class GalleryAlbumTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VillageSeeder::class);
        $this->actingAs(User::create(['name' => 'Admin Uji', 'email' => 'uji@margamulya.test', 'password' => 'rahasia-uji-123', 'is_admin' => true]));
    }

    /** PNG 1×1 sungguhan (tanpa ekstensi GD). */
    private function png(string $name): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'png');
        file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    private function base(): array
    {
        return ['title' => 'Kerja bakti saluran', 'alt_text' => 'Warga membersihkan saluran air', 'category' => 'kegiatan', 'status' => 'published'];
    }

    public function test_admin_menambah_dan_mengurangi_foto_album(): void
    {
        $this->get('/admin/kelola/galeri/baru')->assertOk()->assertSee('imagesField', false)->assertSee('name="photos_files[]"', false);

        $this->post('/admin/kelola/galeri', $this->base() + [
            'image_url_file' => $this->png('sampul.png'),
            'photos_files' => [$this->png('satu.png'), $this->png('dua.png')],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $item = GalleryItem::where('title', 'Kerja bakti saluran')->firstOrFail();
        $this->assertCount(2, $item->photos);
        $this->assertCount(3, $item->allImages());

        $this->get('/galeri')->assertOk()->assertSee('3 foto');

        // Pertahankan foto pertama, buang foto kedua, tambah satu foto baru.
        [$keep, $drop] = $item->photos;
        $this->put('/admin/kelola/galeri/'.$item->id, $this->base() + [
            'photos_keep' => [$keep, '/media/999999/bukan-milik-data-ini.png'],
            'photos_files' => [$this->png('tiga.png')],
        ])->assertSessionHasNoErrors();

        $item->refresh();
        $this->assertCount(2, $item->photos);
        $this->assertSame($keep, $item->photos[0]);
        $this->assertNotContains($drop, $item->photos);
        $this->assertNotContains('/media/999999/bukan-milik-data-ini.png', $item->photos);
        $this->assertFalse(Media::whereKey((int) explode('/', $drop)[2])->exists(), 'Foto yang dibuang ikut terhapus dari penyimpanan');
    }

    public function test_batas_jumlah_foto_album(): void
    {
        $this->post('/admin/kelola/galeri', $this->base() + [
            'image_url_file' => $this->png('sampul.png'),
            'photos_files' => array_map(fn ($i) => $this->png("f$i.png"), range(1, 7)),
        ])->assertSessionHasErrors('photos_files');
    }

    public function test_foto_tunggal_tidak_menampilkan_penanda_album(): void
    {
        $single = GalleryItem::where('title', 'Musyawarah desa')->firstOrFail();
        $this->assertCount(1, $single->allImages());
        $this->get('/galeri')->assertOk()->assertSee('3 foto'); // contoh album dari seeder
    }

    public function test_ganti_ilustrasi_hanya_mengganti_gambar_contoh(): void
    {
        $contoh = GalleryItem::where('title', 'Musyawarah desa')->firstOrFail();
        $contoh->update(['image_url' => '/images/seed/musyawarah.svg', 'photos' => ['/images/seed/lapangan.svg', '/media/5/milik-admin.jpg']]);
        $unggahan = GalleryItem::where('title', 'Posyandu Melati')->firstOrFail();
        $unggahan->update(['image_url' => '/media/9/foto-asli.jpg']);

        $this->artisan('desa:ganti-ilustrasi', ['--force' => true])->assertSuccessful();

        $this->assertSame('/images/foto/musyawarah.webp', $contoh->fresh()->image_url);
        $this->assertSame(['/images/foto/lapangan.webp', '/media/5/milik-admin.jpg'], $contoh->fresh()->photos);
        $this->assertSame('/media/9/foto-asli.jpg', $unggahan->fresh()->image_url);
        $this->assertFileExists(public_path('images/foto/musyawarah.webp'));
        $this->get('/galeri')->assertOk()->assertSee('Sumber & lisensi foto ilustrasi');
    }
}
