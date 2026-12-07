<?php

use App\Models\Skp;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menyesuaikan tabel skp dengan SK Rektor Universitas Udayana No. 1205/UN14/HK/2026.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skp', function (Blueprint $table) {
            $table->string('bidang', 100)->nullable()->after('id');
            $table->unsignedInteger('poin_max')->nullable()->after('poin_skp');
        });

        Skp::syncReferensi2026();
    }

    public function down(): void
    {
        Schema::table('skp', function (Blueprint $table) {
            $table->dropColumn(['bidang', 'poin_max']);
        });
    }
};
