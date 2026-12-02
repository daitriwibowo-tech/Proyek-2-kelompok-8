<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\TicketClient;
use App\Models\TicketSolving;
use App\Models\MessageTemplate;
use App\Events\TechnicianVisitRequestedEvent;
use App\Services\ClientSubmitScheduleService;
use App\Models\RepairSchedule;
use App\Models\RepairScheduleHistory;

class SimulateTicketFlowCommand extends Command
{
    protected $signature = 'simulate:ticket-flow {ticket_id=1} {--date=2026-08-12}';

    protected $description = 'Simulasi alur lengkap komplain: Review Admin -> Perlu Jadwal -> Klien Mengajukan Jadwal Kedatangan Teknisi';

    public function handle(ClientSubmitScheduleService $scheduleService): int
    {
        $ticketId = (int) $this->argument('ticket_id');
        $proposedDate = $this->option('date');

        $this->info("===============================================================================");
        $this->info("🚀 SIMULASI ALUR PENJADWALAN KOMPLAIN KLIEN & PENJADWALAN TEKNISI");
        $this->info("===============================================================================");

        // STEP 1: Status Awal Tiket Komplain Klien
        $this->warn("\n📌 [STEP 1] Memeriksa Status Awal Tiket Komplain Klien (ID: {$ticketId})");
        $ticket = TicketClient::with(['details.subCategory.category', 'details.solvings.messageTemplate'])->find($ticketId);

        if (!$ticket) {
            $this->error("❌ Tiket dengan ID {$ticketId} tidak ditemukan! Jalankan 'php artisan db:seed --class=TicketSystemSeeder' terlebih dahulu.");
            return 1;
        }

        $detail = $ticket->details->first();
        $this->table(
            ['Ticket Number', 'Client ID', 'Sub Kategori', 'Deskripsi Keluhan'],
            [
                [
                    $ticket->ticket_number,
                    $ticket->client_id,
                    $detail->subCategory->description ?? '-',
                    $detail->description ?? '-',
                ]
            ]
        );

        // STEP 2: Admin Memproses Tiket & Mengirim Template ID 4 ("Perlu Jadwal")
        $this->warn("\n📌 [STEP 2] Admin Meninjau Tiket & Mengirim Tanggapan: 'Perlu Jadwal' (Template ID 4)");
        $templateId4 = MessageTemplate::find(4);

        if (!$templateId4) {
            $this->error("❌ Message Template ID 4 ('perlu jadwal') tidak ditemukan di database.");
            return 1;
        }

        $ticketSolving = TicketSolving::create([
            'ticket_client_detail_id' => $detail->id,
            'message_template_id' => $templateId4->id,
        ]);

        $this->info("✔ Record ticket_solvings berhasil dibuat (ID: {$ticketSolving->id}).");
        $this->info("  Pesan Admin: \"{$templateId4->message}\"");

        // Trigger Event Notifikasi ke Klien
        event(new TechnicianVisitRequestedEvent($ticketSolving));
        $this->info("📢 Event TechnicianVisitRequestedEvent berhasil dipicu (Simulasi Notifikasi dikirim ke Klien).");

        // STEP 3: Client Action Simulation (Klien Mengajukan Jadwal Kedatangan)
        $this->warn("\n📌 [STEP 3] Simulasi Klien Membuka Notifikasi & Memilih Tanggal Kunjungan");
        $this->info("👉 ATURAN: Tanggal diajukan oleh KLIEN (bukan Admin/Teknisi).");
        $this->info("📅 Tanggal yang dipilih Klien: {$proposedDate}");

        try {
            $schedule = $scheduleService->submitSchedule(
                ticketClientId: $ticket->id,
                scheduledDate: $proposedDate,
                note: 'Diajukan oleh Klien via Simulasi'
            );
            $this->info("✔ ClientSubmitScheduleService berhasil mengeksekusi pengajuan jadwal Klien.");
        } catch (\Exception $e) {
            $this->error("❌ Gagal mengajukan jadwal oleh Klien: " . $e->getMessage());
            return 1;
        }

        // STEP 4: Menampilkan Perubahan Data di Tabel repair_schedules & repair_schedule_histories
        $this->warn("\n📌 [STEP 4] Verifikasi Perubahan Data di Tabel Database");

        $schedules = RepairSchedule::where('ticket_client_id', $ticket->id)->get();
        $this->info("📋 Data Tabel [repair_schedules]:");
        $this->table(
            ['ID', 'Ticket Client ID', 'Scheduled Date', 'Status', 'Note'],
            $schedules->map(fn($s) => [
                $s->id,
                $s->ticket_client_id,
                $s->scheduled_date,
                $s->status,
                $s->note,
            ])->toArray()
        );

        $histories = RepairScheduleHistory::whereIn('repair_schedule_id', $schedules->pluck('id'))->get();
        $this->info("\n📋 Data Tabel [repair_schedule_histories]:");
        $this->table(
            ['ID', 'Schedule ID', 'Old Status', 'New Status', 'Changed By (Client/Admin)'],
            $histories->map(fn($h) => [
                $h->id,
                $h->repair_schedule_id,
                $h->old_status ?? 'NULL',
                $h->new_status,
                $h->changed_by,
            ])->toArray()
        );

        $this->info("\n===============================================================================");
        $this->info("✨ SIMULASI SKENARIO SELESAI DENGAN SUKSES!");
        $this->info("===============================================================================\n");

        return 0;
    }
}
