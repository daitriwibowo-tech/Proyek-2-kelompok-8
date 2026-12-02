<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\Notification;
use App\Models\User;
use App\Models\InstallationSchedule;
use App\Events\TaskUpdatedEvent;
use App\Events\NewOrderEvent;
use App\Mail\InstallationGuideMail;
use Illuminate\Support\Facades\Mail;
use App\Services\FcmService;
use Exception;

class OrderObserver
{
    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        try {
            // Notifikasi untuk semua Admin & Super Admin
            $admins = User::admins()->get();

            foreach ($admins as $admin) {
                Notification::create([
                    'user_id' => $admin->id,
                    'notification_type_id' => 1,
                    'title' => 'Pesanan Baru Masuk!',
                    'message' => 'Terdapat pesanan baru #' . $order->order_number . ' senilai Rp ' . number_format($order->total_price, 0, ',', '.'),
                    'is_read' => false,
                ]);
            }
        } catch (Exception $e) {
            logger()->error('Gagal membuat notifikasi pesanan baru: ' . $e->getMessage());
        }
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        try {
            if ($order->wasChanged('status') && $order->status === 'paid') {
                \App\Services\OrderTokenService::processTokenBonus($order);

                if (str_starts_with($order->order_number, 'IOT-')) {
                    $address = $order->client ? $order->client->addresses()->where('is_default', true)->first() : null;
                    if ($address) {
                        $cityName = strtolower(trim($address->city_name ?? ''));
                        $isIndramayu = ($cityName === 'indramayu');

                        if ($isIndramayu) {
                            $installationDate = $order->installation_date ?? null;
                            InstallationSchedule::syncSchedulesForOrder($order, $installationDate);
                            
                            $schedule = InstallationSchedule::where('order_id', $order->id)->orderBy('id', 'asc')->first();
                            $newStatus = ($schedule && $schedule->scheduled_date) ? 'SCHEDULED' : 'PENDING_SCHEDULE';

                            if ($schedule) {
                                InstallationSchedule::where('order_id', $order->id)->update([
                                    'status' => $newStatus,
                                ]);
                                $schedule->refresh();
                            }

                            $admins = User::admins()->get();

                            $scheduledDateStr = ($schedule && $schedule->scheduled_date)
                                ? (\Carbon\Carbon::parse($schedule->scheduled_date)->format('Y-m-d'))
                                : null;
                            $notifMessage = $newStatus === 'SCHEDULED'
                                ? "Order baru {$order->order_number} telah lunas. Jadwal pemasangan diatur klien pada {$scheduledDateStr}. Silakan tunjuk teknisi."
                                : "Order baru {$order->order_number} telah lunas. Silakan atur jadwal pemasangan.";

                            foreach ($admins as $admin) {
                                Notification::create([
                                    'user_id' => $admin->id,
                                    'notification_type_id' => 8,
                                    'json_value' => json_encode([
                                        'screen' => 'TaskDetailScreen',
                                        'taskId' => $schedule ? (string) $schedule->id : null,
                                        'event' => 'NEW_TASK_PAID'
                                    ]),
                                    'title' => 'Pembayaran Order Sukses!',
                                    'message' => $notifMessage,
                                    'is_read' => false,
                                ]);
                            }

                            try {
                                broadcast(new TaskUpdatedEvent($schedule))->toOthers();
                                broadcast(new NewOrderEvent($schedule))->toOthers();
                            } catch (Exception $e) {
                                logger()->error("Gagal melakukan broadcast event realtime: " . $e->getMessage());
                            }
                        } else {
                            Notification::create([
                                'user_id' => $order->client->user_id ?? 1,
                                'notification_type_id' => 4, // Tipe pesanan
                                'title' => 'Pembayaran Berhasil & Panduan Mandiri Terkirim',
                                'message' => "Pembayaran order {$order->order_number} lunas. Modul Panduan Pemasangan Mandiri telah dikirim ke email Anda.",
                                'is_read' => false,
                            ]);
                        }
                    }
                }
            }
        } catch (Exception $e) {
            logger()->error('Error di OrderObserver@updated: ' . $e->getMessage());
        }
    }
}
