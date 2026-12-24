<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppMessageLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class WhatsAppMessageLogService
{
    private const MAX_RESPONSE_LENGTH = 15000;

    private const SENSITIVE_KEYS = [
        'apikey',
        'api_key',
        'authorization',
        'token',
        'access_token',
        'secret',
        'password',
    ];

    /**
     * توليد معرّف ربط موحّد لطلب واحد (قد يتضمن أكثر من محاولة إرسال).
     */
    public function newCorrelationId(): string
    {
        return (string) Str::uuid();
    }

    /**
     * تسجيل محاولة إرسال رسالة واتساب (ناجحة أو فاشلة).
     * لا ترمي أي Exception أبداً حتى لا تعطل مسار الإرسال أو الدخول.
     */
    public function logAttempt(array $data): ?WhatsAppMessageLog
    {
        try {
            $rawPhone = isset($data['recipient_phone']) ? (string) $data['recipient_phone'] : '';
            $normalizedPhone = $this->normalizePhone($rawPhone);

            $status = ($data['status'] ?? WhatsAppMessageLog::STATUS_FAILED) === WhatsAppMessageLog::STATUS_SENT
                ? WhatsAppMessageLog::STATUS_SENT
                : WhatsAppMessageLog::STATUS_FAILED;

            $responsePayload = $this->formatResponsePayload($data['response_payload'] ?? null);
            $errorMessage = isset($data['error_message']) ? (string) $data['error_message'] : null;
            $httpStatus = isset($data['http_status']) && is_numeric($data['http_status'])
                ? (int) $data['http_status']
                : null;

            $errorCode = $data['error_code'] ?? (
                $status === WhatsAppMessageLog::STATUS_FAILED
                    ? $this->detectErrorCode($errorMessage, $responsePayload, $httpStatus)
                    : null
            );

            $request = app()->bound('request') ? request() : null;

            return WhatsAppMessageLog::create([
                'correlation_id' => $data['correlation_id'] ?? $this->newCorrelationId(),
                'user_id' => $data['user_id'] ?? null,
                'user_type' => $data['user_type'] ?? null,
                'purpose' => $data['purpose'] ?? 'otp',
                'whatsapp_instance_id' => $data['whatsapp_instance_id'] ?? null,
                'provider' => $data['provider'] ?? WhatsAppMessageLog::PROVIDER_EVOLUTION,
                'sender_name' => $data['sender_name'] ?? null,
                'sender_phone' => $data['sender_phone'] ?? null,
                'recipient_phone' => $normalizedPhone,
                'raw_recipient_phone' => ($rawPhone !== '' && $rawPhone !== $normalizedPhone) ? mb_substr($rawPhone, 0, 40) : null,
                'message_body' => $data['message_body'] ?? null,
                'status' => $status,
                'auth_outcome' => $data['auth_outcome'] ?? WhatsAppMessageLog::OUTCOME_PENDING,
                'verified_at' => $data['verified_at'] ?? null,
                'request_url' => isset($data['request_url']) ? mb_substr((string) $data['request_url'], 0, 255) : null,
                'request_payload' => $this->sanitizePayload($data['request_payload'] ?? null),
                'http_status' => $httpStatus,
                'response_payload' => $responsePayload,
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
                'duration_ms' => isset($data['duration_ms']) ? max(0, (int) $data['duration_ms']) : null,
                'ip_address' => $data['ip_address'] ?? $request?->ip(),
                'device_id' => $data['device_id'] ?? $request?->header('X-Device-Id'),
            ]);
        } catch (Throwable $e) {
            Log::warning('WhatsAppMessageLogService::logAttempt failed safely.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * تعليم أحدث محاولة (أو correlation_id محدد) بأن المستخدم دخل بـ OTP بنجاح.
     */
    public function markVerifiedWithOtp(
        string $phone,
        ?string $correlationId = null,
        ?int $userId = null,
        ?string $userType = null,
        int $lookbackMinutes = 30
    ): int {
        try {
            $targetCorrelationId = $correlationId ?: $this->findLatestCorrelationId($phone, $lookbackMinutes);

            if (! $targetCorrelationId) {
                return 0;
            }

            $updates = [
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_VERIFIED_WITH_OTP,
                'verified_at' => now(),
            ];

            if ($userId !== null) {
                $updates['user_id'] = $userId;
            }
            if ($userType !== null) {
                $updates['user_type'] = $userType;
            }

            return WhatsAppMessageLog::where('correlation_id', $targetCorrelationId)
                ->update($updates);
        } catch (Throwable $e) {
            Log::warning('WhatsAppMessageLogService::markVerifiedWithOtp failed safely.', [
                'error' => $e->getMessage(),
            ]);

            return 0;
        }
    }

       /**
     * تعليم أحدث محاولة بأن المستخدم دخل مباشرة بدون OTP بسبب تعطل الواتساب.
     * وإذا لم توجد محاولة إرسال مسجّلة مسبقاً (أو كان $forceNew = true)، يُنشئ سجل تدقيق جديداً.
     */
    public function markBypassedWithoutOtp(
        string $phone,
        ?string $correlationId = null,
        ?int $userId = null,
        ?string $userType = null,
        ?string $reason = null,
        string $purpose = 'otp',
        int $lookbackMinutes = 15,
        bool $forceNew = false
    ): ?WhatsAppMessageLog {
        try {
            $targetCorrelationId = $forceNew
                ? null
                : ($correlationId ?: $this->findLatestCorrelationId($phone, $lookbackMinutes));

            if ($targetCorrelationId) {
                $updates = [
                    'auth_outcome' => WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP,
                    'verified_at' => now(),
                ];

                if ($userId !== null) {
                    $updates['user_id'] = $userId;
                }
                if ($userType !== null) {
                    $updates['user_type'] = $userType;
                }

                WhatsAppMessageLog::where('correlation_id', $targetCorrelationId)
                    ->update($updates);

                return WhatsAppMessageLog::where('correlation_id', $targetCorrelationId)
                    ->latest('id')
                    ->first();
            }

            // إنشاء سجل تدقيق مستقل عند التجاوز بدون محاولة إرسال مسبقة (أو عند تعطيل otp_enabled)
            return $this->logAttempt([
                'correlation_id' => $this->newCorrelationId(),
                'user_id' => $userId,
                'user_type' => $userType,
                'purpose' => $purpose,
                'provider' => WhatsAppMessageLog::PROVIDER_NONE,
                'recipient_phone' => $phone,
                'status' => WhatsAppMessageLog::STATUS_FAILED,
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP,
                'verified_at' => now(),
                'error_code' => $forceNew ? 'otp_disabled' : WhatsAppMessageLog::ERROR_NO_ACTIVE_INSTANCE,
                'error_message' => $reason ?? 'Bypassed OTP due to WhatsApp delivery unavailability.',
            ]);
        } catch (Throwable $e) {
            Log::warning('WhatsAppMessageLogService::markBypassedWithoutOtp failed safely.', [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }


    /**
     * تحويل الأرقام العربية والفارسية إلى إنجليزية وتنظيف الرموز غير الرقمية.
     */
    public function normalizePhone(string $phone): string
    {
        $converted = strtr($phone, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);

        return preg_replace('/\D+/', '', $converted) ?? '';
    }

    /**
     * تصنيف كود الخطأ تلقائياً لسهولة الفلترة في لوحة التحكم.
     */
    public function detectErrorCode(?string $errorMessage, ?string $responsePayload = null, ?int $httpStatus = null): string
    {
        $haystack = mb_strtolower(trim(($errorMessage ?? '') . ' ' . ($responsePayload ?? '')));

        if (str_contains($haystack, 'not registered') || str_contains($haystack, 'not on whatsapp')) {
            return WhatsAppMessageLog::ERROR_NOT_REGISTERED;
        }

        if (str_contains($haystack, 'error 463') || str_contains($haystack, 'status 463')) {
            return WhatsAppMessageLog::ERROR_463;
        }

        if (str_contains($haystack, 'device jid') || str_contains($haystack, 'not logged in')) {
            return WhatsAppMessageLog::ERROR_DEVICE_JID_MISSING;
        }

        if (str_contains($haystack, 'timed out') || str_contains($haystack, 'curl error 28')) {
            return WhatsAppMessageLog::ERROR_TIMEOUT;
        }

        if (str_contains($haystack, 'curl error 7') || str_contains($haystack, 'failed to connect')) {
            return WhatsAppMessageLog::ERROR_CONNECTION_REFUSED;
        }

        if ($httpStatus === 400 || str_contains($haystack, 'status 400') || str_contains($haystack, 'bad-request')) {
            return WhatsAppMessageLog::ERROR_BAD_REQUEST_400;
        }

        if (str_contains($haystack, 'no connected') || str_contains($haystack, 'no active')) {
            return WhatsAppMessageLog::ERROR_NO_ACTIVE_INSTANCE;
        }

        return WhatsAppMessageLog::ERROR_OTHER;
    }


        /**
     * البحث عن أحدث correlation_id معلق (pending) لنفس الرقم خلال النافذة الزمنية المحددة.
     * يستبعد تلقائياً الإشعارات (not_applicable) والسجلات المغلقة مسبقاً.
     */
    private function findLatestCorrelationId(string $phone, int $lookbackMinutes): ?string
    {
        $clean = $this->normalizePhone($phone);

        if ($clean === '') {
            return null;
        }

        $since = now()->subMinutes($lookbackMinutes);

        $exact = WhatsAppMessageLog::where('recipient_phone', $clean)
            ->where('auth_outcome', WhatsAppMessageLog::OUTCOME_PENDING)
            ->where('created_at', '>=', $since)
            ->latest('id')
            ->value('correlation_id');

        if ($exact) {
            return $exact;
        }

        // مطابقة احتياطية بآخر 9 أرقام (مثلاً 967771234567 مع 771234567)
        if (strlen($clean) >= 9) {
            $lastNine = substr($clean, -9);

            return WhatsAppMessageLog::where('recipient_phone', 'like', '%' . $lastNine)
                ->where('auth_outcome', WhatsAppMessageLog::OUTCOME_PENDING)
                ->where('created_at', '>=', $since)
                ->latest('id')
                ->value('correlation_id');
        }

        return null;
    }


    /**
     * تنظيف الـ Request Payload من أي مفاتيح سرية بشكل متكرر (Recursive).
     */
    private function sanitizePayload(mixed $payload): ?array
    {
        if ($payload === null) {
            return null;
        }

        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            $payload = is_array($decoded) ? $decoded : ['raw' => $payload];
        }

        if (! is_array($payload)) {
            return null;
        }

        $clean = [];
        foreach ($payload as $key => $value) {
            $lowerKey = strtolower((string) $key);

            if (in_array($lowerKey, self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            $clean[$key] = is_array($value) ? $this->sanitizePayload($value) : $value;
        }

        return $clean;
    }

    /**
     * تحويل الـ Response إلى نص مقصوص بأمان لحماية حجم قاعدة البيانات.
     */
    private function formatResponsePayload(mixed $response): ?string
    {
        if ($response === null) {
            return null;
        }

        $text = is_string($response)
            ? $response
            : (json_encode($response, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '');

        if ($text === '') {
            return null;
        }

        return mb_strlen($text) > self::MAX_RESPONSE_LENGTH
            ? mb_substr($text, 0, self::MAX_RESPONSE_LENGTH) . '... [TRUNCATED]'
            : $text;
    }
}
