<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_tip_status_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tip_id')->constrained('community_tips')->restrictOnDelete();
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();

            $table->index(['tip_id', 'occurred_at'], 'community_tip_status_histories_tip_id_occurred_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_tip_status_histories');
    }
};
