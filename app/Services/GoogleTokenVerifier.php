<?php

namespace App\Services;

use Google\Client;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;

class GoogleTokenVerifier
{
    public function verify(string $idToken): array
    {
        $clientId = config('services.google.client_id');

        if (empty($clientId)) {
            throw new ServiceUnavailableHttpException(null,__('messages.google_not_configured'));
        }

        $client = new Client(['client_id' => $clientId]);

        try {
            $payload = $client->verifyIdToken($idToken);
        } catch (\Exception $e) {
            throw ValidationException::withMessages([
                'id_token' => [__('messages.invalid_google_token')],
            ]);
        }

        if (!is_array($payload) || empty($payload['sub']) || empty($payload['email']) || !in_array($payload['email_verified'] ?? false,[true,'true'],true)) {
            throw ValidationException::withMessages([
                'id_token' => [__('messages.invalid_google_token')],
            ]);
        }

        return $payload;
    }
}
