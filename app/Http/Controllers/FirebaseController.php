<?php

namespace App\Http\Controllers;

use App\Services\AdminNotificationService;
use Illuminate\Http\Request;

class FirebaseController extends Controller
{
    public function __construct(private AdminNotificationService $adminNotificationService)
    {
    }

    public function updateToken(Request $request)
    {
        $request->validate([
            'fcm_token' => 'required|string|min:10',
        ]);

        $user = auth()->user();
        if ($user) {
            $this->adminNotificationService->registerAdminToken($user, $request->fcm_token, 'web');
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث التوكن',
        ]);
    }

    public function validateToken(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
        ]);

        $user = auth()->user();
        $isValid = $user && $this->adminNotificationService->isTokenRegisteredForAdmin($user, $request->token);

        return response()->json([
            'valid' => $isValid,
        ]);
    }
}
