<?php

namespace App\Services\Evolution;

use App\Repositories\OtpRepository;
use App\Services\Evolution\EvolutionApiService;
use App\Services\WhatsApp\MetaCloudOtpService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Models\WhatsAppInstance;

class OTPService
{
    public function __construct(private EvolutionApiService $evolutionApiService,private OtpRepository $OtpRepository,private MetaCloudOtpService $metaCloudOtpService)
    {
        
    }
    public function generateOTP($phone,$purpose)
    {
        $existingOtp=$this->OtpRepository->findByPhone($phone);
        if($existingOtp){
            $this->OtpRepository->delete($existingOtp->id);
        }
        $otp = rand(100000, 999999); 
        $expiresAt = now()->addMinutes(10); 
        $data=[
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
        try {
            $instance = WhatsAppInstance::available()->first();
            if ($instance) {
                return $this->evolutionApiService->checkNumberExists(
                    $phone,
                    $instance->name,
                    $instance->api_key
                );
            }
        } catch (\Throwable $e) {
            // fallback للنهج القديم
        }

        return $this->evolutionApiService->checkNumberExists($phone);
    }

 

    public function sendOtp($phone, string $otp): bool
    {
        $phoneStr = (string) $phone;
        if (! $this->shouldUseMeta($phoneStr)) {
            return $this->sendViaEvolution($phoneStr, $otp);
        }

        
        try {
            $this->metaCloudOtpService->sendOtp($phoneStr, $otp);
            return true;
        } catch (\Throwable $e) {
            
            Log::error('WhatsApp Meta OTP failed', [
                'phone' => $phoneStr,
                'exception' => get_class($e),
                'error' => $e->getMessage(),
            ]);

            if (! config('services.whatsapp_otp.fallback_to_evolution', true)) {
                return false;
            }

            $fallbackSent = $this->sendViaEvolution($phoneStr, $otp);

            if ($fallbackSent) {
                Log::warning('WhatsApp OTP delivered via Evolution Go fallback', [
                    'phone' => $phoneStr,
                ]);
                return true;
            }

            Log::critical('Both Meta and Evolution Go OTP providers failed', [
                'phone' => $phoneStr,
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

        private function sendViaEvolution(string $phone, string $otp): bool
    {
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

        // 2. إذا الجدول فارغ (لم تسجّل فيه أي Instance بعد) -> يستمر على النهج القديم من .env تلقائياً
        if (! $hasConfiguredInstances) {
            return $this->sendViaLegacyEvolution($phone, $message);
        }

        // 3. إذا سجّلت أرقاماً في الجدول لكن لم يُربط أي منها بعد -> أيضاً نرجع للنهج القديم مؤقتاً
        if ($instances->isEmpty()) {
            Log::warning('No connected WhatsApp instances in DB, trying legacy .env fallback.', [
                'phone' => $phone,
            ]);
            return $this->sendViaLegacyEvolution($phone, $message);
        }

        // 4. التدوير التلقائي (Round-Robin) والتحويل عند الفشل بين أرقام الجدول
        foreach ($instances as $instance) {
            $result = $this->evolutionApiService->sendTextWithInstance(
                $phone,
                $message,
                $instance->api_key
            );

            if ($result['success']) {
                $instance->markUsed();
                return true;
            }

            $error = (string) $result['error'];
            Log::error("WhatsApp SendText Failed [{$instance->name}]: {$error}");

            if (str_contains($error, 'device JID')) {
                $instance->markDisconnected($error);
            } elseif (str_contains($error, 'timed out') || str_contains($error, 'cURL error')) {
                $instance->markCooldown($error, 10);
            }
        }

        Log::critical('All available WhatsApp instances failed to send OTP', [
            'phone' => $phone,
        ]);

        return false;
    }

    private function sendViaLegacyEvolution(string $phone, string $message): bool
    {
        try {
            $response = $this->evolutionApiService->sendText($phone, $message);
            return $response !== false;
        } catch (\Throwable $e) {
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