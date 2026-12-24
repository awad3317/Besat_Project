<div dir="rtl" class="wal-stack">
    {{-- 1. شريط الإحصائيات (KPIs) — يعمل كفلاتر سريعة على نفس النطاق الزمني --}}
    @php
        $stats = $this->stats;
    @endphp
    <div class="wal-kpi-grid" data-testid="wal-kpi-grid">
        {{-- إجمالي المحاولات --}}
        <button type="button"
                wire:click="applyQuickFilter('total')"
                class="wal-kpi-card {{ $activeKpi === 'total' ? 'is-active' : '' }}">
            <div class="wal-kpi-icon is-brand">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h18M3 12h18M3 17h18" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">إجمالي المحاولات</span>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['total']) }}</div>
            </div>
        </button>

        {{-- تم الإرسال + نسبة النجاح % --}}
        <button type="button"
                wire:click="applyQuickFilter('sent')"
                class="wal-kpi-card {{ $activeKpi === 'sent' ? 'is-active' : '' }}">
            <div class="flex justify-between items-center w-full">
                <div class="wal-kpi-icon is-success">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <span class="wal-badge wal-badge-sent" dir="ltr">{{ number_format($stats['success_rate'], 1) }}%</span>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">تم الإرسال</span>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['sent']) }}</div>
            </div>
        </button>

        {{-- فشل الإرسال --}}
        <button type="button"
                wire:click="applyQuickFilter('failed')"
                class="wal-kpi-card {{ $activeKpi === 'failed' ? 'is-active' : '' }}">
            <div class="wal-kpi-icon is-danger">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">فشل الإرسال</span>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['failed']) }}</div>
            </div>
        </button>

        {{-- دخلوا بدون تحقق (مميز بلون تحذيري بارز) --}}
        <button type="button"
                wire:click="applyQuickFilter('bypassed')"
                data-testid="kpi-bypassed"
                class="wal-kpi-card is-warning {{ $activeKpi === 'bypassed' ? 'is-active' : '' }}">
            <div class="wal-kpi-icon is-danger">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs font-bold wal-bypass-label">دخلوا بدون تحقق</span>
                <div class="mt-1 text-xl font-extrabold wal-bypass-value">{{ number_format($stats['bypassed']) }}</div>
            </div>
        </button>

        {{-- تحققوا بـ OTP --}}
        <button type="button"
                wire:click="applyQuickFilter('verified')"
                class="wal-kpi-card {{ $activeKpi === 'verified' ? 'is-active' : '' }}">
            <div class="wal-kpi-icon is-success">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">تحققوا بـ OTP</span>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['verified']) }}</div>
            </div>
        </button>

        {{-- أرقام غير مسجّلة في واتساب --}}
        <button type="button"
                wire:click="applyQuickFilter('not_registered')"
                class="wal-kpi-card {{ $activeKpi === 'not_registered' ? 'is-active' : '' }}">
            <div class="wal-kpi-icon is-amber">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">غير مسجّلة في واتساب</span>
                <div class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ number_format($stats['not_registered']) }}</div>
            </div>
        </button>
    </div>

    {{-- 2. لوحة الفلاتر --}}
    <div class="wal-panel p-4 sm:p-5">
        <div class="flex flex-wrap gap-2 justify-between items-center pb-3 mb-4 border-b border-gray-100 dark:border-gray-800">
            <div class="flex flex-wrap gap-2 items-center">
                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">النطاق الزمني:</span>
                <button type="button" wire:click="setDatePreset('today')" class="wal-preset-btn {{ $datePreset === 'today' ? 'is-active' : '' }}">اليوم</button>
                <button type="button" wire:click="setDatePreset('7d')" class="wal-preset-btn {{ $datePreset === '7d' ? 'is-active' : '' }}">آخر 7 أيام</button>
                <button type="button" wire:click="setDatePreset('30d')" class="wal-preset-btn {{ $datePreset === '30d' ? 'is-active' : '' }}">آخر 30 يوماً</button>
                <button type="button" wire:click="setDatePreset('all')" class="wal-preset-btn {{ $datePreset === 'all' ? 'is-active' : '' }}">الكل</button>
            </div>

            <div class="flex gap-2 items-center">
                <div wire:loading class="text-xs font-semibold" style="color: #dc6803;">جاري التحديث...</div>
                <button type="button" wire:click="resetFilters" class="wal-reset-btn">
                    إعادة ضبط الفلاتر
                </button>
            </div>
        </div>

        <div class="wal-filters-grid">
            {{-- بحث نصي --}}
            <div class="wal-search-col">
                <label class="wal-label">بحث (رقم الهاتف، IP، Correlation ID، اسم المستخدم/السائق)</label>
                <input type="text"
                       wire:model.live.debounce.300ms="search"
                       placeholder="مثال: 967771234567 أو IP أو اسم العميل..."
                       class="wal-input" />
            </div>

            {{-- من تاريخ --}}
            <div>
                <label class="wal-label">من تاريخ</label>
                <input type="date" wire:model.live="dateFrom" class="wal-input" dir="ltr" />
            </div>

            {{-- إلى تاريخ --}}
            <div>
                <label class="wal-label">إلى تاريخ</label>
                <input type="date" wire:model.live="dateTo" class="wal-input" dir="ltr" />
            </div>

            {{-- نتيجة التحقق --}}
            <div>
                <label class="wal-label">نتيجة التحقق</label>
                <select wire:model.live="authOutcome" class="wal-select">
                    <option value="all">الكل</option>
                    <option value="bypassed_without_otp">دخل بدون تحقق</option>
                    <option value="verified_with_otp">تحقق بـ OTP</option>
                    <option value="pending">معلّق</option>
                    <option value="not_applicable">غير منطبق</option>
                </select>
            </div>

            {{-- الغرض --}}
            <div>
                <label class="wal-label">الغرض</label>
                <select wire:model.live="purpose" class="wal-select">
                    <option value="all">الكل</option>
                    <option value="otp_register">تسجيل حساب جديد</option>
                    <option value="otp_login">تسجيل دخول</option>
                    <option value="otp_resend">إعادة إرسال رمز</option>
                    <option value="otp_forgot_password">استعادة كلمة المرور</option>
                    <option value="notification">إشعار نظام</option>
                </select>
            </div>

            {{-- حالة الإرسال --}}
            <div>
                <label class="wal-label">حالة الإرسال</label>
                <select wire:model.live="status" class="wal-select">
                    <option value="all">الكل</option>
                    <option value="sent">تم الإرسال</option>
                    <option value="failed">فشل الإرسال</option>
                </select>
            </div>

            {{-- كود الخطأ --}}
            <div>
                <label class="wal-label">كود الخطأ</label>
                <select wire:model.live="errorCode" class="wal-select">
                    <option value="all">الكل</option>
                    <option value="not_registered">غير مسجّل في واتساب</option>
                    <option value="error_463">تقييد واتساب (463)</option>
                    <option value="device_jid_missing">الجلسة مفصولة (JID)</option>
                    <option value="timeout">انتهاء المهلة (Timeout)</option>
                    <option value="connection_refused">تعذر الاتصال بالسيرفر</option>
                    <option value="bad_request_400">طلب غير صالح (400)</option>
                    <option value="no_active_instance">لا توجد نسخة متصلة</option>
                    <option value="otp_disabled">OTP معطّل بالإعدادات</option>
                    <option value="other">خطأ آخر</option>
                </select>
            </div>

            {{-- المرسِل / المزوّد --}}
            <div>
                <label class="wal-label">المرسِل / المزوّد</label>
                <select wire:model.live="senderFilter" class="wal-select">
                    <option value="all">الكل</option>
                    @foreach ($this->instances as $inst)
                        <option value="instance:{{ $inst->id }}">
                            {{ $inst->label ?: $inst->name }} ({{ $inst->name }})
                        </option>
                    @endforeach
                    <option value="meta">Meta Cloud API</option>
                    <option value="evolution_legacy">Evolution (Legacy .env)</option>
                    <option value="none">بدون مزوّد</option>
                </select>
            </div>

            {{-- نوع المستخدم --}}
            <div>
                <label class="wal-label">نوع المستخدم</label>
                <select wire:model.live="userType" class="wal-select">
                    <option value="all">الكل</option>
                    <option value="user">عميل</option>
                    <option value="driver">سائق</option>
                    <option value="admin">مشرف</option>
                </select>
            </div>

            {{-- عدد السجلات في الصفحة --}}
            <div>
                <label class="wal-label">عدد السجلات بالصفحة</label>
                <select wire:model.live="perPage" class="wal-select">
                    <option value="25">25 سجل</option>
                    <option value="50">50 سجل</option>
                    <option value="100">100 سجل</option>
                </select>
            </div>
        </div>
    </div>

    {{-- 3. الجدول كثيف البيانات (Data-Dense Table) --}}
    <div class="wal-panel overflow-hidden">
        <div class="flex flex-wrap gap-2 justify-between items-center px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
            <div>
                <h2 class="text-base font-bold text-gray-800 dark:text-white/90">سجلات محاولات رسائل الواتساب</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    @if ($logs->total() > 0)
                        عرض {{ $logs->firstItem() }} – {{ $logs->lastItem() }} من أصل {{ number_format($logs->total()) }} سجل
                    @else
                        لا توجد سجلات مطابقة للفلاتر الحالية
                    @endif
                </p>
            </div>
            <span class="wal-badge wal-badge-neutral">الاحتفاظ التلقائي: 90 يوماً</span>
        </div>

        <div class="overflow-x-auto max-w-full">
            <table class="wal-table">
                <thead>
                    <tr>
                        <th>الوقت</th>
                        <th>المستلم / الحساب</th>
                        <th>الغرض</th>
                        <th>النسخة المرسِلة / المزوّد</th>
                        <th>حالة الإرسال</th>
                        <th>نتيجة الدخول</th>
                        <th>كود الخطأ</th>
                        <th style="text-align: center;">التفاصيل</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $accountKey = ($log->user_type && $log->user_id) ? "{$log->user_type}:{$log->user_id}" : null;
                            $account = $accountKey ? ($accountMap[$accountKey] ?? null) : null;
                            $instanceLabel = $log->whatsappInstance?->label ?: ($log->whatsappInstance?->name ?: ($log->sender_name ?: '—'));
                            $isBypassed = $log->auth_outcome === \App\Models\WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP;
                        @endphp
                        <tr wire:key="wa-log-row-{{ $log->id }}" class="{{ $isBypassed ? 'is-bypass-row' : '' }}">
                            {{-- الوقت --}}
                            <td style="white-space: nowrap;">
                                <div class="font-semibold text-gray-800 dark:text-white/90" dir="ltr">
                                    {{ $log->created_at?->format('Y-m-d') }}
                                </div>
                                <div class="text-xs text-gray-500 dark:text-gray-400" dir="ltr">
                                    {{ $log->created_at?->format('h:i:s A') }}
                                </div>
                            </td>

                            {{-- المستلم واسم الحساب --}}
                            <td>
                                <div class="font-bold text-gray-900 dark:text-white" dir="ltr" style="text-align: right;">
                                    {{ $log->recipient_phone ?: '—' }}
                                </div>
                                @if ($log->raw_recipient_phone && $log->raw_recipient_phone !== $log->recipient_phone)
                                    <div class="text-[11px] text-gray-400" dir="ltr" style="text-align: right;">
                                        خام: {{ $log->raw_recipient_phone }}
                                    </div>
                                @endif
                                <div class="flex flex-wrap gap-1.5 items-center mt-0.5">
                                    @if ($account)
                                        <a href="{{ $account['url'] }}" class="wal-profile-link text-xs font-medium text-gray-600 dark:text-gray-300">
                                            {{ $account['name'] }}
                                        </a>
                                    @elseif ($log->user_id)
                                        <span class="text-xs text-gray-500 dark:text-gray-400">#{{ $log->user_id }}</span>
                                    @endif
                                    @if ($log->user_type)
                                        <span class="wal-badge wal-badge-neutral" style="font-size: 0.63rem; padding: 0.08rem 0.4rem;">
                                            {{ $this->userTypeLabel($log->user_type) }}
                                        </span>
                                    @endif
                                </div>
                            </td>

                            {{-- الغرض --}}
                            <td style="white-space: nowrap;">
                                <span class="font-medium text-gray-700 dark:text-gray-300">
                                    {{ $this->purposeLabel($log->purpose) }}
                                </span>
                            </td>

                            {{-- النسخة المرسِلة والمزوّد --}}
                            <td>
                                <div class="font-semibold text-gray-800 dark:text-white/90" style="max-width: 170px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="{{ $instanceLabel }}">
                                    {{ $instanceLabel }}
                                </div>
                                <div class="mt-0.5 flex gap-1.5 items-center">
                                    <span class="wal-badge wal-badge-info" style="font-size: 0.63rem; padding: 0.08rem 0.45rem;">
                                        {{ $this->providerLabel($log->provider) }}
                                    </span>
                                </div>
                            </td>

                            {{-- حالة الإرسال + HTTP + زمن الاستجابة --}}
                            <td style="white-space: nowrap;">
                                @if ($log->status === \App\Models\WhatsAppMessageLog::STATUS_SENT)
                                    <span class="wal-badge wal-badge-sent">تم الإرسال</span>
                                @else
                                    <span class="wal-badge wal-badge-failed">فشل</span>
                                @endif
                                <div class="mt-1 flex gap-2 items-center text-[11px] text-gray-500 dark:text-gray-400" dir="ltr" style="justify-content: flex-end;">
                                    @if ($log->http_status)
                                        <span>HTTP {{ $log->http_status }}</span>
                                    @endif
                                    @if (! is_null($log->duration_ms))
                                        <span>{{ number_format($log->duration_ms) }} ms</span>
                                    @endif
                                </div>
                            </td>

                            {{-- نتيجة الدخول --}}
                            <td style="white-space: nowrap;">
                                @if ($log->auth_outcome === \App\Models\WhatsAppMessageLog::OUTCOME_VERIFIED_WITH_OTP)
                                    <span class="wal-badge wal-badge-verified">تحقق بـ OTP</span>
                                @elseif ($log->auth_outcome === \App\Models\WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP)
                                    <span class="wal-badge wal-badge-bypassed">دخل بدون تحقق</span>
                                @elseif ($log->auth_outcome === \App\Models\WhatsAppMessageLog::OUTCOME_PENDING)
                                    <span class="wal-badge wal-badge-pending">معلّق</span>
                                @else
                                    <span class="wal-badge wal-badge-neutral">غير منطبق</span>
                                @endif
                            </td>

                            {{-- كود الخطأ بالعربية --}}
                            <td style="white-space: nowrap;">
                                @if ($log->error_code)
                                    <span class="wal-badge {{ $log->error_code === \App\Models\WhatsAppMessageLog::ERROR_NOT_REGISTERED ? 'wal-badge-pending' : 'wal-badge-failed' }}">
                                        {{ $this->errorCodeLabel($log->error_code) }}
                                    </span>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>

                            {{-- زر التفاصيل --}}
                            <td style="text-align: center; white-space: nowrap;">
                                <button type="button"
                                        wire:click="openDetails({{ $log->id }})"
                                        class="wal-detail-btn">
                                    التفاصيل
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500 dark:text-gray-400">
                                لا توجد سجلات رسائل واتساب مطابقة لخيارات البحث والفلترة الحالية.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- التصفح --}}
        @if ($logs->hasPages())
            {{ $logs->links() }}
        @endif
    </div>

    {{-- 4. نافذة التفاصيل (Modal) --}}
    @if ($detailsModalOpen && $selectedLog)
        @php
            $selAccountKey = ($selectedLog->user_type && $selectedLog->user_id) ? "{$selectedLog->user_type}:{$selectedLog->user_id}" : null;
            $selAccount = $selAccountKey ? ($accountMap[$selAccountKey] ?? null) : null;
        @endphp
        <div class="fixed inset-0 z-99999 flex items-center justify-center p-4"
             x-data="{ copied: false }"
             @keydown.escape.window="$wire.closeDetails()">
            <div wire:click="closeDetails" class="wal-modal-backdrop fixed inset-0"></div>

            <div class="wal-modal-box relative w-full max-w-4xl overflow-hidden" style="z-index: 10;">
                {{-- Header --}}
                <div class="flex flex-wrap gap-3 justify-between items-center px-5 py-4 border-b border-gray-200 dark:border-gray-800">
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">
                            تفاصيل سجل الواتساب #{{ $selectedLog->id }}
                        </h3>
                        <div class="mt-1 flex flex-wrap gap-2 items-center text-xs text-gray-500 dark:text-gray-400">
                            <span>Correlation ID:</span>
                            <code dir="ltr" class="px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-gray-800 dark:text-gray-200">{{ $selectedLog->correlation_id }}</code>
                            <button type="button"
                                    @click="navigator.clipboard?.writeText(@js($selectedLog->correlation_id)); copied = true; setTimeout(() => copied = false, 2000)"
                                    class="wal-detail-btn" style="padding: 0.15rem 0.5rem; font-size: 0.68rem;">
                                <span x-text="copied ? 'تم النسخ ✓' : 'نسخ'">نسخ</span>
                            </button>
                        </div>
                    </div>

                    <button type="button" wire:click="closeDetails" class="wal-detail-btn">
                        إغلاق ✕
                    </button>
                </div>

                {{-- Body --}}
                <div class="p-5 overflow-y-auto wal-stack" style="flex: 1;">
                    {{-- البيانات الأساسية --}}
                    <div class="wal-filters-grid">
                        <div class="wal-meta-box">
                            <div class="wal-label">الرقم المنظّف</div>
                            <div class="text-sm font-bold text-gray-900 dark:text-white" dir="ltr" style="text-align: right;">
                                {{ $selectedLog->recipient_phone ?: '—' }}
                            </div>
                        </div>
                        <div class="wal-meta-box">
                            <div class="wal-label">الرقم الخام</div>
                            <div class="text-sm font-semibold text-gray-700 dark:text-gray-300" dir="ltr" style="text-align: right;">
                                {{ $selectedLog->raw_recipient_phone ?: 'مطابق للمنظّف' }}
                            </div>
                        </div>
                        <div class="wal-meta-box">
                            <div class="wal-label">عنوان IP</div>
                            <div class="text-sm font-semibold text-gray-800 dark:text-gray-200" dir="ltr" style="text-align: right;">
                                {{ $selectedLog->ip_address ?: '—' }}
                            </div>
                        </div>
                        <div class="wal-meta-box">
                            <div class="wal-label">معرّف الجهاز (Device ID)</div>
                            <div class="text-xs font-semibold text-gray-800 dark:text-gray-200 break-all" dir="ltr" style="text-align: right;">
                                {{ $selectedLog->device_id ?: '—' }}
                            </div>
                        </div>
                        <div class="wal-meta-box">
                            <div class="wal-label">الحساب / النوع</div>
                            <div class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                @if ($selAccount)
                                    <a href="{{ $selAccount['url'] }}" class="wal-profile-link">{{ $selAccount['name'] }}</a>
                                @elseif ($selectedLog->user_id)
                                    #{{ $selectedLog->user_id }}
                                @else
                                    —
                                @endif
                                ({{ $this->userTypeLabel($selectedLog->user_type) }})
                            </div>
                        </div>
                        <div class="wal-meta-box">
                            <div class="wal-label">وقت التحقق / التجاوز</div>
                            <div class="text-xs font-semibold text-gray-800 dark:text-gray-200" dir="ltr" style="text-align: right;">
                                {{ $selectedLog->verified_at ? $selectedLog->verified_at->format('Y-m-d h:i:s A') : '—' }}
                            </div>
                        </div>
                        <div class="wal-meta-box">
                            <div class="wal-label">الغرض / نتيجة الدخول</div>
                            <div class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                {{ $this->purposeLabel($selectedLog->purpose) }} — {{ $this->authOutcomeLabel($selectedLog->auth_outcome) }}
                            </div>
                        </div>
                        <div class="wal-meta-box">
                            <div class="wal-label">HTTP / زمن الاستجابة</div>
                            <div class="text-xs font-bold text-gray-800 dark:text-gray-200" dir="ltr" style="text-align: right;">
                                {{ $selectedLog->http_status ? 'HTTP ' . $selectedLog->http_status : 'HTTP —' }}
                                / {{ ! is_null($selectedLog->duration_ms) ? number_format($selectedLog->duration_ms) . ' ms' : '—' }}
                            </div>
                        </div>
                    </div>

                    {{-- نص الرسالة --}}
                    <div>
                        <div class="wal-label">نص الرسالة (message_body)</div>
                        <div class="wal-meta-box text-xs leading-relaxed text-gray-800 dark:text-gray-200" style="white-space: pre-wrap;">{{ $selectedLog->message_body ?: 'لا يوجد نص مسجّل' }}</div>
                    </div>

                    {{-- رسالة الخطأ الكاملة --}}
                    @if ($selectedLog->error_message)
                        <div>
                            <div class="wal-label" style="color: #b42318;">رسالة الخطأ الكاملة ({{ $this->errorCodeLabel($selectedLog->error_code) }})</div>
                            <pre class="wal-code-block" dir="ltr" style="border-color: rgba(240, 68, 56, 0.45); color: #fda29b;">{{ $selectedLog->error_message }}</pre>
                        </div>
                    @endif

                    {{-- سلسلة المحاولات المرتبطة بنفس correlation_id --}}
                    <div>
                        <div class="wal-label">
                            سلسلة المحاولات لنفس الطلب ({{ $correlationChain->count() }} محاولة مرتبطة بـ correlation_id)
                        </div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            @foreach ($correlationChain as $step)
                                <div class="wal-chain-item {{ $step->id === $selectedLog->id ? 'is-current' : '' }}">
                                    <div class="flex flex-wrap gap-2 justify-between items-center text-xs">
                                        <div class="flex flex-wrap gap-2 items-center">
                                            <span class="font-bold text-gray-800 dark:text-white">#{{ $step->id }}</span>
                                            <span class="wal-badge wal-badge-info">{{ $this->providerLabel($step->provider) }}</span>
                                            <span class="font-semibold text-gray-700 dark:text-gray-300">
                                                {{ $step->whatsappInstance?->label ?: ($step->whatsappInstance?->name ?: ($step->sender_name ?: '—')) }}
                                            </span>
                                            @if ($step->status === \App\Models\WhatsAppMessageLog::STATUS_SENT)
                                                <span class="wal-badge wal-badge-sent">تم الإرسال</span>
                                            @else
                                                <span class="wal-badge wal-badge-failed">فشل</span>
                                            @endif
                                            @if ($step->error_code)
                                                <span class="wal-badge wal-badge-pending">{{ $this->errorCodeLabel($step->error_code) }}</span>
                                            @endif
                                        </div>

                                        <div class="flex gap-2 items-center text-[11px] text-gray-500 dark:text-gray-400" dir="ltr">
                                            @if ($step->http_status)<span>HTTP {{ $step->http_status }}</span>@endif
                                            @if (! is_null($step->duration_ms))<span>{{ number_format($step->duration_ms) }} ms</span>@endif
                                            <span>{{ $step->created_at?->format('H:i:s') }}</span>
                                            @if ($step->id !== $selectedLog->id)
                                                <button type="button" wire:click="openDetails({{ $step->id }})" class="wal-detail-btn" style="padding: 0.1rem 0.45rem; font-size: 0.68rem;">
                                                    عرض
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Request URL --}}
                    @if ($selectedLog->request_url)
                        <div>
                            <div class="wal-label">Request URL</div>
                            <pre class="wal-code-block" dir="ltr" style="max-height: 70px;">{{ $selectedLog->request_url }}</pre>
                        </div>
                    @endif

                    {{-- Request Payload --}}
                    <div>
                        <div class="wal-label">Request Payload (JSON)</div>
                        <pre class="wal-code-block" dir="ltr">{{ $formattedRequestPayload ?? 'null' }}</pre>
                    </div>

                    {{-- Response Payload --}}
                    <div>
                        <div class="wal-label">Response Payload (JSON)</div>
                        <pre class="wal-code-block" dir="ltr">{{ $formattedResponsePayload ?? 'null' }}</pre>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
