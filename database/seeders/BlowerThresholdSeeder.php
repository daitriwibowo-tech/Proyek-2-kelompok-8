<?php

namespace Database\Seeders;

use App\Models\BlowerThreshold;
use App\Models\OperationType;
use Illuminate\Database\Seeder;

class BlowerThresholdSeeder extends Seeder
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
            $threshold = BlowerThreshold::first();
            if ($threshold) {
                $threshold->update([
                    'operation_type_id' => $operation->id,
                    'threshold_value' => 60.0,
                ]);
            } else {
                BlowerThreshold::create([
                    'operation_type_id' => $operation->id,
                    'threshold_value' => 60.0,
                ]);
            }
        }
    }
}
