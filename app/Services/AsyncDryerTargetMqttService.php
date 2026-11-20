<?php

namespace App\Services;

use App\Jobs\MarkDryerTargetRequestTimeout;
use App\Models\DryerDeviceTargetRequest;

/**
 * Versi async dari DryerTargetMqttService.
 *
 * Service lama TIDAK diubah. Di sini kita hanya menimpa scheduleTimeoutCheck()
 * supaya pengecekan timeout dijalankan lewat queued job ber-delay, BUKAN
 * sleep() di dalam proses request web (penyebab "Maximum execution time exceeded").
 */
class AsyncDryerTargetMqttService extends DryerTargetMqttService
{
    protected function scheduleTimeoutCheck(DryerDeviceTargetRequest $request): void
    {
        MarkDryerTargetRequestTimeout::dispatch($request->id)
            ->delay(now()->addSeconds($this->timeoutSeconds));
    }
}
