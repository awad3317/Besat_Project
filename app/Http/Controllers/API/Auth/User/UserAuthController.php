<?php

namespace App\Http\Controllers\API\Auth\User;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Models\WhatsAppMessageLog;
use App\Repositories\AppSettingRepository;
use App\Repositories\UserDeviceRepository;
use App\Repositories\UserRepository;
use App\Services\Evolution\OTPService;
use App\Services\WhatsApp\WhatsAppMessageLogService;
use Exception;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Rules\ValidPhoneNumber;
use App\Support\PhoneNormalizer;

class UserAuthController extends Controller
{
    private WhatsAppMessageLogService $whatsAppLogService;

    /**
     * Create a new class instance.
     */
    public function __construct(
        private UserRepository $UserRepository,
        private OTPService $otpService,
        private UserDeviceRepository $userDeviceRepository,
        private AppSettingRepository $appSettingRepository,
        ?WhatsAppMessageLogService $whatsAppLogService = null
    ) {
        $this->whatsAppLogService = $whatsAppLogService ?? app(WhatsAppMessageLogService::class);
    }

    public function register(Request $request)
    {
        try {
            $input = $request->all();
            if (isset($input['phone']) && (is_string($input['phone']) || is_numeric($input['phone']))) {
                $input['phone'] = PhoneNormalizer::normalize((string) $input['phone']);
            }
            if (isset($input['whatsapp_number']) && (is_string($input['whatsapp_number']) || is_numeric($input['whatsapp_number']))) {
                $normalizedWhatsapp = PhoneNormalizer::normalize((string) $input['whatsapp_number']);
                $input['whatsapp_number'] = $normalizedWhatsapp === '' ? null : $normalizedWhatsapp;
            }
            $validator = Validator::make($input, [
                'phone'           => ['bail', 'required', 'string', new ValidPhoneNumber(), Rule::unique('users', 'phone')],
                'whatsapp_number' => ['bail', 'nullable', 'string', new ValidPhoneNumber()],
                'name'            => ['required', 'string', 'max:100'],
                'gender' => ['required', Rule::in(['female', 'male'])],
            ], [
                'phone.required' => 'يرجى إدخال رقم الهاتف.',
                'phone.unique' => 'رقم الهاتف مسجل لدينا مسبقاً.',
                'name.required' => 'يرجى إدخال الاسم.',
                'gender.required'=> 'يرجى اختيار الجنس.',
            ]);
            if ($validator->fails()) {
                return ApiResponseClass::sendValidationError(
                    $validator->errors()->first() ?: 'فشل التحقق من البيانات',
                    $validator->errors(),
                    422
                );
            }
            $fields = $validator->validated();
            $appSettings = Cache::rememberForever('app_settings', function () {
                return $this->appSettingRepository->getSetting();
            });
            $isOtpEnabled = $appSettings ? $appSettings->otp_enabled : true;
            if (!$isOtpEnabled) {
                $fields['phone_verified_at'] = now();
            }
            $user = $this->UserRepository->store($fields);
            if ($isOtpEnabled) {
                $otp = $this->otpService->generateOTP($fields['phone'], 'account_creation');
                $isOtpSent = $this->otpService->sendOtp($fields['phone'], $otp, [
                    'user_id'   => (int) $user->id,
                    'user_type' => 'user',
                    'purpose'   => 'otp_register',
                ]);

                if ($isOtpSent) {
                    return ApiResponseClass::sendResponse([
                        'phone'        => $fields['phone'],
                        'otp_required' => true
                    ], 'تم إرسال رمز التحقق إلى الواتساب للرقم: ' . $fields['phone']);
                }

                // منع التسجيل والتجاوز إذا كان الرقم لا يملك واتساب أو صيغته غير صالحة
                if ($this->otpService->isInvalidRecipientError()) {
                    if (in_array(SoftDeletes::class, class_uses_recursive($user), true)) {
                        $user->forceDelete();
                    } else {
                        $user->delete();
                    }

                    $errorMessage = $this->invalidWhatsAppMessage();

                    return ApiResponseClass::sendError($errorMessage, ['phone' => [$errorMessage]], 422);
                }
            }

            if (is_null($user->phone_verified_at)) {
                $user->update(['phone_verified_at' => now()]);
            }
            $token = $user->createToken($user->name . '-AuthToken')->plainTextToken;

            $this->whatsAppLogService->markBypassedWithoutOtp(
                phone: (string) $fields['phone'],
                correlationId: $isOtpEnabled ? $this->otpService->getLastCorrelationId() : null,
                userId: (int) $user->id,
                userType: 'user',
                reason: $isOtpEnabled
                    ? 'Fail-Open bypass: WhatsApp OTP delivery failed during user registration.'
                    : 'OTP disabled globally in app_settings (otp_enabled = false).',
                purpose: 'otp_register',
                forceNew: !$isOtpEnabled,
            );

            return ApiResponseClass::sendResponse([
                'user'         => $user,
                'token'        => $token,
                'token_type'   => 'Bearer',
                'otp_required' => false
            ], 'تم إنشاء الحساب وتفعيله مباشرة لعدم تفعيل نظام التحقق.');

        } catch (Exception $e) {
            Log::error('Error in user registration: ' . $e->getMessage());
            return ApiResponseClass::sendError('حدث خطأ أثناء إنشاء الحساب. يرجى المحاولة لاحقاً.', $e->getMessage(), 500);
        }
    }

