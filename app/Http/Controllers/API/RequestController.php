<?php

namespace App\Http\Controllers\API;

use App\Classes\ApiResponseClass;
use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\DiscountCode;
use App\Models\PaymentStep;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Notifications\TripCancelledNotification;
use App\Repositories\AppSettingRepository;
use App\Repositories\DiscountCodeRepository;
use App\Repositories\RequestRepository;
use App\Repositories\RequestStopRepository;
use App\Repositories\VehicleRepository;
use App\Services\DiscountCodeService;
use App\Services\DriverLocationService;
use App\Services\FirebaseService;
use App\Services\Payment\PaymentFactory;
use App\Services\PriceCalculationService;
use App\Services\RatingService;
use App\Services\TripDispatchService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class RequestController extends Controller
{
    public function __construct(
        private RequestRepository $requestRepository, 
        private PriceCalculationService $priceCalculationService,
        private DiscountCodeRepository $discountCodeRepository,
        private DriverLocationService $driverLocationService,
        private AppSettingRepository $appSettingRepository,
        private FirebaseService $firebaseService,
        private RequestStopRepository $requestStopRepository,
        private DiscountCodeService $discountCodeService,
        private VehicleRepository $vehicleRepository,
        private TripDispatchService $tripDispatchService,
        private RatingService $ratingService,
)
    {
        //
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        try {
            $userId = auth('sanctum')->id();
            $perPage = $request->query('per_page', 10);
            $relations = [
            'vehicle' => function($query) {
                $query->select('id', 'type'); 
            }
        ];
            $trips = $this->requestRepository->getByUserIdWithRelations($userId, $relations,$perPage);
            return ApiResponseClass::sendResponse($trips, 'تم استرجاع سجل الرحلات بنجاح.');
        } catch (Exception $e) {
            Log::error('Error fetching trip history: ' . $e->getMessage());
            return ApiResponseClass::sendError('حدث خطأ أثناء جلب سجل الرحلات.', $e->getMessage(), 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {   
        // مؤقت عشان شرجبي الممحون 
       if ($request->filled('discount_code') && str_contains($request->discount_code, '%')) {
            $rate = (float) str_replace('%', '', $request->discount_code) / 100;
            $coupon = DiscountCode::where('discount_rate', $rate)->where('is_active', 1)
                ->whereColumn('current_uses', '<', 'max_uses')->first();
            $request->merge([
                'discount_code' => $coupon ? $coupon->code : null,
            ]);
        }
        $validated = $request->validate([
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')],
            'discount_code' => ['nullable', Rule::exists('discount_codes', 'code')],
            'start_latitude' => 'required|numeric',
            'start_longitude' => 'required|numeric',
            'start_address' => 'required|string|max:255',
            'end_latitude' => 'required|numeric',
            'end_longitude' => 'required|numeric',
            'end_address' => 'required|string|max:255',
            'distance_km' => 'required|numeric|min:0',
            'payment_method'=>['required',Rule::in(['cash', 'digital_payment','wallet'])],
            'bank_id' => ['required_if:payment_method,digital_payment', 'nullable', Rule::exists('banks','id')],
            'notes' => 'nullable|string|max:500',
            'stops'  => ['nullable', 'array'],
            'stops.*.latitude'  => ['required_with:stops', 'numeric', 'between:-90,90'],
            'stops.*.longitude' => ['required_with:stops', 'numeric', 'between:-180,180'],
            'wants_ac'        => ['nullable', 'boolean'],
            'trip_datetime'   => ['required', 'date_format:Y-m-d H:i:s'],
        ]);

        try {
            $stopsData = $validated['stops'] ?? [];
            unset($validated['stops']);

            $validated['user_id'] = auth('sanctum')->id();
            $validated['created_by'] = 'APP';
            $vehicle = $this->vehicleRepository->getById($validated['vehicle_id']);

            $coupon_object = null;
            if(isset($validated['discount_code']) && !empty($validated['discount_code'])){
                $couponCheck = $this->discountCodeService->validateCoupon($validated['discount_code'], $validated['user_id']);
                if (!$couponCheck['is_valid']) {
                    return ApiResponseClass::sendError($couponCheck['message'], null, $couponCheck['status_code']);
                }
                $coupon_object = $couponCheck['coupon'];
            }
            $priceDetails = $this->priceCalculationService->getFullPriceDetails($validated, $vehicle, $coupon_object);

            if ($coupon_object) {
                // التحقق من الحد الأدنى لسعر الرحلة مع السعر الأصلي المحسوب
                if (!$this->discountCodeService->checkMinTripFare($coupon_object, (float) $priceDetails['original_price'])) {
                    $minFareFormatted = (float) $coupon_object->min_trip_fare == (int) $coupon_object->min_trip_fare
                        ? number_format($coupon_object->min_trip_fare, 0)
                        : number_format($coupon_object->min_trip_fare, 2);
                    return ApiResponseClass::sendError("هذا الكوبون صالح فقط للرحلات التي لا يقل سعرها عن {$minFareFormatted} ريال", null, 400);
                }

                $validated['discount_code_id'] = $coupon_object->id;
                unset($validated['discount_code']);
            }
            unset($validated['stops']);
            $validated['distance_km'] = $priceDetails['distance_in_km'];
            $validated['original_price']  = $priceDetails['original_price'];
            $validated['final_price']  = $priceDetails['final_price'];
            $validated['discount_amount'] = $priceDetails['discount_amount'];
            $validated['surcharge_amount']  = $priceDetails['total_surcharges']; 
            $validated['ac_cost'] = $priceDetails['ac_cost']; 
            $validated['app_commission_amount'] = $priceDetails['app_commission_amount'];
            $validated['status'] = 'pending';
            $validated['payment_status'] = 'unpaid';
            $validated['pricing_snapshot'] = [
                'calculation_method'         => 'cumulative_tiered_segments',
                'calculated_at'              => now()->format('Y-m-d H:i:s'),
                'trip_datetime'              => $validated['trip_datetime'] ?? null,
                'vehicle_id'                 => $vehicle->id,
                'vehicle_type'               => $vehicle->type,
                'vehicle_min_price'          => (float) $vehicle->min_price,
                'distance_km'                => (float) $priceDetails['distance_in_km'],
                'applied_price_per_km'       => (float) ($priceDetails['price_per_km'] ?? 0),
                'effective_avg_price_per_km' => (float) ($priceDetails['effective_avg_price_per_km'] ?? 0),
                'tiers_breakdown'            => $priceDetails['tiers_breakdown'] ?? [],
                'raw_tiers_total_price'      => (float) ($priceDetails['raw_distance_price'] ?? $priceDetails['base_price']),
                'min_price_applied'          => (bool) ($priceDetails['min_price_applied'] ?? false),
                'base_price_before_rounding' => (float) ($priceDetails['base_price_before_rounding'] ?? $priceDetails['base_price']),
                'base_price'                 => (float) $priceDetails['base_price'],
                'wants_ac'                   => (bool) ($priceDetails['ac_applied'] ?? false),
                'ac_price_per_km'            => (float) ($vehicle->ac_price_per_km ?? 0),
                'raw_ac_cost'                => (float) ($priceDetails['raw_ac_cost'] ?? 0),
                'calculated_ac_cost'         => (float) $priceDetails['ac_cost'],
                'surcharge_amount'           => (float) $priceDetails['total_surcharges'],
                'surcharges_breakdown'       => $priceDetails['surcharges_details'] ?? [],
                'original_price'             => (float) $priceDetails['original_price'],
                'coupon_details'             => $priceDetails['coupon_details'] ?? null,
                'discount_amount'            => (float) $priceDetails['discount_amount'],
                'app_commission_rate'        => (float) ($priceDetails['app_commission_rate'] ?? 0),
                'app_commission_amount'      => (float) $priceDetails['app_commission_amount'],
                'driver_amount'              => (float) $priceDetails['driver_amount'],
                'company_net_revenue'        => (float) $priceDetails['company_net_revenue'],
                'final_price'                => (float) $priceDetails['final_price'],
            ];
            DB::beginTransaction();

            if ($validated['payment_method'] === 'wallet') {
                $user = User::lockForUpdate()->find($validated['user_id']);
                if ($user->wallet_balance < $validated['final_price']) {
                    DB::rollBack();
                    return ApiResponseClass::sendError('رصيد المحفظة غير كافٍ لإتمام الرحلة.', null, 400);
                }
                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $validated['final_price'],
                    'type' => 'payment',
                ]);
                $validated['payment_status'] = 'paid';
                $validated['status'] = 'searching_driver';
            }
            if ($validated['payment_method'] === 'cash') {
                $validated['status'] = 'searching_driver';
            }
            $requestModel = $this->requestRepository->store($validated);
            if (!empty($stopsData)) {
                $this->requestStopRepository->store($requestModel->id, $stopsData);
            }
            if (!empty($priceDetails['surcharges_details'])) {
                $surchargesToAttach = [];
                foreach ($priceDetails['surcharges_details'] as $surcharge) {
                    if (is_numeric($surcharge['id'])) {
                        $surchargesToAttach[$surcharge['id']] = ['amount' => $surcharge['amount']];
                    }
                }
                if (!empty($surchargesToAttach)) {
                    $requestModel->surcharges()->attach($surchargesToAttach);
                }
            }
            if ($coupon_object && $priceDetails['discount_amount'] > 0) {
                $this->discountCodeService->recordCouponUsage($coupon_object, $validated['user_id']);
            }
            DB::commit();
            if (in_array($validated['payment_method'], ['cash', 'wallet'])){
                $this->tripDispatchService->dispatchToDrivers($requestModel);
            }
            $requestModel->refresh();
            return ApiResponseClass::sendResponse($requestModel, 'Request created successfully.');
        }catch (Exception $e) {
            DB::rollBack();
            return ApiResponseClass::sendError('Failed to create request.'.$e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        try {
            $userId = auth('sanctum')->id();
            $requestModel = $this->requestRepository->getByIdAndUserId($id, $userId, [
                'stops:id,request_id,latitude,longitude,stop_order',
                'surcharges:id,name,amount',
                'driver:id,vehicle_id,name,phone,vehicle_image,driver_image,city,plate_number,whatsapp_number,latitude,longitude,is_online',
                'vehicle:id,type',
                'conversation',
            ]);
            if (!$requestModel) {
                return ApiResponseClass::sendError('الطلب غير موجود أو غير مصرح لك بالوصول إليه.', null, 404);
            }
            $activeConversationId = null;
            if (
                $requestModel->conversation &&
                $requestModel->driver_id &&
                $requestModel->conversation->driver_id === $requestModel->driver_id
            ) {
                $activeConversationId = $requestModel->conversation->id;
            }
            $requestModel->setAttribute('conversation_id', $activeConversationId);
            $requestModel->unsetRelation('conversation');
            if ($requestModel->driver) {
                $ratingStats = $this->ratingService->getDriverAverageRating($requestModel->driver->id);
                $requestModel->driver->setAttribute('rating', $ratingStats);
            }
            return ApiResponseClass::sendResponse($requestModel, 'تم استرجاع تفاصيل الرحلة بنجاح.');
        } catch (Exception $e) {
            Log::error('Error fetching trip details: ' . $e->getMessage());
            return ApiResponseClass::sendError('حدث خطأ أثناء جلب تفاصيل الرحلة.', $e->getMessage(), 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        //
    }

    /**
     * Cancel a specific trip/request resource.
     */
    public function cancel(Request $request, $id){
        try {
            $userId = auth('sanctum')->id();
            $requestModel = $this->requestRepository->getByIdAndUserId($id, $userId);
            if (!$requestModel) {
                return ApiResponseClass::sendError('الطلب غير موجود أو غير مصرح لك بإلغائه.', null, 404);
            }
            if (in_array($requestModel->status, ['completed', 'cancelled'])) {
                return ApiResponseClass::sendError('لا يمكن إلغاء هذه الرحلة لأنها منتهية أو ملغية بالفعل.', null, 422);
            }
            DB::beginTransaction();
            $updated = $this->requestRepository->update([
                'status' => 'cancelled',
                'cancelled_by' => $userId,
            ], $id);
            DB::commit();
            $user = $updated->user;
            if ($user && $user->is_notifications_enabled) {
                $user->notify(new TripCancelledNotification($requestModel));
                $deviceTokens = $requestModel->user->devices->pluck('device_token')->filter()->toArray();
                if (!empty($deviceTokens)) {
                    $title = 'تم إلغاء الرحلة!';
                    $body = 'تم إلغاء طلب الرحلة الخاص بك بنجاح.';
                    $data = [
                        'new_request'  => 'false',
                        'new_message'  => 'false',
                        'request_id'   => (string) $requestModel->id,
                        'status'       => 'cancelled',
                        'cancelled_by' => 'USER',
                        'click_action' => 'FLUTTER_NOTIFICATION_CLICK'
                    ];
                    foreach ($deviceTokens as $token) {
                        try {
                            $this->firebaseService->sendNotification($token, $title, $body, $data);
                        } catch (Exception $e) {
                            \Log::error("Failed to send Cancellation FCM to token: {$token}. Error: " . $e->getMessage());
                        }
                    }
                }
            }
            return ApiResponseClass::sendResponse($requestModel, 'تم إلغاء الرحلة بنجاح.');
        }catch (Exception $e) {
            DB::rollBack();
            Log::error('Error cancelling trip: ' . $e->getMessage());
            return ApiResponseClass::sendError('حدث خطأ أثناء محاولة إلغاء الرحلة.', $e->getMessage(), 500);
        }
    }

    public function calculatePrice(Request $request)
    {
        $validated = $request->validate([
            'start_latitude'  => ['required', 'numeric'],
            'start_longitude' => ['required', 'numeric'],
            'end_latitude'    => ['required', 'numeric'],
            'end_longitude'   => ['required', 'numeric'],
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')],
            'discount_code'   => ['nullable', 'string'],
            'wants_ac'        => ['nullable', 'boolean'],
            'trip_datetime'   => ['required', 'date_format:Y-m-d H:i:s'],
            'stops'             => ['nullable', 'array'],
            'stops.*.latitude'  => ['required_with:stops', 'numeric', 'between:-90,90'],
            'stops.*.longitude' => ['required_with:stops', 'numeric', 'between:-180,180'],
        ]);

        try {
            $validated['user_id'] = auth('sanctum')->id();
            $vehicle = $this->vehicleRepository->getById($validated['vehicle_id']);
            $coupon_object = null;
            if (!empty($validated['discount_code'])) {
                $couponCheck = $this->discountCodeService->validateCoupon($validated['discount_code'], $validated['user_id']);
                if (!$couponCheck['is_valid']) {
                    return ApiResponseClass::sendError($couponCheck['message'], null, $couponCheck['status_code']);
                }
                $coupon_object = $couponCheck['coupon'];
            }
            $responseData = $this->priceCalculationService->getFullPriceDetails($validated, $vehicle, $coupon_object);

            if ($coupon_object && !$this->discountCodeService->checkMinTripFare($coupon_object, (float) $responseData['original_price'])) {
                $minFareFormatted = (float) $coupon_object->min_trip_fare == (int) $coupon_object->min_trip_fare
                    ? number_format($coupon_object->min_trip_fare, 0)
                    : number_format($coupon_object->min_trip_fare, 2);
                return ApiResponseClass::sendError("هذا الكوبون صالح فقط للرحلات التي لا يقل سعرها عن {$minFareFormatted} ريال", null, 400);
            }
            unset(
                $responseData['ac_cost'],
                $responseData['discount_amount'],
                $responseData['total_surcharges']
            );
            return ApiResponseClass::sendResponse($responseData, 'تم حساب السعر بنجاح.');
        } catch (Exception $e) {
            Log::error('Error calculating price: ' . $e->getMessage());
            return ApiResponseClass::sendError('حدث خطأ أثناء حساب السعر.', $e->getMessage(), 500);
        }
    }

}
