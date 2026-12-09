<?php

namespace App\Models;

use App\Models\Concerns\HasTrackingCode;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    use HasTrackingCode;

    public const TRACKING_PREFIX = 'PS';

    public const STATUSES = ['unread' => 'Belum dibaca', 'read' => 'Sudah dibaca', 'archived' => 'Selesai (arsip)'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['replied_at' => 'datetime'];
    }

    /** @return array{0: string, 1: string} [label, nada] ringkasan untuk halaman cek status */
    public function trackingHeadline(): array
    {
        return match (true) {
            $this->status === 'archived' => ['Selesai', 'done'],
            filled($this->reply) => ['Sudah dibalas', 'done'],
            $this->status === 'read' => ['Sedang ditindaklanjuti', 'wait'],
            default => ['Menunggu dibaca', 'wait'],
        };
    }

    /** @return list<array{label: string, state: string, date?: mixed}> */
    public function trackingSteps(): array
    {
        $read = $this->status !== 'unread';
        $replied = filled($this->reply);
        $done = $this->status === 'archived';

        return [
            ['label' => 'Pesan diterima', 'state' => 'done', 'date' => $this->created_at],
            ['label' => $read ? 'Dibaca petugas' : 'Menunggu dibaca petugas', 'state' => $read ? 'done' : 'current'],
            ['label' => $replied ? 'Dibalas petugas' : 'Balasan petugas', 'state' => $replied ? 'done' : ($read && ! $done ? 'current' : 'upcoming'), 'date' => $this->replied_at],
            ['label' => 'Selesai', 'state' => $done ? 'done' : 'upcoming'],
        ];
    }

    public function trackingTitle(): string
    {
        return $this->subject;
    }

    public function trackingReply(): ?string
    {
        return filled($this->reply) ? $this->reply : null;
    }
}
