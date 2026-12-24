# خريطة دمج وتكامل `WhatsAppMessageLogService` في مشروع بساط (Audit & Integration Plan)

> **حالة المستند:** تحليل وتخطيط هندسي فقط (لم يتم تعديل أي ملف PHP أو Blade أو Route أو Migration).  
> **المرجعيات المفحوصة فعلياً:** `app/Models/WhatsAppMessageLog.php`، `app/Services/WhatsApp/WhatsAppMessageLogService.php`، `database/migrations/2026_12_24_163507_create_whatsapp_message_logs_table.php`، وكامل مجلدات `app/` و `routes/` و `config/`.

---

## 1. ملخص تدفق النظام الحالي (End-to-End Flow)

### أ) مسار المصادقة والـ OTP للعملاء (`User`)
```text
[Mobile App - User]
   │
   ├── POST /api/user/register ──► UserAuthController::register()
   │      ├── otp_enabled = false ──────────────────────────────► تفعيل فوري + Sanctum Token (BYPASS: إعداد معطّل)
   │      └── otp_enabled = true  ──► OTPService::generateOTP('account_creation')
   │                                  ──► OTPService::sendOtp($fields['phone'], $otp)
   │                                       ├── نجاح ($isOtpSent = true)  ──► إرجاع otp_required = true (بانتظار verifyOtpAndLogin)
   │                                       └── فشل ($isOtpSent = false)  ──► سقوط تلقائي (Fail-Open): تفعيل فوري + Sanctum Token (BYPASS!)
   │
   ├── POST /api/user/login ─────► UserAuthController::login()
   │      ├── otp_enabled = false ──────────────────────────────► تفعيل فوري + Sanctum Token (BYPASS: إعداد معطّل)
   │      └── otp_enabled = true  ──► OTPService::generateOTP('login_verification')
   │                                  ──► OTPService::sendOtp($user->phone, $otp)
   │                                       ├── نجاح ($isOtpSent = true)  ──► إرجاع otp_required = true (بانتظار verifyOtpAndLogin)
   │                                       └── فشل ($isOtpSent = false)  ──► سقوط تلقائي (Fail-Open): تفعيل فوري + Sanctum Token (BYPASS!)
   │
   ├── POST /api/user/resendOTP ─► UserOtpController::resendOTP()
   │                                  ──► OTPService::generateOTP('account_creation')
   │                                  ──► OTPService::sendOtp($fields['phone'], $otp)  [ملاحظة: لا يفحص القيمة الراجعة bool]
   │
   ├── POST /api/user/verifyOtpAndLogin ─► UserOtpController::verifyOtpAndLogin()
   │                                       ──► OTPService::verifyOTP() ──► نجاح: phone_verified_at + Sanctum Token (VERIFIED_WITH_OTP)
   │
   └── POST /api/user/forgetPassword ──► UserForgetPasswordController::forgetPassword() ──► OTPService::sendOtp()
       POST /api/user/resetPassword  ──► UserForgetPasswordController::resetPassword()  ──► OTPService::verifyOTP() (VERIFIED_WITH_OTP)
```

### ب) المسار الداخلي داخل `OTPService::sendOtp()`
```text
OTPService::sendOtp($phone, $otp)
   │
   ├── [توليد correlation_id واحد لكل استدعاء]
   │
   ├── shouldUseMeta($phoneStr) === true:
   │      └── MetaCloudOtpService::sendOtp()
   │             ├── نجاح ──► logAttempt(provider: meta, status: sent) ──► return true
   │             └── Exception ──► logAttempt(provider: meta, status: failed)
   │                                ├── fallback_to_evolution = false ──► return false
   │                                └── fallback_to_evolution = true  ──► sendViaEvolution() (بنفس correlation_id)
   │
   └── sendViaEvolution($phoneStr, $otp):
          ├── جدول whatsapp_instances فارغ (!exists) ──► sendViaLegacyEvolution()
          ├── لا توجد أي نسخة متصلة (instances->isEmpty()) ──► [لا توجد نسخة نشطة] ──► sendViaLegacyEvolution()
          └── حلقة التدوير Round-Robin على WhatsAppInstance::available()->get():
                 ├── EvolutionApiService::sendTextWithInstance()
                 │      ├── success = true  ──► markUsed() + logAttempt(provider: evolution, status: sent) ──► return true
                 │      └── success = false ──► logAttempt(provider: evolution, status: failed)
                 │                              ├── 'device JID' ──► markDisconnected()
                 │                              ├── 'timed out' / 'cURL error' ──► markCooldown(10m)
                 │                              └── الانتقال للنسخة التالية بنفس correlation_id
                 └── فشل جميع النسخ ──► return false (يؤدي لـ Fail-Open Bypass في UserAuthController!)
```

### ج) مسارات السائقين (`Driver`) ورسائل الواتساب غير الـ OTP
- **دخول وتسجيل السائقين (`DriverAuthController`):** لا يستخدم OTP حالياً (`register` بانتظار موافقة الإدارة `is_active`، و `login` عبر `phone + password` فقط، و `otp_enabled` مقفول على `false` للسائق في `Settings.php`).
- **استعادة كلمة مرور السائق (`DriverForgetPasswordController`):** يستخدم `App\Services\Evolution\OTPService` في `forgetPassword()` و `resetPassword()`.
- **مسار قديم مهجور (`DriverOtpController`):** مسجّل في `routes/api.php:101-102`، يحقن `App\Services\OtpService` القديم و `App\Services\TwilioService` (غير موجود في المشروع).
- **إشعارات واتساب غير OTP (`purpose = notification`, `auth_outcome = not_applicable`):**
  1. `TripDispatchService::notifyCustomerServiceViaWhatsApp()` (إشعار خدمة العملاء بالتوزيع التلقائي للرحلات).
  2. `ServiceBookingService::notifyCustomerServiceViaWhatsApp()` (إشعار خدمة العملاء بطلبات الخدمات الخاصة الجديدة).
  3. `TiyarAiController::sendWhatsAppMessage()` (استدعاء HTTP مباشر خارج `EvolutionApiService` للرد التلقائي عبر `POST /api/whatsapp/webhook`).

---

## 2. جدول الخريطة الشاملة لجميع نقاط الاستدعاء (Master Table)

