<?php

namespace App\Http\Controllers\API\Auth\Driver;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Repositories\DriverRepository;
use App\Services\Evolution\OTPService;
use App\Services\OtpRateLimiterService;
use App\Services\WhatsApp\WhatsAppMessageLogService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverForgetPasswordController extends Controller
{
    private WhatsAppMessageLogService $whatsAppLogService;

    public function __construct(
        private OTPService $otpService,
        private DriverRepository $driverRepository,
        ?WhatsAppMessageLogService $whatsAppLogService = null
    ) {
        $this->whatsAppLogService = $whatsAppLogService ?? app(WhatsAppMessageLogService::class);
    }

    public function forgetPassword(Request $request)
    {
        $fields = $request->validate([
            'phone' => ['required', 'string', Rule::exists('drivers', 'phone')],
        ]);

        try {
            $driver = $this->driverRepository->findByPhone($fields['phone']);
            $otp = $this->otpService->generateOTP($fields['phone'], 'forgetPassword');

            $this->otpService->sendOtp($fields['phone'], $otp, [
                'user_id'   => $driver ? (int) $driver->id : null,
                'user_type' => 'driver',
                'purpose'   => 'otp_forgot_password',
            ]);

            return ApiResponseClass::sendResponse(null, 'Verification code has been sent to: ' . $fields['phone']);
        } catch (Exception $e) {
            return ApiResponseClass::sendError(null, 'Failed to send verification code. Please try again later.' . $e->getMessage());
        }
    }

    public function resetPassword(Request $request)
    {
        $fields = $request->validate([
            'phone'        => ['required', 'string', Rule::exists('drivers', 'phone')],
            'otp'          => ['required', 'numeric'],
            'new_password' => ['required', 'string', 'min:8'],
        ]);

        try {
            if (!$this->otpService->verifyOTP($fields['phone'], $fields['otp'])) {
                return ApiResponseClass::sendError('Invalid or expired verification code', [], 400);
            }

            $driver = $this->driverRepository->findByPhone($fields['phone']);
            $this->driverRepository->update(['password' => $fields['new_password']], $driver->id);
            app(OtpRateLimiterService::class)->clearCooldownOnSuccess($request, $fields['phone']);

            $this->whatsAppLogService->markVerifiedWithOtp(
                phone: (string) $fields['phone'],
                correlationId: null,
                userId: (int) $driver->id,
                userType: 'driver',
            );

            return ApiResponseClass::sendResponse(null, 'Password has been updated successfully');
        } catch (Exception $e) {
            return ApiResponseClass::sendError(null, 'Failed to reset password. Please try again later.' . $e->getMessage());
        }
    }
}
