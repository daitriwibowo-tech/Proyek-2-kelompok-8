<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Client;
use App\Models\TicketClient;
use App\Models\TicketClientDetail;
use App\Models\TicketSubCategory;
use Illuminate\Support\Facades\DB;

class CreateClientComplaintCommand extends Command
{
    protected $signature = 'simulate:create-complaint {--client=1} {--sub_category=1} {--desc=}';

    protected $description = 'Simulasi pembuatan komplain baru dari Klien (tanpa respon admin) agar dapat diuji via Aplikasi Admin';

    public function handle(): int
    {
        $clientId = (int) $this->option('client');
        $subCatId = (int) $this->option('sub_category');
        $customDesc = $this->option('desc');

        $client = Client::with('user')->find($clientId);
        if (!$client) {
            $this->error("❌ Klien dengan ID {$clientId} tidak ditemukan!");
            return 1;
        }

        $subCategory = TicketSubCategory::with('category')->find($subCatId);
        if (!$subCategory) {
            $subCategory = TicketSubCategory::with('category')->first();
        }

        $clientName = $client->user->name ?? $client->rmu_name ?? "Klien #{$client->id}";
        $description = $customDesc ?: 'Pengering utama mati mendadak saat proses pengeringan gabah. Mohon bantuan penanganan segera.';

        $today = date('Ymd');
        $count = TicketClient::whereDate('created_at', date('Y-m-d'))->count() + 1;
        $ticketNumber = 'TCK-' . $today . '-' . str_pad($count, 4, '0', STR_PAD_LEFT);

        $ticket = DB::transaction(function () use ($client, $subCategory, $description, $ticketNumber) {
            $ticket = TicketClient::create([
                'client_id' => $client->id,
                'ticket_number' => $ticketNumber,
            ]);

            TicketClientDetail::create([
                'ticket_client_id' => $ticket->id,
                'ticket_sub_category_id' => $subCategory->id ?? 1,
                'description' => $description,
            ]);

            return $ticket;
        });

        $this->info("===============================================================================");
        $this->info("🚀 KOMPLAIN KLIEN BARU BERHASIL DIBUAT!");
        $this->info("===============================================================================");
        $this->table(
            ['Field', 'Value'],
            [
                ['ID Tiket', $ticket->id],
                ['Nomor Tiket', $ticket->ticket_number],
                ['Nama Klien', $clientName],
                ['Kategori', $subCategory->category->description ?? '-'],
                ['Sub-Kategori', $subCategory->description ?? '-'],
                ['Status', 'DITERIMA (Belum direspon/balas oleh Admin)'],
                ['Deskripsi', $description],
            ]
        );
        $this->info("\n👉 Sekarang Anda bisa membuka Aplikasi Admin / Web untuk melihat tiket ini dan mencoba membalas / menginteraksinya!");
        $this->info("===============================================================================\n");

        return 0;
    }
}
