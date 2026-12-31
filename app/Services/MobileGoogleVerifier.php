<?php

namespace App\Services;

use Google\Client;
use Illuminate\Validation\ValidationException;

class MobileGoogleVerifier
{
    public function verify(string $token): array
    {
        $clientId = config('services.google.client_id');
        abort_unless($clientId, 503, 'Google sign-in is not configured yet.');
        try {
            $client = new Client(['client_id' => $clientId]);
            $client->setHttpClient(new \GuzzleHttp\Client(['timeout' => 10, 'connect_timeout' => 5]));
            $claims = substr_count($token, '.') === 2 ? $client->verifyIdToken($token) : false;
        } catch (\Exception $e) {
            $claims = false;
        }
        if (! $claims || empty($claims['sub']) || empty($claims['email']) ||
            ! filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN) ||
            ! in_array($claims['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw ValidationException::withMessages(['google' => 'Google sign-in could not be verified. Please try again.']);
        }

        return $claims;
    }
}
