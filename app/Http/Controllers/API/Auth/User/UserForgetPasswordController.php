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
use Illuminate\Validation\Rule;

class UserForgetPasswordController extends Controller
{
    private WhatsAppMessageLogService $whatsAppLogService;

    public function __construct(
        private OTPService $otpService,
        private UserRepository $UserRepository,
        private AppSettingRepository $appSettingRepository,
        ?WhatsAppMessageLogService $whatsAppLogService = null
    ) {
        $this->whatsAppLogService = $whatsAppLogService ?? app(WhatsAppMessageLogService::class);
    }

    public function forgetPassword(Request $request)
    {
        $fields = $request->validate([
            'phone' => ['required', 'string', Rule::exists('users', 'phone')],
        ]);

        try {
            $appSettings = Cache::rememberForever('app_settings', function () {
                return $this->appSettingRepository->getSetting();
            });

            if ($appSettings && !$appSettings->otp_enabled) {
                return ApiResponseClass::sendError(
                    'خدمة استعادة كلمة المرور معطلة حالياً. يرجى التواصل مع الدعم الفني عبر الواتساب للمساعدة.',
                    null,
                    400
                );
            }

            $user = $this->UserRepository->findByPhone($fields['phone']);
            $otp = $this->otpService->generateOTP($fields['phone'], 'forgetPassword');

            $this->otpService->sendOtp($fields['phone'], $otp, [
                'user_id'   => $user ? (int) $user->id : null,
                'user_type' => 'user',
                'purpose'   => 'otp_forgot_password',
            ]);

            return ApiResponseClass::sendResponse(
                ['otp_required' => true],
                'Verification code has been sent to: ' . $fields['phone']
            );
        } catch (Exception $e) {
            return ApiResponseClass::sendError('Failed to send verification code. Please try again later.', $e->getMessage(), 500);
        }
    }

    public function resetPassword(Request $request)
    {
        $fields = $request->validate([
            'phone'    => ['required', 'string', Rule::exists('users', 'phone')],
            'otp'      => ['required', 'numeric'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        try {
            $appSettings = Cache::rememberForever('app_settings', function () {
                return $this->appSettingRepository->getSetting();
            });

            if ($appSettings && !$appSettings->otp_enabled) {
                return ApiResponseClass::sendError('خدمة استعادة كلمة المرور معطلة حالياً.', null, 400);
            }

            if (!$this->otpService->verifyOTP($fields['phone'], $fields['otp'])) {
                return ApiResponseClass::sendError('Invalid or expired verification code', [], 400);
            }

            $user = $this->UserRepository->findByPhone($fields['phone']);

            $this->UserRepository->update([
                'password' => $fields['password']
            ], $user->id);

            app(OtpRateLimiterService::class)->clearCooldownOnSuccess($request, $fields['phone']);

            $user->tokens()->delete();

            $this->whatsAppLogService->markVerifiedWithOtp(
                phone: (string) $fields['phone'],
                correlationId: null,
                userId: (int) $user->id,
                userType: 'user',
            );

            return ApiResponseClass::sendResponse(null, 'Password has been updated successfully');
        } catch (Exception $e) {
            return ApiResponseClass::sendError('Failed to reset password. Please try again later.', $e->getMessage(), 500);
        }
    }
}
