<?php

namespace App\Models;

use App\Models\Concerns\HasStatus;
use Illuminate\Database\Eloquent\Model;

class GalleryItem extends Model
{
    use HasStatus;

    public const CATEGORIES = [
        'kegiatan' => 'Kegiatan Warga',
        'pemerintahan' => 'Pemerintahan',
        'umkm' => 'UMKM',
        'lingkungan' => 'Lingkungan',
        'pembangunan' => 'Pembangunan',
        'fasilitas' => 'Fasilitas',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['event_date' => 'date', 'photos' => 'array'];
    }

    /** Batas foto tambahan per kegiatan (di luar foto utama). */
    public const MAX_PHOTOS = 12;

    /** Semua foto kegiatan: foto utama lalu foto tambahan. @return list<string> */
    public function allImages(): array
    {
        return array_values(array_filter([$this->image_url, ...($this->photos ?? [])]));
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }
}