| # | اسم الدالة في `WhatsAppMessageLogService` | الملف + الكلاس + الدالة + رقم السطر الدقيق | التوقيت/الموضع الدقيق داخل الدالة | لماذا هنا؟ (ما الحالة التي يغطيها؟) |
| :-: | :--- | :--- | :--- | :--- |
| **1** | `newCorrelationId()` | `app/Services/Evolution/OTPService.php` — `OTPService::sendOtp()` (السطر `69-71`) | في بداية `sendOtp()` قبل فحص `shouldUseMeta()` | توليد معرّف موحّد (`correlation_id`) يربط كل المحاولات الناتجة عن طلب OTP واحد (Meta + عدة نسخ Evolution + Legacy) وحفظه في `$this->lastCorrelationId`. |
| **2** | `logAttempt()` | `app/Services/Evolution/OTPService.php` — `OTPService::sendOtp()` (السطر `78-79`) | مباشرة بعد نجاح `$this->metaCloudOtpService->sendOtp($phoneStr, $otp)` | توثيق نجاح الإرسال عبر `Meta Cloud API` (`provider = meta`, `status = sent`, `auth_outcome = pending`) مع مدة التنفيذ واستجابة Meta. |
| **3** | `logAttempt()` | `app/Services/Evolution/OTPService.php` — `OTPService::sendOtp()` (السطر `80-86`) | داخل `catch (\Throwable $e)` بعد فشل `MetaCloudOtpService::sendOtp()` | توثيق فشل Meta وسبب الفشل قبل الانتقال إلى `sendViaEvolution()` (Fallback) بنفس `correlation_id`. |
| **4** | `logAttempt()` | `app/Services/Evolution/OTPService.php` — `OTPService::sendViaEvolution()` (السطر `153-158`) | داخل فرع `if ($instances->isEmpty())` قبل استدعاء `sendViaLegacyEvolution()` | توثيق لحظة عدم وجود أي نسخة واتساب متصلة في جدول `whatsapp_instances` (`provider = none`, `error_code = no_active_instance`) قبل التحويل للـ Legacy. |
| **5** | `logAttempt()` | `app/Services/Evolution/OTPService.php` — `OTPService::sendViaEvolution()` (السطر `168-171`) | داخل حلقة `foreach ($instances as $instance)` عند `if ($result['success'])` | توثيق نجاح الإرسال عبر نسخة Evolution المحددة (`whatsapp_instance_id`, `sender_name`, `sender_phone`) مع `http_status`, `response_payload`, `duration_ms`. |
| **6** | `logAttempt()` | `app/Services/Evolution/OTPService.php` — `OTPService::sendViaEvolution()` (السطر `173-180`) | داخل حلقة `foreach ($instances as $instance)` عند فشل `sendTextWithInstance()` | توثيق فشل كل نسخة على حدة (مثل `463`, `not_registered`, `device JID`, `timeout`) بنفس `correlation_id` قبل الانتقال للنسخة التالية. |
| **7** | `logAttempt()` | `app/Services/Evolution/OTPService.php` — `OTPService::sendViaLegacyEvolution()` (السطر `193-199`) | بعد استدعاء `$this->evolutionApiService->sendText()` في حالتي النجاح والفشل/الاستثناء | توثيق الإرسال عبر الإعداد الاحتياطي القديم `.env` (`provider = evolution_legacy`) حتى لا تبقى محاولات الـ Legacy غير مرئية. |
| **8** | `markBypassedWithoutOtp()` | `app/Http/Controllers/API/Auth/User/UserAuthController.php` — `UserAuthController::register()` (السطر `60-64`) | مباشرة عند السقوط إلى التفعيل المباشر بدون OTP (سواء بسبب فشل `sendOtp` أو `otp_enabled = false`) | كشف وتوثيق كل عميل جديد دخل وأُصدر له Token بدون OTP (`bypassed_without_otp`) مع التمييز بين عطل الواتساب وإيقاف الإعداد يدوياً. |
| **9** | `markBypassedWithoutOtp()` | `app/Http/Controllers/API/Auth/User/UserAuthController.php` — `UserAuthController::login()` (السطر `121-125`) | مباشرة عند السقوط إلى الدخول المباشر بدون OTP (فشل `sendOtp` أو `otp_enabled = false`) | كشف وتوثيق كل عملية تسجيل دخول تم فيها تجاوز الـ OTP (`bypassed_without_otp`) مع ربطها بـ `user_id` و `correlation_id`. |
| **10** | `markVerifiedWithOtp()` | `app/Http/Controllers/API/Auth/User/UserOtpController.php` — `UserOtpController::verifyOtpAndLogin()` (السطر `61-67`) | بعد نجاح `verifyOTP()` وجلب `$user` وتحديث `phone_verified_at` | تحديث حالة السجل (وكل محاولات نفس `correlation_id`) من `pending` إلى `verified_with_otp` وربط `user_id` و `verified_at`. |
| **11** | *(تمرير سياق إلى `OTPService::sendOtp`)* | `app/Http/Controllers/API/Auth/User/UserOtpController.php` — `UserOtpController::resendOTP()` (السطر `36-37`) | عند استدعاء `$this->otpService->sendOtp($fields['phone'], $otp, [...])` | تمرير `purpose = 'otp_resend'` و `user_type = 'user'` لضمان توليد `correlation_id` جديد دون تخريب سجل المحاولة السابقة. |
| **12** | *(تمرير سياق إلى `OTPService::sendOtp`)* | `app/Http/Controllers/API/Auth/User/UserForgetPasswordController.php` — `UserForgetPasswordController::forgetPassword()` (السطر `41-43`) | عند استدعاء `$this->otpService->sendOtp($fields['phone'], $otp, [...])` | تمرير `purpose = 'otp_forgot_password'` و `user_type = 'user'` و `user_id` لتمييز رسائل استعادة كلمة المرور في التقارير. |
| **13** | `markVerifiedWithOtp()` | `app/Http/Controllers/API/Auth/User/UserForgetPasswordController.php` — `UserForgetPasswordController::resetPassword()` (السطر `75-81`) | بعد نجاح `verifyOTP()` وجلب `$user` وتحديث كلمة المرور | إغلاق دورة الـ OTP لاستعادة كلمة المرور كـ `verified_with_otp` بدلاً من بقائها `pending`. |
| **14** | *(تمرير سياق إلى `OTPService::sendOtp`)* | `app/Http/Controllers/API/Auth/Driver/DriverForgetPasswordController.php` — `DriverForgetPasswordController::forgetPassword()` (السطر `26-27`) | عند استدعاء `$this->otpService->sendOtp($fields['phone'], $otp, [...])` | تمرير `purpose = 'otp_forgot_password'` و `user_type = 'driver'` و `user_id` لتمييز السائقين عن العملاء. |
| **15** | `markVerifiedWithOtp()` | `app/Http/Controllers/API/Auth/Driver/DriverForgetPasswordController.php` — `DriverForgetPasswordController::resetPassword()` (السطر `45-48`) | بعد نجاح `verifyOTP()` وجلب `$driver` وتحديث كلمة المرور | تحديث سجل استعادة كلمة مرور السائق إلى `verified_with_otp` مع `user_type = 'driver'` و `user_id = $driver->id`. |
| **16** | `logAttempt()` | `app/Services/TripDispatchService.php` — `TripDispatchService::notifyCustomerServiceViaWhatsApp()` (السطر `193-196`) | مباشرة بعد `$this->evolutionApiService->sendText($customerServicePhone, $message)` (وعند الاستثناء) | توثيق إشعارات الواتساب الإدارية للتوزيع التلقائي كـ `purpose = 'notification'` و `auth_outcome = 'not_applicable'`. |
| **17** | `logAttempt()` | `app/Services/ServiceBookingService.php` — `ServiceBookingService::notifyCustomerServiceViaWhatsApp()` (السطر `220-223`) | مباشرة بعد `$this->evolutionApiService->sendText($customerServicePhone, $message)` (وعند الاستثناء) | توثيق إشعارات الواتساب الإدارية لطلبات الخدمات الخاصة كـ `purpose = 'notification'` و `auth_outcome = 'not_applicable'`. |
| **18** | `logAttempt()` *(اختياري / يُوصى به)* | `app/Http/Controllers/API/TiyarAiController.php` — `TiyarAiController::sendWhatsAppMessage()` (السطر `288-320`) | بعد `Http::post("{$baseUrl}/send/text")` و `Http::post("{$baseUrl}/send/button")` | توثيق ردود بوت تيار الذكي التي تستخدم نفس سيرفر Evolution-Go كـ `purpose = 'notification'` (أو `'ai_bot'`) و `auth_outcome = 'not_applicable'`. |

