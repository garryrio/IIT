<?php

use App\Support\Tracking;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pelacakan kiriman warga: kode pelacakan untuk kontribusi & pesan, balasan petugas yang
 * terlihat oleh pengirim (terpisah dari catatan internal admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('citizen_submissions', function (Blueprint $table) {
            $table->string('tracking_code', 12)->nullable()->unique();
            $table->text('public_reply')->nullable();
        });
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->string('tracking_code', 12)->nullable()->unique();
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
        });

        // Kiriman lama ikut mendapat kode agar bisa dicari admin.
        foreach (['citizen_submissions' => 'KW', 'contact_messages' => 'PS'] as $table => $prefix) {
            DB::table($table)->whereNull('tracking_code')->orderBy('id')->pluck('id')->each(function ($id) use ($table, $prefix) {
                do {
                    $code = Tracking::generate($prefix);
                } while (DB::table($table)->where('tracking_code', $code)->exists());
                DB::table($table)->where('id', $id)->update(['tracking_code' => $code]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('citizen_submissions', function (Blueprint $table) {
            $table->dropUnique(['tracking_code']);
            $table->dropColumn(['tracking_code', 'public_reply']);
        });
        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropUnique(['tracking_code']);
            $table->dropColumn(['tracking_code', 'reply', 'replied_at']);
        });
    }
};
