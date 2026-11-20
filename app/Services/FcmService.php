<?php

namespace App\Services;

use Google\Client as GoogleClient;
use Illuminate\Support\Facades\Http;
use App\Models\DeviceToken;
use Exception;

class FcmService
{
    protected string $serviceAccountPath;

    public function __construct()
    {
        $this->serviceAccountPath = storage_path('app/firebase/service-account.json');
    }

    /**
     * Membuat Token Akses OAuth2 Google secara dinamis.
     */
    private function getAccessToken()
    {
        $client = new GoogleClient();
        $client->setAuthConfig($this->serviceAccountPath);
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $client->refreshTokenWithAssertion();

        $token = $client->getAccessToken();
        return $token['access_token'];
    }

    /**
     * Core Function: Mengirimkan Push Notification ke satu token dengan Channel dinamis.
     */
    public function sendPushNotification(mixed $fcmToken, String $title, String $body, $dataPayload = [], String $channelId = 'default_channel')
    {
        try {
            $accessToken = $this->getAccessToken();
            $serviceAccount = json_decode(file_get_contents($this->serviceAccountPath), true);
            $projectId = $serviceAccount['project_id'] ?? 'sri-pintar-iot';

            $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

            $messageData = [
                'token' => $fcmToken,
                'notification' => [
                    'title' => $title,
                    'body'  => $body,
                ],
                'android' => [
                    'priority' => 'high',
                    'notification' => [
                        'channel_id'              => $channelId, // Dinamis sesuai aplikasi
                        'default_sound'           => true,
                        'default_vibrate_timings' => true,
                        'notification_priority'   => 'PRIORITY_MAX',
                    ],
                ],
            ];

            if (!empty($dataPayload)) {
                $messageData['data'] = array_map('strval', $dataPayload);
            }

            $response = Http::withToken($accessToken)->post($url, ['message' => $messageData]);

            return $response->json();
        } catch (Exception $e) {
            logger()->error('FCM Send Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * KHUSUS APLIKASI CLIENT (Menggunakan client_channel)
     */
    public function sendToClient(int $userId, array $payload)
    {
        $token = DeviceToken::where('user_id', $userId)
            ->orderBy('updated_at', 'desc')
            ->value('fcm_token');

        if (!$token) return false;

        $title = $payload['title'] ?? '';
        $body  = $payload['body'] ?? '';
        $data  = $payload['data'] ?? [];

        return $this->sendPushNotification($token, $title, $body, $data, 'client_channel');
    }

    /**
     * KHUSUS APLIKASI OPERATOR (Menggunakan operator_channel)
     */
    public function sendToOperator(int $userId, array $payload)
    {
        $token = DeviceToken::where('user_id', $userId)
            ->orderBy('updated_at', 'desc')
            ->value('fcm_token');

        if (!$token) return false;

        $title = $payload['title'] ?? '';
        $body  = $payload['body'] ?? '';
        $data  = $payload['data'] ?? [];

        return $this->sendPushNotification($token, $title, $body, $data, 'operator_channel');
    }

    /**
     * UMUM: Kirim notifikasi ke user berdasarkan user_id
     */
    public function sendToUser(int $userId, array $payload)
    {
        $token = DeviceToken::where('user_id', $userId)
            ->orderBy('updated_at', 'desc')
            ->value('fcm_token');

        if (!$token) return false;

        $title = $payload['title'] ?? '';
        $body  = $payload['body'] ?? '';
        $data  = $payload['data'] ?? [];

        return $this->sendPushNotification($token, $title, $body, $data, 'admin_channel');
    }

    /**
     * HELPER: Kirim Notifikasi Target Kadar Air Tercapai (Dipanggil oleh backend otomatis)
     */
    public function sendMoistureTargetReached(int $userId, string $machineLabel, float $moisture, $dryerId)
    {
        $mStr = $moisture > 0 ? " ({$moisture}%)" : "";
        return $this->sendToClient($userId, [
            'title' => 'Target Air Ideal Tercapai',
            'body'  => "Kadar air{$mStr} sudah mencapai target ideal. Mesin tetap berjalan hingga kadar air 5%.",
            'data'  => [
                'type' => 'target_reached',
                'dryer_id' => $dryerId
            ]
        ]);
    }

    /**
     * HELPER: Kirim Notifikasi Mesin Berhenti Otomatis (Dipanggil oleh backend otomatis)
     */
    public function sendMoistureAutoStopped(int $userId, string $machineLabel, $dryerId)
    {
        return $this->sendToClient($userId, [
            'title' => 'Pengeringan Selesai',
            'body'  => 'Kadar air sudah mencapai 5%. Mesin berhenti otomatis.',
            'data'  => [
                'type' => 'auto_stopped',
                'dryer_id' => $dryerId
            ]
        ]);
    }
    /**
     * HELPER: Kirim Notifikasi Update Status Komplain
     */
    public function sendComplaintStatusUpdate(int $userId, string $ticketNumber, string $status, string $complaintId)
    {
        $titles = [
            'diterima'     => 'Komplain Diterima',
            'diproses'     => 'Komplain Sedang Diproses',
            'butuh_jadwal' => 'Komplain Butuh Jadwal',
            'selesai'      => 'Komplain Selesai'
        ];

        $title = $titles[$status] ?? 'Update Status Komplain';
        $body  = "Status komplain Anda (#{$ticketNumber}) telah berubah menjadi " . str_replace('_', ' ', $status);

        if ($status === 'butuh_jadwal') {
            $body = "Silakan pilih jadwal kunjungan teknisi untuk komplain (#{$ticketNumber}). Ketuk untuk mengatur jadwal.";
        }

        return $this->sendToClient($userId, [
            'title' => $title,
            'body'  => $body,
            'data'  => [
                'type'         => 'complaint_update',
                'status'       => $status,
                'complaint_id' => $complaintId,
            ]
        ]);
    }
}
