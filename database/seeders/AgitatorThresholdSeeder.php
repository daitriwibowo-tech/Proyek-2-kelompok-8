<?php

namespace Database\Seeders;

use App\Models\AgitatorThreshold;
use App\Models\OperationType;
use Illuminate\Database\Seeder;

class AgitatorThresholdSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get or default to '>' operation
        $operation = OperationType::where('symbol', '>')->first() ?? OperationType::first();

        if ($operation) {
            // Single data constraint: update first or create
            $threshold = AgitatorThreshold::first();
            if ($threshold) {
                $threshold->update([
                    'operation_type_id' => $operation->id,
                    'threshold_value' => 50.0,
                ]);
            } else {
                AgitatorThreshold::create([
                    'operation_type_id' => $operation->id,
                    'threshold_value' => 50.0,
                ]);
            }
        }
    }
}
