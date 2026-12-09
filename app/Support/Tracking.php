<?php

namespace App\Support;

use App\Models\CitizenSubmission;
use App\Models\ContactMessage;
use Illuminate\Database\Eloquent\Model;

/**
 * Kode pelacakan kiriman warga, mis. KW-7K3QPX (kontribusi) atau PS-M4TQ2B (pesan/aspirasi).
 * Huruf dan angka yang mudah tertukar (0/O, 1/I/L) tidak dipakai agar kode mudah dibacakan lewat telepon.
 */
class Tracking
{
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    /** @var array<string, class-string<Model>> */
    public const TYPES = ['KW' => CitizenSubmission::class, 'PS' => ContactMessage::class];

    public static function generate(string $prefix): string
    {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $prefix.'-'.$code;
    }

    /** Kode baku dari ketikan warga (boleh huruf kecil, berspasi, atau tanpa tanda hubung); null bila bukan format kode. */
    public static function normalize(?string $input): ?string
    {
        $clean = strtoupper((string) preg_replace('/[\s\-]+/', '', (string) $input));

        return preg_match('/^(KW|PS)([A-Z0-9]{6})$/', $clean, $m) ? $m[1].'-'.$m[2] : null;
    }

    public static function find(string $code): CitizenSubmission|ContactMessage|null
    {
        $class = self::TYPES[substr($code, 0, 2)] ?? null;

        return $class ? $class::where('tracking_code', $code)->first() : null;
    }
}
