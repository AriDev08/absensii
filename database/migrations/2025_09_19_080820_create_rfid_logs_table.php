<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRfidLogsTable extends Migration
{
    public function up()
    {
        Schema::create('rfid_logs', function (Blueprint $table) {
            $table->id();
            $table->string('nokartu')->index();
            $table->unsignedBigInteger('siswa_id')->nullable()->index();
            $table->string('source')->nullable(); // e.g. 'reader', 'web'
            $table->string('ip')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('meta')->nullable(); // any extra info
            $table->timestamps();

            $table->foreign('siswa_id')->references('id')->on('siswas')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::dropIfExists('rfid_logs');
    }
}
