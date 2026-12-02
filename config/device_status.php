<?php

/*
|--------------------------------------------------------------------------
| Konfigurasi Auto Status IoT (RMU Monitor)
|--------------------------------------------------------------------------
|
| Berisi "beberapa konfigurasi" yang menentukan KAPAN status IotPartner
| diubah otomatis dari 'on' -> 'off'. Cukup ubah file ini (tanpa sentuh
| service/command) untuk mengaktifkan / menonaktifkan / mengatur ambang
| tiap aturan.
|
| Dipakai oleh: App\Services\DeviceStatusConfigService
|              App\Console\Commands\ApplyDeviceStatusConfig
|
*/

return [

    // Timeout heartbeat default (selaras dengan DeviceStatusService::TIMEOUT_SECONDS)
    'timeout_seconds' => (int) env('DEVICE_TIMEOUT_SECONDS', 5),

    // Aturan-aturan yang membuat device dipaksa OFF secara otomatis.
    // Aturan dievaluasi berurutan; aturan PERTAMA yang terpenuhi menang
    // dan dijadikan alasan (reason) di status log.
    'auto_off_rules' => [

        // 1) Device tidak mengirim heartbeat/data dalam N detik.
        'heartbeat_timeout' => [
            'enabled'         => true,
            'timeout_seconds' => (int) env('DEVICE_TIMEOUT_SECONDS', 5),
        ],

        // 2) Device idle (tidak ada data) selama N menit -> matikan.
        'idle_minutes' => [
            'enabled' => true,
            'minutes' => 30,
        ],

        // 3) Target pengeringan tercapai (moisture <= target dryer aktif).
        //    Mengikuti logika SensorDataService::completeDryer().
        'target_reached' => [
            'enabled'  => true,
            // fallback bila dryer tidak punya target_moisture sendiri
            'fallback_target_moisture' => 14.0,
        ],

        // 4) Suhu burner melewati ambang aman -> matikan (proteksi).
        'max_burner_temperature' => [
            'enabled' => false,
            'value'   => 80.0,
        ],

        // 5) Jadwal harian: matikan device di luar jam operasional.
        'schedule' => [
            'enabled'   => false,
            'off_after' => '22:00', // setelah jam ini -> off
            'on_before' => '05:00', // sebelum jam ini -> off
            'timezone'  => 'Asia/Jakarta',
        ],
    ],
];
