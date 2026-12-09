<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gunshot_sensors', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 255);
            $table->string('area_key', 255);
            $table->decimal('latitude', total: 10, places: 7);
            $table->decimal('longitude', total: 10, places: 7);
            $table->string('status', 30)->default('active');
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->string('api_key_prefix', 32)->unique('gunshot_sensors_api_key_prefix_unique');
            $table->string('api_key_hash', 64);
            $table->timestamps();

            $table->index(['area_key', 'status'], 'gunshot_sensors_area_key_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gunshot_sensors');
    }
};
