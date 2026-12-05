<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gunshot_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sensor_id')->constrained('gunshot_sensors')->restrictOnDelete();
            $table->timestamp('detected_at');
            $table->decimal('latitude', total: 10, places: 7);
            $table->decimal('longitude', total: 10, places: 7);
            $table->decimal('confidence', total: 4, places: 3);
            $table->string('audio_url', 2048)->nullable();
            $table->string('status', 30)->default('new');
            $table->uuid('dedup_group_id')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('low_confidence')->default(false);
            $table->foreignId('linked_case_id')->nullable()->constrained('cases')->nullOnDelete();
            $table->timestamps();

            $table->index(['sensor_id', 'detected_at'], 'gunshot_alerts_sensor_id_detected_at_index');
            $table->index(['detected_at', 'status'], 'gunshot_alerts_detected_at_status_index');
            $table->index('dedup_group_id', 'gunshot_alerts_dedup_group_id_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gunshot_alerts');
    }
};