---

## 3. التفصيل الكامل لكل نقطة استدعاء

### القسم 3.1: `app/Services/Evolution/OTPService.php` (النقاط 1 إلى 7)

#### النقطة 1، 2، 3 — `OTPService::sendOtp()` (الأسطر `69-107`)
- **المسار والسطر:** `app/Services/Evolution/OTPService.php` — `OTPService::sendOtp($phone, string $otp, array $context = [])` (السطر `69`).
- **الدوال المستدعاة:** `newCorrelationId()` في السطر `71`، و `logAttempt()` في السطر `78-79` (نجاح Meta) والسطر `80-86` (فشل Meta).
- **الموضع الدقيق:**
  1. بداية `sendOtp()`: توليد `$correlationId = $context['correlation_id'] ?? $this->logService->newCorrelationId();` وتخزينه في خاصية `$this->lastCorrelationId = $correlationId;`.
  2. قبل استدعاء `MetaCloudOtpService::sendOtp()` (السطر `78`): تسجيل `$startedAt = microtime(true);`.
  3. بعد نجاح `MetaCloudOtpService::sendOtp()` (السطر `79`): استدعاء `logAttempt()` بحالة `STATUS_SENT`.
  4. داخل `catch (\Throwable $e)` (السطر `80-86`): استدعاء `logAttempt()` بحالة `STATUS_FAILED` قبل التحقق من `fallback_to_evolution`.
- **السبب والحالة المغطّاة:** بدون تسجيل محاولة Meta الفاشلة قبل الـ Fallback، سيظهر في السجلات أن الإرسال تم عبر Evolution مباشرة ولن نكتشف أن Meta تعطل أو استغرق وقتاً قبل التحويل.
- **المتغيرات الممرَّرة (Parameter Mapping):**

| المفتاح في `logAttempt()` | المتغير الحقيقي في الـ Scope | ملاحظة التوفر |
| :--- | :--- | :--- |
| `correlation_id` | `$correlationId` | يُولَّد عبر `newCorrelationId()` في بداية `sendOtp()` |
| `user_id` | `$context['user_id'] ?? null` | **غير متوفر حالياً** — يُمرّر عبر معامل اختياري `array $context = []` |
| `user_type` | `$context['user_type'] ?? null` | **غير متوفر حالياً** — يُمرّر عبر `$context` (`'user'` أو `'driver'`) |
| `purpose` | `$context['purpose'] ?? 'otp'` | **غير متوفر حالياً** — يُمرّر عبر `$context` (`'otp_login'`, `'otp_register'`, `'otp_resend'`, `'otp_forgot_password'`) |
| `whatsapp_instance_id` | `null` | Meta لا تستخدم جدول `whatsapp_instances` |
| `provider` | `WhatsAppMessageLog::PROVIDER_META` | متوفر كثابت في المودل |
| `sender_name` | `config('services.whatsapp_otp.meta.template_name')` | متوفر من `config/services.php:82` |
| `sender_phone` | `(string) config('services.whatsapp_otp.meta.phone_id')` | متوفر من `config/services.php:80` |
| `recipient_phone` | `$phoneStr` | متوفر (السطر `71`) — الدالة تنظفه وتحفظ الأصلي في `raw_recipient_phone` تلقائياً |
| `message_body` | `"[Meta Template: {$templateName}] OTP: {$otp}"` (أو بدون الكود إن رغبتم بإخفائه) | متوفر |
| `status` | `STATUS_SENT` / `STATUS_FAILED` | متوفر |
| `auth_outcome` | `WhatsAppMessageLog::OUTCOME_PENDING` | متوفر |
| `request_url` | `"https://graph.facebook.com/{$cfg['version']}/{$cfg['phone_id']}/messages"` | **غير مُرجَع حالياً من `MetaCloudOtpService::sendOtp()`** — يُبنى من `config('services.whatsapp_otp.meta')` أو يُعاد ضمن ميتاداتا |
| `http_status` | `200` عند النجاح / مستخرج من `json_decode($e->getMessage(), true)['http_status'] ?? null` عند الفشل | متوفر في نص الاستثناء في `MetaCloudOtpService.php:58-63` |
| `response_payload` | `$metaResponse` (عند النجاح) / `$e->getMessage()` (عند الفشل) | `MetaCloudOtpService::sendOtp()` يُرجع `$data` بالفعل (السطر `65`) — يكفي حفظه في متغير `$metaResponse` بدلاً من تجاهله في `OTPService.php:78` |
| `error_message` | `null` (نجاح) / `$e->getMessage()` (فشل) | متوفر |
| `duration_ms` | `(int) round((microtime(true) - $startedAt) * 1000)` | يُحسب محلياً |

