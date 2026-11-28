<div class="chat-wrapper" x-data="{
    activeTab: '{{ $activeTab }}',
    currentChannelName: null,
    activeChannelObj: null,
    pendingMessages: [],
    sendChain: Promise.resolve(),

    scrollToBottom() {
        setTimeout(() => {
            const container = document.getElementById('chatMessagesContainer');
            if (container) {
                container.scrollTop = container.scrollHeight;
            }
        }, 80);
    },

    enqueueMessage(body, conversationId) {
        const text = (body || '').trim();
        if (!text || !conversationId) return;

        const clientId = 'msg_' + Date.now() + '_' + Math.random().toString(36).slice(2, 8);
        this.pendingMessages.push({
            clientId: clientId,
            conversationId: Number(conversationId),
            body: text,
            status: 'sending'
        });

        this.scrollToBottom();

        this.sendChain = this.sendChain
            .catch(() => {})
            .then(() => $wire.sendMessage(text, clientId, Number(conversationId)))
            .then(() => {
                this.removePending(clientId);
            })
            .catch(() => {
                const item = this.pendingMessages.find(m => m.clientId === clientId);
                if (item) item.status = 'failed';
            });
    },

    retryPending(clientId) {
        const item = this.pendingMessages.find(m => m.clientId === clientId);
        if (!item || item.status === 'sending') return;

        item.status = 'sending';
        this.sendChain = this.sendChain
            .catch(() => {})
            .then(() => $wire.sendMessage(item.body, item.clientId, Number(item.conversationId)))
            .then(() => {
                this.removePending(item.clientId);
            })
            .catch(() => {
                const failedItem = this.pendingMessages.find(m => m.clientId === clientId);
                if (failedItem) failedItem.status = 'failed';
            });
    },

    removePending(clientId) {
        if (!clientId) {
            this.pendingMessages = [];
            return;
        }
        this.pendingMessages = this.pendingMessages.filter(m => m.clientId !== clientId);
    },

    pendingForConversation(conversationId) {
        return this.pendingMessages.filter(m => m.conversationId === Number(conversationId));
    },

    listenToChannel(conversationId, type) {
        if (!window.pusher) return;

        const prefix = type === 'request' ? 'chat.request.' : 'chat.support.';
        const newChannelName = prefix + conversationId;

        if (this.currentChannelName === newChannelName) return;

        if (this.currentChannelName && this.activeChannelObj) {
            window.pusher.unsubscribe(this.currentChannelName);
        }

        this.currentChannelName = newChannelName;
        this.activeChannelObj = window.pusher.subscribe(this.currentChannelName);

        const handleSocketEvent = (data) => {
            if (data && Number(data.sender_id) === {{ (int) auth()->id() }} && data.sender_type !== 'driver') {
                return;
            }
            $wire.handleIncomingMessage();
        };

        this.activeChannelObj.bind('message.sent', handleSocketEvent);
        this.activeChannelObj.bind('App\\Events\\MessageSent', handleSocketEvent);
    }
}"
    @subscribe-to-channel.window="listenToChannel($event.detail.conversationId, $event.detail.type)"
    @scroll-to-bottom.window="scrollToBottom()"
    @clear-pending.window="removePending($event.detail?.clientId || $event.detail?.[0]?.clientId || null)"
    x-on:show-firebase-notification.window="if ($event.detail && ($event.detail.type === 'support_chat' || $event.detail.new_message === 'true')) { $wire.handleIncomingMessage(); }">

    @php
        $formatChatDate = function ($date) {
            if (!$date) {
                return '';
            }
            $daysDiff = (int) $date->copy()->startOfDay()->diffInDays(now()->startOfDay());
            if ($date->isToday() || $daysDiff === 0) {
                return $date->locale('ar')->translatedFormat('h:i A');
            }
            if ($date->isYesterday() || $daysDiff === 1) {
                return 'منذ أمس';
            }
            if ($daysDiff === 2) {
                return 'منذ يومين';
            }
            return $date->format('Y/m/d');
        };
    @endphp

    <!-- ====== 1. القائمة الجانبية للمحادثات (جهة اليمين) ====== -->
    <div class="bg-white border border-gray-200 chat-sidebar dark:border-gray-800 dark:bg-gray-900">

        <!-- الهيدر + إجمالي + التبويبات -->
        <div class="p-4 space-y-4 border-b border-gray-100 dark:border-gray-800">
            <!-- العنوان وإجمالي المحادثات -->
            <div class="flex justify-between items-center mb-2">
                <h3 class="text-sm font-bold text-gray-800 dark:text-white/90">
                    المحادثات المباشرة
                </h3>
                <span class="rounded-full bg-brand-500/10 px-2.5 py-0.5 text-[11px] font-bold text-brand-500"
                    x-text="'إجمالي: ' + (activeTab === 'clients' ? {{ $clientsCount }} : {{ $driversCount }})">
                    إجمالي: {{ $clientsCount }}
                </span>
            </div>

            <!-- نظام التابات الأفقي السريع عبر Alpine -->
            <div class="chat-tabs-container">
                <!-- تاب العملاء -->
                <button type="button" @click="activeTab = 'clients'"
                    class="chat-tab-btn"
                    :class="activeTab === 'clients' ? 'active' : ''">
                    <span>العملاء</span>
                    @if($clientsUnread > 0)
                        <span class="chat-tab-badge">
                            {{ $clientsUnread > 99 ? '+99' : $clientsUnread }}
                        </span>
                    @endif
                </button>

                <!-- تاب السائقين -->
                <button type="button" @click="activeTab = 'drivers'"
                    class="chat-tab-btn"
                    :class="activeTab === 'drivers' ? 'active' : ''">
                    <span>السائقين</span>
                    @if($driversUnread > 0)
                        <span class="chat-tab-badge">
                            {{ $driversUnread > 99 ? '+99' : $driversUnread }}
                        </span>
                    @endif
                </button>
            </div>
        </div>

        <!-- قائمة المحادثات -->
        <div id="sidebar-scroll" class="overflow-y-auto flex-1 p-3 custom-scrollbar">

            <!-- قائمة محادثات العملاء -->
            <div x-show="activeTab === 'clients'" class="space-y-2">
                @forelse($clientConversations as $conv)
                    @php
                        $participantName = $conv->user?->name ?? 'مستخدم غير معروف';
                    @endphp

                    <div wire:key="conv-client-{{ $conv->id }}" wire:click="selectConversation({{ $conv->id }})"
                        class="chat-user-card group relative flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all duration-200 {{ $selectedConversationId == $conv->id ? 'bg-white dark:bg-gray-800 shadow-sm border border-gray-100 dark:border-gray-700' : 'hover:bg-white/60 dark:hover:bg-gray-800/60 border border-transparent' }}">

                        @if ($selectedConversationId == $conv->id)
                            <div class="absolute right-0 top-1/2 w-1 h-8 rounded-l-full -translate-y-1/2 bg-brand-500">
                            </div>
                        @endif

                        <!-- صورة / رمز العميل -->
                        <div class="relative flex-shrink-0 w-11 h-11">
                            <div
                                class="flex h-full w-full items-center justify-center rounded-full {{ $selectedConversationId == $conv->id ? 'bg-brand-500 text-white' : 'bg-brand-500/10 text-brand-500' }} font-bold border border-brand-500 text-sm shadow-sm transition-colors">
                                {{ mb_substr($participantName, 0, 1) }}
                            </div>
                        </div>

                        <!-- تفاصيل المحادثة -->
                        <div class="flex-1 pr-1 min-w-0">
                            <div class="flex gap-2 justify-between items-start">
                                <div class="flex-1 min-w-0">
                                    <h5
                                        class="mb-1 text-xs font-bold leading-tight text-gray-800 truncate dark:text-white/90">
                                        {{ $participantName }}
                                    </h5>
                                    <p class="text-[11px] text-gray-500 truncate dark:text-gray-400 leading-normal">
                                        {{ $conv->lastMessage?->body ?? 'لا يوجد رسائل' }}
                                    </p>
                                </div>
                                <div class="flex flex-col flex-shrink-0 gap-1 items-end pt-0.5">
                                    <span class="text-[8px] text-gray-400 font-medium">
                                        {{ $formatChatDate($conv->last_message_at) }}
                                    </span>

                                    @if ($conv->participant_unread_count > 0)
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500 shadow-sm shadow-blue-500/40"></span>
                                            <span style="display: inline-flex; align-items: center; justify-content: center; text-align: center; min-width: 20px; height: 20px; padding: 0 5px; line-height: 20px; border-radius: 5px; background-color: #dc6803; color: #ffffff; font-size: 11px; font-weight: 700;">
                                                {{ $conv->participant_unread_count > 99 ? '+99' : $conv->participant_unread_count }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-xs text-center text-gray-400">
                        لا توجد محادثات عملاء متاحة.
                    </div>
                @endforelse
            </div>

            <!-- قائمة محادثات السائقين -->
            <div x-show="activeTab === 'drivers'" x-cloak class="space-y-2">
                @forelse($driverConversations as $conv)
                    @php
                        $participantName = $conv->driver?->name ?? 'سائق غير معروف';
                    @endphp

                    <div wire:key="conv-driver-{{ $conv->id }}" wire:click="selectConversation({{ $conv->id }})"
                        class="chat-user-card group relative flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-all duration-200 {{ $selectedConversationId == $conv->id ? 'bg-white dark:bg-gray-800 shadow-sm border border-gray-100 dark:border-gray-700' : 'hover:bg-white/60 dark:hover:bg-gray-800/60 border border-transparent' }}">

                        @if ($selectedConversationId == $conv->id)
                            <div class="absolute right-0 top-1/2 w-1 h-8 rounded-l-full -translate-y-1/2 bg-brand-500">
                            </div>
                        @endif

                        <!-- صورة السائق -->
                        <div class="relative flex-shrink-0 w-11 h-11">
                            @if ($conv->driver?->driver_image)
                                <img src="{{ url($conv->driver->driver_image) }}"
                                    alt="{{ $participantName }}"
                                    loading="lazy"
                                    class="object-cover w-full h-full rounded-full border border-brand-500 shadow-sm" />
                            @else
                                <img src="{{ asset('tailadmin/build/src/images/user/SO.jpg') }}"
                                    alt="{{ $participantName }}"
                                    loading="lazy"
                                    class="object-cover w-full h-full rounded-full border border-brand-500 shadow-sm" />
                            @endif
                        </div>

                        <!-- تفاصيل المحادثة -->
                        <div class="flex-1 pr-1 min-w-0">
                            <div class="flex gap-2 justify-between items-start">
                                <div class="flex-1 min-w-0">
                                    <h5
                                        class="mb-1 text-xs font-bold leading-tight text-gray-800 truncate dark:text-white/90">
                                        {{ $participantName }}
                                    </h5>
                                    <p class="text-[11px] text-gray-500 truncate dark:text-gray-400 leading-normal">
                                        {{ $conv->lastMessage?->body ?? 'لا يوجد رسائل' }}
                                    </p>
                                </div>
                                <div class="flex flex-col flex-shrink-0 gap-1 items-end pt-0.5">
                                    <span class="text-[8px] text-gray-400 font-medium">
                                        {{ $formatChatDate($conv->last_message_at) }}
                                    </span>

                                    @if ($conv->participant_unread_count > 0)
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500 shadow-sm shadow-blue-500/40"></span>
                                            <span style="display: inline-flex; align-items: center; justify-content: center; text-align: center; min-width: 20px; height: 20px; padding: 0 5px; line-height: 20px; border-radius: 5px; background-color: #dc6803; color: #ffffff; font-size: 11px; font-weight: 700;">
                                                {{ $conv->participant_unread_count > 99 ? '+99' : $conv->participant_unread_count }}
                                            </span>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-xs text-center text-gray-400">
                        لا توجد محادثات سائقين متاحة.
                    </div>
                @endforelse
            </div>

        </div>
    </div>

    <!-- ====== 2. صندوق الشات الرئيسي (جهة اليسار) ====== -->
    <div class="bg-white border border-gray-200 chat-main-box dark:border-gray-800 dark:bg-gray-900">
        @if ($selectedConversation)

            <!-- هيدر الشات -->
            <div
                class="flex sticky top-0 z-10 justify-between items-center px-6 py-4 border-b border-gray-200 shadow-sm backdrop-blur-sm dark:border-gray-800 bg-white/95 dark:bg-gray-900/95">
                <!-- معلومات المستخدم (جهة اليمين) -->
                <a href="{{ $selectedConversation->user ? route('users.show', $selectedConversation->user->id) : ($selectedConversation->driver ? route('drivers.show', $selectedConversation->driver->id) : '#') }}"
                    class="flex gap-3 items-center min-w-0 transition-opacity hover:opacity-80">
                    <!-- صورة السائق أو دائرة اسم العميل مع منع الانكماش flex-shrink-0 -->
                    @if ($selectedConversation->driver && !$selectedConversation->user)
                        <div class="relative flex-shrink-0 w-11 h-11">
                            @if ($selectedConversation->driver->driver_image)
                                <img src="{{ url($selectedConversation->driver->driver_image) }}"
                                    alt="{{ $selectedConversation->driver->name }}"
                                    loading="lazy"
                                    class="object-cover w-full h-full rounded-full border border-brand-500/40 shadow-sm" />
                            @else
                                <img src="{{ asset('tailadmin/build/src/images/user/SO.jpg') }}"
                                    alt="{{ $selectedConversation->driver->name }}"
                                    loading="lazy"
                                    class="object-cover w-full h-full rounded-full border border-brand-500/40 shadow-sm" />
                            @endif
                        </div>
                    @else
                        <div
                            class="flex flex-shrink-0 justify-center items-center w-11 h-11 text-sm font-bold rounded-full border shadow-sm bg-brand-500/10 text-brand-500 border-brand-500/20">
                            {{ mb_substr($selectedConversation->user?->name ?? ($selectedConversation->driver?->name ?? 'U'), 0, 1) }}
                        </div>
                    @endif

                    <!-- تفاصيل الاسم ورقم المحادثة -->
                    <div class="flex flex-col min-w-0 text-right">
                        <h5 class="text-sm font-bold text-gray-900 truncate dark:text-white">
                            {{ $selectedConversation->user?->name ?? $selectedConversation->driver?->name }}
                        </h5>

                    </div>
                </a>

                <!-- أزرار الإجراءات والإغلاق (جهة اليسار) -->
                <div class="flex flex-shrink-0 gap-2 items-center" x-data="{ confirmingClose: false }">

                    <template x-if="confirmingClose">
                        <div
                            class="flex gap-1 items-center p-1 rounded-lg border bg-error-50 border-error-200 dark:bg-error-950/30 dark:border-error-800">
                            <span class="text-[10px] text-error-600 dark:text-error-400 px-1 font-bold">تأكيد؟</span>
                            <button wire:click="closeConversation" type="button"
                                class="rounded bg-error-600 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-error-700 cursor-pointer">نعم</button>
                            <button @click="confirmingClose = false" type="button"
                                class="rounded bg-gray-200 px-2 py-0.5 text-[10px] font-bold text-gray-700 dark:bg-gray-700 dark:text-gray-200 cursor-pointer">إلغاء</button>
                        </div>
                    </template>

                    <button @click="$wire.set('selectedConversationId', null)" type="button" title="إغلاق الشاشة"
                        class="flex justify-center items-center w-8 h-8 text-gray-400 rounded-lg transition cursor-pointer hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-800 dark:hover:text-gray-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- سجل الرسائل -->
            <div id="chatMessagesContainer" wire:key="chat-messages-{{ $selectedConversation->id }}"
                class="overflow-y-auto relative flex-1 p-6 space-y-6 custom-scrollbar bg-gray-50/30 dark:bg-gray-900/40"
                x-init="scrollToBottom()">

                @forelse($messages as $msg)
                    @php
                        $isAdmin =
                            $msg->sender_type === 'admin' ||
                            ($msg->sender_type === \App\Models\User::class &&
                                (int) $msg->sender_id !== (int) ($selectedConversation->user_id ?? 0));
                        $adminLabel = (int) $msg->sender_id === (int) auth()->id()
                            ? 'أنت'
                            : ($msg->sender?->name ?? 'الدعم الفني');
                    @endphp

                    <div wire:key="msg-{{ $msg->id }}" class="flex flex-col {{ $isAdmin ? 'items-start' : 'items-end' }} max-w-full">
                        <div
                            class="{{ $isAdmin ? 'bg-brand-500 text-white rounded-2xl rounded-tr-sm shadow-md shadow-brand-500/20' : 'bg-white dark:bg-gray-800 text-gray-800 dark:text-white rounded-2xl rounded-tl-sm shadow-sm border border-gray-100 dark:border-gray-700' }} px-4 py-3 max-w-[85%] sm:max-w-[75%] relative group">
                            <p class="text-[14px] leading-relaxed break-words dark:text-white" dir="auto">
                                {{ $msg->body }}</p>
                        </div>
                        <span class="text-[10px] text-gray-400 mt-1.5 px-1 flex items-center gap-1">
                            @if ($isAdmin)
                                <span class="font-medium text-gray-500 dark:text-gray-400">{{ $adminLabel }}</span>
                                <span>·</span>
                            @endif
                            <span>{{ $formatChatDate($msg->created_at) }}</span>
                            @if ($isAdmin)
                                <svg class="w-3.5 h-3.5 text-brand-500" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M5 13l4 4L19 7"></path>
                                </svg>
                            @endif
                        </span>
                    </div>
                @empty
                    <template x-if="pendingForConversation({{ (int) $selectedConversation->id }}).length === 0">
                        <div class="py-12 text-xs text-center text-gray-400">لا توجد رسائل سابقة في هذه المحادثة.</div>
                    </template>
                @endforelse

                <!-- طابور الرسائل المؤقتة (Optimistic Queue) -->
                <template x-for="pending in pendingForConversation({{ (int) $selectedConversation->id }})" :key="pending.clientId">
                    <div class="flex flex-col items-start max-w-full animate-fade-in-up"
                        :style="pending.status === 'failed' ? 'opacity: 0.9;' : 'opacity: 0.65;'">
                        <div
                            class="bg-brand-500 text-white rounded-2xl rounded-tr-sm shadow-md shadow-brand-500/20 px-4 py-3 max-w-[85%] sm:max-w-[75%] relative">
                            <p class="text-[14px] leading-relaxed break-words" dir="auto" x-text="pending.body">
                            </p>
                        </div>
                        <span class="text-[10px] text-gray-400 mt-1.5 px-1 flex items-center gap-1">
                            <template x-if="pending.status === 'sending'">
                                <span class="flex items-center gap-1">
                                    <svg class="w-2.5 h-2.5 animate-spin" viewBox="0 0 24 24" fill="none">
                                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"
                                            stroke-dasharray="31.4 31.4" stroke-linecap="round" />
                                    </svg>
                                    <span>جاري الإرسال...</span>
                                </span>
                            </template>
                            <template x-if="pending.status === 'failed'">
                                <button type="button" @click="retryPending(pending.clientId)"
                                    class="text-error-500 font-medium cursor-pointer">
                                    فشل الإرسال - اضغط لإعادة المحاولة
                                </button>
                            </template>
                        </span>
                    </div>
                </template>
            </div>

            <!-- حقل الإدخال (غير حاجز - يفرغ فوراً بدون انتظار السيرفر) -->
            <div wire:key="chat-input-box-{{ $selectedConversation->id }}" wire:ignore
                class="p-4 bg-white border-t border-gray-200 dark:border-gray-800 dark:bg-gray-900"
                x-data="{
                    draft: '',
                    submitInstant() {
                        const text = this.draft.trim();
                        if (!text) {
                            this.$refs.msgInput.focus();
                            return;
                        }
                        this.draft = '';
                        this.$refs.msgInput.value = '';
                        this.$refs.msgInput.focus();
                        this.enqueueMessage(text, {{ (int) $selectedConversation->id }});
                    }
                }">
                <form @submit.prevent="submitInstant()"
                    class="flex relative gap-4 items-end mx-auto max-w-4xl">
                    <div class="relative flex-1">
                        <input type="text" x-ref="msgInput" x-model="draft" autocomplete="off"
                            placeholder="اكتب رسالتك للعميل..."
                            class="w-full h-14 rounded-2xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 px-6 text-[14px] text-gray-900 outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 dark:text-white transition-all shadow-sm" />
                    </div>

                    <button type="submit"
                        class="flex flex-shrink-0 justify-center items-center w-12 h-12 text-white rounded-2xl shadow-md transition-all cursor-pointer bg-brand-500 hover:bg-brand-600 shadow-brand-500/30 active:scale-95">
                        <svg class="w-5 h-5 transform rtl:-scale-x-100" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"></path>
                        </svg>
                    </button>
                </form>
            </div>
        @else
            <!-- الشاشة الافتراضية -->
            <div class="flex flex-col justify-center items-center p-8 h-full text-gray-400">
                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">اختر محادثة من القائمة المتاحة لبدء
                    المراسلة</p>
            </div>
        @endif
    </div>

</div>

@script
    <script>
        let sidebarScrollPos = 0;
        const sidebarEl = document.getElementById('sidebar-scroll');

        if (sidebarEl) {
            sidebarEl.addEventListener('scroll', () => {
                sidebarScrollPos = sidebarEl.scrollTop;
            });
        }

        Livewire.hook('commit', ({
            succeed
        }) => {
            const saved = sidebarScrollPos;
            succeed(() => {
                queueMicrotask(() => {
                    const el = document.getElementById('sidebar-scroll');
                    if (el) el.scrollTop = saved;
                });
            });
        });
    </script>
@endscript
