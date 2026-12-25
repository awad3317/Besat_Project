<?php

namespace App\Livewire\Request;

use Livewire\Component;
use App\Models\DiscountCode;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\ActivityLog;
use App\Services\DiscountCodeService;
use Livewire\Attributes\Computed;
use App\Services\PriceCalculationService;
use Carbon\Carbon;

class Create extends Component
{
    public $coupon_code = '';
    public $coupon_message = '';
    public $customer_phone = '';
    public $customers_list = [];
    public $selected_customer_id = null;
    public $wallet_balance = 0;

    // Google Maps Properties
    public $start_lat = null;
    public $start_lng = null;
    public $start_address = '';
    public $end_lat = null;
    public $end_lng = null;
    public $end_address = '';
    public $stops = []; // Array to hold waypoints

    // New Properties
    public $vehicle_id = '';
    public $wants_ac = false;
    public $show_ac_options = false;

    public $trip_date = '';
    public $trip_time = '';

    public $payment_method = 'cash';
    public $bank_id = '';
    public $transaction_id = '';

    // Distance and Price Breakdown
    public $distance_km = 0;
    public $price_details = null;
    public $calculation_error = null;

    // متغييرات إنشاء مستخدم جديد
    public $new_user_name = '';
    public $new_user_phone = '';
    public $new_user_whatsapp = '';
    public $new_user_password = '';

    protected $listeners = ['updateMapData' => 'setMapDataAndCalculate'];
    public function mount()
    {
        $this->trip_date = old('trip_date', now()->format('Y-m-d'));
        $this->trip_time = old('trip_time', now()->format('H:i'));

        $this->vehicle_id = old('vehicle_id', '');
        $this->wants_ac = old('wants_ac', false);
        $this->payment_method = old('payment_method', 'cash');
        $this->bank_id = old('bank_id', '');
        $this->transaction_id = old('transaction_id', '');
        $this->coupon_code = old('discount_code', '');
        $this->distance_km = old('distance_km', 0);

        if (old('user_id')) {
            $user = User::find(old('user_id'));
            if ($user) {
                $this->selectCustomer($user->id, $user->phone, $user->name, $user->wallet_balance ?? 0);
            }
        }

        if ($this->vehicle_id) {
            $this->updatedVehicleId();
        }

        if ($this->coupon_code) {
            $this->applyCoupon(app(\App\Services\DiscountCodeService::class));
        }

        if ($this->distance_km > 0 && $this->vehicle_id) {
            $this->calculatePrice();
        }
    }

    public function updatedCustomerPhone($value)
    {
        if (strlen($value) >= 1) {
            $this->customers_list = User::query()
                ->select(['id', 'name', 'phone'])
                ->withSum(['walletTransactions as wallet_deposit_sum' => fn ($q) => $q->where('type', 'deposit')], 'amount')
                ->withSum(['walletTransactions as wallet_payment_sum' => fn ($q) => $q->where('type', 'payment')], 'amount')
                ->where(function ($query) use ($value) {
                    $query->where('phone', 'like', '%' . $value . '%')
                        ->orWhere('name', 'like', '%' . $value . '%');
                })
                ->where('type', 'user')
                ->where('is_banned', 0)
                ->limit(5)
                ->get();
        } else {
            $this->customers_list = [];
        }
        $this->selected_customer_id = null;
        $this->wallet_balance = 0;
    }

    public function selectCustomer($customerId, $customerPhone, $name, $walletBalance = 0)
    {
        $this->customer_phone = $customerPhone . ' - ' . $name;
        $this->selected_customer_id = $customerId;
        $this->wallet_balance = $walletBalance;
        $this->customers_list = [];
        $this->calculatePrice();
    }

    public function resetCustomer()
    {
        $this->customer_phone = '';
        $this->selected_customer_id = null;
        $this->wallet_balance = 0;
        $this->customers_list = [];
        $this->calculatePrice();
    }

