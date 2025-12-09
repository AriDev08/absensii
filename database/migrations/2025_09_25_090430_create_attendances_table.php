<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAttendancesTable extends Migration
{
    public function up()
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();

            // foreign key ke tabel siswas
            $table->foreignId('siswa_id')->constrained('siswas')->onDelete('cascade');

            // satu row per tanggal per siswa
            $table->date('date')->index();

            $table->timestamp('check_in_time')->nullable();
            $table->decimal('check_in_lat', 10, 7)->nullable();
            $table->decimal('check_in_lng', 10, 7)->nullable();
            $table->decimal('check_in_accuracy', 8, 2)->nullable();

            $table->timestamp('check_out_time')->nullable();
            $table->decimal('check_out_lat', 10, 7)->nullable();
            $table->decimal('check_out_lng', 10, 7)->nullable();
            $table->decimal('check_out_accuracy', 8, 2)->nullable();

            $table->string('status')->nullable(); // Hadir, Izin, Sakit
            $table->text('reason')->nullable();
            $table->string('location_name')->nullable();

            $table->timestamps();

            $table->unique(['siswa_id','date']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('attendances');
    }
}