---

#### النقطة 4، 5، 6 — `OTPService::sendViaEvolution()` (الأسطر `131-189`)
- **المسار والسطر:** `app/Services/Evolution/OTPService.php` — `OTPService::sendViaEvolution(string $phone, string $otp, string $correlationId, array $context = [])` (السطر `131`).
- **الدالة المستدعاة:** `logAttempt()`.
- **الموضع الدقيق:**
  - **النقطة 4 (السطر `153-158`):** داخل `if ($instances->isEmpty())` قبل `return $this->sendViaLegacyEvolution(...)` لتوثيق عدم وجود أي نسخة متاحة في الجدول (`PROVIDER_NONE`, `ERROR_NO_ACTIVE_INSTANCE`).
  - **النقطة 5 (السطر `168-171`):** داخل `foreach ($instances as $instance)` عند `if ($result['success'])` مباشرة بعد `$instance->markUsed()`.
  - **النقطة 6 (السطر `173-180`):** داخل نفس الحلقة بعد سطر `Log::error(...)` عند فشل الإرسال من تلك النسخة وقبل الانتقال للنسخة التالية.
- **السبب والحالة المغطّاة:** يغطي جوهر آلية الـ Round-Robin والفشل المتسلسل (مثلاً فشل `awad` بـ `error 463` أو `device JID` أو `timeout` ثم نجاح `besat-1` في نفس الطلب)، ويسمح بقياس أداء كل نسخة (`duration_ms`) ونسبة فشلها بدقة.
- **المتغيرات الممرَّرة (Parameter Mapping):**

| المفتاح في `logAttempt()` | المتغير الحقيقي في الـ Scope | ملاحظة التوفر |
| :--- | :--- | :--- |
| `correlation_id` | `$correlationId` | يُمرّر من `sendOtp()` |
| `user_id` / `user_type` / `purpose` | من `$context` | يُمرّر من `sendOtp()` |
| `whatsapp_instance_id` | `$instance->id` (وفي النقطة 4: `null`) | متوفر في الحلقة (السطر `161`) |
| `provider` | `WhatsAppMessageLog::PROVIDER_EVOLUTION` (وفي النقطة 4: `PROVIDER_NONE`) | متوفر |
| `sender_name` | `$instance->name` | متوفر |
| `sender_phone` | `$instance->phone_number` | متوفر |
| `recipient_phone` | `$phone` | متوفر |
| `message_body` | `$message` | متوفر (السطر `133`) |
| `status` | `$result['success'] ? STATUS_SENT : STATUS_FAILED` | متوفر |
| `auth_outcome` | `WhatsAppMessageLog::OUTCOME_PENDING` | متوفر |
| `request_url` | `$result['request_url'] ?? null` | **غير متوفر حالياً في `sendTextWithInstance()`** — راجع القسم 5 (Prerequisites) |
| `request_payload` | `$result['request_payload'] ?? null` | **غير متوفر حالياً في `sendTextWithInstance()`** — راجع القسم 5 |
| `http_status` | `$result['http_status'] ?? null` | **غير متوفر حالياً في `sendTextWithInstance()`** — راجع القسم 5 |
| `response_payload` | `$result['success'] ? $result['data'] : ($result['response_payload'] ?? $result['error'])` | `data` و `error` متوفران حالياً في `EvolutionApiService.php:344-349` |
| `error_message` | `$result['success'] ? null : (string) $result['error']` | متوفر |
| `duration_ms` | `$result['duration_ms'] ?? (int) round((microtime(true) - $startedAt) * 1000)` | يُحسب حول استدعاء `sendTextWithInstance()` |

---

#### النقطة 7 — `OTPService::sendViaLegacyEvolution()` (الأسطر `191-200`)
- **المسار والسطر:** `app/Services/Evolution/OTPService.php` — `OTPService::sendViaLegacyEvolution(string $phone, string $message, string $correlationId, array $context = [])` (السطر `191`).
- **الدالة المستدعاة:** `logAttempt()`.
- **الموضع الدقيق:** بعد `$response = $this->evolutionApiService->sendText($phone, $message);` (السطر `193`) سواء نجح (`$response !== false`) أو فشل (`$response === false`) أو حدث استثناء داخل `catch (\Throwable $e)` (السطر `195-198`).
- **السبب والحالة المغطّاة:** يغطي حالتين حقيقيتين في `OTPService.php:147-158`: (1) جدول `whatsapp_instances` فارغ أو غير جاهز، (2) لا توجد نسخة متصلة في الجدول فتم التحويل للنسخة الافتراضية في `.env`.
- **المتغيرات الممرَّرة (Parameter Mapping):**
  - `provider`: `WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY`
  - `whatsapp_instance_id`: `null`
  - `sender_name`: `config('services.evolution.default_instance')`
  - `recipient_phone`: `$phone`، `message_body`: `$message`
  - **متغيرات غير متوفرة حالياً:** `EvolutionApiService::sendText()` يُرجع `array|bool` فقط (`false` عند الفشل) وبالتالي **لا يُرجع** `http_status` ولا `error_message` ولا `response_payload` عند الفشل! راجع القسم 5 (الحل الآمن بإضافة `getLastSendMeta()` في `EvolutionApiService` بدون كسر نوع الإرجاع `array|bool`).

---

### القسم 3.2: `app/Http/Controllers/API/Auth/User/UserAuthController.php` (النقطتان 8 و 9)

