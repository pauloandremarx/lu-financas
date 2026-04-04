<?php

namespace App\Services;

use GuzzleHttp\Client;

class ResendMailService
{
    private Client $client;
    private string $apiKey;
    private string $defaultFrom;
    private string $lastError = '';

    public function __construct()
    {
        $this->apiKey = $_ENV['RESEND_API_KEY'] ?? ($_ENV['API_KEY_RESEND'] ?? '');
        $this->defaultFrom = $_ENV['RESEND_FROM_EMAIL'] ?? 'no-reply@resend.dev';
        $this->client = new Client([
            'base_uri' => 'https://api.resend.com/',
            'timeout' => 10,
        ]);
    }

    public function send(string $to, string $subject, string $html, ?string $from = null): bool
    {
        if (empty($this->apiKey)) {
            $this->lastError = 'RESEND_API_KEY não configurada.';
            error_log('Resend send failed: missing RESEND_API_KEY');
            return false;
        }

        try {
            $response = $this->client->post('emails', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'from' => $from ?: $this->defaultFrom,
                    'to' => $to,
                    'subject' => $subject,
                    'html' => $html,
                ],
            ]);

            $this->lastError = '';
            return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
        } catch (\Throwable $e) {
            $message = $e->getMessage();
            if (method_exists($e, 'getResponse') && $e->getResponse()) {
                $body = (string) $e->getResponse()->getBody();
                if ($body !== '') {
                    $decoded = json_decode($body, true);
                    if (is_array($decoded) && !empty($decoded['message'])) {
                        $message = $decoded['message'];
                    } else {
                        $message = $body;
                    }
                }
            }

            $this->lastError = trim($message);
            error_log('Resend send failed: ' . $this->lastError);
            return false;
        }
    }

    public function getLastError(): string
    {
        return $this->lastError;
    }
}
