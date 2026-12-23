<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppInstance;
use App\Services\ActivityLog;
use App\Services\Evolution\EvolutionApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WhatsAppInstanceController extends Controller
{
    public function __construct(
        private EvolutionApiService $evolutionApiService
    ) {}

    /**
     * عرض الصفحة المستقلة لإدارة وإعادة ربط نسخ الواتساب
     * (قراءة محلية فقط من قاعدةف البيانات — صفر طلبات HTTP خارجية وصفر تسريب لـ api_key)
     */
    public function index()
    {
        $instances = [];
        $disconnectedInstances = [];

        try {
            $records = WhatsAppInstance::query()
                ->select([
                    'id',
                    'name',
                    'label',
                    'phone_number',
                    'status',
                    'is_active',
                    'last_used_at',
                    'cooldown_until',
                    'last_error',
                    'sent_count',
                ])
                ->orderBy('id')
                ->get();

            $serialized = $records
                ->map(fn (WhatsAppInstance $inst) => self::serializeInstance($inst))
                ->values();

            $instances = $serialized->all();
            $disconnectedInstances = $serialized
                ->filter(fn (array $item) => $item['is_active'] === true && $item['status'] !== 'connected')
                ->values()
                ->all();
        } catch (\Throwable $e) {
            Log::error('WhatsAppInstanceController@index DB read error: ' . $e->getMessage());
        }

        return view('pages.whatsapp-instances.index', [
            'instances' => $instances,
            'disconnectedInstances' => $disconnectedInstances,
        ]);
    }

    /**
     * إعادة اتصال سريع للنسخة عبر المسار المؤكد POST /instance/reconnect ثم فحص الحالة
     */
    public function reconnect(WhatsAppInstance $instance): JsonResponse
    {
        try {
            $reconnectResult = $this->evolutionApiService->reconnectInstance($instance->api_key);

            usleep(app()->runningUnitTests() ? 1000 : 800000);

            $stateResult = $this->evolutionApiService->checkConnectionState($instance->name, $instance->api_key);
            if (($stateResult['instance']['state'] ?? 'close') === 'open') {
                $phoneFromJid = $this->extractPhoneFromJid($stateResult['jid'] ?? null);
                $instance->markConnected($phoneFromJid);
                $instance->refresh();

                $this->logActivity(
                    'reconnect',
                    $instance,
                    "نجحت إعادة الاتصال السريع لنسخة الواتساب ({$this->instanceDisplayName($instance)})"
                );

                return response()->json([
                    'success' => true,
                    'connected' => true,
                    'status' => 'connected',
                    'phone_number' => $instance->phone_number,
                    'instance' => self::serializeInstance($instance),
                    'message' => 'تمت إعادة الاتصال بنجاح.',
                ]);
            }

            $this->logActivity(
                'reconnect',
                $instance,
                "فشلت محاولة إعادة الاتصال السريع لنسخة الواتساب ({$this->instanceDisplayName($instance)})"
            );

            $statusCode = ! empty($reconnectResult['success']) ? 200 : 422;

            return response()->json([
                'success' => false,
                'connected' => false,
                'status' => $instance->status,
                'instance' => self::serializeInstance($instance),
                'message' => 'لم تنجح إعادة الاتصال السريع، يرجى الربط عبر الباركود أو رمز الهاتف.',
            ], $statusCode);
        } catch (\Throwable $e) {
            Log::error("WhatsApp reconnect unexpected error [{$instance->name}]: " . $e->getMessage());
            $this->logActivity(
                'reconnect',
                $instance,
                "فشلت محاولة إعادة الاتصال السريع لنسخة الواتساب ({$this->instanceDisplayName($instance)}) بسبب خطأ في الاتصال بالسيرفر"
            );

            return response()->json([
                'success' => false,
                'connected' => false,
                'status' => $instance->status,
                'instance' => self::serializeInstance($instance),
                'message' => 'لم تنجح إعادة الاتصال السريع، يرجى الربط عبر الباركود أو رمز الهاتف.',
            ], 422);
        }
    }

    /**
     * طلب باركود الربط (QR Code) لنسخة محددة عبر المسار المؤكد GET /instance/qr
     */
    public function requestQr(WhatsAppInstance $instance): JsonResponse
    {
        try {
            // 1. حماية أولى: فحص ما إذا كان الرقم متصلاً بالفعل
            $stateResult = $this->evolutionApiService->checkConnectionState($instance->name, $instance->api_key);
            if (($stateResult['instance']['state'] ?? 'close') === 'open') {
                $phoneFromJid = $this->extractPhoneFromJid($stateResult['jid'] ?? null);
                $instance->markConnected($phoneFromJid);
                $instance->refresh();

                $this->logActivity(
                    'qr_request',
                    $instance,
                    "طلب باركود (QR) لنسخة الواتساب ({$this->instanceDisplayName($instance)}) وتبيّن أنها متصلة بالفعل"
                );

                return response()->json([
                    'success' => true,
                    'already_connected' => true,
                    'status' => 'connected',
                    'phone_number' => $instance->phone_number,
                    'instance' => self::serializeInstance($instance),
                    'message' => 'الرقم متصل بالفعل وتم تحديث حالته.',
                ]);
            }

            // 2. جلب الباركود مباشرة من المسار المؤكد GET /instance/qr
            $qrResult = $this->evolutionApiService->getQrCode($instance->name, $instance->api_key);
            $connectError = null;

            // fallback مرة واحدة فقط إذا أعاد GET /instance/qr استجابة فارغة
            if ($qrResult === false || empty($qrResult['base64'])) {
                $connectResult = $this->evolutionApiService->connectInstance($instance->api_key);
                $connectError = $connectResult['error'] ?? null;
                usleep(app()->runningUnitTests() ? 1000 : 800000);
                $qrResult = $this->evolutionApiService->getQrCode($instance->name, $instance->api_key);
            }

            if (is_array($qrResult) && ! empty($qrResult['base64'])) {
                $instance->update(['status' => 'connecting']);
                $instance->refresh();

                $this->logActivity(
                    'qr_request',
                    $instance,
                    "تم توليد باركود ربط (QR) لنسخة الواتساب ({$this->instanceDisplayName($instance)})"
                );

                return response()->json([
                    'success' => true,
                    'already_connected' => false,
                    'qr_base64' => $qrResult['base64'],
                    'status' => 'connecting',
                    'instance' => self::serializeInstance($instance),
                    'message' => 'تم توليد باركود الربط بنجاح. امسح الرمز عبر تطبيق واتساب.',
                ]);
            }

            $this->logActivity(
                'qr_request',
                $instance,
                "فشل توليد باركود ربط (QR) لنسخة الواتساب ({$this->instanceDisplayName($instance)})"
            );

            return response()->json([
                'success' => false,
                'already_connected' => false,
                'message' => $connectError ?? 'تعذر توليد باركود الربط من سيرفر الواتساب حالياً. يرجى المحاولة بعد قليل.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error("WhatsApp requestQr unexpected error [{$instance->name}]: " . $e->getMessage());
            $this->logActivity(
                'qr_request',
                $instance,
                "فشل طلب باركود ربط (QR) لنسخة الواتساب ({$this->instanceDisplayName($instance)}) بسبب خطأ في الاتصال بالسيرفر"
            );

            return response()->json([
                'success' => false,
                'already_connected' => false,
                'message' => 'حدث خطأ أثناء التواصل مع سيرفر الواتساب. يرجى المحاولة مجدداً.',
            ], 422);
        }
    }

    /**
     * طلب رمز الربط عبر رقم الهاتف (Pairing Code) عبر المسار المؤكد POST /instance/pair
     */
    public function requestPairingCode(Request $request, WhatsAppInstance $instance): JsonResponse
    {
        $rawPhone = (string) $request->input('phone', '');
        $cleanPhone = $this->evolutionApiService->formatPhone($rawPhone);

        if ($cleanPhone === '' || strlen($cleanPhone) < 8 || strlen($cleanPhone) > 15) {
            return response()->json([
                'success' => false,
                'message' => 'يرجى إدخال رقم الجوال كاملاً مع رمز الدولة بدون + (بين 8 و 15 رقماً، مثال: 967781152674).',
            ], 422);
        }

        try {
            // 1. حماية أولى لتفادي خطأ في Evolution-Go إذا كانت النسخة متصلة أصلاً
            $stateResult = $this->evolutionApiService->checkConnectionState($instance->name, $instance->api_key);
            if (($stateResult['instance']['state'] ?? 'close') === 'open') {
                $phoneFromJid = $this->extractPhoneFromJid($stateResult['jid'] ?? null);
                $instance->markConnected($phoneFromJid);
                $instance->refresh();

                $this->logActivity(
                    'pair_request',
                    $instance,
                    "طلب رمز ربط (Pairing Code) لنسخة الواتساب ({$this->instanceDisplayName($instance)}) وتبيّن أنها متصلة بالفعل"
                );

                return response()->json([
                    'success' => true,
                    'already_connected' => true,
                    'status' => 'connected',
                    'phone_number' => $instance->phone_number,
                    'instance' => self::serializeInstance($instance),
                    'message' => 'الرقم متصل بالفعل وتم تحديث حالته.',
                ]);
            }

            // 2. طلب رمز الربط مباشرة عبر المسار المؤكد POST /instance/pair
            $pairResult = $this->evolutionApiService->getPairingCode($cleanPhone, $instance->api_key);

            if (! empty($pairResult['success']) && ! empty($pairResult['code'])) {
                $instance->update(['status' => 'connecting']);
                $instance->refresh();

                $this->logActivity(
                    'pair_request',
                    $instance,
                    "تم إصدار رمز ربط (Pairing Code) للرقم ({$cleanPhone}) في نسخة الواتساب ({$this->instanceDisplayName($instance)})"
                );

                return response()->json([
                    'success' => true,
                    'already_connected' => false,
                    'pairing_code' => $pairResult['code'],
                    'status' => 'connecting',
                    'instance' => self::serializeInstance($instance),
                    'message' => 'تم إصدار رمز الربط بنجاح. أدخل الرمز في تطبيق واتساب على الجوال.',
                ]);
            }

            $this->logActivity(
                'pair_request',
                $instance,
                "فشل إصدار رمز ربط (Pairing Code) للرقم ({$cleanPhone}) في نسخة الواتساب ({$this->instanceDisplayName($instance)})"
            );

            return response()->json([
                'success' => false,
                'already_connected' => false,
                'pairing_code' => null,
                'message' => $pairResult['error'] ?? 'تعذر إصدار رمز الربط عبر رقم الهاتف. يرجى المحاولة عبر الباركود (QR Code) كبديل.',
            ], 422);
        } catch (\Throwable $e) {
            Log::error("WhatsApp requestPairingCode unexpected error [{$instance->name}]: " . $e->getMessage());
            $this->logActivity(
                'pair_request',
                $instance,
                "فشل طلب رمز ربط (Pairing Code) لنسخة الواتساب ({$this->instanceDisplayName($instance)}) بسبب خطأ في الاتصال بالسيرفر"
            );

            return response()->json([
                'success' => false,
                'already_connected' => false,
                'pairing_code' => null,
                'message' => 'تعذر الاتصال بسيرفر الواتساب لإصدار الرمز. يرجى المحاولة عبر الباركود (QR Code) كبديل.',
            ], 422);
        }
    }

    /**
     * فحص حالة نسخة واحدة (يُستخدم للفحص اليدوي ولـ Auto-Polling الآمن)
     */
    public function checkStatus(Request $request, WhatsAppInstance $instance): JsonResponse
    {
        $isPoll = $request->query('source') === 'poll';

        try {
            $stateResult = $this->evolutionApiService->checkConnectionState($instance->name, $instance->api_key);
            $state = $stateResult['instance']['state'] ?? 'close';

            if ($state === 'open') {
                $phoneFromJid = $this->extractPhoneFromJid($stateResult['jid'] ?? null);
                $instance->markConnected($phoneFromJid);
                $instance->refresh();

                $this->logActivity(
                    $isPoll ? 'connected' : 'check_status',
                    $instance,
                    $isPoll
                        ? "تم تأكيد ربط نسخة الواتساب ({$this->instanceDisplayName($instance)}) بنجاح وعادت للخدمة"
                        : "تم فحص حالة نسخة الواتساب ({$this->instanceDisplayName($instance)}) — النتيجة: متصل"
                );

                return response()->json([
                    'success' => true,
                    'connected' => true,
                    'status' => 'connected',
                    'phone_number' => $instance->phone_number,
                    'instance' => self::serializeInstance($instance),
                    'message' => 'تم ربط الرقم بنجاح وعاد للخدمة',
                ]);
            }

            if (! $isPoll) {
                $this->logActivity(
                    'check_status',
                    $instance,
                    "تم فحص حالة نسخة الواتساب ({$this->instanceDisplayName($instance)}) — النتيجة: غير متصل ({$instance->status})"
                );
            }

            return response()->json([
                'success' => true,
                'connected' => false,
                'status' => $instance->status,
                'phone_number' => $instance->phone_number,
                'instance' => self::serializeInstance($instance),
            ]);
        } catch (\Throwable $e) {
            Log::error("WhatsApp checkStatus unexpected error [{$instance->name}]: " . $e->getMessage());

            if (! $isPoll) {
                $this->logActivity(
                    'check_status',
                    $instance,
                    "فشل فحص حالة نسخة الواتساب ({$this->instanceDisplayName($instance)}) بسبب خطأ في الاتصال بالسيرفر"
                );
            }

            return response()->json([
                'success' => false,
                'connected' => false,
                'status' => $instance->status,
                'message' => 'تعذر فحص الحالة من سيرفر الواتساب حالياً.',
            ], 422);
        }
    }

    /**
     * تبديل حالة التفعيل (is_active) للنسخة في قاعدة البيانات
     */
    public function toggleActive(WhatsAppInstance $instance): JsonResponse
    {
        try {
            $instance->update([
                'is_active' => ! $instance->is_active,
            ]);
            $instance->refresh();

            $this->logActivity(
                'toggle_active',
                $instance,
                ($instance->is_active ? 'تم تفعيل' : 'تم إيقاف') . " نسخة الواتساب ({$this->instanceDisplayName($instance)})"
            );

            return response()->json([
                'success' => true,
                'instance' => self::serializeInstance($instance),
                'message' => $instance->is_active
                    ? "تم تفعيل النسخة ({$instance->name}) بنجاح."
                    : "تم إيقاف النسخة ({$instance->name}) مؤقتاً.",
            ]);
        } catch (\Throwable $e) {
            Log::error("WhatsApp toggleActive error [{$instance->name}]: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'تعذر تحديث حالة تفعيل النسخة.',
            ], 422);
        }
    }

    /**
     * تسجيل خروج النسخة يدوياً من لوحة التحكم عبر DELETE /instance/logout
     */
    public function logout(WhatsAppInstance $instance): JsonResponse
    {
        try {
            $loggedOut = $this->evolutionApiService->logoutInstance($instance->api_key);

            if (! $loggedOut) {
                $this->logActivity(
                    'logout',
                    $instance,
                    "فشلت محاولة تسجيل خروج نسخة الواتساب ({$this->instanceDisplayName($instance)})"
                );

                return response()->json([
                    'success' => false,
                    'message' => 'تعذر تسجيل الخروج من سيرفر الواتساب حالياً.',
                ], 422);
            }

            $instance->markDisconnected('تم تسجيل الخروج يدوياً من لوحة التحكم');
            $instance->refresh();

            $this->logActivity(
                'logout',
                $instance,
                "تم تسجيل خروج نسخة الواتساب ({$this->instanceDisplayName($instance)}) يدوياً من لوحة التحكم"
            );

            return response()->json([
                'success' => true,
                'instance' => self::serializeInstance($instance),
                'message' => "تم تسجيل خروج النسخة ({$instance->name}) بنجاح.",
            ]);
        } catch (\Throwable $e) {
            Log::error("WhatsApp logout error [{$instance->name}]: " . $e->getMessage());
            $this->logActivity(
                'logout',
                $instance,
                "فشلت محاولة تسجيل خروج نسخة الواتساب ({$this->instanceDisplayName($instance)}) بسبب خطأ في الاتصال بالسيرفر"
            );

            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء محاولة تسجيل الخروج.',
            ], 422);
        }
    }

    /**
     * تسجيل عمليات إدارة الواتساب في جدول activity_logs بشكل آمن (Fail-Safe)
     * مع استثناء السوبر أدمن من تسجيل عمليات الفحص وطلب أكواد الربط (QR / Pairing Code)
     */
    private function logActivity(string $action, WhatsAppInstance $instance, string $description): void
    {
        if (
            auth()->user()?->type === 'superAdmin'
            && in_array($action, ['check_status', 'qr_request', 'pair_request'], true)
        ) {
            return;
        }

        try {
            ActivityLog::log(
                $action,
                'WhatsAppInstance',
                $description,
                $instance->id
            );
        } catch (\Throwable $e) {
            // تجاهل أي خطأ في السجل حتى لا يعطّل عملية الإدارة
        }
    }

    /**
     * اسم مقروء للنسخة يُستخدم في وصف سجل النشاطات بدون أي بيانات حساسة
     */
    private function instanceDisplayName(WhatsAppInstance $instance): string
    {
        $label = trim((string) ($instance->label ?? ''));
        $name = trim((string) ($instance->name ?? ''));

        if ($label !== '' && $label !== $name) {
            return "{$label} - {$name}";
        }

        return $name !== '' ? $name : "#{$instance->id}";
    }

    /**
     * تحويل بيانات النسخة إلى مصفوفة آمنة للعرض بدون تسريب api_key مطلقاً
     */
    public static function serializeInstance(WhatsAppInstance $instance): array
    {
        $inCooldown = $instance->cooldown_until !== null && $instance->cooldown_until->isFuture();

        return [
            'id' => (int) $instance->id,
            'name' => (string) $instance->name,
            'label' => (string) ($instance->label ?: $instance->name),
            'phone_number' => (string) ($instance->phone_number ?? ''),
            'status' => (string) $instance->status,
            'is_active' => (bool) $instance->is_active,
            'sent_count' => (int) ($instance->sent_count ?? 0),
            'last_used_at' => $instance->last_used_at ? $instance->last_used_at->format('Y-m-d H:i') : null,
            'cooldown_until' => $inCooldown ? $instance->cooldown_until->format('Y-m-d H:i') : null,
            'in_cooldown' => $inCooldown,
            'last_error' => $instance->last_error ? (string) $instance->last_error : null,
        ];
    }

    /**
     * استخراج رقم الجوال الصافي من صيغة JID مثل: 967781152674:70@s.whatsapp.net
     */
    private function extractPhoneFromJid(?string $jid): ?string
    {
        if (empty($jid)) {
            return null;
        }

        $clean = preg_replace('/[:@].*$/', '', $jid);

        return preg_match('/^\d{7,15}$/', (string) $clean) ? $clean : null;
    }
}