#### النقطة 8 — `UserAuthController::register()` (الأسطر `44-70`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/User/UserAuthController.php` — `UserAuthController::register()` (حول السطر `60-64`).
- **الدالة المستدعاة:** `markBypassedWithoutOtp()`.
- **الموضع الدقيق:** مباشرة بعد إغلاق بلوك `if ($isOtpEnabled) { ... }` (السطر `58`) وقبل/بعد تحديث `phone_verified_at` (السطر `60-63`)، قبل إرجاع الـ Token في السطر `64`.
- **السبب والحالة المغطّاة:** هذا **أهم مسار Fail-Open Bypass في النظام**:
  - إذا كان `$isOtpEnabled === true` وفشلت جميع محاولات `OTPService::sendOtp()` (`$isOtpSent === false`)، فإن الكود يتجاوز شاشة الـ OTP ويفعّل الحساب ويصدر `Sanctum Token` فوراً!
  - وإذا كان `$isOtpEnabled === false` من لوحة التحكم، يدخل المستخدم مباشرة بدون OTP.
- **المتغيرات الممرَّرة (Parameter Mapping):**

| المعامل في `markBypassedWithoutOtp()` | المتغير الحقيقي في الـ Scope | ملاحظة |
| :--- | :--- | :--- |
| `$phone` | `$fields['phone']` (أو `$user->phone`) | متوفر (السطر `40`) |
| `$correlationId` | `$isOtpEnabled ? $this->otpService->getLastCorrelationId() : null` | **يتطلب إضافة `getLastCorrelationId()` في `OTPService`** (عندما يكون `null` ستنشئ الدالة سجل تدقيق بـ `provider = none` تلقائياً) |
| `$userId` | `$user->id` | متوفر (أُنشئ `$user` في السطر `48`) |
| `$userType` | `'user'` | ثابت معروف |
| `$reason` | `$isOtpEnabled ? 'Fail-Open bypass: WhatsApp OTP delivery failed during user registration.' : 'OTP disabled globally in app_settings (otp_enabled = false).'` | تمييز واضح بين العطل والتعطيل الإداري |
| `$purpose` | `'otp_register'` | لتمييز التجاوز عند التسجيل |

> **ملاحظة تمرير السياق في السطر `51`:** عند استدعاء `$this->otpService->sendOtp($fields['phone'], $otp, ['user_id' => $user->id, 'user_type' => 'user', 'purpose' => 'otp_register'])` نربط محاولات الإرسال نفسها بـ `$user->id` منذ اللحظة الأولى.

---

#### النقطة 9 — `UserAuthController::login()` (الأسطر `98-131`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/User/UserAuthController.php` — `UserAuthController::login()` (حول السطر `121-125`).
- **الدالة المستدعاة:** `markBypassedWithoutOtp()`.
- **الموضع الدقيق:** مباشرة بعد إغلاق `if ($isOtpEnabled) { ... }` (السطر `119`) وعند السقوط إلى السطر `121-124` (تحديث `phone_verified_at` وإصدار `Sanctum Token`).
- **السبب والحالة المغطّاة:** يغطي ثاني أخطر مسار **Fail-Open Bypass**: دخول عميل حالي بدون OTP عند تعطل الواتساب (`$isOtpEnabled === true && !$isOtpSent`) أو عند تعطيل الـ OTP من الإعدادات (`!$isOtpEnabled`).
- **المتغيرات الممرَّرة (Parameter Mapping):**
  - `$phone`: `$user->phone` (متوفر في السطر `99`)
  - `$correlationId`: `$isOtpEnabled ? $this->otpService->getLastCorrelationId() : null`
  - `$userId`: `$user->id`
  - `$userType`: `'user'`
  - `$reason`: `$isOtpEnabled ? 'Fail-Open bypass: WhatsApp OTP delivery failed during user login.' : 'OTP disabled globally in app_settings (otp_enabled = false).'`
  - `$purpose`: `'otp_login'`
- **تمرير السياق في السطر `112`:** `$this->otpService->sendOtp($user->phone, $otp, ['user_id' => $user->id, 'user_type' => 'user', 'purpose' => 'otp_login'])`.

---

### القسم 3.3: `app/Http/Controllers/API/Auth/User/UserOtpController.php` (النقطتان 10 و 11)

#### النقطة 10 — `UserOtpController::verifyOtpAndLogin()` (الأسطر `46-80`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/User/UserOtpController.php` — `UserOtpController::verifyOtpAndLogin()` (حول السطر `61-67`).
- **الدالة المستدعاة:** `markVerifiedWithOtp()`.
- **الموضع الدقيق:** مباشرة بعد نجاح `$this->otpService->verifyOTP($fields['phone'], $fields['otp'])` وجلب `$user` (السطر `61`) وتحديث `phone_verified_at` (السطر `63-65`).
- **السبب والحالة المغطّاة:** يُحوّل جميع صفوف نفس `correlation_id` (بما فيها النسخة الأولى إن فشلت ثم نجحت الثانية) إلى `auth_outcome = 'verified_with_otp'` ويسجّل `verified_at = now()`، مما يميز بدقة بين من أدخل الكود ومن لم يدخله (`pending`).
- **المتغيرات الممرَّرة (Parameter Mapping):**
  - `$phone`: `$fields['phone']` (السطر `47`)
  - `$correlationId`: `null` (تعتمد الدالة تلقائياً على `findLatestCorrelationId($phone, 30)` الذي يدعم مطابقة الرقم الكامل وآخر 9 أرقام)
  - `$userId`: `$user->id` (متوفر في السطر `61`)
  - `$userType`: `'user'`
  - `$lookbackMinutes`: `30` (الافتراضي؛ صلاحية الـ OTP في `OTPService::generateOTP()` هي 10 دقائق، لذا 30 دقيقة نافذة آمنة تماماً)

#### النقطة 11 — `UserOtpController::resendOTP()` (الأسطر `23-44`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/User/UserOtpController.php` — `UserOtpController::resendOTP()` (السطر `36-37`).
- **الدالة المستدعاة:** تمرير سياق إلى `OTPService::sendOtp()` (والذي يستدعي داخلياً `newCorrelationId()` و `logAttempt()`).
- **المتغيرات الممرَّرة في السياق:**
  - `user_id`: `$user?->id` (يمكن جلبه بـ `$this->userRepository->findByPhone($fields['phone'])` لأن `userRepository` محقون بالفعل في السطر `18`!)
  - `user_type`: `'user'`
  - `purpose`: `'otp_resend'`
