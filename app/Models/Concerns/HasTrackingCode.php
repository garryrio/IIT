<?php

namespace App\Models\Concerns;

use App\Support\Tracking;

/**
 * Memberi kode pelacakan unik saat kiriman dibuat. Model wajib mendefinisikan konstanta TRACKING_PREFIX
 * dan method trackingSteps() / trackingHeadline() yang dipakai halaman cek status.
 */
trait HasTrackingCode
{
    public static function bootHasTrackingCode(): void
    {
        static::creating(function (self $model) {
            if (blank($model->tracking_code)) {
                do {
                    $code = Tracking::generate(static::TRACKING_PREFIX);
                } while (static::where('tracking_code', $code)->exists());
                $model->tracking_code = $code;
            }
        });
    }

    public function trackingUrl(): string
    {
        return route('contact', ['kode' => $this->tracking_code]).'#cek-status';
    }
}