    public function applyCoupon(DiscountCodeService $discountCodeService)
    {
        $this->reset(['coupon_message', 'calculation_error']);

        if (empty($this->coupon_code)) {
            $this->calculatePrice();
            return;
        }

        $coupon = $discountCodeService->getDiscountCode($this->coupon_code);

        if (!$coupon) {
            $this->coupon_message = 'كود الخصم غير صحيح.';
            $this->calculatePrice();
            return;
        }
        if (!$discountCodeService->checkIsActive($coupon)) {
            $this->coupon_message = 'هذا الكود غير نشط حالياً.';
            $this->calculatePrice();
            return;
        }
        if (!$discountCodeService->checkGlobalUsage($coupon)) {
            $this->coupon_message = 'لقد تم استنفاذ الحد الأقصى لاستخدام هذا الكود.';
            $this->calculatePrice();
            return;
        }
        if ($this->selected_customer_id && !$discountCodeService->checkUserEligibility($coupon, $this->selected_customer_id)) {
            $this->coupon_message = 'كود الخصم تم استخدامه من قبل هذا المستخدم.';
            $this->calculatePrice();
            return;
        }

        $this->coupon_message = 'الكوبون صالح الاستخدام ' . number_format($coupon->discount_rate * 100, 2) . "%";
        $this->calculatePrice();
    }

    public function updatedVehicleId()
    {
        if ($this->vehicle_id) {
            $vehicle = Vehicle::find($this->vehicle_id);
            if ($vehicle && $vehicle->has_ac_option) {
                $this->show_ac_options = true;
            } else {
                $this->show_ac_options = false;
                $this->wants_ac = false;
            }
        } else {
            $this->show_ac_options = false;
            $this->wants_ac = false;
        }
        $this->calculatePrice();
    }

    public function updatedWantsAc()
    {
        $this->calculatePrice();
    }

    public function updatedTripDate()
    {
        $this->calculatePrice();
    }

    public function updatedTripTime()
    {
        $this->calculatePrice();
    }

    public function setDistanceAndCalculate($distanceInMeters)
    {
        $this->distance_km = $distanceInMeters / 1000;
        $this->calculatePrice();
    }

