<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prevention_threshold_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('threshold_id')->constrained('prevention_thresholds')->restrictOnDelete();
            $table->string('area_key', 255);
            $table->timestamp('window_start');
            $table->timestamp('window_end');
            $table->unsignedInteger('incident_count');
            $table->unsignedInteger('threshold_count');
            $table->unsignedInteger('window_minutes');
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();

            $table->index(['area_key', 'created_at'], 'prevention_threshold_alerts_area_key_created_at_index');
            $table->index(['acknowledged_at', 'created_at'], 'prevention_threshold_alerts_acknowledged_at_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prevention_threshold_alerts');
    }
};
