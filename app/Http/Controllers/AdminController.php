<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use App\Services\ActivityLog;
use App\Services\ImageService;
use Illuminate\Validation\Rule;
use App\Classes\WebResponseClass;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class AdminController extends Controller
{
    public function __construct(private UserRepository $userRepository, private ImageService $imageService)
    {
        
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $admins = $this->userRepository->getAdmins($request);
        $bannedAdminsCount = $this->userRepository->getBannedAdminsCount();
        return view('pages.admin.index', compact('admins', 'bannedAdminsCount'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'=>['required','string'],
            'phone'=>['required',Rule::unique('users','phone')],
            'password'=>['required'],
            'whatsapp_number'=>['nullable'],
            'image'=>['nullable','image','max:2048']
        ]);

        if ($validator->fails()) {
            return WebResponseClass::sendValidationError($validator);
        }
        try {
            $validatData = $validator->validated();
            if($request->hasFile('image')){
                $image_path=$this->imageService->saveImage($request->file('image'),'users');
                $validatData['image'] = $image_path;
            }
            $validatData['type']='admin';
            $admin=$this->userRepository->store($validatData);
            return WebResponseClass::sendResponse('تم الإضافة!','تم إضافة المستخدم بنجاح');
        } catch (Exception $e) {
            return WebResponseClass::sendExceptionError($e);
        }
        
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        try {
            $admin = $this->userRepository->getById($id);
            return view('pages.admin.show', compact('admin'));
        } catch (Exception $e) {
            return WebResponseClass::sendError($e);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        try {
            $admin=$this->userRepository->getById($id);
            return redirect()->back()
                ->with('openModalEdit',true)
                ->with('admin', $admin);
        } catch (Exception $e) {
            return WebResponseClass::sendError($e);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'name'=>['required','string'],
            'phone'=>['required',Rule::unique('users','phone')->ignore($id)],
            'whatsapp_number'=>['nullable'],
            'image'=>['nullable','image','max:2048']
        ]);

        if ($validator->fails()) {
            return WebResponseClass::sendValidationError($validator);
        }
        try {
            $admin = $this->userRepository->getById($id);
            $validatData = $validator->validated();
            if ($request->hasFile('image')) {
                if ($admin->image) {
                    $this->imageService->deleteImage($admin->image);
                }
                $image_path=$this->imageService->saveImage($request->file('image'),'users');
                $validatData['image'] = $image_path;
            }
            $this->userRepository->update($validatData,$id);
            ActivityLog::log('update','User','تم تحديث بيانات المسئول ');
            return WebResponseClass::sendResponse( 'تم التحديث!', 'تم تحديث بيانات المسئول بنجاح');
        } catch (Exception $e) {
            return WebResponseClass::sendExceptionError($e);
        }
    }

    public function toggleBan($id)
    {
        try {
            $admin = $this->userRepository->getById($id);
            if ($admin->type === 'superAdmin') {
                return WebResponseClass::sendError('لا يمكن حظر المسؤول الأساسي');
            }
            $this->userRepository->update([
                'is_banned' => !$admin->is_banned
            ], $id);
            ActivityLog::log('update', 'User', 'تم تغيير حالة حظر المسؤول ' . $admin->name);
            return WebResponseClass::sendResponse('تم تعديل الحالة!', 'تم تغيير حالة حظر المسؤول بنجاح');
        } catch (Exception $e) {
            return WebResponseClass::sendExceptionError($e);
        }
    }

    public function changePassword(Request $request, $id)
    {
        abort_unless(Auth::user()?->type === 'superAdmin', 403);

        $validator = Validator::make($request->all(), [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'كلمة المرور الجديدة مطلوبة.',
            'password.min' => 'يجب أن تكون كلمة المرور 8 أحرف على الأقل.',
            'password.confirmed' => 'تأكيد كلمة المرور غير مطابق.',
        ]);

        if ($validator->fails()) {
            return WebResponseClass::sendValidationError($validator);
        }

        try {
            $admin = User::findOrFail($id);
            if ($admin->type === 'superAdmin') {
                return WebResponseClass::sendError('لا يمكن تعديل كلمة مرور هذا الحساب');
            }

            $admin->update([
                'password' => $validator->validated()['password'],
            ]);

            ActivityLog::log('update', 'User', "تم تغيير كلمة مرور المسؤول {$admin->name}", $admin->id);

            return WebResponseClass::sendResponse('تم التحديث!', "تم تغيير كلمة مرور المسؤول {$admin->name} بنجاح");
        } catch (Exception $e) {
            return WebResponseClass::sendExceptionError($e);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
