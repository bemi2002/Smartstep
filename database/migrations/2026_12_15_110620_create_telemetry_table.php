<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telemetry', function (Blueprint $table) {
            $table->id();

            $table->foreignId('session_id')
                ->constrained('gait_sessions')
                ->cascadeOnDelete();

            $table->foreignId('device_id')
                ->constrained('devices')
                ->cascadeOnDelete();

            $table->timestamp('recorded_at')->index();

            // Pressure sensor readings
            $table->float('fsr_heel')->nullable();
            $table->float('fsr_toe')->nullable();
            $table->float('fsr_met1')->nullable();
            $table->float('fsr_met5')->nullable();

            // MPU6050 accelerometer
            $table->float('ax')->nullable();
            $table->float('ay')->nullable();
            $table->float('az')->nullable();

            // MPU6050 gyroscope
            $table->float('gx')->nullable();
            $table->float('gy')->nullable();
            $table->float('gz')->nullable();

            // Health and device information
            $table->unsignedSmallInteger('hr')->nullable();
            $table->float('skin_temp_c')->nullable();
            $table->unsignedTinyInteger('battery_pct')->nullable();

            $table->timestamps();

            $table->index(['session_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telemetry');
    }
};