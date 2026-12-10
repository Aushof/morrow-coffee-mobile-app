
<?php

require_once dirname(__DIR__) . '/vendor/autoload.php';

use Google\Auth\Credentials\ServiceAccountCredentials;
use GuzzleHttp\Client;

function sendFCMNotification(
    string $deviceToken,
    string $title,
    string $body,
    array $data = []
): bool {

    try {

        if ($deviceToken === '') {
            return false;
        }

        $credentialFiles = glob(
            'C:/laragon/secure/morrow-coffee/*-fbsvc-*.json'
        );

        if (!$credentialFiles || count($credentialFiles) !== 1) {
            throw new RuntimeException(
                'File Firebase Service Account tidak ditemukan atau lebih dari satu.'
            );
        }

        $credentialPath = $credentialFiles[0];

        $credentialData = json_decode(
            file_get_contents($credentialPath),
            true
        );

        if (
            !is_array($credentialData) ||
            ($credentialData['project_id'] ?? '') !== 'morrow-coffee'
        ) {
            throw new RuntimeException(
                'Konfigurasi Firebase project tidak valid.'
            );
        }

        // Autentikasi Firebase HTTP v1
        $credentials = new ServiceAccountCredentials(
            ['https://www.googleapis.com/auth/firebase.messaging'],
            $credentialPath
        );

        $tokenData = $credentials->fetchAuthToken();

        if (empty($tokenData['access_token'])) {
            throw new RuntimeException(
                'Gagal mendapatkan OAuth access token.'
            );
        }

        // Pastikan seluruh data tambahan berupa string
        $messageData = [];

        foreach ($data as $key => $value) {
            $messageData[(string) $key] = (string) $value;
        }

        // Payload FCM
        $payload = [
            'message' => [
                'token' => $deviceToken,

                'notification' => [
                    'title' => $title,
                    'body' => $body
                ],

                'data' => $messageData,

                'android' => [
                    'priority' => 'HIGH',
                    'notification' => [
                        'sound' => 'default'
                    ]
                ]
            ]
        ];

        $client = new Client([
            'timeout' => 15
        ]);

        $response = $client->post(
            'https://fcm.googleapis.com/v1/projects/morrow-coffee/messages:send',
            [
                'headers' => [
                    'Authorization' =>
                        'Bearer ' . $tokenData['access_token'],
                    'Content-Type' => 'application/json'
                ],
                'json' => $payload
            ]
        );

        $responseBody = (string) $response->getBody();

        // Catat respons Firebase untuk pemeriksaan
        error_log(
            'FCM HTTP Status: ' . $response->getStatusCode()
        );

        error_log(
            'FCM Response: ' . $responseBody
        );

        return $response->getStatusCode() === 200;

    } catch (Throwable $e) {

        error_log(
            'Firebase Notification Error: ' . $e->getMessage()
        );

        return false;
    }
}
