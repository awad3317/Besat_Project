<?php

namespace App\Services;

use App\Models\ServiceBooking;
use App\Models\ServiceBookingStop;
use App\Repositories\ServiceBookingRepository;
use App\Services\Evolution\EvolutionApiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ServiceBookingService
{
    private EvolutionApiService $evolutionApiService;
    private AdminNotificationService $adminNotificationService;

    public function __construct(
        private ServiceBookingRepository $bookingRepository,
        ?EvolutionApiService $evolutionApiService = null,
        ?AdminNotificationService $adminNotificationService = null
    ) {
        $this->evolutionApiService = $evolutionApiService ?? app(EvolutionApiService::class);
        $this->adminNotificationService = $adminNotificationService ?? app(AdminNotificationService::class);
    }

    /**
     * إنشاء حجز خدمة جديد مع نقاط التوقف
     */
    public function createBooking(array $data, int $userId): ServiceBooking
    {
        $stopsData = $data['stops'] ?? [];
        unset($data['stops']);
        $data['service_details'] = $this->extractServiceDetails($data);

        $data['user_id'] = $userId;
        $data['status'] = 'pending';
        $data['payment_status'] = 'unpaid';

        DB::beginTransaction();

        $booking = $this->bookingRepository->store($data);

        if (!empty($stopsData)) {
            $this->storeStops($booking->id, $stopsData);
        }

        DB::commit();

        $booking->load(['stops', 'vehicle', 'user:id,name,phone']);

        try {
            $this->adminNotificationService->notifyNewServiceBooking($booking);
        } catch (\Throwable $e) {
            Log::error("Failed to notify admins for new ServiceBooking #{$booking->id}: " . $e->getMessage());
        }

        // إرسال تنبيه واتساب مختصر لخدمة العملاء للتدخل والتواصل مع العميل
        $this->notifyCustomerServiceViaWhatsApp($booking);

        return $booking;
    }

    /**
     * عرض حجز خدمة معين للمستخدم
     */
    public function getBookingForUser(int $bookingId, int $userId): ?ServiceBooking
    {
        return ServiceBooking::where('id', $bookingId)
            ->where('user_id', $userId)
            ->with(['stops', 'vehicle:id,type', 'user:id,name,phone'])
            ->first();
    }

    /**
     * عرض قائمة حجوزات المستخدم
     */
    public function getUserBookings(int $userId, int $perPage = 10)
    {
        return ServiceBooking::where('user_id', $userId)
            ->with(['stops', 'vehicle:id,type'])
            ->orderBy('id', 'desc')
            ->paginate($perPage);
    }

    /**
     * تحديث حجز خدمة (فقط إذا كان بحالة pending)
     */
    public function updateBooking(int $bookingId, int $userId, array $data): ?ServiceBooking
    {
        $booking = ServiceBooking::where('id', $bookingId)
            ->where('user_id', $userId)
            ->first();

        if (!$booking) {
            return null;
        }

        if ($booking->status !== 'pending') {
            throw new \Exception('لا يمكن تعديل الحجز إلا إذا كان بحالة انتظار.');
        }

        $stopsData = $data['stops'] ?? null;
        unset($data['stops']);
        $data['service_details'] = $this->extractServiceDetails($data);

        DB::beginTransaction();

        $booking->update($data);

        // تحديث نقاط التوقف إذا تم إرسالها
        if ($stopsData !== null) {
            $booking->stops()->delete();
            if (!empty($stopsData)) {
                $this->storeStops($booking->id, $stopsData);
            }
        }

        DB::commit();

        return $booking->load('stops', 'vehicle');
    }

    /**
     * إلغاء حجز خدمة
     */
    public function cancelBooking(int $bookingId, int $userId): ?ServiceBooking
    {
        $booking = ServiceBooking::where('id', $bookingId)
            ->where('user_id', $userId)
            ->first();

        if (!$booking) {
            return null;
        }

        if (in_array($booking->status, ['completed', 'cancelled'])) {
            throw new \Exception('لا يمكن إلغاء هذا الحجز لأنه مكتمل أو ملغي بالفعل.');
        }

        $booking->update(['status' => 'cancelled']);

        return $booking;
    }

    /**
     * تخزين نقاط التوقف المتعددة لحجز خدمة
     */
    private function storeStops(int $bookingId, array $stopsData): void
    {
        $formattedStops = [];

        foreach ($stopsData as $index => $stop) {
            $formattedStops[] = [
                'service_booking_id' => $bookingId,
                'address_name'       => $stop['address_name'] ?? null,
                'latitude'           => $stop['latitude'] ?? null,
                'longitude'          => $stop['longitude'] ?? null,
                'stop_order'         => $index + 1,
                'created_at'         => now(),
                'updated_at'         => now(),
            ];
        }

        ServiceBookingStop::insert($formattedStops);
    }
    private function extractServiceDetails(array $data): ?array
    {
        $details = [];
        $serviceType = $data['service_type'] ?? '';

        if (in_array($serviceType, ['events', 'zafona', 'rehla', 'safety_airport']) && isset($data['bags_count'])) {
            $details['bags_count'] = (int) $data['bags_count'];
        }

        if ($serviceType === 'safety_airport' && isset($data['airport_direction'])) {
            $details['airport_direction'] = $data['airport_direction'];
        }

        if ($serviceType === 'dawam') {
            if (isset($data['work_or_school_name'])) $details['work_or_school_name'] = $data['work_or_school_name'];
            if (isset($data['work_days']))           $details['work_days']           = $data['work_days'];
            if (isset($data['departure_time']))      $details['departure_time']      = $data['departure_time'];
            if (isset($data['return_time']))         $details['return_time']         = $data['return_time'];
        }

        return count($details) > 0 ? $details : null;
    }

    /**
     * إرسال تنبيه واتساب مختصر لخدمة العملاء عند وصول حجز خدمة (طلب خاص) جديد
     */
    protected function notifyCustomerServiceViaWhatsApp(ServiceBooking $booking): void
    {
        $customerServicePhone = config('services.customer_service.whatsapp');

        if (empty($customerServicePhone)) {
            Log::warning('Customer service WhatsApp number is not configured in services.customer_service.whatsapp.');
            return;
        }

        try {
            $serviceName = $booking->service_type_text;
            $clientName = $booking->client_name ?: ($booking->user?->name ?? 'غير محدد');
            $clientPhone = $booking->user?->phone ?? 'غير محدد';

            $message  = "🟠🔔 *طلب خدمة جديد - يرجى التدخل والمتابعة!*\n\n";
            $message .= "• *رقم الحجز:* #{$booking->id}\n";
            $message .= "• *نوع الخدمة:* {$serviceName}\n";
            $message .= "• *العميل:* {$clientName}\n";
            $message .= "• *رقم الهاتف:* {$clientPhone}\n\n";
            $message .= "يرجى التواصل والتفاهم مع العميل وتحديد التفاصيل والسعر.";

            try {
                $url = route('specialOrder.show', $booking->id);
                $message .= "\n\n🔗 *رابط الحجز:* {$url}";
            } catch (\Throwable $e) {
                // تجاهل في حال عدم توفر الرابط في سياق CLI
            }

            $this->evolutionApiService->sendText($customerServicePhone, $message);
        } catch (\Throwable $e) {
            Log::error("Failed to send WhatsApp alert for ServiceBooking #{$booking->id}: " . $e->getMessage());
        }
    }
}