    public function calculatePrice()
    {
        $this->price_details = null;
        $this->calculation_error = null;

        if (!$this->vehicle_id || $this->distance_km <= 0) {
            return;
        }

        try {
            $priceService = app(PriceCalculationService::class);
            $discountService = app(DiscountCodeService::class);

            $vehicle = Vehicle::find($this->vehicle_id);
            if (!$vehicle) return;

            $price_per_km = $priceService->getPricePerKmByDistanceAndVehicle($this->distance_km, $vehicle);
            $base_price = $priceService->calculatePrice($this->distance_km, $vehicle, $vehicle->min_price);

            $surcharges_details = [];
            $ac_cost = 0;

            if ($this->wants_ac && $vehicle->has_ac_option) {
                $ac_cost = $priceService->roundPrice($this->distance_km * $vehicle->ac_price_per_km);
                $surcharges_details[] = [
                    'id'     => 'ac_cost',
                    'name'   => 'رسوم تشغيل التكييف',
                    'amount' => $ac_cost
                ];
            }

            $tripDatetime = Carbon::parse($this->trip_date . ' ' . $this->trip_time)->format('Y-m-d H:i:s');
            $surchargesData = $priceService->calculateSurcharges($tripDatetime);
            $total_surcharge_amount = (int) $surchargesData['total_amount'];

            if (!empty($surchargesData['details'])) {
                $surcharges_details = array_merge($surcharges_details, $surchargesData['details']);
            }

            $original_price = $priceService->roundPrice($base_price + $ac_cost + $total_surcharge_amount);
            $final_price = $original_price;
            $discount_amount = 0;

            if ($this->coupon_code && strpos($this->coupon_message, 'صالح') !== false) {
                $coupon = $discountService->getDiscountCode($this->coupon_code);
                if ($coupon) {
                    $minTripFare = !is_null($coupon->min_trip_fare) ? (float) $coupon->min_trip_fare : null;
                    if ($minTripFare !== null && $minTripFare > 0 && $original_price < $minTripFare) {
                        $minFareFormatted = (float) $coupon->min_trip_fare == (int) $coupon->min_trip_fare
                            ? number_format($coupon->min_trip_fare, 0)
                            : number_format($coupon->min_trip_fare, 2);
                        $this->coupon_message = "هذا الكوبون صالح فقط للرحلات التي لا يقل سعرها عن {$minFareFormatted} ريال";
                        $discount_amount = 0;
                    } else {
                        $coupon_rate = (float) $coupon->discount_rate;
                        $rounded_calculated_discount = $priceService->roundPrice($original_price * $coupon_rate);

                        if (!is_null($coupon->max_discount_amount) && (float) $coupon->max_discount_amount > 0) {
                            $discount_amount = (int) min($rounded_calculated_discount, (float) $coupon->max_discount_amount);
                        } else {
                            $discount_amount = (int) $rounded_calculated_discount;
                        }

                        $discount_amount = min($discount_amount, (int) $original_price);
                        $final_price = max(0, $original_price - $discount_amount);

                        if ($discount_amount > 0) {
                            $surcharges_details[] = [
                                'id'     => 'discount',
                                'name'   => 'خصم قسيمة',
                                'amount' => -$discount_amount
                            ];
                        }
                    }
                }
            }

            $this->price_details = [
                'distance_km' => round($this->distance_km, 2),
                'base_price' => (int) $base_price,
                'ac_cost' => (int) $ac_cost,
                'total_surcharges' => (int) $total_surcharge_amount,
                'discount_amount' => (int) $discount_amount,
                'final_price' => (int) $final_price,
                'surcharges_details' => $surcharges_details,
                'price_per_km' => round($price_per_km, 2),
            ];
        } catch (\Exception $e) {
            $this->calculation_error = 'حدث خطأ أثناء حساب السعر';
        }
    }
    public function storeNewCustomer()
    {
        // التحقق من صحة البيانات
        $this->validate([
            'new_user_name' => 'required|string|max:255',
            'new_user_phone' => 'required|string|unique:users,phone',
            'new_user_whatsapp' => 'nullable|string',
            'new_user_password' => 'required|string|min:8',
        ], [
            'new_user_phone.unique' => 'رقم الجوال مسجل مسبقاً في النظام.',
            'new_user_password.min' => 'كلمة المرور يجب أن لا تقل عن 8 أحرف.',
        ]);

        // إنشاء المستخدم
        $user = User::create([
            'name' => $this->new_user_name,
            'phone' => $this->new_user_phone,
            'whatsapp_number' => $this->new_user_whatsapp,
            'password' => bcrypt($this->new_user_password),
            'type' => 'user',
            'is_banned' => 0,
        ]);

        ActivityLog::log(
            'create',
            'User',
            "تم إنشاء مستخدم جديد ({$user->name}) من نافذة إنشاء الرحلة",
            $user->id
        );

        // تحديد المستخدم الجديد تلقائياً في خانة البحث
        $this->selectCustomer($user->id, $user->phone, $user->name, 0);

        // تفريغ الحقول بعد الإنشاء
        $this->reset(['new_user_name', 'new_user_phone', 'new_user_whatsapp', 'new_user_password']);

        // إرسال حدث لإغلاق النافذة المنبثقة
        $this->dispatch('close-user-modal');
    }

    public function setMapDataAndCalculate($data)
{
    // استقبال جميع بيانات الخريطة
    $this->distance_km = $data['distanceInMeters'] / 1000;
    
    $this->start_lat = $data['start_lat'];
    $this->start_lng = $data['start_lng'];
    $this->start_address = $data['start_address'];
    
    $this->end_lat = $data['end_lat'];
    $this->end_lng = $data['end_lng'];
    $this->end_address = $data['end_address'];
    
    $this->stops = $data['stops'];

    // حساب السعر بناءً على المسافة الجديدة
    $this->calculatePrice();
}
    #[Computed]
    public function vehicles()
    {
        return Vehicle::get();
    }

    public function render()
    {
        return view('livewire.request.create');
    }
}
