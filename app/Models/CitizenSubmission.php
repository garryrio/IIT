<?php

namespace App\Models;

use App\Models\Concerns\HasTrackingCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenSubmission extends Model
{
    use HasTrackingCode;

    public const TRACKING_PREFIX = 'KW';

    public const CATEGORIES = [
        'potensi' => 'Potensi lokal',
        'kegiatan' => 'Kegiatan masyarakat',
        'infrastruktur' => 'Infrastruktur',
        'lingkungan' => 'Lingkungan',
        'lainnya' => 'Informasi lainnya',
    ];

    public const STATUSES = ['pending' => 'Menunggu verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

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

    /** @return array{0: string, 1: string} [label, nada] ringkasan untuk halaman cek status */
    public function trackingHeadline(): array
    {
        return match (true) {
            $this->status === 'pending' => ['Menunggu pemeriksaan', 'wait'],
            $this->status === 'rejected' => ['Tidak disetujui', 'stop'],
            $this->livePost() !== null => ['Sudah terbit', 'done'],
            default => ['Disetujui', 'done'],
        };
    }

    /**
     * Tahapan yang dilihat warga. state: done | current | upcoming | stopped.
     *
     * @return list<array{label: string, state: string, date?: mixed, url?: string}>
     */
    public function trackingSteps(): array
    {
        $steps = [['label' => 'Kiriman diterima', 'state' => 'done', 'date' => $this->created_at]];

        if ($this->status === 'pending') {
            return [...$steps,
                ['label' => 'Menunggu pemeriksaan admin', 'state' => 'current'],
                ['label' => 'Keputusan moderasi', 'state' => 'upcoming'],
                ['label' => 'Terbit di website', 'state' => 'upcoming'],
            ];
        }

        $steps[] = ['label' => 'Diperiksa admin', 'state' => 'done', 'date' => $this->reviewed_at];
        if ($this->status === 'rejected') {
            return [...$steps, ['label' => 'Tidak disetujui untuk dipublikasikan', 'state' => 'stopped', 'date' => $this->reviewed_at]];
        }

        $steps[] = ['label' => 'Disetujui', 'state' => 'done', 'date' => $this->reviewed_at];
        $post = $this->livePost();

        return [...$steps, match (true) {
            $post !== null => ['label' => 'Sudah terbit di website', 'state' => 'done', 'date' => $post->published_at, 'url' => $post->url()],
            $this->published_post_id !== null => ['label' => 'Sedang disiapkan untuk terbit', 'state' => 'current'],
            default => ['label' => 'Menunggu diterbitkan admin', 'state' => 'current'],
        }];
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
