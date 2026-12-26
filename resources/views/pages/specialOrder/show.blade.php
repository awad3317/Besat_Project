@extends('layouts.app')
@section('title', 'تفاصيل حجز الخدمة #' . $order->id)
@section('Breadcrumb', 'تفاصيل الحجز' )

@section('addButton')
  <x-modals.success-modal />
  <x-modals.error-modal />
  <x-modals.delete-modal />
@endsection

@section('content')
@php
    $details = is_array($order->service_details) ? $order->service_details : [];
@endphp
<div class="mx-auto max-w-(--breakpoint-2xl) space-y-6" dir="rtl">

    {{-- بطاقات النظرة العامة العلوية --}}
    <div class="flex flex-col flex-wrap gap-4 mb-4 sm:flex-row md:gap-6">
        {{-- حالة الحجز --}}
        <div class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
            <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                <svg width="24" height="24" fill="none" stroke="#dc6803" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">حالة الحجز</span>
                <div class="mt-1.5 flex items-center gap-2 flex-wrap">
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-sm font-medium {{ $order->status_class }}">
                        {{ $order->status_text }}
                    </span>
                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $order->payment_status_class }}">
                        {{ $order->payment_status_text }}
                    </span>
                </div>
            </div>
        </div>

        {{-- نوع الخدمة --}}
        <div class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
            <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                <svg width="24" height="24" fill="none" stroke="#dc6803" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">نوع الخدمة</span>
                <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                    {{ $order->service_type_text }}
                </h4>
            </div>
        </div>

        {{-- تاريخ الحجز --}}
        <div
            class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
            <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                <svg fill="#dc6803" width="24" height="24" viewBox="0 0 24 24"
                    xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zm0-12H5V6h14v2zm-7 5h5v5h-5v-5z" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">تاريخ الحجز</span>
                <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                    @if ($order->created_at)
                        <span class="block">{{ $order->created_at->format('Y-m-d') }}</span>
                        <span class="block text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $order->created_at->format('h:i') }}
                            {{ $order->created_at->format('A') == 'AM' ? 'صباحاً' : 'مساءً' }}
                        </span>
                    @else
                        <span class="block">—</span>
                    @endif
                </h4>
            </div>
        </div>

        {{-- السعر الإجمالي --}}
        <div class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
            <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                <svg width="24" height="24" fill="none" stroke="#dc6803" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="mt-3 w-full">
                <span class="text-xs text-gray-500 dark:text-gray-400">السعر الإجمالي</span>
                <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                    {{ $order->total_price !== null ? number_format($order->total_price) . ' ' . config('app.currency_symbol', 'ر.ي') : 'لم يحدد' }}
                </h4>
            </div>
        </div>
    </div>

    {{-- المحتوى الرئيسي --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        {{-- العمود الأيمن (معلومات الرحلة، المسار، العميل، وتفاصيل الخدمة) --}}
        <div class="lg:col-span-2 space-y-6">

            {{-- بطاقة المسار والعنوان --}}
            <div class="rounded-2xl border border-gray-100 bg-white p-6 dark:border-gray-800 dark:bg-gray-900 shadow-sm">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100 dark:border-gray-800">
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            حجز خدمة: {{ $order->service_type_text }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">تفاصيل المسار ونقاط التوقف</p>
                    </div>
                </div>

                <div class="space-y-4">
                    {{-- نقطة الانطلاق --}}
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-500/15 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                        </div>
                        <div>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">نقطة الانطلاق</span>
                            <p class="font-semibold text-gray-800 dark:text-gray-200 text-sm mt-0.5">
                                {{ $order->start_address ?: 'غير محدد' }}
                            </p>
                        </div>
                    </div>

                    {{-- نقاط التوقف إن وجدت --}}
                    @if ($order->stops && $order->stops->count() > 0)
                        <div class="pr-4 border-r-2 border-dashed border-gray-200 dark:border-gray-700 mr-4 space-y-3">
                            @foreach ($order->stops as $stop)
                                <div class="flex items-start gap-2.5">
                                    <span class="inline-flex items-center justify-center w-5 h-5 rounded-full text-[11px] font-bold bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400 shrink-0 mt-0.5">
                                        {{ $stop->stop_order }}
                                    </span>
                                    <div>
                                        <span class="block text-[11px] text-gray-400">نقطة توقف #{{ $stop->stop_order }}</span>
                                        <p class="text-xs font-medium text-gray-700 dark:text-gray-300">
                                            {{ $stop->address_name }}
                                        </p>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    {{-- نقطة الوصول --}}
                    <div class="flex items-start gap-3">
                        <div class="w-8 h-8 rounded-full bg-red-50 text-red-600 dark:bg-red-500/15 flex items-center justify-center shrink-0 mt-0.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                            </svg>
                        </div>
                        <div>
                            <span class="block text-xs text-gray-500 dark:text-gray-400">نقطة الوصول</span>
                            <p class="font-semibold text-gray-800 dark:text-gray-200 text-sm mt-0.5">
                                {{ $order->end_address ?: 'غير محدد' }}
                            </p>
                        </div>
                    </div>
                </div>

                @if ($order->notes)
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-800">
                        <span class="block text-xs font-semibold text-gray-500 dark:text-gray-400 mb-1">الملاحظات:</span>
                        <p class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-800/60 p-3 rounded-xl leading-relaxed">
                            {{ $order->notes }}
                        </p>
                    </div>
                @endif

                @if (!empty($details['cancellation_reason']))
                    <div class="mt-4 p-3 rounded-xl bg-error-50 dark:bg-error-500/15 border border-error-200 dark:border-error-500/30">
                        <span class="block text-xs font-bold text-error-700 dark:text-error-400 mb-1">سبب الإلغاء:</span>
                        <p class="text-sm text-error-600 dark:text-error-300">
                            {{ $details['cancellation_reason'] }}
                        </p>
                    </div>
                @endif
            </div>

            {{-- بطاقة العميل وتفاصيل الخدمة والمركبة --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">

                {{-- العميل --}}
                <div class="rounded-2xl border border-gray-100 bg-white p-6 dark:border-gray-800 dark:bg-gray-900 shadow-sm">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100 dark:border-gray-800">
                        <h4 class="text-base font-bold text-gray-900 dark:text-white">بيانات العميل</h4>
                        @if ($order->user_id && $order->user && !$order->user->trashed())
                            <a href="{{ route('users.show', $order->user_id) }}" class="text-xs text-brand-500 hover:underline">الملف الشخصي</a>
                        @endif
                    </div>
                    <div class="space-y-3 text-sm">
                        <div>
                            <span class="text-xs text-gray-500 dark:text-gray-400 block">اسم العميل في الحجز:</span>
                            <span class="font-bold text-gray-800 dark:text-white">
                                {{ $order->client_name ?: ($order->user?->name ?? 'غير محدد') }}
                            </span>
                        </div>
                        @if ($order->user)
                            <div>
                                <span class="text-xs text-gray-500 dark:text-gray-400 block">حساب المستخدم:</span>
                                <span class="font-medium text-gray-800 dark:text-white">
                                    {{ $order->user->name }}
                                </span>
                            </div>
                        @endif
                        <div>
                            <span class="text-xs text-gray-500 dark:text-gray-400 block">الهاتف:</span>
                            <span class="font-medium text-gray-800 dark:text-white" dir="ltr">
                                {{ $order->user?->phone ?? '—' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- تفاصيل الخدمة والمركبة --}}
                <div class="rounded-2xl border border-gray-100 bg-white p-6 dark:border-gray-800 dark:bg-gray-900 shadow-sm">
                    <div class="flex items-center justify-between pb-3 mb-4 border-b border-gray-100 dark:border-gray-800">
                        <h4 class="text-base font-bold text-gray-900 dark:text-white">تفاصيل المركبة والخدمة</h4>
                    </div>

                    <div class="space-y-2.5 text-xs text-gray-600 dark:text-gray-300">
                        <div class="flex justify-between">
                            <span>نوع المركبة:</span>
                            <span class="font-bold text-gray-800 dark:text-white">{{ $order->vehicle?->type ?? 'غير محدد' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>عدد المركبات:</span>
                            <span class="font-bold text-gray-800 dark:text-white">{{ $order->vehicles_count }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>عدد الركاب:</span>
                            <span class="font-bold text-gray-800 dark:text-white">{{ $order->passenger_count }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>التكييف:</span>
                            <span class="font-bold {{ $order->wants_ac ? 'text-blue-light-500' : 'text-gray-500' }}">
                                {{ $order->wants_ac ? 'نعم (مكيف)' : 'بدون تكييف' }}
                            </span>
                        </div>
                        @if ($order->trip_datetime)
                            <div class="flex justify-between">
                                <span>موعد الرحلة:</span>
                                <span class="font-bold text-gray-800 dark:text-white" dir="ltr">{{ $order->trip_datetime->format('Y-m-d H:i') }}</span>
                            </div>
                        @endif
                        @if ($order->duration)
                            <div class="flex justify-between">
                                <span>المدة:</span>
                                <span class="font-bold text-gray-800 dark:text-white">{{ $order->duration }}</span>
                            </div>
                        @endif
                        @if (isset($details['bags_count']))
                            <div class="flex justify-between">
                                <span>عدد الحقائب:</span>
                                <span class="font-bold text-gray-800 dark:text-white">{{ $details['bags_count'] }}</span>
                            </div>
                        @endif
                        @if (!empty($details['airport_direction']))
                            <div class="flex justify-between">
                                <span>اتجاه المطار:</span>
                                <span class="font-bold text-gray-800 dark:text-white">
                                    {{ $details['airport_direction'] === 'to_airport' ? 'التوصيل إلى المطار' : 'الاستقبال من المطار' }}
                                </span>
                            </div>
                        @endif
                        @if (!empty($details['work_or_school_name']))
                            <div class="flex justify-between">
                                <span>جهة الدوام / المدرسة:</span>
                                <span class="font-bold text-gray-800 dark:text-white">{{ $details['work_or_school_name'] }}</span>
                            </div>
                        @endif
                        @if (!empty($details['departure_time']) || !empty($details['return_time']))
                            <div class="flex justify-between">
                                <span>أوقات الذهاب والعودة:</span>
                                <span class="font-bold text-gray-800 dark:text-white" dir="ltr">
                                    {{ $details['departure_time'] ?? '—' }} / {{ $details['return_time'] ?? '—' }}
                                </span>
                            </div>
                        @endif
                        @php
                            $workDaysSchedule = $order->work_days_schedule;
                        @endphp
                        @if ($workDaysSchedule['active_count'] > 0)
                            <div class="pt-3 mt-2 border-t border-gray-100 dark:border-gray-800">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                                    <span class="inline-flex items-center gap-1.5 text-sm font-medium text-gray-700 dark:text-gray-400">
                                        <svg class="w-4 h-4 text-brand-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        <span>أيام الدوام</span>
                                    </span>
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                                        {{ $workDaysSchedule['summary'] }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap gap-2">
                                    @foreach ($workDaysSchedule['days'] as $dayItem)
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium transition {{ $dayItem['active']
                                                ? 'bg-brand-50 text-brand-500 border border-brand-500 dark:bg-brand-500/15 dark:text-brand-400'
                                                : 'bg-gray-100 text-gray-400 border border-gray-200 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-500' }}"
                                            style="{{ $dayItem['active'] ? '' : 'opacity: 0.65;' }}">
                                            @if ($dayItem['active'])
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                </svg>
                                            @endif
                                            <span>{{ $dayItem['label'] }}</span>
                                        </span>
                                    @endforeach

                                    @foreach ($workDaysSchedule['extra'] as $extraDay)
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium bg-brand-50 text-brand-500 border border-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>{{ $extraDay }}</span>
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

            </div>
        </div>

        {{-- العمود الأيسر (تفاصيل السعر والإجراءات السريعة) --}}
        <div class="lg:col-span-1 space-y-6">

            {{-- كارت الفاتورة / السعر --}}
            <div class="rounded-2xl border border-gray-100 bg-white p-6 dark:border-gray-800 dark:bg-gray-900 shadow-sm relative overflow-hidden">
                <div class="absolute inset-x-0 top-0 h-1.5 bg-brand-500"></div>

                <div class="flex items-center gap-3 pb-4 mb-4 border-b border-gray-100 dark:border-gray-800">
                    <div class="w-10 h-10 rounded-xl bg-orange-50 text-orange-500 dark:bg-gray-800 flex items-center justify-center">
                        <svg class="w-5 h-5 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                    </div>
                    <div>
                        <h4 class="font-bold text-gray-900 dark:text-white text-base">فاتورة الحجز</h4>
                        <span class="text-xs text-gray-500 dark:text-gray-400">ملخص التكلفة وحالة الدفع</span>
                    </div>
                </div>

                <div class="space-y-3 text-sm">
                    <div class="flex justify-between items-center text-gray-600 dark:text-gray-300">
                        <span>حالة الدفع:</span>
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium {{ $order->payment_status_class }}">
                            {{ $order->payment_status_text }}
                        </span>
                    </div>

                    <div class="pt-3 border-t border-dashed border-gray-200 dark:border-gray-700 flex justify-between items-center">
                        <span class="font-bold text-gray-900 dark:text-white">الإجمالي:</span>
                        <span class="text-xl font-black text-brand-500">
                            {{ $order->total_price !== null ? number_format($order->total_price) : '0' }} {{ config('app.currency_symbol', 'ر.ي') }}
                        </span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>
@endsection
