<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prevention_threshold_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('threshold_id')->nullable()->constrained('prevention_thresholds')->nullOnDelete();
            $table->string('area_key', 255);
            $table->string('action', 30);
            $table->json('changes')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['threshold_id', 'occurred_at'], 'prevention_threshold_audits_threshold_id_occurred_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prevention_threshold_audits');
    }
};
