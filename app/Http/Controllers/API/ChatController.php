<?php

namespace App\Http\Controllers\API;

use App\Classes\ApiResponseClass;
use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Driver;
use App\Models\Message;
use App\Models\User;
use App\Repositories\ChatRepository;
use App\Services\FirebaseService;
use App\Services\ImageService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    public function __construct(
        private ChatRepository $chatRepository,
        private ImageService $imageService,
        private FirebaseService $firebaseService
    ) {}

    /**
     * جلب قائمة الرسائل لمحادثة معينة وتحديث حالة القراءة
     */
    public function getMessages(Request $request, $conversationId)
    {
        try {
            $user = auth('sanctum')->user();
            $conversation = Conversation::findOrFail($conversationId);
            // التحقق من صلاحية وصول العميل أو السائق للمحادثة
            $isUser = get_class($user) === User::class && ($user->id === $conversation->user_id || $user->type === 'admin');
            $isDriver = get_class($user) === Driver::class && $user->id === $conversation->driver_id;
            if (!$isUser && !$isDriver) {
                return ApiResponseClass::sendError('غير مصرح لك بالوصول لبيانات هذه المحادثة', null, 403);
            }
            // تصفير العداد غير المقروء
            $this->chatRepository->markAsRead($conversation, $user);
            $messages = $conversation->messages()
                ->with('sender:id,name')
                ->orderBy('created_at', 'desc')
                ->paginate(30);
            return ApiResponseClass::sendResponse($messages, 'تم جلب الرسائل بنجاح');
        } catch (Exception $e) {
            return ApiResponseClass::sendError('حدث خطأ أثناء جلب الرسائل', $e->getMessage(), 500);
        }
    }

    /**
     * إرسال رسالة جديدة وبث الحدث فوراً عبر WebSockets (Reverb)
     */
    public function sendMessage(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'conversation_id' => ['required', 'exists:conversations,id'],
                'type'            => ['required', Rule::in(['text', 'image', 'audio', 'location'])],
                'body'            => ['required_if:type,text,location', 'nullable', 'string'],
                'attachment'      => ['required_if:type,image,audio', 'nullable', 'file', 'max:10240'],
                'metadata'        => ['nullable', 'array'],
            ]);

            if ($validator->fails()) {
                return ApiResponseClass::sendValidationError('فشل التحقق من البيانات', $validator->errors(), 422);
            }

            $user = auth('sanctum')->user();
            $conversation = Conversation::with(['user.devices', 'driver'])->findOrFail($request->conversation_id);

            $isOwner = (get_class($user) === User::class && $conversation->user_id === $user->id)
                     || (get_class($user) === Driver::class && $conversation->driver_id === $user->id);

            if (!$isOwner) {
                return ApiResponseClass::sendError('غير مصرح لك بالإرسال في هذه المحادثة', [], 403);
            }
            if ($conversation->status === 'closed') {
                return ApiResponseClass::sendError('تم إغلاق هذه المحادثة لانتهاء الرحلة.', null, 400);
            }
            $data = $validator->validated();
            if ($request->hasFile('attachment')) {
                $folder = $data['type'] === 'image' ? 'chat/images' : 'chat/audio';
                $data['attachment_path'] = $this->imageService->saveImage($request->file('attachment'), $folder);
            }
            $message = $this->chatRepository->storeMessage($conversation, $user, $data);

            // إرسال إشعار Firebase للطرف الآخر (سائق -> مستخدم أو مستخدم -> سائق)
            $this->sendChatNotification($conversation, $message, $user);

            broadcast(new MessageSent($message));
            return ApiResponseClass::sendResponse($message->load('sender:id,name'), 'تم إرسال الرسالة بنجاح');
        } catch (Exception $e) {
            return ApiResponseClass::sendError('حدث خطأ أثناء إرسال الرسالة', $e->getMessage(), 500);
        }
    }

    /**
     * فتح محادثة الدعم الفني للمستخدم الحالي
     */
    /**
     * فتح محادثة الدعم الفني للمستخدم الحالي أو السائق الحالي
     */
    public function openSupportChat(Request $request)
    {
        try {
            $user = auth('sanctum')->user();

            // التحقق أن المتصل إما User أو Driver
            if (!($user instanceof User) && !($user instanceof Driver)) {
                return ApiResponseClass::sendError('غير مصرح لك بالوصول لخدمة الدعم الفني', null, 403);
            }

            $conversation = $this->chatRepository->getOrCreateSupportConversation($user);

            return ApiResponseClass::sendResponse($conversation, 'محادثة الدعم الفني جاهزة');
        } catch (Exception $e) {
            return ApiResponseClass::sendError('فشل فتح محادثة الدعم', $e->getMessage(), 500);
        }
    }

    /**
     * فتح أو جلب محادثة طلب (بين المستخدم والسائق)
     */
    public function openOrderChat(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'request_id' => ['required', 'exists:requests,id'],
                'driver_id'  => ['required', 'exists:drivers,id'],
            ]);

            if ($validator->fails()) {
                return ApiResponseClass::sendValidationError('بيانات الطلب غير صالحة', $validator->errors(), 422);
            }
            $user = auth('sanctum')->user();
            $conversation = $this->chatRepository->getOrCreateOrderConversation(
                $request->request_id,
                $user->id,
                $request->driver_id
            );
            return ApiResponseClass::sendResponse($conversation, 'محادثة الطلب جاهزة');
        } catch (Exception $e) {
            Log::error('Error opening order chat: ' . $e->getMessage());
            return ApiResponseClass::sendError('فشل فتح محادثة الطلب', $e->getMessage(), 500);
        }
    }

    /**
     * إرسال إشعار Firebase للطرف الآخر في المحادثة (دعم فني -> داشبورد الأدمن، أو سائق <-> مستخدم)
     */
    private function sendChatNotification(Conversation $conversation, Message $message, User|Driver $sender): void
    {
        $tokens = [];
        $title = '';
        $body = '';

        $previewText = match ($message->type) {
            'image'    => 'أرسل صورة 📷',
            'audio'    => 'أرسل تسجيلاً صوتياً 🎤',
            'location' => 'أرسل موقعاً 📍',
            default    => mb_substr($message->body ?? '', 0, 50),
        };

        // 1. إذا كانت المحادثة مع الدعم الفني -> إرسال الإشعار لمدراء الداشبورد عبر WebSocket + جميع أجهزة المسؤولين في Firebase
        if ($conversation->type === 'support') {
            $adminNotifService = app(\App\Services\AdminNotificationService::class);
            $tokens = $adminNotifService->getAllAdminFcmTokens();

            $isDriver = $sender instanceof Driver;
            $senderLabel = $isDriver
                ? 'الكابتن ' . ($sender->name ?? 'سائق')
                : 'العميل ' . ($sender->name ?? 'مستخدم');
            $tab = $isDriver ? 'drivers' : 'clients';

            $title   = 'رسالة دعم فني جديدة';
            $body    = $senderLabel . ': ' . $previewText;
            $url     = route('chats.index', ['c' => $conversation->id, 'tab' => $tab]);
            $alertId = 'support_msg_' . $message->id;

            try {
                broadcast(new \App\Events\AdminDashboardAlert([
                    'alert_id'        => $alertId,
                    'title'           => $title,
                    'message'         => $body,
                    'url'             => $url,
                    'type'            => 'support_chat',
                    'new_message'     => 'true',
                    'new_request'     => 'false',
                    'conversation_id' => (string) $conversation->id,
                ]));
            } catch (\Throwable $e) {
                Log::warning('Support chat AdminDashboardAlert broadcast failed: ' . $e->getMessage());
            }

            if (empty($tokens)) {
                return;
            }

            $notificationData = [
                'alert_id'        => $alertId,
                'type'            => 'support_chat',
                'new_message'     => 'true',
                'new_request'     => 'false',
                'conversation_id' => (string) $conversation->id,
                'message_id'      => (string) $message->id,
                'url'             => (string) $url,
            ];

            foreach ($tokens as $token) {
                try {
                    $this->firebaseService->sendNotification(
                        deviceToken: $token,
                        title: $title,
                        body: $body,
                        data: $notificationData
                    );
                } catch (\Throwable $e) {
                    $msg = strtolower($e->getMessage());
                    if (str_contains($msg, 'not-registered') || str_contains($msg, 'unregistered') || str_contains($msg, 'not found')) {
                        $adminNotifService->pruneInvalidToken($token);
                    }
                    Log::warning("فشل إرسال إشعار دعم فني FCM للتوكن {$token}: " . $e->getMessage());
                }
            }

            return;
        }

        // 2. محادثات الرحلات بين العميل والسائق
        if ($sender instanceof User) {
            // المرسل هو المستخدم -> المستلم هو السائق
            $driver = $conversation->driver;
            if ($driver && !empty($driver->device_token) && !$driver->is_banned) {
                $tokens[] = $driver->device_token;
            }
            $title = $sender->name ?? 'العميل';
            $body = 'لديك رسالة جديدة من ' . $title . ': ' . $previewText;
        } elseif ($sender instanceof Driver) {
            // المرسل هو السائق -> المستلم هو المستخدم
            $recipientUser = $conversation->user;
            if ($recipientUser && $recipientUser->is_notifications_enabled) {
                $tokens = $recipientUser->devices
                    ->pluck('device_token')
                    ->filter()
                    ->all();

                if (!empty($recipientUser->fcm_token)) {
                    $tokens[] = $recipientUser->fcm_token;
                }
            }
            $title = 'الكابتن ' . ($sender->name ?? 'السائق');
            $body = 'لديك رسالة جديدة من ' . $title . ': ' . $previewText;
        }

        $tokens = array_unique(array_filter($tokens));

        if (empty($tokens)) {
            return;
        }

        $notificationData = [
            'type'            => 'chat',
            'new_message'     => 'true',
            'new_request'     => 'false',
            'conversation_id' => (string) $conversation->id,
            'message_id'      => (string) $message->id,
            'click_action'    => 'FLUTTER_NOTIFICATION_CLICK',
        ];

        if (!empty($conversation->request_id)) {
            $notificationData['request_id'] = (string) $conversation->request_id;
        }

        foreach ($tokens as $token) {
            try {
                $this->firebaseService->sendNotification(
                    deviceToken: $token,
                    title: $title,
                    body: $body,
                    data: $notificationData
                );
            } catch (\Throwable $e) {
                Log::warning("فشل إرسال إشعار FCM للتوكن {$token}: " . $e->getMessage());
            }
        }
    }
}