    public function login(Request $request)
    {
        try {
            $input = $request->all();
            if (isset($input['phone']) && (is_string($input['phone']) || is_numeric($input['phone']))) {
                $input['phone'] = PhoneNormalizer::normalize((string) $input['phone']);
            }
            $validator = Validator::make($input, [
                'phone' => ['required', 'string'],
            ], [
                'phone.required' => 'حقل رقم الهاتف مطلوب.',
                'phone.string'   => 'يجب أن يكون رقم الهاتف نصًا صالحًا.',
            ]);

            if ($validator->fails()) {
                return ApiResponseClass::sendValidationError('فشل التحقق من البيانات', $validator->errors(), 422);
            }
            $fields = $validator->validated();

            $appSettings = Cache::rememberForever('app_settings', function () {
                return $this->appSettingRepository->getSetting();
            });

            $isOtpEnabled = $appSettings ? $appSettings->otp_enabled : true;
            $user = $this->UserRepository->findByPhone($fields['phone']);

            if (!$user) {
                return ApiResponseClass::sendError('البيانات المدخلة غير صحيحة', 'رقم الهاتف غير مسجل لدينا', 401);
            }
            if ($user->type === 'admin') {
                return ApiResponseClass::sendError('لا يمكن للمشرفين تسجيل الدخول من خلال هذا التطبيق', null, 403);
            }
            if ($user->is_banned) {
                return ApiResponseClass::sendError('الحساب محظور', null, 401);
            }
            if ($isOtpEnabled) {
                $otp = $this->otpService->generateOTP($user->phone, 'login_verification');
                $isOtpSent = $this->otpService->sendOtp($user->phone, $otp, [
                    'user_id'   => (int) $user->id,
                    'user_type' => 'user',
                    'purpose'   => 'otp_login',
                ]);

                if ($isOtpSent) {
                    return ApiResponseClass::sendResponse([
                        'phone'        => $user->phone,
                        'otp_required' => true
                    ], 'تم إرسال رمز التحقق (OTP) إلى رقمك.');
                }

                // منع الدخول والتجاوز إذا كان الرقم لا يملك واتساب أو صيغته غير صالحة
                if ($this->otpService->isInvalidRecipientError()) {
                    $errorMessage = $this->invalidWhatsAppMessage();

                    return ApiResponseClass::sendError($errorMessage, ['phone' => [$errorMessage]], 422);
                }
            }

            if (is_null($user->phone_verified_at)) {
                $user->update(['phone_verified_at' => now()]);
            }
            $token = $user->createToken($user->name . '-AuthToken')->plainTextToken;

            $this->whatsAppLogService->markBypassedWithoutOtp(
                phone: (string) $user->phone,
                correlationId: $isOtpEnabled ? $this->otpService->getLastCorrelationId() : null,
                userId: (int) $user->id,
                userType: 'user',
                reason: $isOtpEnabled
                    ? 'Fail-Open bypass: WhatsApp OTP delivery failed during user login.'
                    : 'OTP disabled globally in app_settings (otp_enabled = false).',
                purpose: 'otp_login',
                forceNew: !$isOtpEnabled,
            );

            return ApiResponseClass::sendResponse([
                'user'         => $user,
                'token'        => $token,
                'token_type'   => 'Bearer',
                'otp_required' => false
            ], 'تم تسجيل الدخول بنجاح');

        } catch (Exception $e) {
            Log::error('Error in user login process: ' . $e->getMessage());
            return ApiResponseClass::sendError('حدث خطأ أثناء محاولة تسجيل الدخول. يرجى المحاولة لاحقاً.', $e->getMessage(), 500);
        }
    }

    private function invalidWhatsAppMessage(): string
    {
        if ($this->otpService->getLastErrorCode() === WhatsAppMessageLog::ERROR_BAD_REQUEST_400) {
            return 'صيغة رقم الهاتف غير صالحة، يرجى التحقق من الرقم والمحاولة مرة أخرى.';
        }

        return 'رقم الهاتف غير مسجل في واتساب، يرجى إدخال رقم مرتبط بحساب واتساب.';
    }

    public function logout(Request $request)
    {
        $user = auth('sanctum')->user();
        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $this->userDeviceRepository->deleteByTokenID($currentToken->id);
            $currentToken->delete();
        }
        return ApiResponseClass::sendResponse(null, 'تم تسجيل الخروج بنجاح');
    }

    public function checkUserExistence(Request $request)
    {
        try {
            $input = $request->all();
            if (isset($input['phone']) && (is_string($input['phone']) || is_numeric($input['phone']))) {
                $input['phone'] = PhoneNormalizer::normalize((string) $input['phone']);
            }
            $validator = Validator::make($input, [
                'phone' => ['required', 'string', 'max:20'],
            ]);
            if ($validator->fails()) {
                return ApiResponseClass::sendValidationError('فشل التحقق من البيانات', $validator->errors(), 422);
            }
            $fields = $validator->validated();
            $userExists = $this->UserRepository->findByPhone($fields['phone']);
            if ($userExists) {
                return ApiResponseClass::sendResponse(['is_exists' => true], 'المستخدم موجود في النظام', 200);
            }
            return ApiResponseClass::sendResponse(['is_exists' => false], 'المستخدم غير موجود', 200);
        } catch (Exception $e) {
            Log::error('Error context description: ' . $e->getMessage());
            return ApiResponseClass::sendError('Failed to process the request. Please try again later.', $e->getMessage(), 500);
        }
    }
}
