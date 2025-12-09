<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            if (! Schema::hasColumn('absensis', 'check_in_time')) {
                $table->timestamp('check_in_time')->nullable()->after('jam');
            }
            if (! Schema::hasColumn('absensis', 'check_in_lat')) {
                $table->double('check_in_lat', 10, 7)->nullable()->after('check_in_time');
            }
            if (! Schema::hasColumn('absensis', 'check_in_lng')) {
                $table->double('check_in_lng', 10, 7)->nullable()->after('check_in_lat');
            }
            if (! Schema::hasColumn('absensis', 'check_in_accuracy')) {
                $table->float('check_in_accuracy')->nullable()->after('check_in_lng');
            }

            if (! Schema::hasColumn('absensis', 'check_out_time')) {
                $table->timestamp('check_out_time')->nullable()->after('check_in_accuracy');
            }
            if (! Schema::hasColumn('absensis', 'check_out_lat')) {
                $table->double('check_out_lat', 10, 7)->nullable()->after('check_out_time');
            }
            if (! Schema::hasColumn('absensis', 'check_out_lng')) {
                $table->double('check_out_lng', 10, 7)->nullable()->after('check_out_lat');
            }
            if (! Schema::hasColumn('absensis', 'check_out_accuracy')) {
                $table->float('check_out_accuracy')->nullable()->after('check_out_lng');
            }

            if (! Schema::hasColumn('absensis', 'reason')) {
                $table->text('reason')->nullable()->after('status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('absensis', function (Blueprint $table) {
            foreach ([
                'check_in_time','check_in_lat','check_in_lng','check_in_accuracy',
                'check_out_time','check_out_lat','check_out_lng','check_out_accuracy','reason'
            ] as $c) {
                if (Schema::hasColumn('absensis', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
