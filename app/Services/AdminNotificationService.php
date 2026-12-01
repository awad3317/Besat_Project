<?php

namespace App\Services;

use App\Events\AdminDashboardAlert;
use App\Models\Request as TripRequest;
use App\Models\ServiceBooking;
use App\Models\SpecialOrder;
use App\Models\User;
use App\Models\UserDevice;
use App\Notifications\AdminNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Messaging\InvalidMessage;
use Kreait\Firebase\Exception\Messaging\NotFound;

class AdminNotificationService
{
    public function __construct(private FirebaseService $firebaseService)
    {
    }

    /**
     * تسجيل توكن متصفح/جهاز لمسؤول مع دعم تعدد الأجهزة والمتصفحات لنفس الحساب
     */
    public function registerAdminToken(User $user, string $token, string $deviceType = 'web'): void
    {
        $token = trim($token);
        if ($token === '') {
            return;
        }

        // 1. تحديث آخر توكن في حقل fcm_token للتوافق مع أي كود قديم
        if ($user->fcm_token !== $token) {
            $user->update(['fcm_token' => $token]);
        }

        // 2. حفظ التوكن في جدول user_devices لدعم فتح الحساب من عدة أجهزة ومتصفحات
        if (strlen($token) <= 255) {
            UserDevice::updateOrCreate(
                [
                    'user_id'      => $user->id,
                    'device_token' => $token,
                ],
                [
                    'device_type' => $deviceType,
                ]
            );
        }

        // 3. حفظ قائمة آخر 10 توكنات نشطة للمسؤول في الكاش (يدعم أي طول للتوكن مثل Firefox/Edge)
        $cacheKey = $this->adminTokensCacheKey($user->id);
        $tokens = Cache::get($cacheKey, []);
        if (! is_array($tokens)) {
            $tokens = [];
        }

        $tokens = array_values(array_filter($tokens, fn ($t) => is_string($t) && $t !== '' && $t !== $token));
        array_unshift($tokens, $token);
        $tokens = array_slice($tokens, 0, 10);

        Cache::put($cacheKey, $tokens, now()->addDays(60));
    }

    /**
     * التحقق من وجود التوكن ضمن التوكنات المسجلة للمسؤول
     */
    public function isTokenRegisteredForAdmin(User $user, string $token): bool
    {
        $token = trim($token);
        if ($token === '') {
            return false;
        }

        if ($user->fcm_token === $token) {
            return true;
        }

        $cached = Cache::get($this->adminTokensCacheKey($user->id), []);
        if (is_array($cached) && in_array($token, $cached, true)) {
            return true;
        }

        if (strlen($token) <= 255) {
            return UserDevice::where('user_id', $user->id)
                ->where('device_token', $token)
                ->exists();
        }

        return false;
    }