- **ملاحظة تشغيلية مهمة مكتشفة:** السطر `37` ينفّذ `$this->otpService->sendOtp($fields['phone'], $otp);` **دون فحص القيمة المرجَعة**، ويعيد `200 OK` دائماً حتى لو فشل الإرسال — تسجيل المحاولة داخل `OTPService::sendOtp()` سيكشف هذا الفشل الصامت فوراً في لوحة التحكم!

---

### القسم 3.4: `app/Http/Controllers/API/Auth/User/UserForgetPasswordController.php` (النقطتان 12 و 13)

#### النقطة 12 — `UserForgetPasswordController::forgetPassword()` (الأسطر `23-53`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/User/UserForgetPasswordController.php` — `forgetPassword()` (السطر `41-43`).
- **الاستدعاء:** تمرير السياق إلى `$this->otpService->sendOtp($fields['phone'], $otp, ['user_id' => $user?->id, 'user_type' => 'user', 'purpose' => 'otp_forgot_password'])`. (`$this->UserRepository` محقون بالفعل في السطر `18`).
- **ملاحظة:** لا يوجد Bypass هنا عند تعطيل `otp_enabled` (السطر `33-39` يُرجع `400`).

#### النقطة 13 — `UserForgetPasswordController::resetPassword()` (الأسطر `55-89`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/User/UserForgetPasswordController.php` — `resetPassword()` (السطر `75-81`).
- **الدالة المستدعاة:** `markVerifiedWithOtp($fields['phone'], null, $user->id, 'user')`.
- **الموضع الدقيق:** بعد نجاح `verifyOTP()` (السطر `71`) وجلب `$user` (السطر `75`) وتحديث كلمة المرور (السطر `77-79`).

---

### القسم 3.5: `app/Http/Controllers/API/Auth/Driver/DriverForgetPasswordController.php` (النقطتان 14 و 15)

#### النقطة 14 — `DriverForgetPasswordController::forgetPassword()` (الأسطر `21-33`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/Driver/DriverForgetPasswordController.php` — `forgetPassword()` (السطر `26-27`).
- **الاستدعاء:** تمرير السياق إلى `$this->otpService->sendOtp($fields['phone'], $otp, ['user_id' => $driver?->id, 'user_type' => 'driver', 'purpose' => 'otp_forgot_password'])`. (`$this->driverRepository` محقون بالفعل في السطر `16`).
- **ملاحظة:** هذا المسار لا يفحص `otp_enabled` ويُرسل OTP عبر Evolution/Meta دائماً.

#### النقطة 15 — `DriverForgetPasswordController::resetPassword()` (الأسطر `35-53`)
- **المسار والسطر:** `app/Http/Controllers/API/Auth/Driver/DriverForgetPasswordController.php` — `resetPassword()` (السطر `45-48`).
- **الدالة المستدعاة:** `markVerifiedWithOtp($fields['phone'], null, $driver->id, 'driver')`.
- **الموضع الدقيق:** بعد نجاح `verifyOTP()` (السطر `41`) وجلب `$driver` (السطر `45`) وتحديث كلمة المرور (السطر `46`).

> **حالة `DriverAuthController` و `DriverOtpController` (للتوثيق الصريح):**
> - `DriverAuthController::register()` (`السطر 25-58`) و `DriverAuthController::login()` (`السطر 60-88`): لا يستخدمان OTP ولا يرسلان أي رسالة واتساب؛ السائق يسجل وينتظر التفعيل الإداري ثم يدخل بكلمة المرور، لذا **لا حاجة لأي استدعاء لـ `WhatsAppMessageLogService` فيهما**.
> - `DriverOtpController::resendOTP()` (`السطر 22-35`): مسار قديم معطّل فعلياً لأنه يحقن `App\Services\TwilioService` (ملف غير موجود في المشروع). لا يرسل عبر Evolution ولا Meta.

---

### القسم 3.6: رسائل الواتساب الإدارية وغير الـ OTP (النقاط 16، 17، 18)

#### النقطة 16 — `TripDispatchService::notifyCustomerServiceViaWhatsApp()` (الأسطر `129-197`)
- **المسار والسطر:** `app/Services/TripDispatchService.php` — `notifyCustomerServiceViaWhatsApp()` (السطر `193-196`).
- **الدالة المستدعاة:** `logAttempt()`.
- **الموضع الدقيق:** مباشرة بعد `$response = $this->evolutionApiService->sendText($customerServicePhone, $message);` (السطر `193`) وكذلك داخل `catch (\Throwable $e)` (السطر `194-196`).
- **المتغيرات الممرَّرة (Parameter Mapping):**
  - `user_id`: `$tripRequest->user_id ?? null`
  - `user_type`: `'admin'` (المستلم هو رقم خدمة العملاء، أو `null`)
  - `purpose`: `'notification'`
  - `provider`: `WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY` (لأن `sendText` يستخدم المفتاح الافتراضي من `.env`)
  - `sender_name`: `config('services.evolution.default_instance')`
  - `recipient_phone`: `$customerServicePhone` (السطر `131`)
  - `message_body`: `$message` (السطر `164-191`)
  - `status`: `$response !== false ? STATUS_SENT : STATUS_FAILED`
  - `auth_outcome`: `WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE`
  - `http_status` / `response_payload` / `request_url` / `duration_ms`: من `$this->evolutionApiService->getLastSendMeta()` (راجع القسم 5).

#### النقطة 17 — `ServiceBookingService::notifyCustomerServiceViaWhatsApp()` (الأسطر `190-224`)
- **المسار والسطر:** `app/Services/ServiceBookingService.php` — `notifyCustomerServiceViaWhatsApp()` (السطر `220-223`).
- **الدالة المستدعاة:** `logAttempt()`.
- **الموضع الدقيق:** مباشرة بعد `$response = $this->evolutionApiService->sendText($customerServicePhone, $message);` (السطر `220`) وداخل `catch (\Throwable $e)` (السطر `221-223`).
- **المتغيرات الممرَّرة:** مطابقة تماماً للنقطة 16 مع `user_id => $booking->user_id`, `purpose => 'notification'`, `auth_outcome => WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE`.

