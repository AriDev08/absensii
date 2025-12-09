<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('jadwals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelas_id')->constrained('kelas')->onDelete('cascade');
            $table->string('hari', 20)->nullable();
            $table->unsignedInteger('periode')->nullable()->comment('Nomor jam ke (1,2,3...)');
            $table->enum('jenis', ['pelajaran','istirahat','pulang'])->default('pelajaran')->comment('Tipe slot');
            $table->string('mata_pelajaran', 191)->nullable();
            $table->foreignId('guru_id')->nullable()->constrained('users')->nullOnDelete();
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->index(['kelas_id','periode']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('jadwals');
    }
};
