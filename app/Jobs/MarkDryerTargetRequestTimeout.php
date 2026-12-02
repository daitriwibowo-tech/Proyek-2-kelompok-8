<?php

namespace App\Jobs;

use App\Models\DryerDeviceTargetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job ini dipanggil oleh AsyncDryerTargetMqttService setelah delay.
 * Menggantikan sleep() di dalam request web yang menyebabkan timeout.
 *
 * Pastikan QUEUE_CONNECTION di .env bukan 'sync' agar delay berjalan.
 * Gunakan: QUEUE_CONNECTION=database atau redis
 * Jalankan: php artisan queue:work
 */
class MarkDryerTargetRequestTimeout implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $requestId;

    public function __construct(int $requestId)
    {
        $this->requestId = $requestId;
    }

    public function handle(): void
    {
        $request = DryerDeviceTargetRequest::find($this->requestId);

        if (!$request) {
            Log::warning('MarkDryerTargetRequestTimeout: request not found', [
                'request_id' => $this->requestId,
            ]);
            return;
        }

        // Hanya mark timeout bila masih pending/sent (belum confirmed)
        if ($request->isPending() || $request->isSent()) {
            $request->markAsTimeout();

            Log::warning('⏰ Target request timeout (via queued job)', [
                'request_id' => $request->request_id,
                'dryer_id'   => $request->dryer_id,
            ]);
        } else {
            Log::info('MarkDryerTargetRequestTimeout: request already resolved, skip', [
                'request_id' => $request->request_id,
                'status'     => $request->status,
            ]);
        }
    }
}
