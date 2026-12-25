<?php

namespace App\Http\Controllers\API\Auth\User;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Repositories\AppSettingRepository;
use App\Repositories\UserRepository;
use App\Services\Evolution\OTPService;
use App\Services\OtpRateLimiterService;
use App\Services\WhatsApp\WhatsAppMessageLogService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Support\PhoneNormalizer;
use Illuminate\Validation\Rule;

class UserOtpController extends Controller
{
    private WhatsAppMessageLogService $whatsAppLogService;

    public function __construct(
        private OTPService $otpService,
        private UserRepository $userRepository,
        private AppSettingRepository $appSettingRepository,
        ?WhatsAppMessageLogService $whatsAppLogService = null
    ) {
        $this->whatsAppLogService = $whatsAppLogService ?? app(WhatsAppMessageLogService::class);
    }

    public function resendOTP(Request $request)
    {
        $this->normalizeRequestPhone($request);
        $fields = $request->validate([
            'phone' => ['required', 'string', Rule::exists('users', 'phone')],
        ]);

        try {
            $appSettings = Cache::rememberForever('app_settings', function () {
                return $this->appSettingRepository->getSetting();
            });

            if ($appSettings && !$appSettings->otp_enabled) {
                return ApiResponseClass::sendError('خدمة التحقق معطلة حالياً، يرجى تسجيل الدخول مباشرة.', null, 400);
            }

            $user = $this->userRepository->findByPhone($fields['phone']);
            $otp = $this->otpService->generateOTP($fields['phone'], 'account_creation');
            $this->otpService->sendOtp($fields['phone'], $otp, [
                'user_id'   => $user ? (int) $user->id : null,
                'user_type' => 'user',
                'purpose'   => 'otp_resend',
            ]);

            return ApiResponseClass::sendResponse(null, 'Verification code has been sent to: ' . $fields['phone']);
        } catch (Exception $e) {
            return ApiResponseClass::sendError('Failed to resend OTP.', $e->getMessage(), 500);
        }
    }

    public function verifyOtpAndLogin(Request $request)
    {
        $this->normalizeRequestPhone($request);
        $fields = $request->validate([
            'phone' => ['required', 'string', Rule::exists('users', 'phone')],
            'otp'   => ['required', 'numeric'],
        ]);

        try {
            if (!$this->otpService->verifyOTP($fields['phone'], $fields['otp'])) {
                return ApiResponseClass::sendError(
                    'رمز التحقق غير صحيح أو منتهي الصلاحية',
                    [],
                    401
                );
            }

            $user = $this->userRepository->findByPhone($fields['phone']);

            $user->update([
                'phone_verified_at' => now()
            ]);

            app(OtpRateLimiterService::class)->clearCooldownOnSuccess($request, $fields['phone']);

            $token = $user->createToken($user->name . '-AuthToken')->plainTextToken;

            $this->whatsAppLogService->markVerifiedWithOtp(
                phone: (string) $fields['phone'],
                correlationId: null,
                userId: (int) $user->id,
                userType: 'user',
            );

            return ApiResponseClass::sendResponse([
                'user'       => $user,
                'token'      => $token,
                'token_type' => 'Bearer'
            ], 'OTP verified successfully. You are now logged in.');
        } catch (Exception $e) {
            return ApiResponseClass::sendError('Authentication failed. Please try again.', $e->getMessage(), 500);
        }
    }
    private function normalizeRequestPhone(Request $request): void
    {
        $rawPhone = $request->input('phone');

        if (is_string($rawPhone) || is_numeric($rawPhone)) {
            $request->merge([
                'phone' => PhoneNormalizer::normalize((string) $rawPhone),
            ]);
        }
    }
}