#### النقطة 18 — `TiyarAiController::sendWhatsAppMessage()` (الأسطر `282-321`) *(اكتشاف غير متوقع)*
- **المسار والسطر:** `app/Http/Controllers/API/TiyarAiController.php` — `sendWhatsAppMessage(string $phone, string $text, bool $showSupportButton = true)` (السطر `288-320`).
- **الدالة المستدعاة:** `logAttempt()` *(اختياري حسب رغبة الإدارة في مراقبة ردود البوت من نفس لوحة السجلات)*.
- **الموضع الدقيق:** بعد حفظ نتيجة `Http::post("{$baseUrl}/send/text", ...)` (السطر `292`) أو `Http::post("{$baseUrl}/send/button", ...)` (السطر `305`).
- **المتغيرات الممرَّرة:**
  - `user_id`: `null`، `user_type`: `null`
  - `purpose`: `'notification'` (أو `'ai_bot_reply'`)
  - `provider`: `WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY`
  - `recipient_phone`: `$phone`، `message_body`: `$text`
  - `status`: `$response->successful() ? STATUS_SENT : STATUS_FAILED`
  - `auth_outcome`: `WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE`
  - `request_url`: `"{$baseUrl}/send/text"` أو `"{$baseUrl}/send/button"`
  - `http_status`: `$response->status()`، `response_payload`: `$response->body()`
- **تنبيه أمني مكتشف أثناء الفحص:** السطر `285` يحتوي على `EVOLUTION_API_KEY` افتراضي مكتوب نصياً داخل الكود، والسطر `261` يحتوي على `GROQ_API_KEY` مكتوب نصياً داخل الكود؛ يجب إزالتهما لاحقاً من الكود والاعتماد على `config()` فقط، وعدم تمرير الـ `headers` أبداً إلى `request_payload`.

---

## 4. تغطية الحالات الحرجة (Edge Cases Checklist)

| # | الحالة الحرجة | كيف ستُعالَج بدقة في الدمج المقترح |
| :-: | :--- | :--- |
| **1** | **نجاح الإرسال من المحاولة الأولى ثم دخول المستخدم بـ OTP** | `OTPService::sendOtp()` يولّد `correlation_id` ويسجل `status = sent, auth_outcome = pending`. عند استدعاء `UserOtpController::verifyOtpAndLogin()` (أو `resetPassword()`), تنادي `markVerifiedWithOtp()` فتُحدّث الصف إلى `auth_outcome = verified_with_otp` و `verified_at = now()`. |
| **2** | **فشل الرقم الأول (`awad`) ثم نجاح الرقم الثاني (`besat-1`) في نفس الطلب** | كلا الاستدعاءين داخل حلقة `foreach ($instances as $instance)` في `OTPService::sendViaEvolution()` يحملان **نفس `$correlationId`**. صف `awad` يُسجّل بـ `status = failed, auth_outcome = pending`، وصف `besat-1` يُسجّل بـ `status = sent, auth_outcome = pending` وتُرجع `sendOtp()` القيمة `true` فلا يُستدعى `markBypassedWithoutOtp()` مطلقاً. وعند التحقق بـ `markVerifiedWithOtp()` يُحدَّث `auth_outcome` لكلا الصفين التابعين لنفس `correlation_id` إلى `verified_with_otp` مع بقاء `status` الأول `failed` والثاني `sent` (فيسهل حساب معدل فشل كل رقم بدون احتسابه تجاوزاً). |
| **3** | **فشل جميع الأرقام (أو عدم وجود أي رقم متصل) ودخول المستخدم بدون OTP** | كل نسخة فاشلة تُسجَّل بـ `status = failed` تحت نفس `$correlationId` (أو يُسجَّل `no_active_instance` + محاولة الـ Legacy). تُرجع `sendOtp()` القيمة `false` فيسقط `UserAuthController::register()` أو `login()` إلى مسار التجاوز ويستدعي `markBypassedWithoutOtp($phone, $this->otpService->getLastCorrelationId(), $user->id, 'user', ...)`, فتتحول كل صفوف ذلك الـ `correlation_id` إلى `auth_outcome = bypassed_without_otp` و `verified_at = now()`. وفي حالة `otp_enabled = false` (لا توجد محاولة سابقة)، تُنشئ `markBypassedWithoutOtp()` تلقائياً سجل تدقيق جديداً بـ `provider = none` و `auth_outcome = bypassed_without_otp`. |
| **4** | **نجاح إرسال الـ OTP لكن المستخدم لم يدخل الكود أبداً** | يظل السجل بقيمته الافتراضية `status = sent` و `auth_outcome = pending` و `verified_at = null` (لأن `verifyOtpAndLogin` و `markBypassedWithoutOtp` لن يُستدعيا). |
| **5** | **رقم غير مسجّل في واتساب (`not registered`) أو أرقام عربية (`٠-٩`) أو خطأ `463` أو `Timeout`** | `WhatsAppMessageLogService::normalizePhone()` يحوّل الأرقام العربية/الفارسية تلقائياً ويحفظ النص الأصلي في `raw_recipient_phone`. كما أن `detectErrorCode()` يصنف تلقائياً `error_463` و `not_registered` و `device_jid_missing` و `timeout` و `connection_refused` و `bad_request_400` بمجرد تمرير `error_message` و `response_payload` و `http_status`. |
| **6** | **طلب `resendOTP`** | استدعاء `OTPService::sendOtp()` في `UserOtpController::resendOTP()` يُولّد دائماً `correlation_id` **جديداً** عبر `newCorrelationId()` مع `purpose = 'otp_resend'`، فلا يمس السجل القديم (يبقى القديم على حالته التاريخية). وعند نجاح `verifyOtpAndLogin()` لاحقاً، يبحث `findLatestCorrelationId()` عن أحدث `correlation_id` بالترتيب التنازلي (`latest('id')`) فيُغلق المحاولة الأحدث كـ `verified_with_otp`. |
| **7** | **رسائل واتساب غير الـ OTP (`TripDispatchService`, `ServiceBookingService`, `TiyarAiController`)** | تُسجَّل دائماً بـ `purpose = 'notification'` و `auth_outcome = WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE`، وبالتالي لا تتداخل إطلاقاً مع إحصائيات الـ OTP أو التجاوزات. *(تنبيه مهم: يجب التأكد من استبعاد `auth_outcome = not_applicable` من `findLatestCorrelationId()` إن أمكن أن يتلقى نفس الرقم إشعاراً و OTP في آن واحد — راجع القسم 5)*. |
| **8** | **السائقون مقابل العملاء (`driver` vs `user`)** | كل استدعاءات `UserAuthController` و `UserOtpController` و `UserForgetPasswordController` تمرر `user_type = 'user'`، بينما `DriverForgetPasswordController` يمرر `user_type = 'driver'` و `user_id = $driver->id`. |
| **9** | **منع تسريب `api_key` أو التوكنات السرية** | 1) عدم تمرير الـ HTTP Headers (`apikey`, `Authorization`) داخل `request_payload` إطلاقاً (تمرير الـ body فقط). 2) استخدام `EvolutionApiService::sanitizeForLog()` لتنقية `error_message` و `response_payload` قبل الحفظ. 3) `WhatsAppMessageLogService::sanitizePayload()` ينقي تلقائياً وبشكل متكرر (`apikey`, `api_key`, `authorization`, `token`, `access_token`, `secret`, `password`). 4) لا يُخزَّن `Meta token` أو `Evolution api_key` في أي عمود من أعمدة الجدول. |

