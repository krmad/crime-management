<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cases', function (Blueprint $table): void {
            $table->string('area_key', 255)->nullable()->after('location');
        });

        $normalizeArea = static function (?string $area): ?string {
            if ($area === null) {
                return null;
            }

            $normalized = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $area)));

            return $normalized === '' ? null : $normalized;
        };

        DB::table('cases')
            ->select(['id', 'location'])
            ->chunkById(500, function ($cases) use ($normalizeArea): void {
                foreach ($cases as $case) {
                    DB::table('cases')
                        ->where('id', $case->id)
                        ->update(['area_key' => $normalizeArea($case->location)]);
                }
            });

        Schema::table('cases', function (Blueprint $table): void {
            $table->index('area_key', 'cases_area_key_index');
        });
    }

    public function down(): void
    {
        Schema::table('cases', function (Blueprint $table): void {
            $table->dropIndex('cases_area_key_index');
            $table->dropColumn('area_key');
        });
    }
};
