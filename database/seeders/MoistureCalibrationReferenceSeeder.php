<?php

namespace Database\Seeders;

use App\Models\KategoriKedalamanGabah;
use App\Models\KategoriRentangKadarAir;
use Illuminate\Database\Seeder;

class MoistureCalibrationReferenceSeeder extends Seeder
{
    /**
     * Seed reference lookup tables for the 5-stage exponential moisture calibration model.
     */
    public function run(): void
    {
        $depths = [
            ['meter' => 0.30],
            ['meter' => 0.47],
        ];

        foreach ($depths as $depth) {
            KategoriKedalamanGabah::updateOrCreate(
                ['meter' => $depth['meter']],
                $depth
            );
        }

        $ranges = [
            ['keterangan' => 'rendah', 'awal' => 11.00, 'akhir' => 12.00],
            ['keterangan' => 'ideal', 'awal' => 12.00, 'akhir' => 14.00],
            ['keterangan' => 'post dry', 'awal' => 13.00, 'akhir' => 14.00],
            ['keterangan' => 'pre dry', 'awal' => 15.00, 'akhir' => 22.00],
            ['keterangan' => 'tinggi', 'awal' => 25.00, 'akhir' => 36.00],
        ];

        foreach ($ranges as $range) {
            KategoriRentangKadarAir::updateOrCreate(
                ['keterangan' => $range['keterangan']],
                $range
            );
        }
    }
}
