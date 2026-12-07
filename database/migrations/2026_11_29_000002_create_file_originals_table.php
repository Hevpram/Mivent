<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Nama asli berkas yang diunggah (path tersimpan => original_name), agar kartu berkas,
 * judul viewer, dan unduhan memakai nama file asli lengkap dengan ekstensinya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_originals', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->string('original_name', 200);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('file_originals');
    }
};
