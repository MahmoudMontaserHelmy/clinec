<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Sends real-time event payloads to the local Ratchet WebSocket server's internal HTTP emit port.
 */
class RealtimeBroadcaster
{
    public function emit(array $rooms, string $event, array $payload): bool
    {
        $host = config('clinic.ws.host', '127.0.0.1');
        $port = config('clinic.ws.internal_port', 8081);
        $secret = config('clinic.ws.internal_secret', '');

        $body = json_encode([
            'rooms' => array_values(array_unique($rooms)),
            'event' => $event,
            'payload' => $payload,
        ], JSON_UNESCAPED_UNICODE);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Content-Type: application/json',
                    'X-WS-Secret: ' . $secret,
                    'Content-Length: ' . strlen($body),
                ]),
                'content' => $body,
                'timeout' => 0.4,
                'ignore_errors' => true,
            ],
        ]);

        try {
            $result = @file_get_contents("http://{$host}:{$port}/emit", false, $context);
            return $result !== false;
        } catch (\Throwable $e) {
            Log::debug('WebSocket emit skipped (server offline): ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Generate a short-lived HMAC-signed token authenticating a user for WebSocket rooms.
     */
    public function makeClientToken(\App\Models\User $user): string
    {
        $rooms = $this->authorizedRoomsFor($user);

        $claims = [
            'user_id' => $user->id,
            'clinic_id' => $user->clinic_id,
            'role' => $user->role,
            'rooms' => $rooms,
            'exp' => time() + 86400,
        ];

        $encoded = base64_encode(json_encode($claims));
        $sig = hash_hmac('sha256', $encoded, config('app.key'));

        return $encoded . '.' . $sig;
    }

    /**
     * Verify a WebSocket client token and return its claims or null.
     */
    public static function verifyClientToken(string $token): ?array
    {
        $parts = explode('.', $token, 2);
        if (count($parts) !== 2) {
            return null;
        }

        [$encoded, $sig] = $parts;
        $expected = hash_hmac('sha256', $encoded, config('app.key'));
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $claims = json_decode(base64_decode($encoded), true);
        if (!is_array($claims) || empty($claims['exp']) || $claims['exp'] < time()) {
            return null;
        }

        return $claims;
    }

    public function authorizedRoomsFor(\App\Models\User $user): array
    {
        $rooms = ["user.{$user->id}"];

        if ($user->role === \App\Models\User::ROLE_DOCTOR && $user->doctorProfile) {
            $rooms[] = "clinic.{$user->clinic_id}.doctor.{$user->doctorProfile->id}";
        } elseif ($user->role === \App\Models\User::ROLE_NURSE) {
            $rooms[] = "clinic.{$user->clinic_id}.nurses";
        } elseif ($user->role === \App\Models\User::ROLE_RECEPTION) {
            $rooms[] = "clinic.{$user->clinic_id}.reception";
        } elseif ($user->role === \App\Models\User::ROLE_ADMIN) {
            $rooms[] = "clinic.{$user->clinic_id}.admin";
        }

        return $rooms;
    }
}
