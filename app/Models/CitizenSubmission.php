<?php

namespace App\Models;

use App\Models\Concerns\HasTrackingCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenSubmission extends Model
{
    use HasTrackingCode;

    public const TRACKING_PREFIX = 'LD';

    /** Jenis laporan. Kunci lama (potensi, kegiatan, infrastruktur, lingkungan, lainnya) tetap dipakai agar data lama sah. */
    public const CATEGORIES = [
        'lingkungan' => 'Masalah lingkungan',
        'infrastruktur' => 'Jalan & fasilitas umum',
        'layanan' => 'Layanan & administrasi desa',
        'aspirasi' => 'Pertanyaan, saran & aspirasi',
        'lainnya' => 'Laporan lainnya',
        'kegiatan' => 'Artikel kegiatan warga',
        'potensi' => 'Artikel potensi & UMKM',
    ];

    /** Kategori berupa artikel: hasil tindak lanjutnya adalah berita yang terbit di website. */
    public const ARTICLE_CATEGORIES = ['kegiatan', 'potensi'];

    public const STATUSES = [
        'pending' => 'Menunggu diperiksa',
        'process' => 'Sedang ditindaklanjuti',
        'approved' => 'Selesai / disetujui',
        'rejected' => 'Tidak dapat ditindaklanjuti',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime', 'latitude' => 'float', 'longitude' => 'float'];
    }

    public function publishedPost(): BelongsTo
    {
        return $this->belongsTo(InformationPost::class, 'published_post_id');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? $this->category;
    }

    /** Berita hasil kontribusi yang benar-benar sudah tampil di website (bukan draf atau terjadwal). */
    public function livePost(): ?InformationPost
    {
        return $this->published_post_id ? InformationPost::published()->find($this->published_post_id) : null;
    }

    public function isArticle(): bool
    {
        return in_array($this->category, self::ARTICLE_CATEGORIES, true);
    }

    /** @return array{0: string, 1: string} [label, nada] ringkasan untuk hasil cek kode */
    public function trackingHeadline(): array
    {
        return match (true) {
            $this->status === 'pending' => ['Menunggu diperiksa', 'wait'],
            $this->status === 'process' => ['Sedang ditindaklanjuti', 'wait'],
            $this->status === 'rejected' => [$this->isArticle() ? 'Tidak diterbitkan' : 'Tidak dapat ditindaklanjuti', 'stop'],
            ! $this->isArticle() => ['Selesai ditindaklanjuti', 'done'],
            $this->livePost() !== null => ['Sudah terbit', 'done'],
            default => ['Disetujui, segera terbit', 'wait'],
        };
    }

    /**
     * Tiga tahap yang dilihat warga: kirim & dapat kode → admin memeriksa dan menindaklanjuti → hasil tindak lanjut.
     * state: done | current | upcoming | stopped.
     *
     * @return list<array{label: string, state: string, date?: mixed, url?: string, note?: string}>
     */
    public function trackingSteps(): array
    {
        $steps = [['label' => 'Laporan dikirim, kode diterima', 'state' => 'done', 'date' => $this->created_at]];
        $checked = in_array($this->status, ['approved', 'rejected'], true);
        $steps[] = ['label' => 'Admin memeriksa dan menindaklanjuti', 'state' => $checked ? 'done' : 'current',
            'date' => $checked ? $this->reviewed_at : null,
            'note' => $this->status === 'pending' ? 'Menunggu diperiksa' : ($this->status === 'process' ? 'Sedang ditindaklanjuti' : null)];

        if ($this->isArticle()) {
            $post = $this->livePost();
            $steps[] = match (true) {
                $this->status === 'rejected' => ['label' => 'Tidak diterbitkan', 'state' => 'stopped', 'date' => $this->reviewed_at],
                $post !== null => ['label' => 'Terbit di halaman Berita', 'state' => 'done', 'date' => $post->published_at, 'url' => $post->url()],
                $this->status === 'approved' => ['label' => 'Sedang disiapkan untuk terbit', 'state' => 'current'],
                default => ['label' => 'Terbit di halaman Berita', 'state' => 'upcoming'],
            };

            return $steps;
        }

        $steps[] = match ($this->status) {
            'approved' => ['label' => 'Hasil tindak lanjut tersedia', 'state' => 'done', 'date' => $this->reviewed_at],
            'rejected' => ['label' => 'Tidak dapat ditindaklanjuti', 'state' => 'stopped', 'date' => $this->reviewed_at],
            default => ['label' => 'Hasil tindak lanjut', 'state' => 'upcoming'],
        };

        return $steps;
    }

    public function trackingTitle(): string
    {
        return $this->title;
    }

    public function trackingReply(): ?string
    {
        return filled($this->public_reply) ? $this->public_reply : null;
    }
}
