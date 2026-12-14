<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('grain_types', function (Blueprint $table): void {
            $table->decimal('bulk_density', 8, 2)
                ->nullable()
                ->default(524.00)
                ->after('name');
        });

        $knownDensities = [
            'IR64' => 525.00,
            'PB42' => 520.00,
            'Ciherang' => 515.00,
            'Mekongga' => 515.00,
            'Cisokan' => 535.00,
        ];

        foreach ($knownDensities as $name => $density) {
            DB::table('grain_types')
                ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                ->update(['bulk_density' => $density]);
        }

        DB::table('grain_types')
            ->whereNull('bulk_density')
            ->update(['bulk_density' => 524.00]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('grain_types', function (Blueprint $table): void {
            $table->dropColumn('bulk_density');
        });
    }
};
