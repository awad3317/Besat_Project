@extends('layouts.app')

@section('title', 'اتصال الواتساب')
@section('Breadcrumb', 'اتصال الواتساب')

@section('style')
    <style>
        .wa-page-stack > * + * {
            margin-top: 1.5rem;
        }
        .wa-alert-wrapper {
            background-color: #fffbfa;
            border: 1px solid #fecdca;
            border-radius: 1rem;
            padding: 1.25rem;
        }
        .dark .wa-alert-wrapper {
            background-color: rgba(240, 68, 56, 0.06);
            border-color: rgba(240, 68, 56, 0.25);
        }
        .wa-cards-stack > * + * {
            margin-top: 1rem;
        }
        .wa-reconnect-card {
            background-color: #ffffff;
            border: 1px solid #fda29b;
            border-radius: 0.875rem;
            padding: 1.25rem;
            box-shadow: 0 1px 3px rgba(16, 24, 40, 0.06);
        }
        .dark .wa-reconnect-card {
            background-color: #101828;
            border-color: rgba(240, 68, 56, 0.35);
        }
        .wa-tabs-bar {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.375rem;
            padding: 0.25rem;
            border-radius: 0.625rem;
            background-color: #f2f4f7;
            border: 1px solid #e4e7ec;
        }
        .dark .wa-tabs-bar {
            background-color: #1d2939;
            border-color: #344054;
        }
        .wa-tab-btn {
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #475467;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .dark .wa-tab-btn {
            color: #98a2b3;
        }
        .wa-tab-btn.is-active {
            background-color: #dc6803;
            color: #ffffff;
        }
        .wa-primary-btn {
            background-color: #dc6803;
            color: #ffffff;
            border-radius: 0.625rem;
            padding: 0.625rem 1.125rem;
            font-size: 0.8125rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: background-color 0.15s ease, opacity 0.15s ease;
        }
        .wa-primary-btn:hover:not(:disabled) {
            background-color: #b54708;
        }
        .wa-primary-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .wa-reconnect-btn {
            background-color: #ecfdf3;
            color: #067647;
            border: 1px solid #abefc6;
            border-radius: 0.625rem;
            padding: 0.5rem 0.95rem;
            font-size: 0.8125rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wa-reconnect-btn:hover:not(:disabled) {
            background-color: #d1fadf;
            border-color: #6ce9a6;
        }
        .dark .wa-reconnect-btn {
            background-color: rgba(18, 183, 106, 0.14);
            color: #6ce9a6;
            border-color: rgba(18, 183, 106, 0.38);
        }
        .dark .wa-reconnect-btn:hover:not(:disabled) {
            background-color: rgba(18, 183, 106, 0.24);
        }
        .wa-reconnect-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .wa-secondary-btn {
            background-color: #ffffff;
            color: #344054;
            border: 1px solid #d0d5dd;
            border-radius: 0.5rem;
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wa-secondary-btn:hover:not(:disabled) {
            background-color: #f9fafb;
            border-color: #98a2b3;
        }
        .dark .wa-secondary-btn {
            background-color: #1d2939;
            color: #e4e7ec;
            border-color: #344054;
        }
        .dark .wa-secondary-btn:hover:not(:disabled) {
            background-color: #344054;
        }
        .wa-secondary-btn:disabled {
            opacity: 0.55;
            cursor: not-allowed;
        }
        .wa-danger-btn {
            background-color: #fef3f2;
            color: #d92d20;
            border: 1px solid #fecdca;
            border-radius: 0.5rem;
            padding: 0.375rem 0.75rem;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wa-danger-btn.is-confirming {
            background-color: #d92d20;
            color: #ffffff;
            border-color: #d92d20;
        }
        .dark .wa-danger-btn {
            background-color: rgba(240, 68, 56, 0.12);
            color: #fda29b;
            border-color: rgba(240, 68, 56, 0.3);
        }
        .dark .wa-danger-btn.is-confirming {
            background-color: #d92d20;
            color: #ffffff;
        }
        .wa-pairing-code-box {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            letter-spacing: 0.2em;
            font-size: 1.5rem;
            font-weight: 800;
            padding: 0.875rem 1.25rem;
            border-radius: 0.75rem;
            background-color: #fffaeb;
            color: #b54708;
            border: 2px dashed #fdb022;
            text-align: center;
        }
        .dark .wa-pairing-code-box {
            background-color: rgba(220, 104, 3, 0.14);
            color: #fdb022;
            border-color: rgba(253, 176, 34, 0.45);
        }
        .wa-qr-box {
            width: 240px;
            height: 240px;
            border-radius: 0.875rem;
            border: 2px dashed #d0d5dd;
            background-color: #ffffff;
            padding: 0.625rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .dark .wa-qr-box {
            border-color: #475467;
            background-color: #ffffff;
        }
        .wa-success-toast {
            background-color: #ecfdf3;
            border: 1px solid #abefc6;
            color: #067647;
            border-radius: 0.75rem;
            padding: 0.875rem 1rem;
        }
        .dark .wa-success-toast {
            background-color: rgba(18, 183, 106, 0.12);
            border-color: rgba(18, 183, 106, 0.35);
            color: #6ce9a6;
        }
        .wa-error-box {
            background-color: #fef3f2;
            border: 1px solid #fecdca;
            color: #b42318;
            border-radius: 0.625rem;
            padding: 0.625rem 0.875rem;
            font-size: 0.75rem;
            margin-top: 0.75rem;
        }
        .dark .wa-error-box {
            background-color: rgba(240, 68, 56, 0.12);
            border-color: rgba(240, 68, 56, 0.3);
            color: #fda29b;
        }
        .wa-logout-backdrop {
            background-color: rgba(16, 24, 40, 0.45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
        }
        .dark .wa-logout-backdrop {
            background-color: rgba(0, 0, 0, 0.72);
        }
        .wa-logout-modal {
            background-color: #ffffff;
            border: 1px solid #e4e7ec;
            box-shadow: 0 20px 25px -5px rgba(16, 24, 40, 0.12), 0 8px 10px -6px rgba(16, 24, 40, 0.08);
        }
        .dark .wa-logout-modal {
            background-color: #101828;
            border-color: #344054;
            box-shadow: 0 20px 30px -5px rgba(0, 0, 0, 0.65);
        }
        .wa-logout-icon-blob {
            color: #fef3c7;
        }
        .dark .wa-logout-icon-blob {
            color: rgba(247, 144, 9, 0.18);
        }
        .wa-logout-icon-mark {
            color: #dc6803;
        }
        .dark .wa-logout-icon-mark {
            color: #fdb022;
        }
        .wa-logout-title {
            color: #1d2939;
        }
        .dark .wa-logout-title {
            color: #f9fafb;
        }
        .wa-logout-desc {
            color: #475467;
        }
        .dark .wa-logout-desc {
            color: #98a2b3;
        }
        .wa-logout-target {
            color: #101828;
        }
        .dark .wa-logout-target {
            color: #ffffff;
        }
        .wa-logout-cancel-btn {
            background-color: #f2f4f7;
            color: #344054;
            border: 1px solid #d0d5dd;
            padding: 0.55rem 1.35rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wa-logout-cancel-btn:hover:not(:disabled) {
            background-color: #e4e7ec;
        }
        .dark .wa-logout-cancel-btn {
            background-color: #1d2939;
            color: #e4e7ec;
            border-color: #344054;
        }
        .dark .wa-logout-cancel-btn:hover:not(:disabled) {
            background-color: #344054;
            color: #ffffff;
        }
        .wa-logout-cancel-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .wa-logout-confirm-btn {
            background-color: rgba(247, 144, 9, 0.12);
            color: #dc6803;
            border: 1px solid rgba(247, 144, 9, 0.35);
            padding: 0.55rem 1.35rem;
            border-radius: 0.5rem;
            font-size: 0.875rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .wa-logout-confirm-btn:hover:not(:disabled) {
            background-color: #dc6803;
            color: #ffffff;
            border-color: #dc6803;
        }
        .dark .wa-logout-confirm-btn {
            background-color: rgba(247, 144, 9, 0.18);
            color: #fdb022;
            border-color: rgba(253, 176, 34, 0.4);
        }
        .dark .wa-logout-confirm-btn:hover:not(:disabled) {
            background-color: #dc6803;
            color: #ffffff;
            border-color: #dc6803;
        }
        .wa-logout-confirm-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        [x-cloak] {
            display: none !important;
        }
    </style>
@endsection

@section('content')
    @php
        $waAllInstances = collect($instances ?? []);
        $waDisconnectedList = collect($disconnectedInstances ?? []);
    @endphp

    <div dir="rtl"
         x-data="whatsappInstancesStandalone(@js($waAllInstances->values()->all()), {
             csrfToken: '{{ csrf_token() }}',
             baseUrl: '{{ url('/whatsapp-instances') }}',
             pageUrl: '{{ route('whatsapp-instances.index') }}'
         })"
         x-init="init()"
         class="wa-page-stack">

        {{-- رسالة نجاح عامة عند نجاح استعادة الاتصال أو اكتمال الربط --}}
        <div x-show="globalSuccessMessage !== ''" x-cloak x-transition class="wa-success-toast flex justify-between items-center">
            <div class="flex gap-2.5 items-center">
                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span class="text-sm font-bold" x-text="globalSuccessMessage"></span>
            </div>
            <button type="button" @click="globalSuccessMessage = ''" class="text-xs font-semibold underline cursor-pointer">إخفاء</button>
        </div>

        {{-- ══════════════════════════════════════════════════════════════════════ --}}
        {{-- 1. قسم التنبيه الخاص بالأرقام المفصولة (بطاقة مستقلة لكل رقم غير متصل) --}}
        {{-- ══════════════════════════════════════════════════════════════════════ --}}
        @if ($waDisconnectedList->isNotEmpty())
            <div id="whatsapp-disconnected-alerts"
                 data-testid="whatsapp-reconnect-section"
                 x-show="hasActiveDisconnected()"
                 x-transition
                 class="wa-alert-wrapper">

                <div class="flex flex-wrap gap-3 justify-between items-center pb-3 mb-4 border-b border-error-200 dark:border-gray-800">
                    <div class="flex gap-3 items-center">
                        <div class="flex justify-center items-center w-10 h-10 rounded-lg bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500 shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-base font-bold text-error-600 dark:text-error-500">
                                تنبيه: أرقام واتساب مفصولة تحتاج إلى إعادة ربط
                            </h3>
                            <p class="text-xs text-gray-600 dark:text-gray-400">
                                يمكنك تجربة إعادة الاتصال السريع لاستعادة الجلسة، أو الربط عبر الباركود (QR Code) أو رمز الهاتف (Pairing Code).
                            </p>
                        </div>
                    </div>
                </div>

                <div class="wa-cards-stack">
                    @foreach ($waDisconnectedList as $dInst)
                        <div id="wa-reconnect-card-{{ $dInst['id'] }}"
                             data-reconnect-card="{{ $dInst['id'] }}"
                             x-show="isCardVisible({{ $dInst['id'] }})"
                             x-transition
                             class="wa-reconnect-card">

                            {{-- رأس بطاقة النسخة المفصولة + زر إعادة الاتصال السريع + التبويبات --}}
                            <div class="flex flex-wrap gap-3 justify-between items-start">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap gap-2 items-center">
                                        <h4 class="text-base font-bold text-gray-900 dark:text-white">
                                            {{ $dInst['label'] }}
                                        </h4>
                                        <span class="px-2 py-0.5 text-xs font-medium text-gray-600 bg-gray-100 rounded-md dark:bg-gray-800 dark:text-gray-400" dir="ltr">
                                            {{ $dInst['name'] }}
                                        </span>
                                        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold rounded-full"
                                              :class="getInstance({{ $dInst['id'] }}).status === 'connecting'
                                                ? 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-orange-400'
                                                : 'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500'"
                                              x-text="statusLabel(getInstance({{ $dInst['id'] }}).status)">
                                            {{ $dInst['status'] === 'connecting' ? 'جاري الربط' : 'مفصول' }}
                                        </span>
                                    </div>

                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        رقم الجوال المسجّل:
                                        <span class="font-semibold text-gray-800 dark:text-white/90" dir="ltr"
                                              x-text="getInstance({{ $dInst['id'] }}).phone_number || 'غير محدد'">
                                            {{ $dInst['phone_number'] ?: 'غير محدد' }}
                                        </span>
                                    </p>
                                </div>

                                <div class="flex flex-wrap gap-2 items-center">
                                    {{-- زر إعادة اتصال سريع (Reconnect) --}}
                                    <button type="button"
                                            id="btn-reconnect-{{ $dInst['id'] }}"
                                            @click="quickReconnect({{ $dInst['id'] }})"
                                            :disabled="uiState({{ $dInst['id'] }}).reconnecting || uiState({{ $dInst['id'] }}).loading"
                                            class="wa-reconnect-btn">
                                        <svg x-show="uiState({{ $dInst['id'] }}).reconnecting" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <svg x-show="!uiState({{ $dInst['id'] }}).reconnecting" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                        </svg>
                                        <span x-text="uiState({{ $dInst['id'] }}).reconnecting ? 'جاري إعادة الاتصال...' : 'إعادة اتصال سريع (Reconnect)'">
                                            إعادة اتصال سريع (Reconnect)
                                        </span>
                                    </button>

                                    {{-- خيارا الربط داخل نفس البطاقة --}}
                                    <div class="wa-tabs-bar">
                                        <button type="button"
                                                @click="switchMode({{ $dInst['id'] }}, 'qr')"
                                                class="wa-tab-btn"
                                                :class="uiState({{ $dInst['id'] }}).mode === 'qr' ? 'is-active' : ''">
                                            الربط عبر الباركود (QR Code)
                                        </button>
                                        <button type="button"
                                                @click="switchMode({{ $dInst['id'] }}, 'pair')"
                                                class="wa-tab-btn"
                                                :class="uiState({{ $dInst['id'] }}).mode === 'pair' ? 'is-active' : ''">
                                            الربط عبر رمز الهاتف (Pairing Code)
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- ملخص آخر خطأ مسجّل في قاعدة البيانات --}}
                            @if (!empty($dInst['last_error']))
                                <div class="wa-error-box" x-show="getInstance({{ $dInst['id'] }}).last_error">
                                    <strong class="font-bold">آخر خطأ مسجّل:</strong>
                                    <span dir="auto" x-text="getInstance({{ $dInst['id'] }}).last_error">{{ \Illuminate\Support\Str::limit($dInst['last_error'], 180) }}</span>
                                </div>
                            @endif

                            {{-- رسالة خطأ أو تنبيه فوري خاص بهذه البطاقة فقط --}}
                            <div x-show="uiState({{ $dInst['id'] }}).errorMessage !== ''" x-cloak class="wa-error-box">
                                <span x-text="uiState({{ $dInst['id'] }}).errorMessage"></span>
                            </div>

                            {{-- التبويب 1: الربط عبر الباركود (QR Code) --}}
                            <div x-show="uiState({{ $dInst['id'] }}).mode === 'qr'" class="pt-4 mt-3 border-t border-gray-100 dark:border-gray-800">
                                <div class="flex flex-col gap-6 items-start md:flex-row md:items-center">
                                    <div class="flex flex-col gap-3 items-center">
                                        <div id="qr-box-{{ $dInst['id'] }}"
                                             x-show="uiState({{ $dInst['id'] }}).qrBase64 !== ''"
                                             x-cloak
                                             class="wa-qr-box">
                                            <img :src="uiState({{ $dInst['id'] }}).qrBase64"
                                                 alt="WhatsApp QR Code - {{ $dInst['name'] }}"
                                                 style="width: 216px; height: 216px; image-rendering: pixelated;" />
                                        </div>

                                        <div class="flex flex-wrap gap-2 items-center">
                                            <button type="button"
                                                    @click="requestQr({{ $dInst['id'] }})"
                                                    :disabled="uiState({{ $dInst['id'] }}).loading || uiState({{ $dInst['id'] }}).reconnecting"
                                                    class="wa-primary-btn">
                                                <svg x-show="uiState({{ $dInst['id'] }}).loading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                                </svg>
                                                <span x-text="uiState({{ $dInst['id'] }}).loading
                                                    ? 'جاري جلب الباركود...'
                                                    : (uiState({{ $dInst['id'] }}).qrBase64 ? 'تحديث الباركود' : 'عرض باركود الربط (QR)')">
                                                    عرض باركود الربط (QR)
                                                </span>
                                            </button>

                                            <button type="button"
                                                    x-show="uiState({{ $dInst['id'] }}).qrBase64 || uiState({{ $dInst['id'] }}).polling"
                                                    x-cloak
                                                    @click="closeConnectPanel({{ $dInst['id'] }})"
                                                    class="wa-secondary-btn">
                                                إغلاق
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex-1 space-y-2 text-xs text-gray-600 dark:text-gray-400">
                                        <p class="text-sm font-bold text-gray-800 dark:text-white">خطوات المسح السريع:</p>
                                        <p>1. افتح تطبيق واتساب على الجوال المراد ربطه.</p>
                                        <p>2. ادخل إلى <strong>الأجهزة المرتبطة</strong> ← <strong>ربط جهاز</strong>.</p>
                                        <p>3. وجّه الكاميرا نحو الباركود، وسيتم التحقق وتحديث الحالة تلقائياً.</p>
                                    </div>
                                </div>
                            </div>

                            {{-- التبويب 2: الربط عبر رمز الهاتف (Pairing Code) --}}
                            <div x-show="uiState({{ $dInst['id'] }}).mode === 'pair'" x-cloak class="pt-4 mt-3 border-t border-gray-100 dark:border-gray-800">
                                <div class="flex flex-col gap-3 items-stretch sm:flex-row sm:items-end">
                                    <div class="flex-1">
                                        <label for="pair-phone-{{ $dInst['id'] }}" class="block mb-1.5 text-xs font-semibold text-gray-700 dark:text-gray-400">
                                            رقم الجوال لربط الواتساب
                                        </label>
                                        <input id="pair-phone-{{ $dInst['id'] }}"
                                               type="text"
                                               dir="ltr"
                                               x-model="uiState({{ $dInst['id'] }}).phoneInput"
                                               placeholder="967781152674"
                                               class="px-4 py-2.5 w-full h-11 text-sm text-left text-gray-800 bg-transparent rounded-lg border border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-white" />
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            أدخل الرقم برمز الدولة بدون + مثل <span dir="ltr" class="font-semibold">967781152674</span>
                                        </p>
                                    </div>

                                    <div class="flex gap-2 items-center">
                                        <button type="button"
                                                @click="requestPairing({{ $dInst['id'] }})"
                                                :disabled="uiState({{ $dInst['id'] }}).loading || uiState({{ $dInst['id'] }}).reconnecting"
                                                class="wa-primary-btn"
                                                style="height: 44px;">
                                            <svg x-show="uiState({{ $dInst['id'] }}).loading" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                            </svg>
                                            <span x-text="uiState({{ $dInst['id'] }}).loading ? 'جاري إصدار الرمز...' : 'طلب رمز الربط'">
                                                طلب رمز الربط
                                            </span>
                                        </button>

                                        <button type="button"
                                                x-show="uiState({{ $dInst['id'] }}).pairingCode || uiState({{ $dInst['id'] }}).polling"
                                                x-cloak
                                                @click="closeConnectPanel({{ $dInst['id'] }})"
                                                class="wa-secondary-btn"
                                                style="height: 44px;">
                                            إغلاق
                                        </button>
                                    </div>
                                </div>

                                {{-- عرض رمز الربط عند صدوره --}}
                                <div id="pairing-box-{{ $dInst['id'] }}"
                                     x-show="uiState({{ $dInst['id'] }}).pairingCode !== ''"
                                     x-cloak
                                     class="mt-4 space-y-3">
                                    <div class="flex flex-col gap-3 items-center sm:flex-row">
                                        <div class="wa-pairing-code-box flex-1" dir="ltr" x-text="uiState({{ $dInst['id'] }}).pairingCode"></div>
                                        <button type="button"
                                                @click="copyPairingCode({{ $dInst['id'] }})"
                                                class="wa-secondary-btn"
                                                style="padding: 0.65rem 1rem;">
                                            <span x-text="uiState({{ $dInst['id'] }}).copied ? 'تم النسخ ✓' : 'نسخ الرمز'">نسخ الرمز</span>
                                        </button>
                                    </div>
                                    <p class="text-xs text-gray-600 dark:text-gray-400">
                                        <strong>تعليمات الربط:</strong> افتح واتساب على الجوال ← الأجهزة المرتبطة ← ربط جهاز ← <strong>الربط برقم الهاتف بدلاً من ذلك</strong> ← أدخل الرمز.
                                    </p>
                                </div>
                            </div>

                            {{-- شريط حالة الفحص التلقائي الذكي (Auto-Polling كل 5 ثوانٍ بحد أقصى 24 محاولة / دقيقتين) --}}
                            <div x-show="uiState({{ $dInst['id'] }}).polling || uiState({{ $dInst['id'] }}).expired" x-cloak
                                 class="flex flex-wrap gap-3 justify-between items-center pt-3 mt-3 border-t border-gray-100 dark:border-gray-800 text-xs">
                                <template x-if="uiState({{ $dInst['id'] }}).polling">
                                    <div class="flex gap-2 items-center text-brand-500 font-medium">
                                        <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                        </svg>
                                        <span x-text="'جاري انتظار تأكيد الربط... (فحص تلقائي ' + uiState({{ $dInst['id'] }}).attempts + '/24)'"></span>
                                    </div>
                                </template>

                                <template x-if="uiState({{ $dInst['id'] }}).expired">
                                    <div class="flex flex-wrap gap-3 items-center">
                                        <span class="font-semibold text-warning-600 dark:text-orange-400">
                                            انتهت مهلة انتظار الرمز (دقيقتان).
                                        </span>
                                        <button type="button"
                                                @click="retryCurrentMode({{ $dInst['id'] }})"
                                                class="wa-primary-btn"
                                                style="padding: 0.4rem 0.85rem; font-size: 0.75rem;">
                                            انتهت صلاحية الرمز — اضغط لإعادة المحاولة
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- ══════════════════════════════════════════════════════════════════════ --}}
        {{-- 2. جدول متابعة جميع الأرقام والمشاكل                                   --}}
        {{-- ══════════════════════════════════════════════════════════════════════ --}}
        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03] shadow-theme-xs">
            <div class="flex flex-wrap gap-3 justify-between items-center px-6 py-5 border-b border-gray-200 dark:border-gray-800">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800 dark:text-white/90">إدارة ومتابعة نسخ الواتساب</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        متابعة حالة جميع أرقام إرسال الـ OTP والإشعارات المسجّلة في النظام
                    </p>
                </div>
                <span class="inline-flex items-center px-3 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400">
                    إجمالي النسخ: {{ $waAllInstances->count() }}
                </span>
            </div>

            <div class="overflow-x-auto max-w-full">
                <table class="min-w-full text-right">
                    <thead>
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400">النسخة / الوصف</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400">رقم الجوال</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400 text-center">الحالة</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400 text-center">التفعيل</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400 text-center">عداد الرسائل</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400">آخر استخدام / التهدئة</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400">آخر خطأ</th>
                            <th class="px-4 py-3 text-xs font-medium text-gray-500 dark:text-gray-400 text-center">الإجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        @forelse ($waAllInstances as $inst)
                            <tr id="wa-table-row-{{ $inst['id'] }}">
                                {{-- الاسم / الوصف --}}
                                <td class="px-4 py-3.5">
                                    <div class="font-semibold text-sm text-gray-800 dark:text-white/90">
                                        {{ $inst['label'] }}
                                    </div>
                                    <div class="text-xs text-gray-400" dir="ltr">{{ $inst['name'] }}</div>
                                </td>

                                {{-- رقم الجوال --}}
                                <td class="px-4 py-3.5 text-sm text-gray-700 dark:text-gray-400" dir="ltr">
                                    <span x-text="getInstance({{ $inst['id'] }}).phone_number || '—'">
                                        {{ $inst['phone_number'] ?: '—' }}
                                    </span>
                                </td>

                                {{-- الحالة --}}
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-semibold rounded-full"
                                          :class="{
                                              'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500': getInstance({{ $inst['id'] }}).status === 'connected',
                                              'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-orange-400': getInstance({{ $inst['id'] }}).status === 'connecting',
                                              'bg-error-50 text-error-600 dark:bg-error-500/15 dark:text-error-500': getInstance({{ $inst['id'] }}).status !== 'connected' && getInstance({{ $inst['id'] }}).status !== 'connecting'
                                          }"
                                          x-text="statusLabel(getInstance({{ $inst['id'] }}).status)">
                                        {{ $inst['status'] === 'connected' ? 'متصل' : ($inst['status'] === 'connecting' ? 'جاري الربط' : 'مفصول') }}
                                    </span>
                                </td>

                                {{-- التفعيل --}}
                                <td class="px-4 py-3.5 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-full"
                                          :class="getInstance({{ $inst['id'] }}).is_active
                                              ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500'
                                              : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400'"
                                          x-text="getInstance({{ $inst['id'] }}).is_active ? 'مفعّل' : 'موقوف'">
                                        {{ $inst['is_active'] ? 'مفعّل' : 'موقوف' }}
                                    </span>
                                </td>

                                {{-- عداد الرسائل --}}
                                <td class="px-4 py-3.5 text-center text-sm font-semibold text-gray-800 dark:text-white/90">
                                    {{ number_format((int) $inst['sent_count']) }}
                                </td>

                                {{-- آخر استخدام والتهدئة --}}
                                <td class="px-4 py-3.5 text-xs text-gray-500 dark:text-gray-400">
                                    <div dir="ltr">{{ $inst['last_used_at'] ?: 'لم يُستخدم بعد' }}</div>
                                    <template x-if="getInstance({{ $inst['id'] }}).in_cooldown">
                                        <div class="mt-1 text-warning-600 dark:text-orange-400 font-medium">
                                            تهدئة حتى: <span dir="ltr" x-text="getInstance({{ $inst['id'] }}).cooldown_until"></span>
                                        </div>
                                    </template>
                                </td>

                                {{-- آخر خطأ --}}
                                <td class="px-4 py-3.5 text-xs max-w-xs">
                                    <template x-if="getInstance({{ $inst['id'] }}).last_error">
                                        <span class="text-error-600 dark:text-error-500 block truncate"
                                              style="max-width: 220px;"
                                              :title="getInstance({{ $inst['id'] }}).last_error"
                                              x-text="getInstance({{ $inst['id'] }}).last_error"></span>
                                    </template>
                                    <template x-if="!getInstance({{ $inst['id'] }}).last_error">
                                        <span class="text-gray-400">—</span>
                                    </template>
                                </td>

                                {{-- الإجراءات --}}
                                <td class="px-4 py-3.5 text-center">
                                    <div class="flex flex-wrap gap-1.5 justify-center items-center">
                                        {{-- فحص الحالة الآن --}}
                                        <button type="button"
                                                @click="checkStatusNow({{ $inst['id'] }})"
                                                :disabled="uiState({{ $inst['id'] }}).checkingStatus"
                                                class="wa-secondary-btn">
                                            <span x-text="uiState({{ $inst['id'] }}).checkingStatus ? 'جاري الفحص...' : 'فحص الحالة الآن'">فحص الحالة الآن</span>
                                        </button>

                                        {{-- زر ربط / QR عندما تكون غير متصلة --}}
                                        <button type="button"
                                                x-show="getInstance({{ $inst['id'] }}).status !== 'connected'"
                                                @click="focusReconnectCard({{ $inst['id'] }})"
                                                class="wa-primary-btn"
                                                style="padding: 0.375rem 0.75rem; font-size: 0.75rem;">
                                            ربط / QR
                                        </button>

                                        {{-- تفعيل / إيقاف --}}
                                        <button type="button"
                                                @click="toggleActive({{ $inst['id'] }})"
                                                :disabled="uiState({{ $inst['id'] }}).toggling"
                                                class="wa-secondary-btn">
                                            <span x-text="getInstance({{ $inst['id'] }}).is_active ? 'إيقاف' : 'تفعيل'">
                                                {{ $inst['is_active'] ? 'إيقاف' : 'تفعيل' }}
                                            </span>
                                        </button>

                                        {{-- تسجيل خروج عبر مودل التحذير المعتمد في النظام --}}
                                        <button type="button"
                                                x-show="getInstance({{ $inst['id'] }}).status === 'connected'"
                                                @click="openLogoutModal({{ $inst['id'] }})"
                                                :disabled="uiState({{ $inst['id'] }}).loggingOut"
                                                class="wa-danger-btn">
                                            <span x-text="uiState({{ $inst['id'] }}).loggingOut ? 'جاري الفصل...' : 'تسجيل خروج'">
                                                تسجيل خروج
                                            </span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-6 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    لا توجد نسخ واتساب مسجّلة في جدول <code>whatsapp_instances</code> حالياً.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- مودل تأكيد تسجيل الخروج (نفس تصميم warning-modal المعتمد في النظام) --}}
        <div x-show="logoutModalOpen"
             x-cloak
             x-transition
             @keydown.escape.window="closeLogoutModal()"
             class="fixed inset-0 flex items-center justify-center p-5 z-99999">
            <div @click="closeLogoutModal()" class="wa-logout-backdrop fixed inset-0 h-full w-full"></div>

            <div class="wa-logout-modal relative w-full max-w-md rounded-2xl p-6">
                <div class="text-center py-4">
                    <div class="relative flex items-center justify-center z-1 mb-7">
                        <svg class="wa-logout-icon-blob" width="90" height="90" viewBox="0 0 90 90" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M34.364 6.85053C38.6205 -2.28351 51.3795 -2.28351 55.636 6.85053C58.0129 11.951 63.5594 14.6722 68.9556 13.3853C78.6192 11.0807 86.5743 21.2433 82.2185 30.3287C79.7862 35.402 81.1561 41.5165 85.5082 45.0122C93.3019 51.2725 90.4628 63.9451 80.7747 66.1403C75.3648 67.3661 71.5265 72.2695 71.5572 77.9156C71.6123 88.0265 60.1169 93.6664 52.3918 87.3184C48.0781 83.7737 41.9219 83.7737 37.6082 87.3184C29.8831 93.6664 18.3877 88.0266 18.4428 77.9156C18.4735 72.2695 14.6352 67.3661 9.22531 66.1403C-0.462787 63.9451 -3.30193 51.2725 4.49185 45.0122C8.84391 41.5165 10.2138 35.402 7.78151 30.3287C3.42572 21.2433 11.3808 11.0807 21.0444 13.3853C26.4406 14.6722 31.9871 11.951 34.364 6.85053Z"
                                fill="currentColor" />
                        </svg>

                        <span class="absolute -translate-x-1/2 -translate-y-1/2 left-1/2 top-1/2">
                            <svg class="wa-logout-icon-mark" width="38" height="38" viewBox="0 0 38 38" fill="none"
                                xmlns="http://www.w3.org/2000/svg">
                                <path fill-rule="evenodd" clip-rule="evenodd"
                                    d="M32.1445 19.0002C32.1445 26.2604 26.2589 32.146 18.9987 32.146C11.7385 32.146 5.85287 26.2604 5.85287 19.0002C5.85287 11.7399 11.7385 5.85433 18.9987 5.85433C26.2589 5.85433 32.1445 11.7399 32.1445 19.0002ZM18.9987 35.146C27.9158 35.146 35.1445 27.9173 35.1445 19.0002C35.1445 10.0831 27.9158 2.85433 18.9987 2.85433C10.0816 2.85433 2.85287 10.0831 2.85287 19.0002C2.85287 27.9173 10.0816 35.146 18.9987 35.146ZM21.0001 26.0855C21.0001 24.9809 20.1047 24.0855 19.0001 24.0855L18.9985 24.0855C17.894 24.0855 16.9985 24.9809 16.9985 26.0855C16.9985 27.19 17.894 28.0855 18.9985 28.0855L19.0001 28.0855C20.1047 28.0855 21.0001 27.19 21.0001 26.0855ZM18.9986 10.1829C19.827 10.1829 20.4986 10.8545 20.4986 11.6829L20.4986 20.6707C20.4986 21.4992 19.827 22.1707 18.9986 22.1707C18.1701 22.1707 17.4986 21.4992 17.4986 20.6707L17.4986 11.6829C17.4986 10.8545 18.1701 10.1829 18.9986 10.1829Z"
                                    fill="currentColor" />
                            </svg>
                        </span>
                    </div>

                    <h4 class="wa-logout-title mb-2 text-2xl font-semibold sm:text-title-sm">
                        تأكيد تسجيل الخروج!
                    </h4>
                    <p class="wa-logout-desc text-sm leading-6">
                        هل أنت متأكد من تسجيل خروج نسخة الواتساب
                        <strong class="wa-logout-target" x-text="logoutTargetLabel()"></strong>؟
                        سيتوقف هذا الرقم عن إرسال الرسائل ورموز التحقق حتى يتم إعادة ربطه مجدداً.
                    </p>

                    <div x-show="logoutError !== ''" x-cloak class="wa-error-box text-right">
                        <span x-text="logoutError"></span>
                    </div>

                    <div class="flex justify-center gap-3 mt-6">
                        <button @click="closeLogoutModal()"
                                :disabled="isLoggingOut()"
                                type="button"
                                class="wa-logout-cancel-btn">
                            إلغاء
                        </button>
                        <button @click="executeLogout()"
                                :disabled="isLoggingOut()"
                                type="button"
                                class="wa-logout-confirm-btn">
                            <svg x-show="isLoggingOut()" x-cloak class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="isLoggingOut() ? 'جاري تسجيل الخروج...' : 'نعم، تسجيل الخروج'">نعم، تسجيل الخروج</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    <script>
        function whatsappInstancesStandalone(initialInstances, config) {
            return {
                instances: {},
                ui: {},
                pollingTimers: {},
                maxPollAttempts: 24,
                pollIntervalMs: 5000,
                globalSuccessMessage: '',
                logoutModalOpen: false,
                logoutTargetId: null,
                logoutError: '',

                init() {
                    (initialInstances || []).forEach(inst => {
                        this.instances[inst.id] = { ...inst };
                        this.ui[inst.id] = {
                            mode: 'qr',
                            loading: false,
                            reconnecting: false,
                            qrBase64: '',
                            phoneInput: (inst.phone_number || '').replace(/\D+/g, ''),
                            pairingCode: '',
                            copied: false,
                            errorMessage: '',
                            polling: false,
                            attempts: 0,
                            expired: false,
                            checkingStatus: false,
                            toggling: false,
                            confirmLogout: false,
                            loggingOut: false,
                        };
                    });

                    window.addEventListener('beforeunload', () => this.stopAllPolling());
                },

                getInstance(id) {
                    return this.instances[id] || { id: id, status: 'disconnected', is_active: false };
                },

                uiState(id) {
                    if (!this.ui[id]) {
                        this.ui[id] = {
                            mode: 'qr',
                            loading: false,
                            reconnecting: false,
                            qrBase64: '',
                            phoneInput: '',
                            pairingCode: '',
                            copied: false,
                            errorMessage: '',
                            polling: false,
                            attempts: 0,
                            expired: false,
                            checkingStatus: false,
                            toggling: false,
                            confirmLogout: false,
                            loggingOut: false,
                        };
                    }
                    return this.ui[id];
                },

                statusLabel(status) {
                    if (status === 'connected') return 'متصل';
                    if (status === 'connecting') return 'جاري الربط';
                    return 'مفصول';
                },

                isCardVisible(id) {
                    const inst = this.getInstance(id);
                    return Boolean(inst.is_active) && inst.status !== 'connected';
                },

                hasActiveDisconnected() {
                    return Object.values(this.instances).some(i => Boolean(i.is_active) && i.status !== 'connected');
                },

                switchMode(id, mode) {
                    this.stopPolling(id);
                    const state = this.uiState(id);
                    state.mode = mode;
                    state.errorMessage = '';
                    state.expired = false;
                },

                closeConnectPanel(id) {
                    this.stopPolling(id);
                    const state = this.uiState(id);
                    state.qrBase64 = '';
                    state.pairingCode = '';
                    state.errorMessage = '';
                    state.expired = false;
                },

                async focusReconnectCard(id) {
                    const inst = this.getInstance(id);
                    if (!inst.is_active) {
                        await this.toggleActive(id);
                        return;
                    }
                    const el = document.getElementById('wa-reconnect-card-' + id);
                    if (el) {
                        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        this.switchMode(id, 'qr');
                        this.requestQr(id);
                    } else {
                        window.location.href = config.pageUrl;
                    }
                },

                async quickReconnect(id) {
                    this.stopPolling(id);
                    const state = this.uiState(id);
                    state.reconnecting = true;
                    state.errorMessage = '';
                    state.expired = false;

                    try {
                        const res = await fetch(`${config.baseUrl}/${id}/reconnect`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({}),
                        });
                        const data = await res.json();

                        if (data.instance) {
                            this.instances[id] = { ...data.instance };
                        }

                        if (data.success && data.connected) {
                            state.qrBase64 = '';
                            state.pairingCode = '';
                            this.globalSuccessMessage = data.message || 'تمت إعادة الاتصال بنجاح.';
                        } else {
                            state.errorMessage = data.message || 'لم تنجح إعادة الاتصال السريع، يرجى الربط عبر الباركود أو رمز الهاتف.';
                        }
                    } catch (e) {
                        state.errorMessage = 'تعذر الاتصال بالخادم أثناء محاولة إعادة الاتصال السريع.';
                    } finally {
                        state.reconnecting = false;
                    }
                },

                async requestQr(id) {
                    this.stopPolling(id);
                    const state = this.uiState(id);
                    state.loading = true;
                    state.errorMessage = '';
                    state.expired = false;

                    try {
                        const res = await fetch(`${config.baseUrl}/${id}/qr`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({}),
                        });
                        const data = await res.json();

                        if (data.instance) {
                            this.instances[id] = { ...data.instance };
                        }

                        if (data.success && data.already_connected) {
                            state.qrBase64 = '';
                            this.globalSuccessMessage = data.message || 'الرقم متصل بالفعل وتم تحديث حالته.';
                            return;
                        }

                        if (data.success && data.qr_base64) {
                            state.qrBase64 = data.qr_base64;
                            this.startPolling(id);
                        } else {
                            state.errorMessage = data.message || 'تعذر توليد باركود الربط حالياً.';
                        }
                    } catch (e) {
                        state.errorMessage = 'تعذر الاتصال بالخادم. يرجى المحاولة مجدداً.';
                    } finally {
                        state.loading = false;
                    }
                },

                async requestPairing(id) {
                    this.stopPolling(id);
                    const state = this.uiState(id);
                    const cleanPhone = (state.phoneInput || '').replace(/\D+/g, '');

                    if (cleanPhone.length < 8 || cleanPhone.length > 15) {
                        state.errorMessage = 'يرجى إدخال رقم الجوال برمز الدولة بدون + (بين 8 و 15 رقماً، مثل 967781152674).';
                        return;
                    }

                    state.loading = true;
                    state.errorMessage = '';
                    state.pairingCode = '';
                    state.expired = false;

                    try {
                        const res = await fetch(`${config.baseUrl}/${id}/pair`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({ phone: cleanPhone }),
                        });
                        const data = await res.json();

                        if (data.instance) {
                            this.instances[id] = { ...data.instance };
                        }

                        if (data.success && data.already_connected) {
                            this.globalSuccessMessage = data.message || 'الرقم متصل بالفعل وتم تحديث حالته.';
                            return;
                        }

                        if (data.success && data.pairing_code) {
                            state.pairingCode = data.pairing_code;
                            this.startPolling(id);
                        } else {
                            state.errorMessage = data.message || 'تعذر إصدار رمز الربط. يرجى المحاولة عبر الباركود (QR Code).';
                        }
                    } catch (e) {
                        state.errorMessage = 'تعذر الاتصال بالخادم. يرجى المحاولة عبر الباركود (QR Code).';
                    } finally {
                        state.loading = false;
                    }
                },

                copyPairingCode(id) {
                    const state = this.uiState(id);
                    if (!state.pairingCode) return;
                    navigator.clipboard?.writeText(state.pairingCode);
                    state.copied = true;
                    setTimeout(() => { state.copied = false; }, 2500);
                },

                retryCurrentMode(id) {
                    const state = this.uiState(id);
                    if (state.mode === 'pair') {
                        this.requestPairing(id);
                    } else {
                        this.requestQr(id);
                    }
                },

                startPolling(id) {
                    this.stopPolling(id);
                    const state = this.uiState(id);
                    state.polling = true;
                    state.attempts = 0;
                    state.expired = false;

                    this.pollingTimers[id] = setInterval(async () => {
                        state.attempts++;

                        if (state.attempts > this.maxPollAttempts) {
                            this.stopPolling(id);
                            state.expired = true;
                            state.qrBase64 = '';
                            state.pairingCode = '';
                            return;
                        }

                        try {
                            const res = await fetch(`${config.baseUrl}/${id}/status?source=poll`, {
                                method: 'GET',
                                headers: { 'Accept': 'application/json' },
                            });
                            const data = await res.json();

                            if (data.instance) {
                                this.instances[id] = { ...data.instance };
                            }

                            if (data.connected === true) {
                                this.stopPolling(id);
                                state.qrBase64 = '';
                                state.pairingCode = '';
                                this.globalSuccessMessage = data.message || 'تم ربط الرقم بنجاح وعاد للخدمة';
                            }
                        } catch (e) {
                            // استمرار المحاولة بهدوء حتى انتهاء الحد الأقصى (24 محاولة)
                        }
                    }, this.pollIntervalMs);
                },

                stopPolling(id) {
                    if (this.pollingTimers[id]) {
                        clearInterval(this.pollingTimers[id]);
                        delete this.pollingTimers[id];
                    }
                    if (this.ui[id]) {
                        this.ui[id].polling = false;
                    }
                },

                stopAllPolling() {
                    Object.keys(this.pollingTimers).forEach(id => this.stopPolling(id));
                },

                async checkStatusNow(id) {
                    const state = this.uiState(id);
                    state.checkingStatus = true;
                    try {
                        const res = await fetch(`${config.baseUrl}/${id}/status?source=manual`, {
                            method: 'GET',
                            headers: { 'Accept': 'application/json' },
                        });
                        const data = await res.json();
                        if (data.instance) {
                            this.instances[id] = { ...data.instance };
                        }
                        if (data.connected) {
                            this.stopPolling(id);
                            this.globalSuccessMessage = 'النسخة (' + this.getInstance(id).label + ') متصلة وتعمل بنجاح.';
                        }
                    } catch (e) {
                    } finally {
                        state.checkingStatus = false;
                    }
                },

                async toggleActive(id) {
                    const state = this.uiState(id);
                    state.toggling = true;
                    try {
                        const res = await fetch(`${config.baseUrl}/${id}/toggle-active`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({}),
                        });
                        const data = await res.json();
                        if (data.success && data.instance) {
                            this.stopPolling(id);
                            this.instances[id] = { ...data.instance };
                            if (data.instance.is_active && data.instance.status !== 'connected' && !document.getElementById('wa-reconnect-card-' + id)) {
                                window.location.href = config.pageUrl;
                            }
                        }
                    } catch (e) {
                    } finally {
                        state.toggling = false;
                    }
                },

                openLogoutModal(id) {
                    this.logoutTargetId = id;
                    this.logoutError = '';
                    this.logoutModalOpen = true;
                },

                closeLogoutModal() {
                    if (this.isLoggingOut()) return;
                    this.logoutModalOpen = false;
                    this.logoutTargetId = null;
                    this.logoutError = '';
                },

                logoutTargetLabel() {
                    if (!this.logoutTargetId) return '';
                    const inst = this.getInstance(this.logoutTargetId);
                    return inst.label || inst.name || ('#' + this.logoutTargetId);
                },

                isLoggingOut() {
                    if (!this.logoutTargetId) return false;
                    return Boolean(this.uiState(this.logoutTargetId).loggingOut);
                },

                async executeLogout() {
                    const id = this.logoutTargetId;
                    if (!id) return;

                    const state = this.uiState(id);
                    state.loggingOut = true;
                    this.logoutError = '';

                    try {
                        const res = await fetch(`${config.baseUrl}/${id}/logout`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': config.csrfToken,
                            },
                            body: JSON.stringify({}),
                        });
                        const data = await res.json();
                        if (data.success) {
                            this.stopPolling(id);
                            this.logoutModalOpen = false;
                            window.location.href = config.pageUrl;
                        } else {
                            this.logoutError = data.message || 'تعذر تسجيل الخروج من سيرفر الواتساب حالياً.';
                        }
                    } catch (e) {
                        this.logoutError = 'تعذر الاتصال بالخادم أثناء محاولة تسجيل الخروج.';
                    } finally {
                        state.loggingOut = false;
                    }
                }
            };
        }
    </script>
@endsection
