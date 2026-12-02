<?php

namespace App\Observers;

use App\Models\RescheduleRequest;
use App\Models\Notification;
use App\Models\User;
use Exception;

class RescheduleRequestObserver
{
    /**
     * Handle the RescheduleRequest "created" event.
     */
    public function created(RescheduleRequest $reschedule): void
    {
        try {
            $schedule = $reschedule->schedule ?? $reschedule->installationSchedule;
            if (!$schedule) return;

            $order = $schedule->order;
            if (!$order) return;
            $clientName = $order->client->rmu_name ?? 'Pelanggan';
            $dateStr = $reschedule->requested_date ? $reschedule->requested_date->format('d-m-Y') : '';

            if ($reschedule->requested_by === 'CLIENT') {
                $admins = User::admins()->get();

                foreach ($admins as $admin) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'notification_type_id' => 9,
                        'json_value' => (string) $schedule->id,
                        'title' => 'Pengajuan Reschedule Masuk!',
                        'message' => "Klien $clientName mengajukan perubahan jadwal pemasangan ke tanggal $dateStr.",
                        'is_read' => false,
                    ]);
                }

                if ($schedule->assigned_to_user_id) {
                    Notification::create([
                        'user_id' => $schedule->assigned_to_user_id,
                        'notification_type_id' => 9,
                        'json_value' => (string) $schedule->id,
                        'title' => 'Klien Mengajukan Reschedule',
                        'message' => "Klien $clientName mengajukan reschedule pemasangan ke tanggal $dateStr.",
                        'is_read' => false,
                    ]);
                }
            } else {
                if ($order->client && $order->client->user_id) {
                    Notification::create([
                        'user_id' => $order->client->user_id,
                        'notification_type_id' => 9,
                        'json_value' => (string) $schedule->id,
                        'title' => 'Pengajuan Jadwal Ulang',
                        'message' => "Jadwal pemasangan Anda diusulkan untuk diubah ke tanggal $dateStr.",
                        'is_read' => false,
                    ]);
                }
            }
        } catch (Exception $e) {
            logger()->error('Gagal memproses reschedule created: ' . $e->getMessage());
        }
    }

    /**
     * Handle the RescheduleRequest "updated" event.
     */
    public function updated(RescheduleRequest $reschedule): void
    {
        try {
            if ($reschedule->isDirty('status')) {
                $schedule = $reschedule->schedule ?? $reschedule->installationSchedule;
                if (!$schedule) return;

                $order = $schedule->order;
                if (!$order) return;
                $clientUserId = $order->client ? $order->client->user_id : null;
                $dateStr = $reschedule->requested_date ? $reschedule->requested_date->format('d-m-Y') : '';

                if ($clientUserId) {
                    Notification::create([
                        'user_id' => $clientUserId,
                        'notification_type_id' => 9,
                        'json_value' => (string) $schedule->id,
                        'title' => "Reschedule Jadwal " . ($reschedule->status === 'APPROVED' ? 'Disetujui' : 'Reschedule Kembali'),
                        'message' => "Pengajuan perubahan jadwal pemasangan Anda ke tanggal $dateStr telah " . ($reschedule->status === 'APPROVED' ? 'disetujui' : 'di-reschedule kembali') . ".",
                        'is_read' => false,
                    ]);
                }

                if ($schedule->assigned_to_user_id) {
                    Notification::create([
                        'user_id' => $schedule->assigned_to_user_id,
                        'notification_type_id' => 9,
                        'json_value' => (string) $schedule->id,
                        'title' => "Reschedule Jadwal " . ($reschedule->status === 'APPROVED' ? 'Disetujui' : 'Reschedule Kembali'),
                        'message' => "Jadwal pemasangan di lokasi klien telah " . ($reschedule->status === 'APPROVED' ? 'disetujui' : 'di-reschedule kembali') . " ke tanggal $dateStr.",
                        'is_read' => false,
                    ]);
                }

                $admins = User::admins()->get();

                $statusLabel = $reschedule->status === 'APPROVED' ? 'Disetujui' : 'Reschedule Kembali';
                $clientName = $order->client->rmu_name ?? 'Pelanggan';

                foreach ($admins as $admin) {
                    Notification::create([
                        'user_id' => $admin->id,
                        'notification_type_id' => 9,
                        'json_value' => (string) $schedule->id,
                        'title' => "Reschedule Jadwal $statusLabel",
                        'message' => "Pengajuan perubahan jadwal pemasangan untuk klien $clientName ke tanggal $dateStr statusnya menjadi: $statusLabel.",
                        'is_read' => false,
                    ]);
                }
            }
        } catch (Exception $e) {
            logger()->error('Gagal memproses reschedule updated: ' . $e->getMessage());
        }
    }
}
