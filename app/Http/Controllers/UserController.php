<?php

namespace App\Http\Controllers;

use App\Classes\WebResponseClass;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Repositories\UserRepository;
use App\Services\ActivityLog;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private UserRepository $userRepository)
    {

    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('pages.users.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return redirect()->route('users.index')->with('isModalOpen',true);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'=>['required','string'],
            'phone'=>['required'],
            'whatsapp_number'=>['nullable'],
            'password'=>['required','min:8']
        ]);
        if ($validator->fails()) {
            return WebResponseClass::sendValidationError($validator);
        }
        try {
            $validatedData = $validator->validated();
            $user=$this->userRepository->store($validatedData);
            ActivityLog::log('create', 'User', 'تم أضافة مستخدم جديد');
            return WebResponseClass::sendResponse('تم الإضافة!', 'تم إضافة مستخدم بنجاح','حسناً','request.create');
        } catch (Exception $e) {
            return WebResponseClass::sendExceptionError($e);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = User::withTrashed()->with([
            'requests' => fn ($query) => $query
                ->select(['id', 'user_id', 'driver_id', 'final_price', 'status', 'start_address', 'end_address', 'created_at'])
                ->with('driver:id,name,phone,driver_image')
                ->latest('id'),
            'favoritePlaces:id,user_id,name,latitude,longitude',
            'walletTransactions' => fn ($query) => $query->latest()->orderByDesc('id'),
            'loyaltyTransactions' => fn ($query) => $query->latest()->orderByDesc('id'),
        ])->findOrFail($id);
        return view('pages.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    /**
     * Add balance to the user's wallet.
     */
    public function addBalance(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'amount' => ['required', 'numeric', 'min:0.01'],
        ]);

        if ($validator->fails()) {
            return WebResponseClass::sendValidationError($validator);
        }

        try {
            $amount = floatval($request->input('amount'));
            
            DB::transaction(function () use ($id, $amount) {
                $user = $this->userRepository->getById($id);
                $user->increment('wallet_balance', $amount);

                WalletTransaction::create([
                    'user_id' => $user->id,
                    'amount' => $amount,
                    'type' => 'deposit',
                ]);
                
                ActivityLog::log('update', 'User', "تم إضافة رصيد {$amount} إلى محفظة المستخدم {$user->name}");
            });

            return WebResponseClass::sendResponse('تم الإضافة!', 'تم إضافة الرصيد إلى محفظة المستخدم بنجاح');
        } catch (Exception $e) {
            return WebResponseClass::sendExceptionError($e);
        }
    }
}
