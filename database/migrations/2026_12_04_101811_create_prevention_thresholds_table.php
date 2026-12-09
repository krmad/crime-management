<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prevention_thresholds', function (Blueprint $table): void {
            $table->id();
            $table->string('area_key', 255)->unique('prevention_thresholds_area_key_unique');
            $table->unsignedInteger('window_minutes');
            $table->unsignedInteger('incident_count');
            $table->unsignedInteger('cooldown_minutes')->default(60);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'window_minutes'], 'prevention_thresholds_active_window_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prevention_thresholds');
    }
};
