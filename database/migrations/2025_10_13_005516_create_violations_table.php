<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateViolationsTable extends Migration
{
    public function up()
    {
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siswa_id')->constrained('siswas')->onDelete('cascade');
            $table->foreignId('rule_id')->constrained('rules')->onDelete('restrict');
            $table->integer('points'); // snapshot of rule points saat pencatatan
            $table->unsignedBigInteger('reported_by')->nullable(); // user id yg mencatat (opsional)
            $table->string('reported_name')->nullable(); // jika user tidak tersedia
            $table->text('notes')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('violations');
    }
}
