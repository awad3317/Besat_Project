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
    private ?array $lastSendMeta = null;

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
            'apikey' => trim((string) ($apiKey ?: $this->apiKey)),
            'Content-Type' => 'application/json',
        ];
    }

    /**
     * تنسيق رقم الجوال ليكون أرقاماً فقط مع رمز الدولة وبدون + أو مسافات
     */
    public function formatPhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? '';
    }

    /**
     * إخفاء مفتاح النسخة من أي رسالة خطأ قبل تسجيلها في السجلات
     */
    private function sanitizeForLog(string $text, ?string $apiKey = null): string
    {
        $trimmedKey = trim((string) $apiKey);
        if ($trimmedKey !== '') {
            $text = str_replace($trimmedKey, '[REDACTED]', $text);
        }

        return $text;
    }

    /**
     * إعادة الاتصال السريع للنسخة عبر المسار المؤكد POST /instance/reconnect
     */
    public function reconnectInstance(string $instanceApiKey): array
    {
        $url = "{$this->baseUrl}/instance/reconnect";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->post($url);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                    'error' => null,
                ];
            }

            Log::error('WhatsApp Reconnect Instance Error: HTTP ' . $response->status() . ' - ' . $this->sanitizeForLog($response->body(), $instanceApiKey));

            return [
                'success' => false,
                'data' => null,
                'error' => 'تعذر إعادة الاتصال السريع بسيرفر الواتساب (HTTP ' . $response->status() . ').',
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp Reconnect Instance Exception: ' . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));

            return [
                'success' => false,
                'data' => null,
                'error' => 'تعذر الوصول إلى سيرفر الواتساب حالياً.',
            ];
        }
    }

    /**
     * قطع الاتصال المؤقت للنسخة عبر المسار المؤكد POST /instance/disconnect
     */
    public function disconnectInstance(string $instanceApiKey): array
    {
        $url = "{$this->baseUrl}/instance/disconnect";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->post($url);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                    'error' => null,
                ];
            }

            Log::error('WhatsApp Disconnect Instance Error: HTTP ' . $response->status() . ' - ' . $this->sanitizeForLog($response->body(), $instanceApiKey));

            return [
                'success' => false,
                'data' => null,
                'error' => 'تعذر قطع الاتصال المؤقت بسيرفر الواتساب (HTTP ' . $response->status() . ').',
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp Disconnect Instance Exception: ' . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));

            return [
                'success' => false,
                'data' => null,
                'error' => 'تعذر الوصول إلى سيرفر الواتساب حالياً.',
            ];
        }
    }

    /**
     * دالة مساعدة اختيارية لتهيئة الاتصال POST /instance/connect كـ fallback عند الحاجة
     */
    public function connectInstance(string $instanceApiKey): array
    {
        $url = "{$this->baseUrl}/instance/connect";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->post($url, [
                    'immediate' => true,
                ]);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                    'error' => null,
                ];
            }

            Log::error('WhatsApp Connect Instance Error: HTTP ' . $response->status() . ' - ' . $this->sanitizeForLog($response->body(), $instanceApiKey));

            return [
                'success' => false,
                'data' => null,
                'error' => 'تعذر تهيئة الاتصال بسيرفر الواتساب (HTTP ' . $response->status() . ').',
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp Connect Instance Exception: ' . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));

            return [
                'success' => false,
                'data' => null,
                'error' => 'تعذر الوصول إلى سيرفر الواتساب حالياً.',
            ];
        }
    }

    /**
     * طلب رمز الربط عبر رقم الهاتف POST /instance/pair بالمسار والتنسيق المؤكد
     */
    public function getPairingCode(string $phone, string $instanceApiKey): array
    {
        $cleanPhone = $this->formatPhone($phone);
        if ($cleanPhone === '') {
            return [
                'success' => false,
                'code' => null,
                'data' => null,
                'error' => 'رقم الجوال المدخل غير صالح.',
            ];
        }

        $url = "{$this->baseUrl}/instance/pair";
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->post($url, [
                    'phone' => $cleanPhone,
                ]);

            $resData = $response->json();

            if ($response->successful() && is_array($resData)) {
                $pairingCode = $resData['data']['PairingCode']
                    ?? $resData['data']['pairingCode']
                    ?? $resData['data']['code']
                    ?? $resData['PairingCode']
                    ?? $resData['pairingCode']
                    ?? $resData['code']
                    ?? null;

                if (is_string($pairingCode) && trim($pairingCode) !== '') {
                    return [
                        'success' => true,
                        'code' => trim($pairingCode),
                        'data' => $resData,
                        'error' => null,
                    ];
                }
            }

            Log::error('WhatsApp Pairing Code Error [' . $cleanPhone . ']: HTTP ' . $response->status() . ' - ' . $this->sanitizeForLog($response->body(), $instanceApiKey));

            return [
                'success' => false,
                'code' => null,
                'data' => is_array($resData) ? $resData : null,
                'error' => 'تعذر إصدار رمز الربط عبر رقم الهاتف. يرجى المحاولة عبر الباركود (QR Code) كبديل.',
            ];
        } catch (\Throwable $e) {
            Log::error('WhatsApp Pairing Code Exception [' . $cleanPhone . ']: ' . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));

            return [
                'success' => false,
                'code' => null,
                'data' => null,
                'error' => 'انتهت مهلة الاتصال بسيرفر الواتساب. يرجى المحاولة مجدداً أو استخدام الباركود (QR Code).',
            ];
        }
    }

    /**
     * توافقية مع التسمية السابقة لطلب رمز الربط
     */
    public function requestPairingCode(string $instanceApiKey, string $phone): array
    {
        return $this->getPairingCode($phone, $instanceApiKey);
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
            if ($response->successful() && ! is_null($response->json())) {
                $resData = $response->json();
                $isConnected = isset($resData['data']['Connected']) && $resData['data']['Connected'] === true;
                $isLoggedIn = isset($resData['data']['LoggedIn']) && $resData['data']['LoggedIn'] === true;
                $state = ($isConnected && $isLoggedIn) ? 'open' : 'close';

                return [
                    'instance' => ['state' => $state],
                    'jid' => $resData['data']['JID'] ?? null,
                ];
            }
            Log::error("WhatsApp Instance Status Error [{$instance}]: " . $this->sanitizeForLog($response->body(), $instanceApiKey));
        } catch (\Throwable $e) {
            Log::error("WhatsApp Instance Status Exception [{$instance}]: " . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));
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
            if ($response->successful() && ! is_null($response->json())) {
                $resData = $response->json();
                $base64 = $resData['data']['Qrcode']
                    ?? $resData['data']['qrcode']
                    ?? $resData['data']['base64']
                    ?? $resData['Qrcode']
                    ?? $resData['qrcode']
                    ?? $resData['base64']
                    ?? null;
                $code = $resData['data']['Code'] ?? $resData['data']['code'] ?? null;
                if (is_string($base64) && trim($base64) !== '') {
                    $trimmedBase64 = trim($base64);
                    $normalizedBase64 = str_starts_with($trimmedBase64, 'data:image/')
                        ? $trimmedBase64
                        : 'data:image/png;base64,' . $trimmedBase64;

                    return [
                        'base64' => $normalizedBase64,
                        'code' => $code,
                    ];
                }
            }
            Log::error("WhatsApp Get QR Error [{$instance}]: " . $this->sanitizeForLog($response->body(), $instanceApiKey));

            return false;
        } catch (\Throwable $e) {
            Log::error("WhatsApp Get QR Exception [{$instance}]: " . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));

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
            Log::error('WhatsApp Logout Error: ' . $this->sanitizeForLog($response->body(), $instanceApiKey));

            return false;
        } catch (\Throwable $e) {
            Log::error('WhatsApp Logout Exception: ' . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));

            return false;
        }
    }

        public function sendTextWithInstance(string $number, string $text, string $instanceApiKey): array
    {
        $url = "{$this->baseUrl}/send/text";
        $randomDelay = rand(1500, 2000);

        $payload = [
            'number' => $number,
            'text' => $text,
            'delay' => $randomDelay,
            'options' => [
                'presence' => 'composing',
            ],
        ];

        $startedAt = microtime(true);

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders($instanceApiKey))
                ->post($url, $payload);

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->successful()) {
                return [
                    'success' => true,
                    'data' => $response->json(),
                    'error' => null,
                    'request_url' => $url,
                    'request_payload' => $payload,
                    'http_status' => $response->status(),
                    'response_payload' => $response->body(),
                    'duration_ms' => $durationMs,
                ];
            }

            $body = $response->body();

            return [
                'success' => false,
                'data' => null,
                'error' => $body,
                'request_url' => $url,
                'request_payload' => $payload,
                'http_status' => $response->status(),
                'response_payload' => $body,
                'duration_ms' => $durationMs,
            ];
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            return [
                'success' => false,
                'data' => null,
                'error' => $e->getMessage(),
                'request_url' => $url,
                'request_payload' => $payload,
                'http_status' => null,
                'response_payload' => $e->getMessage(),
                'duration_ms' => $durationMs,
            ];
        }
    }


    public function sendText(string $number, string $text, ?string $instanceName = null): array|bool
    {
        $this->lastSendMeta = null;

        $instance = $instanceName ?? $this->defaultInstance;
        $url = "{$this->baseUrl}/send/text";
        $randomDelay = rand(1500, 2000);

        $payload = [
            'number' => $number,
            'text' => $text,
            'delay' => $randomDelay,
            'options' => [
                'presence' => 'composing',
            ],
        ];

        $startedAt = microtime(true);

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders($this->getHeaders())
                ->post($url, $payload);

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            if ($response->successful()) {
                $this->lastSendMeta = [
                    'request_url' => $url,
                    'request_payload' => $payload,
                    'http_status' => $response->status(),
                    'response_payload' => $response->body(),
                    'error_message' => null,
                    'duration_ms' => $durationMs,
                ];

                return $response->json();
            }

            $body = $response->body();

            $this->lastSendMeta = [
                'request_url' => $url,
                'request_payload' => $payload,
                'http_status' => $response->status(),
                'response_payload' => $body,
                'error_message' => $body,
                'duration_ms' => $durationMs,
            ];

            Log::error('WhatsApp SendText Error: ' . $body);

            return false;
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);

            $this->lastSendMeta = [
                'request_url' => $url,
                'request_payload' => $payload,
                'http_status' => null,
                'response_payload' => $e->getMessage(),
                'error_message' => $e->getMessage(),
                'duration_ms' => $durationMs,
            ];

            Log::error('WhatsApp SendText Exception: ' . $e->getMessage());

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
            Log::error('WhatsApp CheckNumber Exception: ' . $this->sanitizeForLog($e->getMessage(), $instanceApiKey));
        }

        return false;
    }

    public function getLastSendMeta(): ?array
    {
        return $this->lastSendMeta;
    }
}
