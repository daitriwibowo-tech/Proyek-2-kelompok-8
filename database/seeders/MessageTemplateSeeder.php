<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class MessageTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        MessageTemplate::truncate();
        Schema::enableForeignKeyConstraints();

        $templates = [
            // Status: diterima
            [
                'id' => 1,
                'status' => 'diterima',
                'message' => 'Baik komplain anda sudah kami terima dan akan kami proses',
            ],
            [
                'id' => 2,
                'status' => 'diterima',
                'message' => 'Laporan keluhan Anda sudah masuk ke antrean pemeliharaan rutin kami',
            ],

            // Status: diproses
            [
                'id' => 3,
                'status' => 'diproses',
                'message' => 'Komplain anda sedang ditangani',
            ],
            [
                'id' => 4,
                'status' => 'diproses',
                'message' => 'Tim teknisi kami sedang menuju ke lokasi RMU Anda',
            ],

            // Status: selesai
            [
                'id' => 5,
                'status' => 'selesai',
                'message' => 'Komplain anda telah selesai, silahkan cek kembali',
            ],
            [
                'id' => 6,
                'status' => 'selesai',
                'message' => 'Penggantian modul sensor selesai dilakukan, sistem sudah normal kembali',
            ],

            // Status: perlu jadwal
            [
                'id' => 7,
                'status' => 'perlu jadwal',
                'message' => 'Laporan Anda memerlukan penjadwalan kunjungan teknisi lapangan',
            ],
            [
                'id' => 8,
                'status' => 'perlu jadwal',
                'message' => 'Penjadwalan instalasi/perbaikan modul sedang diproses, tim kami akan segera menghubungi Anda',
            ],
        ];

        foreach ($templates as $tmpl) {
            MessageTemplate::create($tmpl);
        }
    }
}
