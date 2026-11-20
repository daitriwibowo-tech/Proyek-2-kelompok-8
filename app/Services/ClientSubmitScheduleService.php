<?php

namespace App\Services;

use App\Models\TicketClient;
use App\Models\RepairSchedule;
use App\Models\RepairScheduleHistory;
use Illuminate\Support\Facades\DB;
use Exception;

class ClientSubmitScheduleService
{
    /**
     * Mensimulasikan KLIEN mengajukan tanggal kunjungan teknisi.
     *
     * @param int $ticketClientId ID dari ticket_clients
     * @param string $scheduledDate Tanggal yang dipilih oleh Klien (Format: YYYY-MM-DD)
     * @param string|null $note Catatan opsional dari Klien
     * @return RepairSchedule
     * @throws Exception
     */
    public function submitSchedule(int $ticketClientId, string $scheduledDate, ?string $note = null): RepairSchedule
    {
        $ticketClient = TicketClient::find($ticketClientId);

        if (!$ticketClient) {
            throw new Exception("Tiket komplain klien dengan ID {$ticketClientId} tidak ditemukan.");
        }

        return DB::transaction(function () use ($ticketClient, $scheduledDate, $note) {
            $existingSchedule = RepairSchedule::where('ticket_client_id', $ticketClient->id)->first();
            $oldStatus = null;

            if ($existingSchedule) {
                $oldStatus = $existingSchedule->status;
                $existingSchedule->update([
                    'scheduled_date' => $scheduledDate,
                    'status' => 'SCHEDULED',
                    'note' => $note ?? 'Tanggal kunjungan diajukan oleh Klien',
                ]);
                $repairSchedule = $existingSchedule;
            } else {
                $repairSchedule = RepairSchedule::create([
                    'ticket_client_id' => $ticketClient->id,
                    'scheduled_date' => $scheduledDate,
                    'status' => 'SCHEDULED',
                    'note' => $note ?? 'Tanggal kunjungan diajukan oleh Klien',
                ]);
            }

            // Catat record awal/perubahan status di repair_schedule_histories
            RepairScheduleHistory::create([
                'repair_schedule_id' => $repairSchedule->id,
                'old_status' => $oldStatus,
                'new_status' => 'SCHEDULED',
                'changed_by' => $ticketClient->client_id ?? 0,
            ]);

            return $repairSchedule;
        });

        broadcast(new \App\Events\RepairScheduleUpdated($repairSchedule))->toOthers();

        return $repairSchedule;
    }
}
