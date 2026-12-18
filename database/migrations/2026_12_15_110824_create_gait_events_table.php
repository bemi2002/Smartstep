<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gait_events', function (Blueprint $table) {
            $table->id();

            $table->foreignId('session_id')
                ->constrained('gait_sessions')
                ->cascadeOnDelete();

            $table->foreignId('device_id')
                ->nullable()
                ->constrained('devices')
                ->nullOnDelete();

            $table->string('type')->index();

            $table->timestamp('started_at')->index();

            $table->unsignedInteger('duration_ms')->nullable();

            $table->json('payload')->nullable();

            $table->timestamps();

            $table->index(['session_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gait_events');
    }
};