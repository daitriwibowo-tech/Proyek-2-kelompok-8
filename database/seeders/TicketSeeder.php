<?php

namespace Database\Seeders;

use App\Models\Client;
use App\Models\MessageTemplate;
use App\Models\TicketClient;
use App\Models\TicketClientDetail;
use App\Models\TicketClientDetailAttachment;
use App\Models\TicketSolving;
use App\Models\TicketSubCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        TicketClientDetailAttachment::truncate();
        TicketSolving::truncate();
        TicketClientDetail::truncate();
        TicketClient::truncate();
        Schema::enableForeignKeyConstraints();

        // Buat folder & gambar dummy jika belum ada
        $dir = storage_path('app/public/ticket_attachments');
        if (!file_exists($dir)) {
            mkdir($dir, 0755, true);
        }
        $dummyJpg = base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=');
        foreach (['dashboard_blank.jpg', 'spr_lcd_dead.jpg', 'bukti_transfer.jpg'] as $filename) {
            $filePath = $dir . '/' . $filename;
            if (!file_exists($filePath)) {
                file_put_contents($filePath, $dummyJpg);
            }
        }

        // Ambil klien yang ada
        $clients = Client::all();

        if ($clients->isEmpty()) {
            $this->command->warn('Tidak ada klien untuk membuat seeder komplain! Silakan jalankan ClientSeeder terlebih dahulu.');
            return;
        }

        // Ambil sub-kategori secara dinamis untuk menghindari issue auto-increment ID di PostgreSQL
        $subMobile = TicketSubCategory::where('ticket_category_id', 1)->where('description', 'aplikasi mobile')->first();
        $subSprData = TicketSubCategory::where('ticket_category_id', 1)->where('description', 'perangkat SPR')->first();
        $subSphaKon = TicketSubCategory::where('ticket_category_id', 2)->where('description', 'perangkat SPHA')->first();
        $subToken = TicketSubCategory::where('ticket_category_id', 4)->where('description', 'token')->first();

        // Fallback ke ID default jika tidak ditemukan
        $subMobileId = $subMobile ? $subMobile->id : 1;
        $subSprDataId = $subSprData ? $subSprData->id : 3;
        $subSphaKonId = $subSphaKon ? $subSphaKon->id : 8;
        $subTokenId = $subToken ? $subToken->id : 11;

        // Ambil template pesan default dari database
        $tmplDiterima = MessageTemplate::where('status', 'diterima')->first();
        $tmplDiproses = MessageTemplate::where('status', 'diproses')->first();
        $tmplSelesai = MessageTemplate::where('status', 'selesai')->first();

        $tmplDiterimaId = $tmplDiterima ? $tmplDiterima->id : 1;
        $tmplDiprosesId = $tmplDiproses ? $tmplDiproses->id : 3;
        $tmplSelesaiId = $tmplSelesai ? $tmplSelesai->id : 5;

        // --- TIKET 1: Klien Pertama (Ahmad Fauzi) ---
        $client1 = $clients->first();
        $ticket1 = TicketClient::create([
            'client_id' => $client1->id,
            'ticket_number' => 'TCK-20260716-0001',
        ]);

        // Masalah 1: Penyajian Data -> Aplikasi Mobile
        $detail1a = TicketClientDetail::create([
            'ticket_client_id' => $ticket1->id,
            'ticket_sub_category_id' => $subMobileId,
            'description' => 'Dashboard aplikasi mobile tidak muncul data kelembaban gabah, blank putih.',
        ]);

        TicketClientDetailAttachment::create([
            'ticket_client_detail_id' => $detail1a->id,
            'path' => 'ticket_attachments/dashboard_blank.jpg',
        ]);

        TicketSolving::create([
            'ticket_client_detail_id' => $detail1a->id,
            'message_template_id' => $tmplDiterimaId,
        ]);

        TicketSolving::create([
            'ticket_client_detail_id' => $detail1a->id,
            'message_template_id' => $tmplDiprosesId,
        ]);

        // Masalah 2: Penyajian Data -> Perangkat SPR
        $detail1b = TicketClientDetail::create([
            'ticket_client_id' => $ticket1->id,
            'ticket_sub_category_id' => $subSprDataId,
            'description' => 'Tampilan layar LCD pada perangkat SPR mati total, data pengeringan tidak terkirim.',
        ]);

        TicketClientDetailAttachment::create([
            'ticket_client_detail_id' => $detail1b->id,
            'path' => 'ticket_attachments/spr_lcd_dead.jpg',
        ]);

        TicketSolving::create([
            'ticket_client_detail_id' => $detail1b->id,
            'message_template_id' => $tmplDiterimaId,
        ]);

        TicketSolving::create([
            'ticket_client_detail_id' => $detail1b->id,
            'message_template_id' => $tmplDiprosesId,
        ]);

        TicketSolving::create([
            'ticket_client_detail_id' => $detail1b->id,
            'message_template_id' => $tmplSelesaiId,
        ]);


        // --- TIKET 2: Klien Kedua (Budi Santoso) jika ada ---
        if ($clients->count() > 1) {
            $client2 = $clients->skip(1)->first();
            $ticket2 = TicketClient::create([
                'client_id' => $client2->id,
                'ticket_number' => 'TCK-20260716-0002',
            ]);

            // Masalah 1: Konektivitas -> Perangkat SPHA
            $detail2a = TicketClientDetail::create([
                'ticket_client_id' => $ticket2->id,
                'ticket_sub_category_id' => $subSphaKonId,
                'description' => 'Koneksi Wifi pada SPHA sering putus nyambung, data sensor terhambat.',
            ]);

            TicketSolving::create([
                'ticket_client_detail_id' => $detail2a->id,
                'message_template_id' => $tmplDiterimaId,
            ]);
        }


        // --- TIKET 3: Klien Ketiga (Hendra Wijaya) jika ada ---
        if ($clients->count() > 2) {
            $client3 = $clients->skip(2)->first();
            $ticket3 = TicketClient::create([
                'client_id' => $client3->id,
                'ticket_number' => 'TCK-20260715-0001',
            ]);

            // Masalah 1: Pembayaran -> Token
            $detail3a = TicketClientDetail::create([
                'ticket_client_id' => $ticket3->id,
                'ticket_sub_category_id' => $subTokenId,
                'description' => 'Token sudah dibeli sebesar 100K tetapi saldo token belum bertambah di web.',
            ]);

            TicketClientDetailAttachment::create([
                'ticket_client_detail_id' => $detail3a->id,
                'path' => 'ticket_attachments/bukti_transfer.jpg',
            ]);

            TicketSolving::create([
                'ticket_client_detail_id' => $detail3a->id,
                'message_template_id' => $tmplDiterimaId,
            ]);

            TicketSolving::create([
                'ticket_client_detail_id' => $detail3a->id,
                'message_template_id' => $tmplSelesaiId,
            ]);
        }

        $this->command->info('TicketSeeder completed successfully!');
    }
}
