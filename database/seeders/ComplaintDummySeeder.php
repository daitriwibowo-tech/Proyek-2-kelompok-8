<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TicketClient;
use App\Models\TicketClientDetail;
use App\Models\TicketSolving;
use App\Models\Client;
use App\Models\TicketSubCategory;
use Illuminate\Support\Str;

class ComplaintDummySeeder extends Seeder
{
    public function run()
    {
        // Mengarahkan ke Client ID 2
        $client = Client::find(2);
        $subCategory = TicketSubCategory::first();

        if (!$client) {
            $this->command->error('Gagal: Client dengan ID 2 tidak ditemukan di database.');
            return;
        }

        if (!$subCategory) {
            $this->command->error('Gagal: Sub-kategori komplain tidak ditemukan.');
            return;
        }

        // 1. Buat Tiket Komplain Induk untuk Client ID 2
        $ticket = new TicketClient();
        $ticket->client_id = $client->id;
        $ticket->ticket_number = 'TCK-' . date('Ymd') . '-' . strtoupper(Str::random(4));
        $ticket->save();

        // 2. Buat Detail Masalah
        $detail = new TicketClientDetail();
        $detail->ticket_client_id = $ticket->id;
        $detail->ticket_sub_category_id = $subCategory->id;
        $detail->description = 'Komplain dummy untuk mengetes halaman penjadwalan pada Client ID 2.';
        $detail->save();

        // 3. Buat Solusi dengan menghubungkannya ke message_template_id = 7 ('perlu jadwal')
        $solving = new TicketSolving();
        $solving->ticket_client_detail_id = $detail->id;
        $solving->message_template_id = 7; // ID 7 di message_templates berstatus 'perlu jadwal'
        $solving->save();

        $this->command->info("Berhasil! Tiket Dummy {$ticket->ticket_number} dengan status 'perlu jadwal' untuk Client ID 2 telah dibuat.");
    }
}
