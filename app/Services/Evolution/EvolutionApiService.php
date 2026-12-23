<?php

namespace App\Services\Evolution;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EvolutionApiService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected string $defaultInstance;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.evolution.base_url', env('EVOLUTION_API_BASE_URL')), '/');
        $this->apiKey = (string) config('services.evolution.api_key', env('EVOLUTION_API_KEY'));
        $this->defaultInstance = (string) config('services.evolution.default_instance', env('EVOLUTION_API_DEFAULT_INSTANCE'));
        $this->timeout = (int) config('services.evolution.timeout', 10);
    }

    

    private function getHeaders(?string $apiKey = null): array
    {
        return [
            'apikey' => $apiKey ?: $this->apiKey,
            'Content-Type' => 'application/json',
        ];
    }

     public function checkConnectionState(?string $instanceName = null, ?string $instanceApiKey = null): array
    {
        $instance = $instanceName ?? $this->defaultInstance;
        $url = "{$this->baseUrl}/instance/status";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->get($url, [
                    'instance' => $instance,
                ]);
            if ($response->successful() && !is_null($response->json())) {
                $resData = $response->json();
                $isConnected = isset($resData['data']['Connected']) && $resData['data']['Connected'] === true;
                $isLoggedIn = isset($resData['data']['LoggedIn']) && $resData['data']['LoggedIn'] === true;
                $state = ($isConnected && $isLoggedIn) ? 'open' : 'close';
                return [
                    'instance' => ['state' => $state],
                    'jid' => $resData['data']['JID'] ?? null,
                ];
            }
            Log::error("WhatsApp Instance Status Error [{$instance}]: " . $response->body());
        } catch (\Throwable $e) {
            Log::error("WhatsApp Instance Status Exception [{$instance}]: " . $e->getMessage());
        }

        return ['instance' => ['state' => 'close'], 'jid' => null];
    }

    public function getQrCode(?string $instanceName = null, ?string $instanceApiKey = null): array|bool
    {
        $instance = $instanceName ?? $this->defaultInstance;
        $url = "{$this->baseUrl}/instance/qr";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->get($url, [
                    'instance' => $instance,
                ]);
            if ($response->successful() && !is_null($response->json())) {
                $resData = $response->json();
                $base64 = $resData['data']['Qrcode'] ?? null;
                $code = $resData['data']['Code'] ?? null;
                if ($base64) {
                    return [
                        'base64' => $base64,
                        'code' => $code,
                    ];
                }
            }
            Log::error("WhatsApp Get QR Error [{$instance}]: " . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error("WhatsApp Get QR Exception [{$instance}]: " . $e->getMessage());
            return false;
        }
    }


    public function logoutInstance(?string $instanceApiKey = null): bool
    {
        $url = "{$this->baseUrl}/instance/logout";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->delete($url);
            if ($response->successful()) {
                return true;
            }
            Log::error("WhatsApp Logout Error: " . $response->body());
            return false;
        } catch (\Throwable $e) {
            Log::error("WhatsApp Logout Exception: " . $e->getMessage());
            return false;
        }
    }
     public function sendTextWithInstance(string $number, string $text, string $instanceApiKey): array
    {
        $url = "{$this->baseUrl}/send/text";
        $randomDelay = rand(1500, 2000);
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->post($url, [
                    'number' => $number,
                    'text' => $text,
                    'delay' => $randomDelay,
                    'options' => [
                        'presence' => 'composing',
                    ],
                ]);
            if ($response->successful()) {
                return ['success' => true, 'data' => $response->json(), 'error' => null];
            }
            return ['success' => false, 'data' => null, 'error' => $response->body()];
        } catch (\Throwable $e) {
            return ['success' => false, 'data' => null, 'error' => $e->getMessage()];
        }
    }
    
    public function sendText(string $number, string $text, ?string $instanceName = null): array|bool
{
    $instance = $instanceName ?? $this->defaultInstance;
    $url = "{$this->baseUrl}/send/text";

    $randomDelay = rand(1500, 2000);

    try {
        $response = Http::timeout($this->timeout)->withHeaders($this->getHeaders())->post($url, [
            'number' => $number,
            'text' => $text,
            'delay' => $randomDelay,
            'options' => [
                'presence' => 'composing', // إظهار حالة "يكتب..." للمستلم
            ]
        ]);

        if ($response->successful()) {
            return $response->json();
        }

        Log::error("WhatsApp SendText Error: " . $response->body());
        return false;

    } catch (\Exception $e) {
        Log::error("WhatsApp SendText Exception: " . $e->getMessage());
        return false;
    }
}

    
    public function checkNumberExists(string $number, ?string $instanceName = null, ?string $instanceApiKey = null): bool
    {
        $url = "{$this->baseUrl}/user/check";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->post($url, [
                    'number' => [$number],
                ]);

            if ($response->successful()) {
                $data = $response->json();
                return isset($data['data']['Users'][0]['IsInWhatsapp']) &&
                    $data['data']['Users'][0]['IsInWhatsapp'] === true;
            }
        } catch (\Throwable $e) {
            Log::error("WhatsApp CheckNumber Exception: " . $e->getMessage());
        }
        return false;
    }

}