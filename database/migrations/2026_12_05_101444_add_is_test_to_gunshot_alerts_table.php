<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('gunshot_alerts', function (Blueprint $table) {
            $table->boolean('is_test')->default(false)->after('linked_case_id');
            $table->index(
                ['status', 'is_primary', 'low_confidence'],
                'gunshot_alerts_dashboard_index',
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gunshot_alerts', function (Blueprint $table) {
            $table->dropIndex('gunshot_alerts_dashboard_index');
            $table->dropColumn('is_test');
        });
    }
};
