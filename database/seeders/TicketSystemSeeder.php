<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\MessageTemplate;
use App\Models\TicketCategory;
use App\Models\TicketSubCategory;
use App\Models\TicketClient;
use App\Models\TicketClientDetail;
use App\Models\RepairSchedule;
use App\Models\RepairScheduleHistory;
use App\Models\TechnicianRepairAssigment;
use App\Models\RepairPhotos;
use App\Models\PostSparepartUse;

class TicketSystemSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Message Templates (ID 1 - 4)
        $messageTemplates = [
            [
                'id' => 1,
                'status' => 'diterima',
                'message' => 'Baik komplain anda sudah kami terima dan akan kami proses',
            ],
            [
                'id' => 2,
                'status' => 'diproses',
                'message' => 'Komplain anda sedang ditangani',
            ],
            [
                'id' => 3,
                'status' => 'selesai',
                'message' => 'Komplain anda telah selesai, silahkan cek kembali',
            ],
            [
                'id' => 4,
                'status' => 'perlu jadwal',
                'message' => 'Setelah proses pengecekan diputuskan teknisi perlu hadir ke tempat. Silahkan ajukan jadwal perbaikan',
            ],
        ];

        foreach ($messageTemplates as $tmpl) {
            MessageTemplate::updateOrCreate(['id' => $tmpl['id']], $tmpl);
        }

        // 2. Ticket Categories & Sub-Categories
        $categoriesData = [
            [
                'id' => 1,
                'description' => 'penyajian data',
                'is_active' => true,
                'subs' => [
                    ['id' => 1, 'description' => 'aplikasi mobile'],
                    ['id' => 2, 'description' => 'aplikasi web'],
                    ['id' => 3, 'description' => 'perangkat SPR'],
                    ['id' => 4, 'description' => 'perangkat SPHA'],
                ],
            ],
            [
                'id' => 2,
                'description' => 'konektivitas',
                'is_active' => true,
                'subs' => [
                    ['id' => 5, 'description' => 'aplikasi mobile'],
                    ['id' => 6, 'description' => 'aplikasi web'],
                    ['id' => 7, 'description' => 'perangkat SPR'],
                    ['id' => 8, 'description' => 'perangkat SPHA'],
                ],
            ],
            [
                'id' => 3,
                'description' => 'kerusakan fisik',
                'is_active' => true,
                'subs' => [
                    ['id' => 9, 'description' => 'perangkat SPR'],
                    ['id' => 10, 'description' => 'perangkat SPHA'],
                ],
            ],
            [
                'id' => 4,
                'description' => 'pembayaran',
                'is_active' => true,
                'subs' => [
                    ['id' => 11, 'description' => 'token'],
                    ['id' => 12, 'description' => 'perangkat SPR'],
                    ['id' => 13, 'description' => 'perangkat SPHA'],
                ],
            ],
        ];

        foreach ($categoriesData as $catData) {
            $cat = TicketCategory::updateOrCreate(
                ['id' => $catData['id']],
                ['description' => $catData['description'], 'is_active' => $catData['is_active']]
            );

            foreach ($catData['subs'] as $subData) {
                TicketSubCategory::updateOrCreate(
                    ['id' => $subData['id']],
                    [
                        'ticket_category_id' => $cat->id,
                        'description' => $subData['description'],
                    ]
                );
            }
        }

        // 3. Sampel Data Awal untuk ticket_clients & ticket_client_details
        $ticketClient = TicketClient::updateOrCreate(
            ['id' => 1],
            [
                'client_id' => 1,
                'ticket_number' => 'TCK-20260721-0001',
            ]
        );

        $ticketDetail = TicketClientDetail::updateOrCreate(
            ['id' => 1],
            [
                'ticket_client_id' => $ticketClient->id,
                'ticket_sub_category_id' => 3, // Perangkat SPR pada penyajian data
                'description' => 'Layar indikator perangkat SPR mati dan tidak menampilkan grafik data dengan benar.',
            ]
        );

        // Record awal solving: komplain diterima (Template ID 1)
        DB::table('ticket_solvings')->updateOrInsert(
            ['id' => 1],
            [
                'ticket_client_detail_id' => $ticketDetail->id,
                'message_template_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        // 4. Sampel Data Awal untuk repair_schedules, histories, assignments, photos, post_sparepart_uses
        $repairSchedule = RepairSchedule::updateOrCreate(
            ['id' => 1],
            [
                'ticket_client_id' => $ticketClient->id,
                'scheduled_date' => null, // Belum diisi (menunggu pengajuan Klien)
                'status' => 'SCHEDULED',
                'note' => 'Menunggu Klien mengajukan tanggal kunjungan teknisi.',
            ]
        );

        $scheduleHistory = RepairScheduleHistory::updateOrCreate(
            ['id' => 1],
            [
                'repair_schedule_id' => $repairSchedule->id,
                'old_status' => null,
                'new_status' => 'SCHEDULED',
                'changed_by' => 1,
            ]
        );

        TechnicianRepairAssigment::updateOrCreate(
            ['id' => 1],
            [
                'repair_schedule_id' => $repairSchedule->id,
                'technician_id' => 2,
                'date' => '2026-07-21',
            ]
        );

        RepairPhotos::updateOrCreate(
            ['id' => 1],
            [
                'repair_schedule_history_id' => $scheduleHistory->id,
                'technician_id' => 2,
                'path' => 'photos/repairs/sample_inspection.jpg',
            ]
        );

        PostSparepartUse::updateOrCreate(
            ['id' => 1],
            [
                'ticket_client_id' => $ticketClient->id,
                'product_id' => 1,
                'qty' => 1,
            ]
        );

        // Reset PostgreSQL sequence jika menggunakan pgsql
        if (DB::getDriverName() === 'pgsql') {
            foreach (['ticket_categories', 'ticket_sub_categories', 'ticket_clients', 'ticket_client_details', 'message_templates', 'ticket_solvings', 'repair_schedules', 'repair_schedule_histories', 'technician_repair_assignments', 'repair_photos', 'post_sparepart_uses'] as $table) {
                try {
                    DB::statement("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE((SELECT MAX(id) FROM {$table}), 1));");
                } catch (\Exception $e) {}
            }
        }

        $this->command->info('TicketSystemSeeder berhasil dijalankan!');
    }
}
