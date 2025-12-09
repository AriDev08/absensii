<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipes', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('mode')->default(1)->comment('1=masuk,2=pulang');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tipes');
    }
};
