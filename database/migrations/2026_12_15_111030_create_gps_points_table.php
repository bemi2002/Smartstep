<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gps_points', function (Blueprint $table) {
            $table->id();

            $table->foreignId('session_id')
                ->constrained('gait_sessions')
                ->cascadeOnDelete();

            $table->timestamp('recorded_at')->index();

            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);

            $table->float('speed_mps')->nullable();
            $table->float('hdop')->nullable();

            $table->timestamps();

            $table->index(['session_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_points');
    }
};