<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('community_tips', function (Blueprint $table): void {
            $table->id();
            $table->string('tracking_token', 64)->unique('community_tips_tracking_token_unique');
            $table->text('description');
            $table->string('location', 255);
            $table->string('area_key', 255);
            $table->text('contact')->nullable();
            $table->string('status', 30)->default('new');
            $table->timestamp('status_changed_at')->nullable();
            $table->timestamps();

            $table->index(['area_key', 'status'], 'community_tips_area_key_status_index');
            $table->index(['status', 'created_at'], 'community_tips_status_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_tips');
    }
};
