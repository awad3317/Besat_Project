<?php

namespace App\Services\Evolution;

use App\Models\WhatsAppInstance;
use App\Models\WhatsAppMessageLog;
use App\Repositories\OtpRepository;
use App\Services\WhatsApp\MetaCloudOtpService;
use App\Services\WhatsApp\WhatsAppMessageLogService;
use App\Support\PhoneNormalizer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OTPService
{
    private WhatsAppMessageLogService $logService;

    private ?string $lastCorrelationId = null;

    private ?string $lastErrorCode = null;

    public function __construct(
        private EvolutionApiService $evolutionApiService,
        private OtpRepository $OtpRepository,
        private MetaCloudOtpService $metaCloudOtpService,
        ?WhatsAppMessageLogService $logService = null
    ) {
        $this->logService = $logService ?? app(WhatsAppMessageLogService::class);
    }

    public function getLastCorrelationId(): ?string
    {
        return $this->lastCorrelationId;
    }

    public function getLastErrorCode(): ?string
    {
        return $this->lastErrorCode;
    }

    public function isInvalidRecipientError(): bool
    {
        return in_array($this->lastErrorCode, [
            WhatsAppMessageLog::ERROR_NOT_REGISTERED,
            WhatsAppMessageLog::ERROR_BAD_REQUEST_400,
        ], true);
    }

    public function generateOTP($phone, $purpose)
    {
        $existingOtp = $this->OtpRepository->findByPhone($phone);
        if ($existingOtp) {
            $this->OtpRepository->delete($existingOtp->id);
        }
        $otp = rand(100000, 999999);
        $expiresAt = now()->addMinutes(10);
        $data = [
            'phone' => $phone,
            'code' => $otp,
            'expires_at' => $expiresAt,
            'purpose' => $purpose,
        ];
        $this->OtpRepository->store($data);

        return $otp;
    }

    public function verifyOTP($phone, $code)
    {
        $otp = $this->OtpRepository->verifyOTP($phone, $code);

        if ($otp) {
            $otp->is_used = true;
            $otp->save();

            return true;
        }

        return false;
    }

    public function hasWhatsApp(string $phone): bool
    {
        $cleanPhone = PhoneNormalizer::normalize($phone) ?? '';
        $phoneToCheck = $cleanPhone !== '' ? $cleanPhone : $phone;

        try {
            $instance = WhatsAppInstance::available()->first();
            if ($instance) {
                return $this->evolutionApiService->checkNumberExists(
                    $phoneToCheck,
                    $instance->name,
                    $instance->api_key
                );
            }
        } catch (\Throwable $e) {
            // fallback للنهج القديم
        }

        return $this->evolutionApiService->checkNumberExists($phoneToCheck);
    }

    public function sendOtp($phone, string $otp, array $context = []): bool
    {
        $this->lastCorrelationId = null;
        $this->lastErrorCode = null;

        $rawPhone = (string) $phone;
        $normalizedPhone = PhoneNormalizer::normalize($rawPhone) ?? '';
        $phoneToSend = $normalizedPhone !== '' ? $normalizedPhone : $rawPhone;

        $correlationId = $context['correlation_id'] ?? $this->logService->newCorrelationId();
        $this->lastCorrelationId = $correlationId;

        if (! $this->shouldUseMeta($phoneToSend)) {
            return $this->sendViaEvolution($phoneToSend, $rawPhone, $otp, $correlationId, $context);
        }

        $metaCfg = config('services.whatsapp_otp.meta', []);
        $metaVersion = (string) ($metaCfg['version'] ?? 'v21.0');
        $metaPhoneId = (string) ($metaCfg['phone_id'] ?? '');
        $metaTemplate = (string) ($metaCfg['template_name'] ?? 'otp');
        $metaUrl = $metaPhoneId !== ''
            ? "https://graph.facebook.com/{$metaVersion}/{$metaPhoneId}/messages"
            : null;
        $metaMessageSummary = "[Meta Template: {$metaTemplate}] OTP: {$otp}";
        $metaRequestPayload = [
            'to' => $phoneToSend,
            'template' => $metaTemplate,
        ];

        $startedAt = microtime(true);

        try {
            $metaResponse = $this->metaCloudOtpService->sendOtp($phoneToSend, $otp);
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $this->lastErrorCode = null;

            $this->logService->logAttempt([
                'correlation_id' => $correlationId,
                'user_id' => $context['user_id'] ?? null,
                'user_type' => $context['user_type'] ?? null,
                'purpose' => $context['purpose'] ?? 'otp',
                'whatsapp_instance_id' => null,
                'provider' => WhatsAppMessageLog::PROVIDER_META,
                'sender_name' => $metaTemplate,
                'sender_phone' => $metaPhoneId !== '' ? $metaPhoneId : null,
                'recipient_phone' => $rawPhone,
                'message_body' => $metaMessageSummary,
                'status' => WhatsAppMessageLog::STATUS_SENT,
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
                'request_url' => $metaUrl,
                'request_payload' => $metaRequestPayload,
                'http_status' => 200,
                'response_payload' => $metaResponse,
                'error_message' => null,
                'duration_ms' => $durationMs,
            ]);

            return true;
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $decodedError = json_decode($e->getMessage(), true);
            $httpStatus = is_array($decodedError) && isset($decodedError['http_status'])
                ? (int) $decodedError['http_status']
                : null;
            $detectedErrorCode = $this->logService->detectErrorCode($e->getMessage(), $e->getMessage(), $httpStatus);
            $this->lastErrorCode = $detectedErrorCode;

            $this->logService->logAttempt([
                'correlation_id' => $correlationId,
                'user_id' => $context['user_id'] ?? null,
                'user_type' => $context['user_type'] ?? null,
                'purpose' => $context['purpose'] ?? 'otp',
                'whatsapp_instance_id' => null,
                'provider' => WhatsAppMessageLog::PROVIDER_META,
                'sender_name' => $metaTemplate,
                'sender_phone' => $metaPhoneId !== '' ? $metaPhoneId : null,
                'recipient_phone' => $rawPhone,
                'message_body' => $metaMessageSummary,
                'status' => WhatsAppMessageLog::STATUS_FAILED,
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
                'request_url' => $metaUrl,
                'request_payload' => $metaRequestPayload,
                'http_status' => $httpStatus,
                'response_payload' => $e->getMessage(),
                'error_code' => $detectedErrorCode,
                'error_message' => $e->getMessage(),
                'duration_ms' => $durationMs,
            ]);

            Log::error('WhatsApp Meta OTP failed', [
                'phone' => $phoneToSend,
                'exception' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            if (! config('services.whatsapp_otp.fallback_to_evolution', true)) {
                return false;
            }

            $fallbackSent = $this->sendViaEvolution($phoneToSend, $rawPhone, $otp, $correlationId, $context);

            if ($fallbackSent) {
                Log::warning('WhatsApp OTP delivered via Evolution Go fallback', [
                    'phone' => $phoneToSend,
                ]);

                return true;
            }

            Log::critical('Both Meta and Evolution Go OTP providers failed', [
                'phone' => $phoneToSend,
                'meta_error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private function shouldUseMeta(string $phone): bool
    {
        if (config('services.whatsapp_otp.driver', 'evolution') === 'meta') {
            return true;
        }

        $testNumbers = config('services.whatsapp_otp.meta_test_numbers', []);
        if (empty($testNumbers)) {
            return false;
        }

        $normalizedTarget = $this->metaCloudOtpService->normalizePhone($phone);

        foreach ($testNumbers as $testNumber) {
            if ($this->metaCloudOtpService->normalizePhone($testNumber) === $normalizedTarget) {
                return true;
            }
        }

        return false;
    }

    private function sendViaEvolution(
        string $phone,
        string $rawPhone,
        string $otp,
        string $correlationId,
        array $context = []
    ): bool {
        $message = $this->buildOtpMessage($otp);

        // 1. محاولة جلب الأرقام من الجدول (مع حماية لو لم يتم عمل migrate بعد)
        try {
            $hasConfiguredInstances = WhatsAppInstance::exists();
            $instances = $hasConfiguredInstances
                ? WhatsAppInstance::available()->get()
                : collect();
        } catch (\Throwable $e) {
            Log::warning('whatsapp_instances table not ready, falling back to legacy .env config.');
            $hasConfiguredInstances = false;
            $instances = collect();
        }

        // 2. إذا الجدول فارغ -> يستمر على النهج القديم من .env تلقائياً
        if (! $hasConfiguredInstances) {
            return $this->sendViaLegacyEvolution($phone, $rawPhone, $message, $correlationId, $context);
        }

        // 3. إذا سجّلت أرقاماً في الجدول لكن لا يوجد أي رقم متصل/متاح الآن -> نسجّل الحدث ثم نرجع للـ Legacy مؤقتاً
        if ($instances->isEmpty()) {
            Log::warning('No connected WhatsApp instances in DB, trying legacy .env fallback.', [
                'phone' => $phone,
            ]);

            $this->lastErrorCode = WhatsAppMessageLog::ERROR_NO_ACTIVE_INSTANCE;

            $this->logService->logAttempt([
                'correlation_id' => $correlationId,
                'user_id' => $context['user_id'] ?? null,
                'user_type' => $context['user_type'] ?? null,
                'purpose' => $context['purpose'] ?? 'otp',
                'whatsapp_instance_id' => null,
                'provider' => WhatsAppMessageLog::PROVIDER_NONE,
                'sender_name' => null,
                'sender_phone' => null,
                'recipient_phone' => $rawPhone,
                'message_body' => $message,
                'status' => WhatsAppMessageLog::STATUS_FAILED,
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
                'error_code' => WhatsAppMessageLog::ERROR_NO_ACTIVE_INSTANCE,
                'error_message' => 'No connected WhatsApp instances in DB, trying legacy .env fallback.',
            ]);

            return $this->sendViaLegacyEvolution($phone, $rawPhone, $message, $correlationId, $context);
        }

        // 4. التدوير التلقائي (Round-Robin) والتحويل عند الفشل بين أرقام الجدول
        foreach ($instances as $instance) {
            $result = $this->evolutionApiService->sendTextWithInstance(
                $phone,
                $message,
                $instance->api_key
            );

            $isSent = (bool) ($result['success'] ?? false);
            $error = $isSent ? '' : (string) ($result['error'] ?? '');
            $httpStatus = isset($result['http_status']) ? (int) $result['http_status'] : null;
            $rawResponsePayload = $result['response_payload'] ?? ($isSent ? ($result['data'] ?? null) : $error);

            $detectedErrorCode = null;
            if (! $isSent) {
                $responseStr = is_string($rawResponsePayload)
                    ? $rawResponsePayload
                    : ($rawResponsePayload !== null ? json_encode($rawResponsePayload, JSON_UNESCAPED_UNICODE) : null);
                $detectedErrorCode = $this->logService->detectErrorCode($error, $responseStr, $httpStatus);
                $this->lastErrorCode = $detectedErrorCode;
            } else {
                $this->lastErrorCode = null;
            }

            $this->logService->logAttempt([
                'correlation_id' => $correlationId,
                'user_id' => $context['user_id'] ?? null,
                'user_type' => $context['user_type'] ?? null,
                'purpose' => $context['purpose'] ?? 'otp',
                'whatsapp_instance_id' => $instance->id,
                'provider' => WhatsAppMessageLog::PROVIDER_EVOLUTION,
                'sender_name' => $instance->name,
                'sender_phone' => $instance->phone_number,
                'recipient_phone' => $rawPhone,
                'message_body' => $message,
                'status' => $isSent ? WhatsAppMessageLog::STATUS_SENT : WhatsAppMessageLog::STATUS_FAILED,
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
                'request_url' => $result['request_url'] ?? null,
                'request_payload' => $result['request_payload'] ?? null,
                'http_status' => $httpStatus,
                'response_payload' => $rawResponsePayload,
                'error_code' => $detectedErrorCode,
                'error_message' => $isSent ? null : $error,
                'duration_ms' => $result['duration_ms'] ?? null,
            ]);

            if ($isSent) {
                $instance->markUsed();

                return true;
            }

            Log::error("WhatsApp SendText Failed [{$instance->name}]: {$error}");

            // الرقم غير مسجل في واتساب أو صيغته غير صالحة: لا نعاقب النسخة ولا نجرّب بقية الأرقام
            if (in_array($detectedErrorCode, [
                WhatsAppMessageLog::ERROR_NOT_REGISTERED,
                WhatsAppMessageLog::ERROR_BAD_REQUEST_400,
            ], true)) {
                return false;
            }

            if ($detectedErrorCode === WhatsAppMessageLog::ERROR_DEVICE_JID_MISSING) {
                $instance->markDisconnected($error);
            } elseif ($detectedErrorCode === WhatsAppMessageLog::ERROR_463) {
                // تقييد مؤقت من واتساب (Reach-out Timelock): تهدئة ساعتين والانتقال للنسخة التالية
                $instance->markCooldown($error, 120);
            } elseif (in_array($detectedErrorCode, [
                WhatsAppMessageLog::ERROR_TIMEOUT,
                WhatsAppMessageLog::ERROR_CONNECTION_REFUSED,
            ], true)) {
                $instance->markCooldown($error, 10);
            }
        }

        Log::critical('All available WhatsApp instances failed to send OTP', [
            'phone' => $phone,
        ]);

        return false;
    }

    private function sendViaLegacyEvolution(
        string $phone,
        string $rawPhone,
        string $message,
        string $correlationId,
        array $context = []
    ): bool {
        $defaultInstance = (string) config('services.evolution.default_instance', '');

        try {
            $response = $this->evolutionApiService->sendText($phone, $message);
            $meta = $this->evolutionApiService->getLastSendMeta() ?? [];
            $isSent = $response !== false;
            $httpStatus = isset($meta['http_status']) ? (int) $meta['http_status'] : null;
            $rawResponsePayload = $meta['response_payload'] ?? ($isSent ? $response : null);
            $errorMsg = $isSent ? null : ($meta['error_message'] ?? 'Legacy Evolution sendText returned false.');

            $detectedErrorCode = null;
            if (! $isSent) {
                $responseStr = is_string($rawResponsePayload)
                    ? $rawResponsePayload
                    : ($rawResponsePayload !== null ? json_encode($rawResponsePayload, JSON_UNESCAPED_UNICODE) : null);
                $detectedErrorCode = $this->logService->detectErrorCode($errorMsg, $responseStr, $httpStatus);
                $this->lastErrorCode = $detectedErrorCode;
            } else {
                $this->lastErrorCode = null;
            }

            $this->logService->logAttempt([
                'correlation_id' => $correlationId,
                'user_id' => $context['user_id'] ?? null,
                'user_type' => $context['user_type'] ?? null,
                'purpose' => $context['purpose'] ?? 'otp',
                'whatsapp_instance_id' => null,
                'provider' => WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY,
                'sender_name' => $defaultInstance !== '' ? $defaultInstance : null,
                'sender_phone' => null,
                'recipient_phone' => $rawPhone,
                'message_body' => $message,
                'status' => $isSent ? WhatsAppMessageLog::STATUS_SENT : WhatsAppMessageLog::STATUS_FAILED,
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
                'request_url' => $meta['request_url'] ?? null,
                'request_payload' => $meta['request_payload'] ?? null,
                'http_status' => $httpStatus,
                'response_payload' => $rawResponsePayload,
                'error_code' => $detectedErrorCode,
                'error_message' => $errorMsg,
                'duration_ms' => $meta['duration_ms'] ?? null,
            ]);

            return $isSent;
        } catch (\Throwable $e) {
            $meta = $this->evolutionApiService->getLastSendMeta() ?? [];
            $httpStatus = isset($meta['http_status']) ? (int) $meta['http_status'] : null;
            $rawResponsePayload = $meta['response_payload'] ?? $e->getMessage();
            $responseStr = is_string($rawResponsePayload)
                ? $rawResponsePayload
                : json_encode($rawResponsePayload, JSON_UNESCAPED_UNICODE);
            $detectedErrorCode = $this->logService->detectErrorCode($e->getMessage(), $responseStr, $httpStatus);
            $this->lastErrorCode = $detectedErrorCode;

            $this->logService->logAttempt([
                'correlation_id' => $correlationId,
                'user_id' => $context['user_id'] ?? null,
                'user_type' => $context['user_type'] ?? null,
                'purpose' => $context['purpose'] ?? 'otp',
                'whatsapp_instance_id' => null,
                'provider' => WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY,
                'sender_name' => $defaultInstance !== '' ? $defaultInstance : null,
                'sender_phone' => null,
                'recipient_phone' => $rawPhone,
                'message_body' => $message,
                'status' => WhatsAppMessageLog::STATUS_FAILED,
                'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
                'request_url' => $meta['request_url'] ?? null,
                'request_payload' => $meta['request_payload'] ?? null,
                'http_status' => $httpStatus,
                'response_payload' => $rawResponsePayload,
                'error_code' => $detectedErrorCode,
                'error_message' => $e->getMessage(),
                'duration_ms' => $meta['duration_ms'] ?? null,
            ]);

            Log::error('WhatsApp Legacy Evolution OTP Error: ' . $e->getMessage());

            return false;
        }
    }

    private function buildOtpMessage(string $otp): string
    {
        $greetings = ['مرحباً بك', 'أهلاً بك', 'تحية طيبة', 'أهلاً بك عزيزي العميل', 'يا هلا بك'];
        $systemNames = ['في تطبيق بساط', 'عبر منصة بساط', 'في بساط', 'مع خدمات بساط'];
        $actions = ['كود التحقق الخاص بك هو:', 'رمز الدخول الخاص بك:', 'كود التفعيل هو:', 'الرمز السري الخاص بك:'];
        $warnings = ['لا تشارك هذا الكود مع أحد.', 'يرجى الحفاظ على سرية الكود.', 'هذا الكود سري للغاية.', 'تأكد من عدم مشاركة الرمز.'];

        $greeting = $greetings[array_rand($greetings)];
        $systemName = $systemNames[array_rand($systemNames)];
        $action = $actions[array_rand($actions)];
        $warning = $warnings[array_rand($warnings)];

        $ref = Str::random(5);
        $time = now()->format('H:i:s');

        $message = "{$greeting} {$systemName} 🛡️\n\n";
        $message .= "{$action} *{$otp}*\n";
        $message .= "⏳ صالح لمدة 10 دقائق. {$warning}\n\n";
        $message .= "💡 للمساعدة، يمكنك الرد على هذه الرسالة.\n";
        $message .= "`[Ref: {$ref}-{$time}]`";

        return $message;
    }
}
