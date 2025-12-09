<?php
// database/migrations/2025_01_01_000000_create_kelas_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('kelas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kelas');
            // Enum X / XI / XII — nullable supaya kompatibel untuk data awal
            $table->enum('angkatan', ['X','XI','XII'])->nullable()->index();
            $table->string('singkatan')->nullable()->index();
            $table->foreignId('jurusan_id')->nullable()->constrained('jurusan')->nullOnDelete();
            $table->timestamps();
            
        });
    }

    public function down()
    {
        Schema::dropIfExists('kelas');
    }
};
