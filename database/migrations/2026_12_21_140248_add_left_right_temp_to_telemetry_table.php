<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('telemetry', function (Blueprint $table) {
            $table->float('skin_temp_left_c')->nullable()->after('skin_temp_c');
            $table->float('skin_temp_right_c')->nullable()->after('skin_temp_left_c');
        });
    }

    public function down(): void
    {
        Schema::table('telemetry', function (Blueprint $table) {
            $table->dropColumn(['skin_temp_left_c', 'skin_temp_right_c']);
        });
    }
};