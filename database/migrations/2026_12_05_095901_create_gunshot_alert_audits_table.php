<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gunshot_alert_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('alert_id')->constrained('gunshot_alerts')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->timestamp('created_at');

            $table->index(['alert_id', 'created_at'], 'gunshot_alert_audits_alert_id_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gunshot_alert_audits');
    }
};
