<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
     // database/migrations/2025_10_01_000000_create_sekolahs_table.php
Schema::create('sekolahs', function (Blueprint $table) {
    $table->id();
    $table->string('name');
    $table->string('school_name')->nullable();
    $table->text('address')->nullable();
    $table->double('latitude', 10, 7)->nullable();
    $table->double('longitude', 10, 7)->nullable();
    $table->integer('radius')->default(50);
    $table->string('wifi_ssid')->nullable();
    $table->text('wifi_password')->nullable();
    $table->timestamps();
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
