<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport"
        content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>
        @yield('title', 'لوحة التحكم')
    </title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset('tailadmin/build/favicon.ico') }}">
    <link href="{{ asset('tailadmin/build/style.css') }}?v=1.0.1" rel="stylesheet">
    <style>
        [x-cloak] { display: none !important; }
        .site-header { min-height: 73px; }
        @media (min-width: 1024px) {
            .site-header { min-height: 77px; }
        }
    </style>
    @livewireStyles
    @yield('style')
    
    <!-- مكتبات Pusher و Laravel Echo و Firebase -->
    <script src="https://js.pusher.com/8.0.1/pusher.min.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js" defer></script>
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js" defer></script>
    <script src="https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js" defer></script>

    @php
        $firebaseConfig = [
            'apiKey' => config('services.firebase.api_key', ''),
            'authDomain' => config('services.firebase.auth_domain', ''),
            'projectId' => config('services.firebase.project_id', ''),
            'storageBucket' => config('services.firebase.storage_bucket', ''),
            'messagingSenderId' => config('services.firebase.messaging_sender_id', ''),
            'appId' => config('services.firebase.app_id', ''),
            'measurementId' => config('services.firebase.measurement_id', ''),
        ];
    @endphp
    <!-- كود Firebase الإشعارات -->
    <script>
        // ========== التحقق الآمن من روابط الإشعارات ==========
        window.safeNavigationUrl = function (rawUrl) {
            if (!rawUrl || typeof rawUrl !== 'string') return '';
            const trimmed = rawUrl.trim();
            if (!trimmed) return '';
            if (trimmed.startsWith('/') && !trimmed.startsWith('//')) {
                return trimmed;
            }
            try {
                const parsed = new URL(trimmed, window.location.origin);
                if (parsed.protocol === 'https:' || parsed.protocol === 'http:') {
                    return parsed.href;
                }
            } catch (e) {}
            return '';
        };

        // ========== إعدادات Firebase ==========
        const firebaseConfig = @json($firebaseConfig);

        const vapidKey = @json(config('services.firebase.vapid_key', ''));
        const currentAuthId = @json((string) auth()->id());
        const TOKEN_STORAGE_KEY = 'fcm_token_stored_' + currentAuthId;
        const SESSION_SYNC_KEY = 'fcm_session_synced_' + currentAuthId;
        window.__seenAdminAlertIds = window.__seenAdminAlertIds || new Set();

        function playAdminAlertSound() {
            try {
                const AudioCtx = window.AudioContext || window.webkitAudioContext;
                if (!AudioCtx) return;
                const ctx = new AudioCtx();
                const now = ctx.currentTime;

                [880, 1174.66].forEach((freq, idx) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + idx * 0.14);
                    gain.gain.setValueAtTime(0.001, now + idx * 0.14);
                    gain.gain.exponentialRampToValueAtTime(0.22, now + idx * 0.14 + 0.03);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.14 + 0.28);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + idx * 0.14);
                    osc.stop(now + idx * 0.14 + 0.3);
                });
            } catch (e) {}
        }

        function showNativeDesktopAlert(data) {
            try {
                if (!('Notification' in window) || Notification.permission !== 'granted') return;
                if (!document.hidden && document.hasFocus()) return;

                const n = new Notification(data.title || 'إشعار جديد', {
                    body: data.message || 'لديك إشعار جديد في لوحة التحكم',
                    icon: '/tailadmin/build/src/images/user/Busat.png',
                    tag: data.alert_id || undefined
                });
                n.onclick = function () {
                    window.focus();
                    const safeUrl = window.safeNavigationUrl(data.url);
                    if (safeUrl) window.location.href = safeUrl;
                    n.close();
                };
            } catch (e) {}
        }

        function isFirebaseLoaded() {
            return (typeof firebase !== 'undefined' && typeof firebase.initializeApp !== 'undefined' && typeof firebase.messaging !== 'undefined');
        }

        function initializeFirebase() {
            if (!isFirebaseLoaded()) {
                loadFirebaseManually();
                return false;
            }

            try {
                let app = firebase.apps.length === 0 ? firebase.initializeApp(firebaseConfig) : firebase.apps[0];
                const messaging = firebase.messaging();
                return { app: app, messaging: messaging };
            } catch (error) {
                console.error('❌ خطأ في تهيئة Firebase:', error);
                return null;
            }
        }

        function loadFirebaseManually() {
            const firebaseAppScript = document.createElement('script');
            firebaseAppScript.src = 'https://www.gstatic.com/firebasejs/9.22.0/firebase-app-compat.js';
            firebaseAppScript.onload = function () {
                const firebaseMessagingScript = document.createElement('script');
                firebaseMessagingScript.src = 'https://www.gstatic.com/firebasejs/9.22.0/firebase-messaging-compat.js';
                firebaseMessagingScript.onload = function () {
                    setTimeout(() => startFirebaseProcess(), 1000);
                };
                document.head.appendChild(firebaseMessagingScript);
            };
            document.head.appendChild(firebaseAppScript);
        }

        async function startFirebaseProcess() {
            const firebaseInit = initializeFirebase();
            if (!firebaseInit) return;

            const { messaging } = firebaseInit;
            if (!('serviceWorker' in navigator)) return;

            try {
                const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
                await navigator.serviceWorker.ready;

                if ("Notification" in window && Notification.permission === 'granted') {
                    await processToken(messaging, registration);
                } else if ("Notification" in window && Notification.permission === 'default') {
                    const permission = await Notification.requestPermission();
                    if (permission === 'granted') await processToken(messaging, registration);
                }

                setupMessageListener(messaging);
            } catch (error) {
                console.error('❌ خطأ في عملية Firebase:', error);
            }
        }

        // جلب التوكن الفعلي من Firebase دائماً لضمان عدم بقاء توكن قديم منتهي الصلاحية في المتصفح
        async function processToken(messaging, registration) {
            return await getNewToken(messaging, registration);
        }

        async function getNewToken(messaging, registration) {
            try {
                const token = await messaging.getToken({ vapidKey: vapidKey, serviceWorkerRegistration: registration });
                if (token) {
                    const lastSynced = sessionStorage.getItem(SESSION_SYNC_KEY);
                    const storedToken = localStorage.getItem(TOKEN_STORAGE_KEY);
                    if (token !== storedToken || token !== lastSynced) {
                        await sendTokenToServer(token);
                        localStorage.setItem(TOKEN_STORAGE_KEY, token);
                        sessionStorage.setItem(SESSION_SYNC_KEY, token);
                    }
                    return token;
                }
            } catch (error) {
                console.error('❌ خطأ في الحصول على التوكن:', error);
            }
            return null;
        }

        async function sendTokenToServer(token) {
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                await fetch("{{ route('firebase.token') }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    body: JSON.stringify({ fcm_token: token, _method: "PATCH" })
                });
            } catch (error) {}
        }

        let messageListenerSetup = false;
        function setupMessageListener(messaging) {
            if (messageListenerSetup) return;
            messaging.onMessage(function (payload) {
                let data = payload.notification ? {
                    alert_id: payload.data?.alert_id || '',
                    title: payload.notification.title || 'إشعار جديد',
                    message: payload.notification.body || 'لديك إشعار',
                    url: payload.data?.url || '',
                    request_id: payload.data?.request_id || '',
                    booking_id: payload.data?.booking_id || '',
                    type: payload.data?.type || '',
                    new_message: payload.data?.new_message || 'false',
                    conversation_id: payload.data?.conversation_id || '',
                    showButtons: payload.data?.showButtons === 'true' || false
                } : {
                    alert_id: payload.data?.alert_id || '',
                    title: payload.data?.title || 'إشعار جديد',
                    message: payload.data?.body || payload.data?.message || 'لديك إشعار',
                    url: payload.data?.url || '',
                    request_id: payload.data?.request_id || '',
                    booking_id: payload.data?.booking_id || '',
                    type: payload.data?.type || '',
                    new_message: payload.data?.new_message || 'false',
                    conversation_id: payload.data?.conversation_id || '',
                    showButtons: payload.data?.showButtons === 'true' || false
                };
                triggerEvent(data);
            });
            messageListenerSetup = true;
        }

        function triggerEvent(data) {
            try {
                const dedupeKey = data.alert_id || ((data.type || '') + ':' + (data.request_id || data.booking_id || '') + ':' + (data.title || '') + ':' + (data.message || ''));
                if (dedupeKey && window.__seenAdminAlertIds.has(dedupeKey)) {
                    return;
                }
                if (dedupeKey) {
                    window.__seenAdminAlertIds.add(dedupeKey);
                    if (window.__seenAdminAlertIds.size > 200) {
                        const firstKey = window.__seenAdminAlertIds.values().next().value;
                        window.__seenAdminAlertIds.delete(firstKey);
                    }
                }

                playAdminAlertSound();
                showNativeDesktopAlert(data);

                const event = new CustomEvent('show-firebase-notification', { detail: data });
                window.dispatchEvent(event);
            } catch (e) {}
        }

        window.addEventListener('load', function () {
            setTimeout(() => startFirebaseProcess(), 2000);
        });
    </script>