    /**
     * حذف توكن منتهي الصلاحية أو غير صالح من جميع مخازن التوكنات تلقائياً
     */
    public function pruneInvalidToken(string $token): void
    {
        try {
            if (strlen($token) <= 255) {
                UserDevice::where('device_token', $token)->delete();
            }

            $affectedAdmins = User::whereIn('type', ['admin', 'superAdmin'])
                ->where('fcm_token', $token)
                ->get(['id']);

            foreach ($affectedAdmins as $admin) {
                $admin->update(['fcm_token' => null]);
            }

            $allAdmins = User::whereIn('type', ['admin', 'superAdmin'])->pluck('id');
            foreach ($allAdmins as $adminId) {
                $cacheKey = $this->adminTokensCacheKey((int) $adminId);
                $cached = Cache::get($cacheKey, []);
                if (is_array($cached) && in_array($token, $cached, true)) {
                    $filtered = array_values(array_filter($cached, fn ($t) => $t !== $token));
                    Cache::put($cacheKey, $filtered, now()->addDays(60));
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Failed to prune invalid admin FCM token: ' . $e->getMessage());
        }
    }

    /**
     * جلب جميع التوكنات الفعالة لكل المسؤولين من كافة أجهزتهم ومتصفحاتهم
     *
     * @return array<int, string>
     */
    public function getAllAdminFcmTokens(? iterable $admins = null): array
    {
        $admins = $admins ?? User::whereIn('type', ['admin', 'superAdmin'])
            ->where('is_banned', false)
            ->with('devices:id,user_id,device_token')
            ->get();

        $tokens = [];

        foreach ($admins as $admin) {
            if (! empty($admin->fcm_token)) {
                $tokens[] = trim((string) $admin->fcm_token);
            }

            if ($admin->relationLoaded('devices') ? $admin->devices : null) {
                foreach ($admin->devices as $device) {
                    if (! empty($device->device_token)) {
                        $tokens[] = trim((string) $device->device_token);
                    }
                }
            } else {
                foreach ($admin->devices()->pluck('device_token') as $deviceToken) {
                    if (! empty($deviceToken)) {
                        $tokens[] = trim((string) $deviceToken);
                    }
                }
            }

            $cached = Cache::get($this->adminTokensCacheKey((int) $admin->id), []);
            if (is_array($cached)) {
                foreach ($cached as $cachedToken) {
                    if (is_string($cachedToken) && trim($cachedToken) !== '') {
                        $tokens[] = trim($cachedToken);
                    }
                }
            }
        }

        return array_values(array_unique(array_filter($tokens)));
    }

    /**
     * إرسال إشعار موحّد للداشبورد (قاعدة البيانات + WebSocket الفوري + Firebase لجميع أجهزة المسؤولين)
     */
    public function notifyAllAdmins(
        string $title,
        string $body,
        string $url,
        array $data = [],
        ?TripRequest $tripRequest = null,
        array $databaseExtra = []
    ): void {
        $admins = User::whereIn('type', ['admin', 'superAdmin'])
            ->where('is_banned', false)
            ->with('devices:id,user_id,device_token')
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        $alertId = (string) ($data['alert_id'] ?? uniqid('adm_', true));
        $type = (string) ($data['type'] ?? 'manual_dispatch_request');

        // 1. حفظ الإشعار في جدول notifications ليظهر في جرس الهيدر
        foreach ($admins as $admin) {
            try {
                $admin->notify(new AdminNotification(
                    tripRequest: $tripRequest,
                    title: $title,
                    body: $body,
                    url: $url,
                    extra: array_merge(['type' => $type, 'alert_id' => $alertId], $databaseExtra)
                ));
            } catch (\Throwable $e) {
                Log::error("Failed to store database notification for admin {$admin->id}: " . $e->getMessage());
            }
        }

        // 2. بث فوري عبر Reverb WebSockets لجميع المتصفحات المفتوحة الآن (< 50ms)
        try {
            broadcast(new AdminDashboardAlert([
                'alert_id'        => $alertId,
                'title'           => $title,
                'message'         => $body,
                'url'             => $url,
                'type'            => $type,
                'request_id'      => (string) ($data['request_id'] ?? $tripRequest?->id ?? ''),
                'booking_id'      => (string) ($data['booking_id'] ?? ''),
                'new_request'     => (string) ($data['new_request'] ?? 'true'),
                'new_message'     => (string) ($data['new_message'] ?? 'false'),
                'conversation_id' => (string) ($data['conversation_id'] ?? ''),
            ]));
        } catch (\Throwable $e) {
            Log::warning('AdminDashboardAlert WebSocket broadcast failed: ' . $e->getMessage());
        }

        // 3. إرسال إشعار Firebase FCM لجميع أجهزة ومتصفحات المسؤولين (يعمل حتى عند إغلاق المتصفح)
        $fcmData = array_merge([
            'alert_id'    => $alertId,
            'title'       => $title,
            'body'        => $body,
            'type'        => $type,
            'new_request' => 'true',
            'new_message' => 'false',
            'url'         => $url,
        ], array_map(fn ($v) => (string) ($v ?? ''), $data));

        $tokens = $this->getAllAdminFcmTokens($admins);

        foreach ($tokens as $token) {
            try {
                $this->firebaseService->sendNotification($token, $title, $body, $fcmData);
            } catch (NotFound|InvalidMessage $e) {
                Log::warning("Pruning unregistered/invalid admin FCM token: " . substr($token, 0, 20) . '...');
                $this->pruneInvalidToken($token);
            } catch (\Throwable $e) {
                $msg = strtolower($e->getMessage());
                if (str_contains($msg, 'not-registered') || str_contains($msg, 'unregistered') || str_contains($msg, 'not found') || str_contains($msg, 'invalid registration')) {
                    $this->pruneInvalidToken($token);
                }
                Log::error('Failed to send FCM to admin token: ' . $e->getMessage());
            }
        }
    }

    /**
     * إشعار طلب رحلة جديد (سواء يدوي أو تلقائي)
     */
    public function notifyNewTripRequest(
        TripRequest $tripRequest,
        bool $isAutoDispatch = false,
        int $notifiedDriversCount = 0
    ): void {
        $start = $tripRequest->start_address ?? 'غير محدد';
        $end = $tripRequest->end_address ?? 'غير محدد';
        $url = route('request.show', $tripRequest->id);

        if ($isAutoDispatch) {
            if ($notifiedDriversCount === 0) {
                $title = "⚠️ طلب رحلة جديد #{$tripRequest->id} (لا يوجد سائق قريب!)";
                $body = "طلب جديد من ({$start}) إلى ({$end}) ولم يتم العثور على سائق متصل — يرجى التدخل اليدوي.";
            } else {
                $title = "طلب رحلة جديد #{$tripRequest->id}";
                $body = "طلب جديد من ({$start}) إلى ({$end}) — تم إشعار {$notifiedDriversCount} سائقين تلقائياً.";
            }
            $type = 'auto_dispatch_admin_alert';
        } else {
            $title = "طلب رحلة جديد #{$tripRequest->id}";
            $body = "يوجد طلب رحلة جديد من ({$start}) إلى ({$end}) بانتظار تعيين سائق.";
            $type = 'manual_dispatch_request';
        }

        $this->notifyAllAdmins(
            title: $title,
            body: $body,
            url: $url,
            data: [
                'alert_id'        => 'trip_new_' . $tripRequest->id,
                'type'            => $type,
                'new_request'     => 'true',
                'new_message'     => 'false',
                'request_id'      => (string) $tripRequest->id,
                'start_latitude'  => (string) ($tripRequest->start_latitude ?? ''),
                'start_longitude' => (string) ($tripRequest->start_longitude ?? ''),
                'start_address'   => $start,
                'end_address'     => $end,
                'url'             => $url,
            ],
            tripRequest: $tripRequest
        );
    }

    /**
     * إشعار حجز خدمة جديد (زفونا، مشوارنا، دوام، رحلة، بالسلامة، فعالياتنا)
     */
    public function notifyNewServiceBooking(ServiceBooking $booking): void
    {
        $serviceName = $booking->service_type_text;
        $clientName = $booking->client_name ?? $booking->user?->name ?? 'عميل';
        $start = $booking->start_address ?? 'غير محدد';
        $end = $booking->end_address ?? 'غير محدد';
        $url = route('specialOrder.show', $booking->id);

        $title = "حجز خدمة جديد #{$booking->id} ({$serviceName})";
        $body = "حجز جديد من ({$clientName}) من ({$start}) إلى ({$end}) بانتظار المراجعة والتسعير.";

        $this->notifyAllAdmins(
            title: $title,
            body: $body,
            url: $url,
            data: [
                'alert_id'    => 'service_booking_new_' . $booking->id,
                'type'        => 'service_booking',
                'new_request' => 'true',
                'new_message' => 'false',
                'booking_id'  => (string) $booking->id,
                'url'         => $url,
            ],
            tripRequest: null,
            databaseExtra: [
                'booking_id'    => $booking->id,
                'service_type'  => $booking->service_type,
                'start_address' => $start,
                'end_address'   => $end,
            ]
        );
    }

    /**
     * إشعار طلب خاص جديد (SpecialOrder)
     */
    public function notifyNewSpecialOrder(SpecialOrder $specialOrder): void
    {
        $url = route('specialOrder.index');
        $title = "طلب خاص جديد #{$specialOrder->id}";
        $body = 'تم استلام طلب خاص جديد بعنوان: ' . ($specialOrder->title ?? 'بدون عنوان');

        $this->notifyAllAdmins(
            title: $title,
            body: $body,
            url: $url,
            data: [
                'alert_id'    => 'special_order_new_' . $specialOrder->id,
                'type'        => 'service_booking',
                'new_request' => 'true',
                'new_message' => 'false',
                'booking_id'  => (string) $specialOrder->id,
                'url'         => $url,
            ],
            tripRequest: null,
            databaseExtra: [
                'special_order_id' => $specialOrder->id,
            ]
        );
    }

    protected function adminTokensCacheKey(int $userId): string
    {
        return "admin_web_fcm_tokens:{$userId}";
    }
}
