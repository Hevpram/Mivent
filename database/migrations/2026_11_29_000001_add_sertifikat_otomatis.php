<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('sertifikat_template')->nullable()->after('tahap');
            $table->unsignedTinyInteger('sertifikat_name_x')->default(50)->after('sertifikat_template');
            $table->unsignedTinyInteger('sertifikat_name_y')->default(55)->after('sertifikat_name_x');
        });

        Schema::table('sertifikat', function (Blueprint $table) {
            $table->timestamp('sent_at')->nullable()->after('file_sertif');
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['sertifikat_template', 'sertifikat_name_x', 'sertifikat_name_y']);
        });
        Schema::table('sertifikat', function (Blueprint $table) {
            $table->dropColumn('sent_at');
        });
    }
};