</head>

<body
    x-data="{ page: 'ecommerce', 'loaded': true, 'darkMode': false, 'stickyMenu': false, 'sidebarToggle': false, 'scrollTop': false }"
    x-init="
         darkMode = JSON.parse(localStorage.getItem('darkMode'));
         $watch('darkMode', value => localStorage.setItem('darkMode', JSON.stringify(value)))"
    :class="{'dark bg-gray-900': darkMode === true}">

    <!-- ===== Preloader Start ===== -->
    <div x-show="loaded"
        x-init="window.addEventListener('DOMContentLoaded', () => {setTimeout(() => loaded = false, 500)})"
        class="fixed left-0 top-0 z-999999 flex h-screen w-screen items-center justify-center bg-white dark:bg-black">
        <div class="h-16 w-16 animate-spin rounded-full border-4 border-solid border-brand-500 border-t-transparent">
        </div>
    </div>
    @include('components.notification.firebase-notification')

    <!-- ===== Page Wrapper Start ===== -->
    <div class="flex h-screen overflow-hidden">
        @include('layouts.sidebar')

        <div class="relative flex flex-col flex-1 overflow-x-hidden overflow-y-auto">
            <div @click="sidebarToggle = false" :class="sidebarToggle ? 'block lg:hidden' : 'hidden'"
                class="fixed w-full h-screen z-9 bg-gray-900/50"></div>

            @include('layouts.header')

            <main class="p-4 md:p-6">
                @include('layouts.Breadcrumb')
                @yield('content')
            </main>
        </div>
    </div>

    @livewireScripts
    @stack('scripts')
    @yield('script')

    <!-- ========== تهيئة Pusher و Laravel Echo عالمياً بشكل آمن وتوافقي ========== -->
    @php
        $reverbConfig = [
            'key' => config('broadcasting.connections.reverb.key'),
            'host' => config('broadcasting.connections.reverb.client.host'),
            'port' => (int) config('broadcasting.connections.reverb.client.port', 443),
            'scheme' => config('broadcasting.connections.reverb.client.scheme', 'https'),
        ];
    @endphp
    <script>
        (function () {
            const reverbConfig = @json($reverbConfig);

            function initRealtimeConnection() {
                if (window.pusher || typeof Pusher === 'undefined') {
                    return;
                }

                if (!reverbConfig.key || !reverbConfig.host) {
                    return;
                }

                Pusher.logToConsole = false;

                // 1. إنشاء الاتصال بسيرفر Reverb بشكل عالمي
                window.pusher = new Pusher(reverbConfig.key, {
                    cluster: 'mt1',
                    wsHost: reverbConfig.host,
                    wsPort: reverbConfig.port,
                    wssPort: reverbConfig.port,
                    forceTLS: reverbConfig.scheme === 'https',
                    enabledTransports: ['ws', 'wss']
                });

                // 2. تهيئة Echo بشكل صحيح لمنع خطأ TypeError: window.Echo.socketId is not a function
                if (typeof window.Echo === 'function') {
                    window.Echo = new Echo({
                        broadcaster: 'pusher',
                        client: window.pusher
                    });
                } else {
                    window.Echo = {
                        socketId: function() {
                            return window.pusher && window.pusher.connection ? window.pusher.connection.socket_id : null;
                        }
                    };
                }

                // 3. الاشتراك الفوري بقناة إشعارات الداشبورد عبر WebSockets (يضمن وصول الإشعار حتى لو تعطل Firebase في المتصفح)
                try {
                    const adminAlertChannel = window.pusher.subscribe('admin.notifications');
                    const handleRealtimeAdminAlert = function (payload) {
                        if (!payload) return;
                        triggerEvent({
                            alert_id: payload.alert_id || '',
                            title: payload.title || 'إشعار جديد',
                            message: payload.message || payload.body || 'لديك إشعار جديد',
                            url: payload.url || '',
                            request_id: payload.request_id || '',
                            booking_id: payload.booking_id || '',
                            type: payload.type || '',
                            new_message: payload.new_message || 'false',
                            conversation_id: payload.conversation_id || '',
                            showButtons: false
                        });
                    };
                    adminAlertChannel.bind('admin.alert', handleRealtimeAdminAlert);
                    adminAlertChannel.bind('App\\Events\\AdminDashboardAlert', handleRealtimeAdminAlert);
                } catch (e) {}

                console.log('📡 تم تجهيز اتصالات WebSockets و Echo بنجاح بدون تعارض مع Livewire');
            }

            if (typeof Pusher !== 'undefined') {
                initRealtimeConnection();
            } else {
                document.addEventListener('DOMContentLoaded', initRealtimeConnection);
            }
        })();
    </script>
</body>
</html>
