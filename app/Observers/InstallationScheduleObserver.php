<?php

namespace App\Observers;

use App\Models\InstallationSchedule;
use App\Models\Notification;
use App\Models\User;
use Exception;

class InstallationScheduleObserver
{
    /**
     * Handle the InstallationSchedule "saving" event.
     */
    public function saving(InstallationSchedule $schedule): void
    {
        // end_time column does not exist on installation_schedules table
    }

    /**
     * Handle the InstallationSchedule "updated" event.
     */
    public function updated(InstallationSchedule $schedule): void
    {
        try {
            if ($schedule->isDirty('status')) {
                $newStatus = $schedule->status;
                $order = $schedule->order;
                if (!$order) return;

                $clientName = $order->client->rmu_name ?? 'Pelanggan';
                $clientUserId = $order->client ? $order->client->user_id : null;

                // Ambil daftar admin & super admin
                $admins = User::admins()->get();

                if ($newStatus === 'ON_THE_WAY') {
                    if ($clientUserId) {
                        Notification::create([
                            'user_id' => $clientUserId,
                            'notification_type_id' => 8,
                            'json_value' => (string) $schedule->id,
                            'title' => 'Teknisi Sedang Berangkat!',
                            'message' => 'Teknisi kami sedang dalam perjalanan menuju lokasi Anda untuk melakukan pemasangan.',
                            'is_read' => false,
                        ]);
                    }

                    foreach ($admins as $admin) {
                        Notification::create([
                            'user_id' => $admin->id,
                            'notification_type_id' => 8,
                            'json_value' => (string) $schedule->id,
                            'title' => 'Pemberangkatan Teknisi',
                            'message' => "Teknisi sedang berangkat ke lokasi klien $clientName.",
                            'is_read' => false,
                        ]);
                    }
                } elseif ($newStatus === 'ARRIVED') {
                    if ($clientUserId) {
                        Notification::create([
                            'user_id' => $clientUserId,
                            'notification_type_id' => 8,
                            'json_value' => (string) $schedule->id,
                            'title' => 'Teknisi Sampai di Lokasi!',
                            'message' => 'Teknisi kami telah tiba di lokasi Anda dan bersiap memulai pemasangan.',
                            'is_read' => false,
                        ]);
                    }

                    foreach ($admins as $admin) {
                        Notification::create([
                            'user_id' => $admin->id,
                            'notification_type_id' => 8,
                            'json_value' => (string) $schedule->id,
                            'title' => 'Teknisi Sampai di Lokasi',
                            'message' => "Teknisi telah sampai di lokasi klien $clientName.",
                            'is_read' => false,
                        ]);
                    }
                } elseif ($newStatus === 'COMPLETED') {
                    if ($clientUserId) {
                        Notification::create([
                            'user_id' => $clientUserId,
                            'notification_type_id' => 8,
                            'json_value' => (string) $schedule->id,
                            'title' => 'Pemasangan Alat Selesai!',
                            'message' => 'Pemasangan alat di lokasi Anda telah selesai dilakukan. Terima kasih.',
                            'is_read' => false,
                        ]);
                    }

                    foreach ($admins as $admin) {
                        Notification::create([
                            'user_id' => $admin->id,
                            'notification_type_id' => 8,
                            'json_value' => (string) $schedule->id,
                            'title' => 'Pemasangan Selesai',
                            'message' => "Pemasangan alat di lokasi klien $clientName telah selesai dikerjakan.",
                            'is_read' => false,
                        ]);
                    }
                }
            }
        } catch (Exception $e) {
            logger()->error('Gagal memproses notifikasi status schedule: ' . $e->getMessage());
        }
    }
}
