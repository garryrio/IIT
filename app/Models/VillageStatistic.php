<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class VillageStatistic extends Model
{
    public const CHART_TYPES = [
        'bar' => 'Batang',
        'horizontal' => 'Batang horizontal',
        'donut' => 'Donat',
        'line' => 'Garis (tren antar tahun)',
        'cards' => 'Kartu angka',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['value' => 'float', 'is_published' => 'boolean', 'is_highlight' => 'boolean', 'year' => 'integer'];
    }

    public function scopePublished(Builder $q): Builder
    {
        return $q->where('is_published', true);
    }

    /** Format angka Indonesia tanpa nol desimal yang tidak perlu: 6842 → "6.842", 196.4 → "196,4", 21.55 → "21,55". */
    public static function format(float $v): string
    {
        if (floor($v) == $v) {
            return number_format($v, 0, ',', '.');
        }

        return rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ',');
    }

    public function formattedValue(): string
    {
        return self::format($this->value);
    }
}
