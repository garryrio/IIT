<?php

namespace Tests\Feature;

use App\Models\CitizenSubmission;
use App\Models\ContactMessage;
use App\Models\Household;
use App\Models\User;
use Database\Seeders\VillageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Warga dapat mengikuti kiriman mereka sampai selesai: kode pelacakan, status moderasi, balasan petugas, status terbit. */
class ParticipationTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(VillageSeeder::class);
    }

    private function admin(): User
    {
        return User::create(['name' => 'Admin Uji', 'email' => 'uji@margamulya.test', 'password' => 'rahasia-uji-123', 'is_admin' => true]);
    }

    private function contribute(string $category = 'lingkungan'): CitizenSubmission
    {
        $this->post('/kontak/kontribusi', [
            '_ts' => time() - 10, 'submitter_name' => 'Bu Sari Pengirim', 'contact' => '0812-0000-1111',
            'category' => $category, 'title' => 'Lampu jalan padam', 'description' => 'Lampu jalan di gang RT 02 padam sejak seminggu terakhir.',
        ])->assertRedirect()->assertSessionHas('tracking_code');

        return CitizenSubmission::where('title', 'Lampu jalan padam')->firstOrFail();
    }

    public function test_kontribusi_mendapat_kode_pelacakan_yang_langsung_ditampilkan(): void
    {
        $res = $this->followingRedirects()->post('/kontak/kontribusi', [
            '_ts' => time() - 10, 'submitter_name' => 'Pak Dodi', 'category' => 'kegiatan',
            'title' => 'Kerja bakti RW 05', 'description' => 'Kerja bakti membersihkan selokan hari Minggu pagi.',
        ]);

        $s = CitizenSubmission::where('title', 'Kerja bakti RW 05')->firstOrFail();
        $this->assertMatchesRegularExpression('/^LD-[A-HJ-NP-Z2-9]{6}$/', $s->tracking_code);
        $res->assertOk()->assertSee($s->tracking_code);
    }

    public function test_cek_status_menampilkan_tahap_dan_balasan_tanpa_data_pribadi(): void
    {
        $s = $this->contribute();

        $this->get('/kontak?kode='.$s->tracking_code)->assertOk()
            ->assertSee('Lampu jalan padam')->assertSee('Menunggu diperiksa')->assertSee('Admin memeriksa dan menindaklanjuti')
            ->assertDontSee('Bu Sari Pengirim')->assertDontSee('0812-0000-1111');

        $this->actingAs($this->admin());
        $this->patch('/admin/kontribusi/'.$s->id, [
            'status' => 'approved',
            'admin_notes' => 'Catatan internal tidak untuk warga',
            'public_reply' => 'Terima kasih, petugas sudah dijadwalkan memperbaiki lampu.',
        ])->assertRedirect();

        // Kode boleh diketik huruf kecil dan tanpa tanda hubung
        $this->get('/kontak?kode='.strtolower(str_replace('-', '', $s->tracking_code)))->assertOk()
            ->assertSee('Selesai ditindaklanjuti')->assertSee('Hasil tindak lanjut petugas')->assertSee('petugas sudah dijadwalkan memperbaiki lampu')
            ->assertDontSee('Catatan internal tidak untuk warga');
    }

    public function test_status_terbit_hanya_ditautkan_setelah_berita_benar_benar_terbit(): void
    {
        $s = $this->contribute('kegiatan');
        $this->actingAs($this->admin());
        $this->patch('/admin/kontribusi/'.$s->id, ['status' => 'approved'])->assertRedirect();
        $this->post('/admin/kontribusi/'.$s->id.'/jadikan-berita')->assertRedirect();
        $post = $s->fresh()->publishedPost;

        $this->get('/kontak?kode='.$s->tracking_code)->assertOk()
            ->assertSee('Sedang disiapkan untuk terbit')->assertDontSee($post->url(), false);

        $post->update(['status' => 'published', 'published_at' => now()->subMinute()]);
        $this->get('/kontak?kode='.$s->tracking_code)->assertOk()
            ->assertSee('Sudah terbit')->assertSee('Baca artikelnya')->assertSee($post->url(), false);
    }

    public function test_kode_tidak_terdaftar_atau_tidak_valid_tidak_menampilkan_kiriman_apa_pun(): void
    {
        $s = $this->contribute();

        $this->get('/kontak?kode=KW-ZZZZZZ')->assertOk()
            ->assertSee('Kode pelacakan tidak ditemukan')->assertDontSee('Lampu jalan padam');
        $this->get('/kontak?kode='.urlencode('<script>alert(1)</script>'))->assertOk()
            ->assertSee('Format kode tidak dikenali')->assertDontSee('<script>alert(1)</script>', false);
        $this->assertNotNull($s->tracking_code);
    }

    public function test_laporan_sedang_ditindaklanjuti_tampil_di_tahap_kedua(): void
    {
        $s = $this->contribute('aspirasi');
        $this->actingAs($this->admin());
        $this->patch('/admin/kontribusi/'.$s->id, ['status' => 'process'])->assertRedirect()->assertSessionHasNoErrors();

        $this->get('/kontak?kode='.$s->tracking_code)->assertOk()
            ->assertSee('Sedang ditindaklanjuti')->assertSee('Hasil laporan Anda');
    }

    public function test_form_pesan_lama_dihapus_tetapi_kode_ps_lama_tetap_bisa_dicek(): void
    {
        $this->post('/kontak/pesan', ['_ts' => time() - 10, 'name' => 'X', 'contact' => 'x@example.com', 'subject' => 'Y', 'message' => 'Pesan lama sekali'])
            ->assertNotFound();
        $this->get('/kontak')->assertOk()->assertSee('Laporkan Desa')->assertDontSee('Kirim pesan');

        $m = ContactMessage::create(['name' => 'Warga Penanya', 'contact' => 'warga@example.com', 'subject' => 'Jadwal posyandu',
            'message' => 'Kapan jadwal posyandu bulan depan?', 'status' => 'archived', 'reply' => 'Posyandu RW 03 buka tanggal 5.', 'replied_at' => now()]);
        $this->get('/kontak?kode='.$m->tracking_code)->assertOk()
            ->assertSee('Posyandu RW 03 buka tanggal 5')->assertDontSee('warga@example.com');
    }

    public function test_admin_dapat_mencari_kiriman_dengan_kode_pelacakan(): void
    {
        $s = $this->contribute();
        $this->actingAs($this->admin());
        $this->get('/admin/kontribusi?q='.$s->tracking_code)->assertOk()->assertSee('Lampu jalan padam');
        $this->get('/admin/kontribusi/'.$s->id)->assertOk()->assertSee($s->tracking_code);
    }

    public function test_data_contoh_sudah_memiliki_kode_pelacakan(): void
    {
        $this->assertSame(0, CitizenSubmission::whereNull('tracking_code')->count());
        $this->assertSame(0, ContactMessage::whereNull('tracking_code')->count());
    }

    public function test_isian_rupiah_cms_menerima_titik_pemisah_ribuan(): void
    {
        $this->actingAs($this->admin());
        $this->post('/admin/kelola/data-kk', [
            'household_code' => 'KK-UJI-01', 'head_name' => 'Kepala Uji', 'rw' => 2, 'rt' => 3,
            'members_count' => 4, 'dependents_count' => 1, 'monthly_income' => '2.500.000',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $kk = Household::where('household_code', 'KK-UJI-01')->firstOrFail();
        $this->assertSame(2_500_000, (int) $kk->monthly_income);

        // Formulir ubah menampilkan nominal yang sudah berpemisah ribuan
        $this->get('/admin/kelola/data-kk/'.$kk->id)->assertOk()->assertSee('value="2.500.000"', false);
    }
}