---

## 5. قائمة التعديلات التمهيدية المطلوبة قبل الربط (Prerequisites)

مرتّبة حسب الأولوية ودرجة الأمان على البرودكشن (جميعها متوافقة 100% مع الاستدعاءات الحالية — **Zero Breaking Changes**):

### أولوية 1 (ضرورية قبل الربط — خطورة منخفضة جداً):
1. **إثراء قيمة الإرجاع في `EvolutionApiService::sendTextWithInstance()` (`app/Services/Evolution/EvolutionApiService.php:328-351`):**
   - **الوضع الحالي:** يُرجع فقط `['success', 'data', 'error']`.
   - **التعديل الآمن:** إضافة مفاتيح اختيارية إضافية لنفس المصفوفة دون تغيير المفاتيح القائمة:
     `'http_status' => $response->status()`, `'request_url' => $url`, `'request_payload' => $payload`, `'response_payload' => $response->body()`, `'duration_ms' => $durationMs`.
   - **الأثر على البرودكشن:** صفر (أي مستدعٍ حالي يقرأ `success` / `data` / `error` فقط سيعمل دون أي تغيير).

2. **حفظ تفاصيل آخر إرسال في `EvolutionApiService::sendText()` (`app/Services/Evolution/EvolutionApiService.php:353-381`):**
   - **الوضع الحالي:** يُرجع `array|bool` (`false` عند الفشل)؛ تغيير نوع الإرجاع قد يكسر مستدعين يتوقعون `!== false`.
   - **التعديل الآمن:** الإبقاء على نوع الإرجاع `array|bool` كما هو تماماً، وإضافة خاصية `private ?array $lastSendMeta = null;` مع دالة `public function getLastSendMeta(): ?array` تُملأ داخل `sendText()` (بـ `request_url`, `request_payload`, `http_status`, `response_payload`, `error_message`, `duration_ms`).
   - **الأثر على البرودكشن:** صفر، ويوفر كامل بيانات الـ Legacy و `TripDispatchService` و `ServiceBookingService`.

3. **توسيع توقيع `OTPService::sendOtp()` بمعامل اختياري وإضافة `getLastCorrelationId()` (`app/Services/Evolution/OTPService.php:69`):**
   - **التعديل الآمن:**
     - تغيير التوقيع إلى: `public function sendOtp($phone, string $otp, array $context = []): bool` (متوافق 100% مع كل استدعاء قديم يمرر معاملين فقط).
     - حقن `WhatsAppMessageLogService` كمعامل اختياري في `__construct(..., ?WhatsAppMessageLogService $logService = null)` مع fallback `app(WhatsAppMessageLogService::class)`.
     - إضافة خاصية `private ?string $lastCorrelationId = null;` ودالة `public function getLastCorrelationId(): ?string` ليقرأها `UserAuthController` عند تسجيل `markBypassedWithoutOtp()`.

### أولوية 2 (تحسين وقائي مهم لدقة المطابقة — خطورة منخفضة):
4. **تقييد `WhatsAppMessageLogService::findLatestCorrelationId()` برسائل الـ OTP فقط (`app/Services/WhatsApp/WhatsAppMessageLogService.php:252-279`):**
   - **السبب:** إذا أُرسِل إشعار خدمة عملاء (`auth_outcome = not_applicable`) لنفس رقم هاتف مشرف/عميل يقوم بتسجيل الدخول في نفس اللحظة، فإن البحث العام بدون شرط `where('auth_outcome', '!=', WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE)` قد يلتقط `correlation_id` الإشعار بدلاً من سجل الـ OTP!
   - **التعديل الآمن:** إضافة `->where('auth_outcome', '!=', WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE)` داخل استعلامي `findLatestCorrelationId()`.

### أولوية 3 (تحسينات اختيارية وتنظيف — لا تعرقل الدمج):
5. **إضافة `request_url` إلى بيانات `MetaCloudOtpService::sendOtp()` (أو بناؤها في `OTPService`):**
   - `MetaCloudOtpService::sendOtp()` يُرجع `$data` بالفعل عند النجاح ويدمج `http_status` و `meta_response` داخل JSON في `RuntimeException` عند الفشل، لذا لا يتطلب تغييراً إجبارياً في توقيعه.
6. **مراجعة تنظيفية لاحقة للملفات المهجورة / الحساسة (خارج نطاق الدمج الحالي):**
   - `DriverOtpController::resendOTP()` يستدعي `TwilioService` غير الموجود أصلاً.
   - `TiyarAiController.php` (الأسطر `261` و `285`) يحتوي على مفاتيح API افتراضية مكتوبة نصياً في الكود ويستدعي Evolution API مباشرة خارج `EvolutionApiService`.
   - `UserOtpController::resendOTP()` و `UserForgetPasswordController::forgetPassword()` و `DriverForgetPasswordController::forgetPassword()` لا تفحص قيمة `bool` المرجَعة من `OTPService::sendOtp()`.
