<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Order;
use App\Models\Notification;
use Carbon\Carbon;

class CancelExpiredOrders extends Command
{
    protected $signature = 'orders:cancel-expired';
    protected $description = 'Batalkan pesanan yang belum dibayar lebih dari 12 jam';

    public function handle()
    {
        $this->info('Memulai pengecekan pesanan kadaluarsa...');

        $expiredOrders = Order::whereIn('status', ['pending', 'Menunggu'])
            ->where('created_at', '<', Carbon::now()->subHours(12))
            ->get();

        $this->info('Ditemukan ' . $expiredOrders->count() . ' pesanan kadaluarsa.');

        foreach ($expiredOrders as $order) {
            $order->status = 'Dibatalkan';
            $order->save();

            if ($order->client && $order->client->user_id) {
                Notification::create([
                    'user_id'              => $order->client->user_id,
                    'notification_type_id' => 7,
                    'title'                => 'Pesanan Dibatalkan Otomatis',
                    'message'              => "Pesanan {$order->order_number} dibatalkan karena tidak melakukan pembayaran dalam 12 jam.",
                    'is_read'              => false,
                ]);
            }

            $this->info("✅ Pesanan {$order->order_number} dibatalkan otomatis.");
        }

        $this->info('Proses selesai.');
    }
}