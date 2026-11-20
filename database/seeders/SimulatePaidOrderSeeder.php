<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Client;
use App\Models\User;
use App\Models\Order;
use App\Models\InstallationSchedule;
use App\Models\Notification;
use App\Models\OrderProductItem;
use App\Events\TaskUpdatedEvent;
use App\Events\NewOrderEvent;

class SimulatePaidOrderSeeder extends Seeder
{
    /**
     * Run the database seeds to simulate a new paid order.
     */
    public function run(): void
    {
        $client = Client::find(2);
        if (!$client) {
            $this->command->error("Klien tidak ditemukan! Silakan jalankan seeder utama (SriPintarSeeder) terlebih dahulu.");
            return;
        }

        $admin = User::whereHas('role', function ($q) {
            $q->where('role_name', 'admin');
        })->first();
        $adminId = $admin ? $admin->id : 1;

        // 5. Buat data Order 'pending' baru
        $orderNumber = 'IOT-' . date('YmdHis');
        $addressId = $client->addresses()->first()->id ?? 1;

        $order = Order::create([
            'order_number' => $orderNumber,
            'client_id' => $client->id,
            'address_id' => $addressId,
            'shipping_costs' => 60000,
            'total_price' => 710000, // 500000 + 150000 + 60000
            'status' => 'pending',
            'payment_method' => 'Midtrans Simulator',
            'notes' => 'Simulasi Pemasangan Multi Alat Baru.',
        ]);

        // Tambahkan items ke order_product_items
        OrderProductItem::create([
            'order_id' => $order->id,
            'product_id' => 1,
            'quantity' => 1,
            'sub_total' => 500000,
        ]);

        OrderProductItem::create([
            'order_id' => $order->id,
            'product_id' => 2,
            'quantity' => 1,
            'sub_total' => 150000,
        ]);

        // 6. Buat data Penugasan Awal (Schedules) berstatus 'PENDING_SCHEDULE' dengan tanggal terisi
        $scheduledDate = now()->addDays(3);
        $scheduledDateStr = $scheduledDate->format('Y-m-d');

        $schedule1 = InstallationSchedule::create([
            'order_id' => $order->id,
            'client_id' => $client->id,
            'scheduled_date' => $scheduledDateStr,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'status' => 'PENDING_SCHEDULE',
            'created_by' => $adminId,
        ]);

        // 7. Simulasikan perubahan status order ke paid (Lunas)
        // Ini akan memicu OrderObserver secara natural untuk merubah status schedule ke SCHEDULED & mengirim FCM Push Notif!
        $order->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        // 9. Broadcast event agar UI realtime terupdate otomatis via WebSocket (Pusher)
        try {
            // Refresh model schedule agar status terbaru terambil
            $schedule1->refresh();
            broadcast(new TaskUpdatedEvent($schedule1))->toOthers();
        } catch (\Exception $e) {
            $this->command->warn("Gagal melakukan broadcast event realtime: " . $e->getMessage());
        }

        $this->command->info("Simulasi Sukses (Alur Baru + FCM)!");
        $this->command->info("-> Nomor Order : $orderNumber");
        $this->command->info("-> Status Order: paid (Lunas & Memicu FCM)");
        $this->command->info("-> Jadwal Klien : $scheduledDateStr (09:00 - 11:00)");
        $this->command->info("-> Status Tugas: {$schedule1->status}");
        $this->command->info("-> ID Tugas    : {$schedule1->id}");
    }
}
