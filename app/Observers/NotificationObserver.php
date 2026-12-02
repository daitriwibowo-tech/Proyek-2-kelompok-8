<?php

namespace App\Observers;

use App\Models\Notification;
use App\Events\NewNotificationEvent;
use Exception;

class NotificationObserver
{
    /**
     * Handle the Notification "created" event.
     */
    public function created(Notification $notification): void
    {
        try {
            broadcast(new NewNotificationEvent($notification))->toOthers();
        } catch (Exception $e) {
            logger()->error('Gagal memicu broadcast WebSocket Notifikasi: ' . $e->getMessage());
        }

        try {
            if ($notification->user_id) {
                $fcm = app(\App\Services\FcmService::class);
                $dataPayload = [];
                if (!empty($notification->json_value)) {
                    $decoded = json_decode($notification->json_value, true);
                    if (is_array($decoded)) {
                        $dataPayload = $decoded;
                    }
                }
                $fcm->sendToUser($notification->user_id, [
                    'title' => $notification->title,
                    'body'  => $notification->message,
                    'data'  => $dataPayload,
                ]);
            }
        } catch (Exception $e) {
            logger()->error('Gagal memicu FCM Push Notification: ' . $e->getMessage());
        }
    }
}
