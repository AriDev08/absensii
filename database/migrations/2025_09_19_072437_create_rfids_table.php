<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up()
    {
        Schema::create('rfid', function (Blueprint $table) {
            $table->id();
            $table->string('nokartu')->nullable();
            $table->timestamps();
        });

        // insert default row agar mudah dipakai Rfid::first()
        DB::table('rfid')->insert([
            'nokartu' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down()
    {
        Schema::dropIfExists('rfid');
    }
};
