<?php

namespace App\Console\Commands;

use App\Models\Address;
use App\Models\Client;
use App\Models\InstallationSchedule;
use App\Models\InstallationScheduleDetail;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\OrderProductItem;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SimulateInstallationCommand extends Command
{
    protected $signature = 'app:simulate-installation {quantity=10 : Jumlah alat IoT yang dibeli}';

    protected $description = 'Simulasi alur pembelian IoT alat oleh Klien (1 alamat), split jadwal, dan penyediaan detail hit API Postman';

    public function handle()
    {
        $quantity = (int) $this->argument('quantity');

        $this->info("=== MEMULAI SIMULASI PEMBELIAN ALAT IoT ({$quantity} UNIT) -- 1 ALAMAT ===");

        // 1. Ambil Client pertama
        $clientUser = User::whereHas('role', fn($q) => $q->where('role_name', 'client'))->first();
        if (!$clientUser || !$clientUser->client) {
            $this->error("Error: Client tidak ditemukan. Silakan jalankan seeder terlebih dahulu!");
            return 1;
        }
        $client = $clientUser->client;
        $this->line("Klien: {$clientUser->name} ({$client->rmu_name})");

        // 2. Pastikan client memiliki alamat default dengan kota Indramayu
        //    (OrderObserver hanya membuat InstallationSchedule jika kota = Indramayu)
        $address = Address::where('client_id', $client->id)
            ->where('is_default', true)
            ->first();

        if (!$address) {
            $address = Address::where('client_id', $client->id)->first();
        }

        if (!$address) {
            $address = Address::create([
                'client_id'     => $client->id,
                'label'         => 'RMU Utama',
                'city_name'     => 'Indramayu',
                'province_name' => 'Jawa Barat',
                'full_address'  => 'Jalan RMU Indramayu No. 45',
                'is_default'    => true,
            ]);
            $this->line("Alamat baru dibuat: {$address->full_address}, {$address->city_name}");
        } else {
            // Pastikan kota = Indramayu dan jadikan default
            $updates = [];
            if (strtolower(trim($address->city_name ?? '')) !== 'indramayu') {
                $updates['city_name'] = 'Indramayu';
            }
            if (!$address->is_default) {
                $updates['is_default'] = true;
            }
            if (!empty($updates)) {
                Address::where('id', $address->id)->update($updates);
                $address->refresh();
                $this->line("Alamat diperbarui: kota diset ke Indramayu & dijadikan default.");
            }
        }

        $this->line("Alamat (ID: {$address->id}): {$address->full_address}, {$address->city_name}");

        // 3. Ambil Product pertama
        $product = Product::first();
        if (!$product) {
            $this->error("Error: Produk tidak ditemukan. Silakan jalankan seeder!");
            return 1;
        }
        $this->line("Produk: {$product->name} (ID: {$product->id})");

        // 4. Buat Order -- seluruh quantity ke 1 alamat
        $installationDate = Carbon::today()->addDays(2)->toDateString();
        $order = Order::create([
            'order_number'      => 'IOT-SIM-' . time(),
            'client_id'         => $client->id,
            'total_price'       => $product->sell_price * $quantity,
            'installation_date' => $installationDate,
            'status'            => 'pending',
        ]);

        OrderProductItem::create([
            'order_id'  => $order->id,
            'product_id' => $product->id,
            'quantity'  => $quantity,
            'sub_total' => $product->sell_price * $quantity,
        ]);

        // 1 OrderDetail dengan 1 alamat -- seluruh quantity
        OrderDetail::create([
            'order_id'      => $order->id,
            'product_id'    => $product->id,
            'min_qty'       => 1,
            'quantity'      => $quantity,
            'weight'        => 500 * $quantity,
            'address_id'    => $address->id,
            'shipping_cost' => 15000,
            'device_name'   => "{$quantity} set SP-R",
        ]);

        $this->info("Step 1: Klien berhasil checkout order #{$order->order_number}");
        $this->line("- Tanggal Instalasi Awal : {$installationDate}");
        $this->line("- Total Harga            : Rp " . number_format($order->total_price, 0, ',', '.'));
        $this->line("- Distribusi Unit        : {$quantity} unit ke 1 alamat ({$address->full_address})");

        // 5. Simulasi Pembayaran Sukses -- triggers OrderObserver::updated()
        $this->info("\nStep 2: Menyimulasikan pembayaran lunas (Order status -> paid)");
        $order->update([
            'status'  => 'paid',
            'paid_at' => now(),
        ]);

        // 6. Verifikasi jadwal terbentuk
        $schedules = InstallationSchedule::where('order_id', $order->id)
            ->orderBy('id', 'asc')
            ->get();

        if ($schedules->isEmpty()) {
            $this->warn("Jadwal belum terbentuk otomatis via Observer. Membuatnya secara manual...");
            InstallationSchedule::syncSchedulesForOrder($order, $installationDate);
            InstallationSchedule::where('order_id', $order->id)->update(['status' => 'SCHEDULED']);
            InstallationScheduleDetail::where('order_id', $order->id)->update(['status' => 'SCHEDULED']);
            $schedules = InstallationSchedule::where('order_id', $order->id)->orderBy('id', 'asc')->get();
        }

        if ($schedules->isEmpty()) {
            $this->error("Gagal membuat jadwal pemasangan! Periksa koneksi DB dan relasi model.");
            return 1;
        }

        $this->info("Hasil Pembuatan Jadwal Pemasangan (Parent):");
        $this->table(
            ['ID Jadwal', 'Tanggal Awal', 'Total Kuantitas', 'Status'],
            $schedules->map(fn($s) => [
                $s->id,
                $s->scheduled_date ? $s->scheduled_date->toDateString() : '-',
                $s->installed_quantity,
                $s->status,
            ])->toArray()
        );

        $details = DB::table('installation_schedule_details')
            ->where('order_id', $order->id)
            ->orderBy('day_number', 'asc')
            ->get();

        $this->info("\nDetail Jadwal Harian (Daily Split):");
        $this->table(
            ['Hari', 'Tanggal', 'Kuantitas Set', 'SPR Qty', 'SPHA Qty', 'Status'],
            $details->map(fn($d) => [
                $d->day_number,
                $d->scheduled_date,
                $d->installed_quantity,
                $d->spr_quantity,
                $d->spha_quantity,
                $d->status,
            ])->toArray()
        );

        $firstSchedule = $schedules->first();

        $this->info("\n=== INFORMASI LOGIN UNTUK POSTMAN ===");
        $this->line("[ADMIN PANEL]");
        $this->line("- URL Login: POST http://localhost:8000/api/v1/auth/login");
        $this->line("- Payload : {\"email\": \"admin@sripintar.com\", \"password\": \"password123\"}");

        $this->line("\n[TEKNISI]");
        $this->line("- Teknisi 1: asep02@gmail.com / password123");
        $this->line("- Teknisi 2: budi_tech@gmail.com / password123");

        $this->info("\n=== PANDUAN HIT API DI POSTMAN ===");
        $this->comment("1. Admin tugaskan teknisi (ID Jadwal: {$firstSchedule->id})");
        $this->line("   PATCH http://localhost:8000/api/v1/technician/tasks/{$firstSchedule->id}/assign-technician");
        $this->line("   Body: {\"technician_ids\": [3, 4]}");

        $this->comment("\n2. Teknisi mulai perjalanan");
        $this->line("   PATCH http://localhost:8000/api/v1/technician/tasks/{$firstSchedule->id}/status");
        $this->line("   Body: {\"status\": \"ON_THE_WAY\"}");

        $this->comment("\n3. Teknisi tiba di lokasi");
        $this->line("   Body: {\"status\": \"ARRIVED\"}");

        $this->comment("\n4. Teknisi mulai memasang");
        $this->line("   Body: {\"status\": \"INSTALLING\"}");

        $this->comment("\n5. Teknisi selesai");
        $this->line("   Body: {\"status\": \"COMPLETED\"}");

        $this->info("\n=== SIMULASI SELESAI ===");
        $this->info("ID Jadwal Pertama : {$firstSchedule->id}");
        $this->info("Nomor Order       : {$order->order_number}");
        $this->info("Card 'Perangkat yang Perlu Dialokasikan' seharusnya kini tampil di admin app.");

        return 0;
    }
}
