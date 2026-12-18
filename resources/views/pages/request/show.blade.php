@extends('layouts.app')
@section('title', 'تفاصيل الطلب')
@section('Breadcrumb', 'تفاصيل الطلب')
@section('addButton')
    <x-modals.success-modal />
    <x-modals.error-modal />
    <x-modals.delete-modal />
@endsection
@section('style')
    <style>
        .timeline-item {
            position: relative;
            padding-bottom: 2rem;
            padding-right: 2rem;
            border-right: 2px solid #e5e7eb;
        }

        .timeline-item:last-child {
            border-right: none;
        }

        .timeline-dot {
            position: absolute;
            right: -9px;
            top: 0;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background-color: #fff;
            border: 4px solid var(--brand-500);
        }

        .dark .timeline-dot {
            background-color: #1f2937;
            border-color: var(--brand-500);
        }

        #map {
            height: 350px;
            width: 100%;
            border-radius: 12px;
            border: 1px solid #e5e7eb;
            margin-top: 1.5rem;
        }

        .dark #map {
            border-color: #4b5563;
        }

        .request-chat-scroll {
            max-height: 460px;
            overflow-y: auto;
        }

        .request-chat-scroll::-webkit-scrollbar {
            width: 5px;
        }

        .request-chat-scroll::-webkit-scrollbar-track {
            background: transparent;
        }

        .request-chat-scroll::-webkit-scrollbar-thumb {
            background: rgba(156, 163, 175, 0.35);
            border-radius: 9999px;
        }

        .request-chat-body {
            background-color: rgba(249, 250, 251, 0.5);
            direction: rtl;
        }

        .dark .request-chat-body {
            background-color: rgba(16, 24, 40, 0.4);
        }

        .request-chat-row-right {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            width: 100%;
        }

        .request-chat-row-left {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            width: 100%;
        }

        .request-chat-bubble {
            max-width: 85%;
            line-height: 1.65;
            word-break: break-word;
            overflow-wrap: anywhere;
        }

        @media (min-width: 640px) {
            .request-chat-bubble {
                max-width: 75%;
            }
        }

        .request-chat-image {
            max-height: 240px;
            max-width: 100%;
            object-fit: cover;
            border-radius: 0.5rem;
        }

        .request-chat-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 9999px;
            flex-shrink: 0;
        }

        .request-chat-time {
            font-size: 11px;
        }

        .request-chat-badge-sm {
            font-size: 10px;
            padding: 2px 6px;
        }

        .request-chat-empty {
            padding: 2.5rem 1rem;
        }

        /* اليسار: السائق (أو ممثل الخدمة) بنفس اللون البرتقالي لمحادثة خدمة العملاء */
        .request-chat-bubble-left {
            background-color: #dc6803;
            color: #ffffff;
            border-radius: 0.25rem 1rem 1rem 1rem;
            box-shadow: 0 4px 6px -1px rgba(220, 104, 3, 0.2), 0 2px 4px -2px rgba(220, 104, 3, 0.15);
        }

        /* اليمين: العميل بنفس لون فقاعة العميل في محادثة خدمة العملاء */
        .request-chat-bubble-right {
            background-color: #ffffff;
            color: #1d2939;
            border: 1px solid #f2f4f7;
            border-radius: 1rem 0.25rem 1rem 1rem;
            box-shadow: 0 1px 2px 0 rgba(16, 24, 40, 0.05);
        }

        .dark .request-chat-bubble-right {
            background-color: #1d2939;
            color: #ffffff;
            border-color: #344054;
        }

        .request-chat-divider-pill {
            background-color: #ffffff;
            color: #667085;
            border: 1px solid #e4e7ec;
        }

        .dark .request-chat-divider-pill {
            background-color: #1d2939;
            color: #98a2b3;
            border-color: #344054;
        }

        .request-chat-driver-change {
            background-color: #fffaeb;
            color: #dc6803;
            border: 1px solid #fedf89;
        }

        .dark .request-chat-driver-change {
            background-color: rgba(220, 104, 3, 0.15);
            color: #fdb022;
            border-color: rgba(220, 104, 3, 0.3);
        }
    </style>
@endsection

@section('content')

    <div class="mx-auto max-w-(--breakpoint-2xl) space-y-6">

        <!-- Stats Overview -->

        <div class="flex flex-col flex-wrap gap-4 mb-4 sm:flex-row md:gap-6">
            <!-- Status Card -->
            <div
                class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
                <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                    @if ($request->status == 'completed')
                        <svg width="24" height="24" viewBox="0 0 1024 1024" fill="#dc6803" class="icon" version="1.1"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M824.8 1003.2H203.2c-12.8 0-25.6-2.4-37.6-7.2-11.2-4.8-21.6-12-30.4-20.8-8.8-8.8-16-19.2-20.8-30.4-4.8-12-7.2-24-7.2-37.6V260c0-12.8 2.4-25.6 7.2-37.6 4.8-11.2 12-21.6 20.8-30.4 8.8-8.8 19.2-16 30.4-20.8 12-4.8 24-7.2 37.6-7.2h94.4v48H203.2c-26.4 0-48 21.6-48 48v647.2c0 26.4 21.6 48 48 48h621.6c26.4 0 48-21.6 48-48V260c0-26.4-21.6-48-48-48H730.4v-48H824c12.8 0 25.6 2.4 37.6 7.2 11.2 4.8 21.6 12 30.4 20.8 8.8 8.8 16 19.2 20.8 30.4 4.8 12 7.2 24 7.2 37.6v647.2c0 12.8-2.4 25.6-7.2 37.6-4.8 11.2-12 21.6-20.8 30.4-8.8 8.8-19.2 16-30.4 20.8-11.2 4.8-24 7.2-36.8 7.2z">
                            </path>
                            <path
                                d="M752.8 308H274.4V152.8c0-32.8 26.4-60 60-60h61.6c22.4-44 67.2-72.8 117.6-72.8 50.4 0 95.2 28.8 117.6 72.8h61.6c32.8 0 60 26.4 60 60v155.2m-430.4-48h382.4V152.8c0-6.4-5.6-12-12-12H598.4l-5.6-16c-12-33.6-43.2-56-79.2-56s-67.2 22.4-79.2 56l-5.6 16H334.4c-6.4 0-12 5.6-12 12v107.2zM432.8 792c-6.4 0-12-2.4-16.8-7.2L252.8 621.6c-4.8-4.8-7.2-10.4-7.2-16.8s2.4-12 7.2-16.8c4.8-4.8 10.4-7.2 16.8-7.2s12 2.4 16.8 7.2L418.4 720c4 4 8.8 5.6 13.6 5.6s10.4-1.6 13.6-5.6l295.2-295.2c4.8-4.8 10.4-7.2 16.8-7.2s12 2.4 16.8 7.2c9.6 9.6 9.6 24 0 33.6L449.6 784.8c-4.8 4-11.2 7.2-16.8 7.2z">
                            </path>
                        </svg>
                    @elseif($request->status == 'cancelled')
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#dc6803"
                            stroke-width="2">
                            <circle cx="12" cy="12" r="9"></circle>
                            <line x1="5.64" y1="5.64" x2="18.36" y2="18.36"></line>
                        </svg>
                    @else
                        <svg fill="#dc6803" width="24" height="24" version="1.1" viewBox="0 0 24 24"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M11.7,2c-0.1,0-0.1,0-0.2,0c0,0,0,0-0.1,0v0c-0.2,0-0.3,0-0.5,0l0.2,2c0.4,0,0.9,0,1.3,0c4,0.3,7.3,3.5,7.5,7.6 c0.2,4.4-3.2,8.2-7.6,8.4c0,0-0.1,0-0.2,0c-0.3,0-0.7,0-1,0L11,22c0.4,0,0.8,0,1.3,0c0.1,0,0.3,0,0.4,0v0c5.4-0.4,9.5-5,9.3-10.4 c-0.2-5.1-4.3-9.1-9.3-9.5v0c0,0,0,0,0,0c-0.2,0-0.3,0-0.5,0C12,2,11.9,2,11.7,2z M8.2,2.7C7.7,3,7.2,3.2,6.7,3.5l1.1,1.7 C8.1,5,8.5,4.8,8.9,4.6L8.2,2.7z M4.5,5.4c-0.4,0.4-0.7,0.9-1,1.3l1.7,1C5.4,7.4,5.7,7.1,6,6.7L4.5,5.4z M15.4,8.4l-4.6,5.2 l-2.7-2.1L7,13.2l4.2,3.2l5.8-6.6L15.4,8.4z M2.4,9c-0.2,0.5-0.3,1.1-0.3,1.6l2,0.3c0.1-0.4,0.1-0.9,0.3-1.3L2.4,9z M4.1,13l-2,0.2 c0,0.1,0,0.2,0,0.3c0.1,0.4,0.2,0.9,0.3,1.3l1.9-0.6c-0.1-0.3-0.2-0.7-0.2-1.1L4.1,13z M5.2,16.2l-1.7,1.1c0.3,0.5,0.6,0.9,1,1.3 L6,17.3C5.7,16.9,5.4,16.6,5.2,16.2z M7.8,18.8l-1.1,1.7c0.5,0.3,1,0.5,1.5,0.8l0.8-1.8C8.5,19.2,8.1,19,7.8,18.8z">
                            </path>
                        </svg>
                    @endif
                </div>
                <div class="mt-3 w-full">
                    <span class="text-xs text-gray-500 dark:text-gray-400">حالة الطلب</span>
                    <div class="mt-1">
                        <span
                            class="{{ $request->status_class }} inline-flex rounded-full px-2.5 py-0.5 text-sm font-medium">
                            {{ $request->status_text }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Date Card -->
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
                    <span class="text-xs text-gray-500 dark:text-gray-400">تاريخ الطلب</span>
                    <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                        <span class="block">{{ $request->created_at->format('Y-m-d') }}</span>
                        <span class="block text-sm font-medium text-gray-500 dark:text-gray-400">
                            {{ $request->created_at->format('h:i') }}
                            {{ $request->created_at->format('A') == 'AM' ? 'صباحاً' : 'مساءً' }}
                        </span>
                    </h4>
                </div>
            </div>

            <!-- Trip Time Card -->
            <div
                class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
                <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg fill="#dc6803" width="24" height="24" viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z" />
                    </svg>
                </div>
                <div class="mt-3 w-full">
                    <span class="text-xs text-gray-500 dark:text-gray-400">وقت الرحلة</span>
                    <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                        @if ($request->trip_datetime)
                            <span class="block">{{ $request->trip_datetime->format('Y-m-d') }}</span>
                            <span class="block text-sm font-medium text-gray-500 dark:text-gray-400">
                                {{ $request->trip_datetime->format('h:i') }}
                                {{ $request->trip_datetime->format('A') == 'AM' ? 'صباحاً' : 'مساءً' }}
                            </span>
                        @else
                            <span class="block text-sm text-gray-400">غير محدد</span>
                        @endif
                    </h4>
                </div>
            </div>
            <div
                class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
                <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg fill="#dc6803" width="24" height="24" viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M18.92 6.01A1.5 1.5 0 0 0 17.5 5h-11a1.5 1.5 0 0 0-1.42 1.01L3 12v8c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-1h12v1c0 .55.45 1 1 1h1c.55 0 1-.45 1-1v-8l-2.08-5.99ZM6.5 16A1.5 1.5 0 1 1 6.5 13a1.5 1.5 0 0 1 0 3Zm11 0a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3ZM5 11l1.5-4.5h11L19 11H5Z" />
                    </svg>
                </div>
                <div class="mt-3 w-full">
                    <span class="text-xs text-gray-500 dark:text-gray-400">نوع السياره</span>
                    <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                        {{ $request->vehicle?->type ?? '' }}
                    </h4>
                </div>
            </div>

            <!-- Distance Card -->
            <div
                class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
                <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg fill="#dc6803" width="24" height="24" viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z" />
                    </svg>
                </div>
                <div class="mt-3 w-full">
                    <span class="text-xs text-gray-500 dark:text-gray-400">المسافة</span>
                    <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                        {{ $request->distance_km }} كم
                    </h4>
                </div>
            </div>

            <!-- Total Price Card -->
            <div
                class="flex flex-col items-start justify-between rounded-xl bg-white p-4 border border-brand-500 dark:border-brand-500 dark:bg-white/[0.03] transition hover:shadow-md flex-1 min-w-[150px] sm:min-w-[180px] lg:min-w-[200px]">
                <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800">
                    <svg fill="#dc6803" width="24" height="24" viewBox="0 0 24 24"
                        xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M11.8 10.9c-2.27-.59-3-1.2-3-2.15 0-1.09 1.01-1.85 2.7-1.85 1.78 0 2.44.85 2.5 2.1h2.21c-.07-1.72-1.12-3.3-3.21-3.81V3h-3v2.16c-1.94.42-3.5 1.68-3.5 3.61 0 2.31 1.91 3.46 4.7 4.13 2.5.6 3 1.48 3 2.41 0 .69-.49 1.79-2.7 1.79-2.06 0-2.87-.92-2.98-2.1h-2.2c.12 2.19 1.76 3.42 3.68 3.83V21h3v-2.15c1.95-.37 3.5-1.5 3.5-3.55 0-2.84-2.43-3.81-4.7-4.4z" />
                    </svg>
                </div>
                <div class="mt-3 w-full">
                    <span class="text-xs text-gray-500 dark:text-gray-400">السعر النهائي</span>
                    <h4 class="mt-1 text-lg font-bold text-gray-800 dark:text-white/90">
                        {{ $request->final_price }} {{ config('app.currency_symbol', 'ر.ي') }}
                    </h4>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

            <!-- Left Column: Trip & People Info -->
            <div class="space-y-6 lg:col-span-2">

                <!-- Route Info -->
                @php
                    $routePoints = [];
                    if ($request->start_latitude && $request->start_longitude) {
                        $routePoints[] = [
                            'lat' => (float) $request->start_latitude,
                            'lng' => (float) $request->start_longitude,
                            'type' => 'start',
                            'name' => 'نقطة الانطلاق: ' . $request->start_address,
                        ];
                    }

                    foreach ($request->stops ?? [] as $index => $stop) {
                        if ($stop->latitude && $stop->longitude) {
                            $routePoints[] = [
                                'lat' => (float) $stop->latitude,
                                'lng' => (float) $stop->longitude,
                                'type' => 'stop',
                                'name' => 'نقطة توقف ' . ($index + 1),
                            ];
                        }
                    }

                    if ($request->end_latitude && $request->end_longitude) {
                        $routePoints[] = [
                            'lat' => (float) $request->end_latitude,
                            'lng' => (float) $request->end_longitude,
                            'type' => 'end',
                            'name' => 'نقطة الوصول: ' . $request->end_address,
                        ];
                    }
                @endphp
                <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                    <div class="flex flex-wrap gap-2 justify-between items-center mb-6">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">مسار الرحلة</h3>
                        @if ($request->trip_datetime)
                            <div
                                class="inline-flex gap-1.5 items-center px-3 py-1 text-xs font-medium rounded-full border bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400 border-warning-200 dark:border-warning-500/30">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <span>
                                    وقت الانطلاق:
                                    {{-- <span dir="ltr">{{ $request->trip_datetime->format('Y-m-d h:i') }}</span> --}}
                                    {{ $request->trip_datetime->format('A') == 'AM' ? 'صباحاً' : 'مساءً' }}
                                </span>
                            </div>
                        @endif
                    </div>
                    <div class="relative px-2">
                        <!-- Start Point -->
                        <div class="pb-8 timeline-item">
                            <div class="border-success-500 timeline-dot"></div>
                            <div class="flex flex-col">
                                <span class="mb-1 text-xs text-gray-500">نقطة الانطلاق</span>
                                <p class="font-medium text-gray-800 dark:text-white">{{ $request->start_address }}</p>
                                @if ($request->start_latitude && $request->start_longitude)
                                    <a href="https://maps.google.com/?q={{ $request->start_latitude }},{{ $request->start_longitude }}"
                                        target="_blank"
                                        class="flex gap-1 items-center mt-1 text-xs text-brand-500 hover:underline">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        عرض في الخريطة
                                    </a>
                                @endif
                            </div>
                        </div>

                        <!-- Stops Points -->
                        @foreach ($request->stops ?? [] as $index => $stop)
                            @if ($stop->latitude && $stop->longitude)
                                <div class="pb-8 timeline-item">
                                    <div class="border-blue-500 timeline-dot"></div>
                                    <div class="flex flex-col">
                                        <span class="mb-1 text-xs text-gray-500">نقطة توقف {{ $index + 1 }}</span>
                                        <p class="font-medium text-gray-800 dark:text-white">خط عرض:
                                            {{ $stop->latitude }}،
                                            خط طول: {{ $stop->longitude }}</p>
                                        <a href="https://maps.google.com/?q={{ $stop->latitude }},{{ $stop->longitude }}"
                                            target="_blank"
                                            class="flex gap-1 items-center mt-1 text-xs text-brand-500 hover:underline">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                            عرض في الخريطة
                                        </a>
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        <!-- End Point -->
                        <div class="pb-0 border-none timeline-item">
                            <div class="border-error-500 timeline-dot"></div>
                            <div class="flex flex-col">
                                <span class="mb-1 text-xs text-gray-500">نقطة الوصول</span>
                                <p class="font-medium text-gray-800 dark:text-white">{{ $request->end_address }}</p>
                                @if ($request->end_latitude && $request->end_longitude)
                                    <a href="https://maps.google.com/?q={{ $request->end_latitude }},{{ $request->end_longitude }}"
                                        target="_blank"
                                        class="flex gap-1 items-center mt-1 text-xs text-brand-500 hover:underline">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        عرض في الخريطة
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Google Map Container -->
                    <div id="map"></div>
                </div>

                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                    <!-- Customer Info -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                        <div class="flex justify-between items-center mb-4">
                            <div class="flex gap-2 items-center">
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">العميل</h3>
                                @if ($request->user && $request->user->trashed())
                                    <span
                                        class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium text-red-600 bg-red-50 rounded-full dark:bg-red-500/15 dark:text-red-400">
                                        حساب محذوف
                                    </span>
                                @endif
                            </div>
                            @if ($request->user)
                                <a href="{{ route('users.show', $request->user_id) }}"
                                    class="text-xs text-brand-500 hover:text-brand-600">عرض الملف</a>
                            @endif
                        </div>
                        @if ($request->user)
                            @php
                                $customerPhone = preg_replace('/_deleted_\d+$/', '', $request->user->phone ?? '');
                            @endphp
                            <div class="flex gap-4 items-center">
                                <div class="relative w-14 h-14 shrink-0">
                                    @if ($request->user->image)
                                        <img src="{{ url($request->user->image) }}"
                                            class="object-cover w-full h-full rounded-full border border-gray-100 dark:border-gray-700"
                                            alt="{{ $request->user->name }}">
                                    @else
                                        <div
                                            class="flex justify-center items-center w-full h-full text-gray-400 bg-gray-100 rounded-full dark:bg-gray-800">
                                            <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <h4 class="text-base font-medium text-gray-800 dark:text-white">
                                        {{ $request->user->name }}
                                    </h4>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">{{ $customerPhone }}</p>
                                </div>
                            </div>
                        @else
                            <div class="py-4 text-center text-gray-500 dark:text-gray-400">
                                <p class="font-medium text-gray-700 dark:text-gray-300">حساب محذوف</p>
                                <p class="mt-1 text-xs">قام العميل بحذف حسابه أو لم يعد متوفراً</p>
                            </div>
                        @endif
                    </div>

                    <!-- Driver Info -->
                    <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">السائق</h3>
                            @if ($request->driver_id)
                                <div class="flex gap-3 items-center">
                                    @if ($request->canAssignDriver())
                                        <button type="button" x-data="{ loading: false }"
                                            @click="loading = true; Livewire.dispatch('open-assign-driver-modal', { requestId: {{ $request->id }} })"
                                            @open-modal.window="loading = false"
                                            @open-error-modal.window="loading = false" :disabled="loading"
                                            class="inline-flex gap-1 items-center px-3 py-1 text-xs font-medium rounded-full transition text-warning-600 bg-warning-50 hover:bg-warning-100 dark:bg-warning-500/15 dark:text-warning-400 disabled:opacity-50 disabled:cursor-wait">
                                            <span x-show="!loading">إعادة تعيين سائق</span>
                                            <span x-show="loading" x-cloak>جاري...</span>
                                        </button>
                                    @endif
                                    <a href="{{ route('drivers.show', $request->driver_id) }}"
                                        class="text-xs text-brand-500 hover:text-brand-600">عرض الملف</a>
                                </div>
                            @endif
                        </div>
                        @if ($request->driver)
                            <div class="flex gap-4 items-center">
                                <div class="relative w-14 h-14 shrink-0">
                                    @if ($request->driver->driver_image)
                                        <img src="{{ url($request->driver->driver_image) }}"
                                            class="object-cover w-full h-full rounded-full border border-gray-100 dark:border-gray-700"
                                            alt="{{ $request->driver->name }}">
                                    @else
                                        <div
                                            class="flex justify-center items-center w-full h-full text-gray-400 bg-gray-100 rounded-full dark:bg-gray-800">
                                            <svg class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                                <div>
                                    <h4 class="text-base font-medium text-gray-800 dark:text-white">
                                        {{ $request->driver->name }}</h4>
                                    <p class="text-sm text-gray-500">{{ $request->driver->phone }}</p>
                                </div>
                            </div>
                            @if ($request->vehicle)
                                <div
                                    class="flex justify-between items-center pt-4 mt-4 text-sm border-t border-gray-100 dark:border-gray-800">
                                    <span class="text-gray-500">المركبة</span>
                                    <span
                                        class="font-medium text-gray-800 dark:text-white">{{ $request->vehicle->type ?? $request->vehicle->name }}</span>
                                </div>
                            @endif
                        @else
                            <div class="flex flex-col justify-center items-center py-2 text-center">
                                <div class="mb-2 w-10 h-10 text-gray-300">
                                    <svg fill="currentColor" viewBox="0 0 24 24">
                                        <path
                                            d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 3c1.66 0 3 1.34 3 3s-1.34 3-3 3-3-1.34-3-3 1.34-3 3-3zm0 14.2c-2.5 0-4.71-1.28-6-3.22.03-1.99 4-3.08 6-3.08 1.99 0 5.97 1.09 6 3.08-1.29 1.94-3.5 3.22-6 3.22z" />
                                    </svg>
                                </div>
                                <p class="text-sm text-gray-500">لم يتم تعيين سائق بعد</p>

                                @if ($request->canAssignDriver())
                                    <button type="button" x-data="{ loading: false }"
                                        @click="loading = true; Livewire.dispatch('open-assign-driver-modal', { requestId: {{ $request->id }} })"
                                        @open-modal.window="loading = false" @open-error-modal.window="loading = false"
                                        :disabled="loading"
                                        class="inline-flex gap-1.5 items-center px-4 py-2 mt-3 text-xs font-medium text-white rounded-lg transition bg-brand-500 hover:bg-brand-600 shadow-theme-xs disabled:opacity-50 disabled:cursor-wait">
                                        <svg x-show="!loading" xmlns="http://www.w3.org/2000/svg" width="14"
                                            height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                            <circle cx="8.5" cy="7" r="4"></circle>
                                            <line x1="20" y1="8" x2="20" y2="14"></line>
                                            <line x1="23" y1="11" x2="17" y2="11"></line>
                                        </svg>
                                        <div x-show="loading" x-cloak
                                            class="w-3.5 h-3.5 rounded-full border-2 border-white animate-spin border-t-transparent">
                                        </div>
                                        <span x-show="!loading">تعيين سائق</span>
                                        <span x-show="loading" x-cloak>جاري...</span>
                                    </button>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>

                @if ($request->notes)
                    <div class="rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/[0.03]">
                        <h3 class="mb-2 text-lg font-semibold text-gray-800 dark:text-white/90">ملاحظات</h3>
                        <p class="text-gray-600 dark:text-gray-300">{{ $request->notes }}</p>
                    </div>
                @endif

                <!-- محادثة السائق والعميل -->
                @php
                    $chatMessages = $chatMessages ?? collect();
                    $participatingDriverIds = $chatMessages
                        ->filter(fn ($m) => $m->sender_type === \App\Models\Driver::class || $m->sender_type === 'driver')
                        ->pluck('sender_id')
                        ->filter()
                        ->unique()
                        ->values();
                    $hasMultipleDrivers = $participatingDriverIds->count() > 1;
                    $hasOpenChat = $request->conversations->contains('status', 'open');
                @endphp
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
                    <!-- ترويسة المحادثة -->
                    <div class="flex flex-wrap gap-3 justify-between items-center px-6 py-4 border-b border-gray-200 dark:border-gray-800">
                        <div class="flex gap-3 items-center">
                            <div class="flex justify-center items-center w-10 h-10 bg-gray-100 rounded-lg dark:bg-gray-800 shrink-0">
                                <svg width="22" height="22" fill="none" stroke="#dc6803" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">محادثة السائق والعميل</h3>
                                <p class="text-xs text-gray-500 dark:text-gray-400">
                                    سجل الرسائل المتبادلة داخل هذا الطلب
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2 items-center">
                            @if ($hasMultipleDrivers)
                                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-full bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-orange-400">
                                    شارك {{ $participatingDriverIds->count() }} سائقين
                                </span>
                            @endif

                            @if ($request->conversations->isNotEmpty())
                                <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-full {{ $hasOpenChat ? 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-500' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-400' }}">
                                    {{ $hasOpenChat ? 'مفتوحة' : 'مغلقة' }}
                                </span>
                            @endif

                            <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-medium rounded-full bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-400">
                                {{ $chatMessages->count() }} رسالة
                            </span>
                        </div>
                    </div>

                    <!-- دليل الأطراف -->
                    @if ($chatMessages->isNotEmpty())
                        <div class="flex flex-wrap gap-4 justify-between items-center px-6 py-2.5 text-xs border-b border-gray-100 dark:border-gray-800 text-gray-500 dark:text-gray-400">
                            <div class="flex gap-2 items-center">
                                <span class="request-chat-dot bg-gray-400"></span>
                                <span>العميل: <strong class="font-medium text-gray-800 dark:text-white/90">{{ $request->user?->name ?? 'عميل محذوف' }}</strong></span>
                            </div>
                            <div class="flex gap-2 items-center">
                                <span class="request-chat-dot bg-brand-500"></span>
                                <span>السائق الحالي: <strong class="font-medium text-gray-800 dark:text-white/90">{{ $request->driver?->name ?? 'غير معيّن' }}</strong></span>
                            </div>
                        </div>
                    @endif

                    <!-- محتوى الرسائل -->
                    <div class="p-6 request-chat-body request-chat-scroll">
                        @if ($chatMessages->isNotEmpty())
                            @php
                                $lastDate = null;
                                $lastDriverId = null;
                            @endphp

                            <div class="flex flex-col gap-4">
                                @foreach ($chatMessages as $msg)
                                    @php
                                        $msgDate = $msg->created_at?->format('Y-m-d');
                                        $customerUserId = $request->user_id ?? $msg->conversation?->user_id;
                                        $isDriverMsg = $msg->sender_type === \App\Models\Driver::class || $msg->sender_type === 'driver';
                                        $isCustomerMsg = !$isDriverMsg
                                            && ($msg->sender_type === \App\Models\User::class || $msg->sender_type === 'user')
                                            && $customerUserId !== null
                                            && ((int) $msg->sender_id === (int) $customerUserId);

                                        $driverName = null;
                                        $driverIdForLink = null;
                                        $isPreviousDriver = false;

                                        if ($isDriverMsg) {
                                            $driverName = $msg->sender?->name ?? $msg->conversation?->driver?->name ?? ('سائق #' . $msg->sender_id);
                                            $driverIdForLink = $msg->sender_id ?: $msg->conversation?->driver_id;
                                            $isPreviousDriver = $request->driver_id && $driverIdForLink && ((int) $driverIdForLink !== (int) $request->driver_id);
                                        }

                                        $customerName = $msg->sender?->name ?? $request->user?->name ?? 'العميل';
                                        $showDriverChangedNotice = $isDriverMsg && $lastDriverId !== null && $driverIdForLink && ((int) $lastDriverId !== (int) $driverIdForLink);

                                        if ($isDriverMsg && $driverIdForLink) {
                                            $lastDriverId = (int) $driverIdForLink;
                                        }
                                    @endphp

                                    {{-- فاصل التاريخ --}}
                                    @if ($msgDate && $msgDate !== $lastDate)
                                        @php $lastDate = $msgDate; @endphp
                                        <div class="flex justify-center my-1">
                                            <span class="px-3 py-1 text-xs font-medium rounded-full request-chat-divider-pill" dir="ltr">
                                                {{ $msgDate }}
                                            </span>
                                        </div>
                                    @endif

                                    {{-- تنبيه عند تغيّر السائق أثناء المحادثة --}}
                                    @if ($showDriverChangedNotice)
                                        <div class="flex justify-center my-1">
                                            <span class="inline-flex gap-1.5 items-center px-3 py-1 text-xs font-medium rounded-full request-chat-driver-change">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                </svg>
                                                <span>تغيّر السائق إلى: {{ $driverName }}</span>
                                            </span>
                                        </div>
                                    @endif

                                    {{-- صف الرسالة: العميل على اليمين، والسائق (أو الطرف المقابل) على اليسار --}}
                                    <div class="{{ $isCustomerMsg ? 'request-chat-row-right' : 'request-chat-row-left' }}">
                                        <div class="request-chat-bubble {{ $isCustomerMsg ? 'request-chat-bubble-right' : 'request-chat-bubble-left' }} px-4 py-3">
                                            @if ($msg->type === 'image' && $msg->attachment_path)
                                                <a href="{{ url($msg->attachment_path) }}" target="_blank" class="block">
                                                    <img src="{{ url($msg->attachment_path) }}"
                                                        alt="صورة مرفقة"
                                                        loading="lazy"
                                                        class="request-chat-image" />
                                                </a>
                                                @if ($msg->body)
                                                    <p class="mt-2 text-sm" dir="auto">{{ $msg->body }}</p>
                                                @endif
                                            @elseif ($msg->type === 'audio' && $msg->attachment_path)
                                                <audio controls class="max-w-full" style="height: 36px;">
                                                    <source src="{{ url($msg->attachment_path) }}">
                                                </audio>
                                                @if ($msg->body)
                                                    <p class="mt-2 text-sm" dir="auto">{{ $msg->body }}</p>
                                                @endif
                                            @elseif ($msg->type === 'location')
                                                @php
                                                    $locLat = $msg->metadata['latitude'] ?? $msg->metadata['lat'] ?? null;
                                                    $locLng = $msg->metadata['longitude'] ?? $msg->metadata['lng'] ?? null;
                                                @endphp
                                                <div class="flex flex-col gap-1.5">
                                                    <div class="flex gap-1.5 items-center text-sm font-medium">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        </svg>
                                                        <span>{{ $msg->body ?: 'مشاركة موقع' }}</span>
                                                    </div>
                                                    @if ($locLat && $locLng)
                                                        <a href="https://maps.google.com/?q={{ $locLat }},{{ $locLng }}"
                                                            target="_blank"
                                                            class="text-xs underline">
                                                            فتح الموقع في الخريطة
                                                        </a>
                                                    @endif
                                                </div>
                                            @else
                                                <p class="text-sm" dir="auto">{{ $msg->body }}</p>
                                            @endif
                                        </div>

                                        {{-- بيانات المرسل (اسم السائق تحت رسائله) والوقت --}}
                                        <div class="flex flex-wrap gap-1.5 items-center mt-1.5 text-xs text-gray-500 dark:text-gray-400">
                                            @if ($isDriverMsg)
                                                <span class="inline-flex gap-1 items-center font-medium text-brand-500">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                    </svg>
                                                    @if ($driverIdForLink)
                                                        <a href="{{ route('drivers.show', $driverIdForLink) }}">
                                                            {{ $driverName }}
                                                        </a>
                                                    @else
                                                        <span>{{ $driverName }}</span>
                                                    @endif
                                                </span>
                                                @if ($isPreviousDriver)
                                                    <span class="request-chat-badge-sm font-medium rounded bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-orange-400">
                                                        سائق سابق
                                                    </span>
                                                @endif
                                            @elseif ($isCustomerMsg)
                                                <span class="font-medium text-gray-700 dark:text-gray-400">
                                                    {{ $customerName }}
                                                </span>
                                                <span class="request-chat-time text-gray-400">(العميل)</span>
                                            @else
                                                <span class="font-medium text-brand-500">
                                                    {{ $msg->sender?->name ?? 'الإدارة' }}
                                                </span>
                                                <span class="request-chat-time text-gray-400">(الإدارة)</span>
                                            @endif

                                            <span>·</span>

                                            <span class="request-chat-time text-gray-400">
                                                {{ $msg->created_at?->format('h:i') }}
                                                {{ $msg->created_at?->format('A') == 'AM' ? 'صباحاً' : 'مساءً' }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="flex flex-col justify-center items-center text-center request-chat-empty">
                                <div class="flex justify-center items-center mb-3 w-12 h-12 rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                </div>
                                <p class="text-sm font-medium text-gray-600 dark:text-gray-400">
                                    لا توجد محادثة بين السائق والعميل لهذا الطلب حتى الآن
                                </p>
                            </div>
                        @endif
                    </div>
                </div>

            </div>

            <!-- Right Column: Price Breakdown -->
            @php
                $snapshot = is_array($request->pricing_snapshot) ? $request->pricing_snapshot : [];
                $surchargesSum = $request->surcharges->isNotEmpty()
                    ? (float) $request->surcharges->sum(fn ($s) => (float) ($s->pivot->amount ?? 0))
                    : (float) ($request->surcharge_amount ?? 0);
                $acCostAmount = $request->wants_ac ? (float) ($request->ac_cost ?? 0) : 0.0;
                $originalPrice = (float) ($request->original_price ?? 0);
                $discountAmount = (float) ($request->discount_amount ?? 0);
                $finalPrice = (float) ($request->final_price ?? 0);
                $appCommission = (float) ($request->app_commission_amount ?? 0);

                $baseDistancePrice = isset($snapshot['base_price'])
                    ? (float) $snapshot['base_price']
                    : max(0, $originalPrice - $acCostAmount - $surchargesSum);

                $driverNetAmount = isset($snapshot['driver_amount'])
                    ? (float) $snapshot['driver_amount']
                    : max(0, $originalPrice - $appCommission);

                $companyNetRevenue = $appCommission - $discountAmount;
                $currencySymbol = config('app.currency_symbol', 'ر.ي');
                $formatMoney = fn ($val) => (float) $val == (int) $val
                    ? number_format((float) $val, 0)
                    : number_format((float) $val, 2);
            @endphp
            <div class="space-y-6 lg:col-span-1">
                <!-- بطاقة تفاصيل السعر -->
                <div
                    class="overflow-hidden relative sticky bg-white rounded-2xl border border-gray-200 dark:bg-gray-900 dark:border-gray-800 shadow-theme-sm"
                    style="top: 1.5rem;">
                    <!-- شريط التمييز العلوي -->
                    <div class="w-full h-1.5 bg-brand-500"></div>

                    <div class="p-6">
                        <!-- الترويسة -->
                        <div class="flex gap-3 items-center pb-4 mb-5 border-b border-gray-100 dark:border-gray-800">
                            <div
                                class="flex justify-center items-center w-11 h-11 rounded-full bg-brand-50 dark:bg-brand-500/15 text-brand-500 dark:text-brand-400">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-bold text-gray-900 dark:text-white">تفاصيل السعر</h3>
                                <p class="mt-0.5 text-gray-500 text-theme-xs dark:text-gray-400">
                                    فاتورة العميل وتوزيع المستحقات
                                </p>
                            </div>
                        </div>

                        <!-- 1. بنود فاتورة العميل -->
                        <div class="flex flex-col gap-3 text-theme-sm">
                            <!-- سعر المسافة الأساسي فقط -->
                            <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                <span class="flex gap-2 items-center">
                                    <svg class="w-4 h-4 text-gray-400" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7">
                                        </path>
                                    </svg>
                                    <span>سعر المسافة <span class="text-gray-400 text-theme-xs">({{ $request->distance_km }} كم)</span></span>
                                </span>
                                <span class="font-semibold text-gray-900 dark:text-white">
                                    {{ $formatMoney($baseDistancePrice) }} {{ $currencySymbol }}
                                </span>
                            </div>

                            <!-- الزيادات والرسوم الإضافية -->
                            @if ($request->surcharges->isNotEmpty())
                                @foreach ($request->surcharges as $surcharge)
                                    <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                        <span class="flex gap-2 items-center">
                                            <svg class="w-4 h-4 text-warning-500" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                                                </path>
                                            </svg>
                                            <span>{{ $surcharge->name }}</span>
                                        </span>
                                        <span class="font-semibold text-gray-900 dark:text-white">
                                            + {{ $formatMoney($surcharge->pivot->amount) }} {{ $currencySymbol }}
                                        </span>
                                    </div>
                                @endforeach
                            @elseif ($surchargesSum > 0)
                                <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                    <span class="flex gap-2 items-center">
                                        <svg class="w-4 h-4 text-warning-500" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10">
                                            </path>
                                        </svg>
                                        <span>رسوم إضافية</span>
                                    </span>
                                    <span class="font-semibold text-gray-900 dark:text-white">
                                        + {{ $formatMoney($surchargesSum) }} {{ $currencySymbol }}
                                    </span>
                                </div>
                            @endif

                            <!-- رسوم التكييف -->
                            @if ($request->wants_ac)
                                <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                    <span class="flex gap-2 items-center">
                                        <svg class="w-4 h-4 text-blue-light-500" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 3v18m-9-9h18m-11.364-6.364l12.728 12.728m-12.728 0l12.728-12.728">
                                            </path>
                                        </svg>
                                        <span>رسوم التكييف</span>
                                    </span>
                                    <span class="font-semibold text-gray-900 dark:text-white">
                                        + {{ $formatMoney($acCostAmount) }} {{ $currencySymbol }}
                                    </span>
                                </div>
                            @endif

                            <!-- خصم الكوبون (إن وجد) -->
                            @if ($discountAmount > 0 || $request->discountCode)
                                <div class="flex justify-between items-center pt-3 border-t border-gray-100 dark:border-gray-800 text-gray-600 dark:text-gray-400">
                                    <span>السعر الأصلي (قبل الخصم)</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">
                                        {{ $formatMoney($originalPrice) }} {{ $currencySymbol }}
                                    </span>
                                </div>

                                <div class="flex justify-between items-center">
                                    <span class="flex gap-2 items-center text-success-600 dark:text-success-500">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z">
                                            </path>
                                        </svg>
                                        <span>خصم {{ $request->discountCode ? '(' . $request->discountCode->code . ')' : '' }}</span>
                                    </span>
                                    <span class="font-semibold text-success-600 dark:text-success-500">
                                        - {{ $formatMoney($discountAmount) }} {{ $currencySymbol }}
                                    </span>
                                </div>
                            @endif

                            <!-- الإجمالي المطلوب من العميل -->
                            <div class="flex justify-between items-center pt-4 border-t border-gray-200 border-dashed dark:border-gray-700">
                                <div>
                                    <span class="block text-base font-bold text-gray-900 dark:text-white">المطلوب من العميل</span>
                                    <span class="block text-xs text-gray-400">شامل ضريبة وعمولة التطبيق</span>
                                </div>
                                <div class="text-left" dir="ltr">
                                    <span class="font-bold text-gray-400 text-theme-xs">{{ $currencySymbol }}</span>
                                    <span class="text-2xl font-bold text-brand-500">{{ $formatMoney($finalPrice) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- 2. توزيع المستحقات الداخلي (بين السائق والتطبيق) -->
                        <div class="p-4 mt-5 bg-gray-50 rounded-xl border border-gray-200 dark:bg-gray-800 dark:border-gray-700">
                            <div class="flex justify-between items-center pb-3 mb-3 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-xs font-bold text-gray-700 dark:text-white/90">توزيع المستحقات (داخلي)</span>
                                <span class="text-xs text-gray-400">من أصل {{ $formatMoney($originalPrice) }} {{ $currencySymbol }}</span>
                            </div>

                            <div class="flex flex-col gap-2 text-xs">
                                <!-- صافي السائق -->
                                <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                    <span>صافي مستحق السائق</span>
                                    <span class="font-bold text-gray-900 dark:text-white">
                                        {{ $formatMoney($driverNetAmount) }} {{ $currencySymbol }}
                                    </span>
                                </div>

                                <!-- عمولة التطبيق المقتطعة -->
                                <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                    <span>عمولة التطبيق (مقتطعة)</span>
                                    <span class="font-bold text-brand-500">
                                        {{ $formatMoney($appCommission) }} {{ $currencySymbol }}
                                    </span>
                                </div>

                                @if ($discountAmount > 0)
                                    <!-- صافي المنصة بعد امتصاص الكوبون -->
                                    <div class="flex justify-between items-center pt-3 border-t border-gray-200 border-dashed dark:border-gray-700 text-gray-600 dark:text-gray-400">
                                        <span>صافي التطبيق بعد الخصم</span>
                                        <span class="font-bold {{ $companyNetRevenue >= 0 ? 'text-success-600 dark:text-success-500' : 'text-error-500' }}" dir="ltr">
                                            {{ $formatMoney($companyNetRevenue) }} {{ $currencySymbol }}
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <livewire:request.index :modal-only="true" />

    </div>

@endsection


@section('script')
    <script
        src="https://maps.googleapis.com/maps/api/js?key={{ env('GOOGLE_MAP_KEY') }}&libraries=places&language=ar&region=YE"
        async defer></script>

    <script>
        let map;
        let directionsService;
        let directionsRenderer;
        let customMarkers = [];

        const routePoints = @json($routePoints);

        function initializeMap() {

            if (
                typeof google === 'undefined' ||
                !google.maps
            ) {
                return;
            }

            const mapEl = document.getElementById('map');

            if (!mapEl) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | مركز الخريطة
            |--------------------------------------------------------------------------
            */

            let center = {
                lat: 12.7773,
                lng: 45.0336
            };

            if (routePoints.length > 0) {
                center = {
                    lat: parseFloat(routePoints[0].lat),
                    lng: parseFloat(routePoints[0].lng)
                };
            }

            /*
            |--------------------------------------------------------------------------
            | إنشاء الخريطة
            |--------------------------------------------------------------------------
            */

            map = new google.maps.Map(mapEl, {
                center: center,
                zoom: 13
            });

            /*
            |--------------------------------------------------------------------------
            | Directions
            |--------------------------------------------------------------------------
            */

            directionsService =
                new google.maps.DirectionsService();

            directionsRenderer =
                new google.maps.DirectionsRenderer({
                    suppressMarkers: true,

                    polylineOptions: {
                        strokeColor: '#dc6803',
                        strokeOpacity: 0.9,
                        strokeWeight: 5
                    }
                });

            directionsRenderer.setMap(map);

            /*
            |--------------------------------------------------------------------------
            | إذا لم توجد نقاط
            |--------------------------------------------------------------------------
            */

            if (routePoints.length === 0) {
                return;
            }

            /*
            |--------------------------------------------------------------------------
            | رسم العلامات
            |--------------------------------------------------------------------------
            */

            const infoWindow =
                new google.maps.InfoWindow();

            routePoints.forEach((point, index) => {

                const position = {
                    lat: parseFloat(point.lat),
                    lng: parseFloat(point.lng)
                };

                let iconUrl =
                    'https://maps.google.com/mapfiles/ms/icons/blue-dot.png';

                if (point.type === 'start') {
                    iconUrl =
                        'https://maps.google.com/mapfiles/ms/icons/success-dot.png';
                }

                if (point.type === 'end') {
                    iconUrl =
                        'https://maps.google.com/mapfiles/ms/icons/error-dot.png';
                }

                const marker =
                    new google.maps.Marker({
                        position: position,
                        map: map,
                        title: point.name,

                        icon: {
                            url: iconUrl,
                            scaledSize: new google.maps.Size(40, 40)
                        },

                        label: point.type === 'stop' ? {
                            text: String(
                                routePoints
                                .slice(0, index + 1)
                                .filter(
                                    p =>
                                    p.type === 'stop'
                                ).length
                            ),
                            color: '#ffffff',
                            fontWeight: 'bold'
                        } : null
                    });

                marker.addListener(
                    'click',
                    function() {

                        infoWindow.setContent(`
                            <div style="
                                padding:8px;
                                text-align:right;
                                direction:rtl;
                            ">
                                <strong>
                                    ${point.name ?? ''}
                                </strong>

                                <div style="
                                    margin-top:6px;
                                    font-size:12px;
                                    color:#666;
                                    direction:ltr;
                                ">
                                    ${Number(point.lat).toFixed(6)},
                                    ${Number(point.lng).toFixed(6)}
                                </div>
                            </div>
                        `);

                        infoWindow.open(
                            map,
                            marker
                        );
                    }
                );

                customMarkers.push(marker);
            });

            /*
            |--------------------------------------------------------------------------
            | نقطة واحدة فقط
            |--------------------------------------------------------------------------
            */

            if (routePoints.length === 1) {

                map.setCenter({
                    lat: parseFloat(
                        routePoints[0].lat
                    ),
                    lng: parseFloat(
                        routePoints[0].lng
                    )
                });

                map.setZoom(15);

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | البداية والنهاية
            |--------------------------------------------------------------------------
            */

            const startPoint =
                routePoints[0];

            const endPoint =
                routePoints[
                    routePoints.length - 1
                ];

            const waypoints =
                routePoints
                .slice(
                    1,
                    routePoints.length - 1
                )
                .map(point => ({
                    location: {
                        lat: parseFloat(
                            point.lat
                        ),
                        lng: parseFloat(
                            point.lng
                        )
                    },

                    stopover: true
                }));


            directionsService.route({
                    origin: {
                        lat: parseFloat(
                            startPoint.lat
                        ),
                        lng: parseFloat(
                            startPoint.lng
                        )
                    },

                    destination: {
                        lat: parseFloat(
                            endPoint.lat
                        ),
                        lng: parseFloat(
                            endPoint.lng
                        )
                    },

                    waypoints: waypoints,

                    /*
                    | مهم:
                    | لا تجعل Google يعيد ترتيب
                    | نقاط التوقف.
                    */

                    optimizeWaypoints: false,

                    travelMode: google.maps.TravelMode.DRIVING
                },

                function(
                    response,
                    status
                ) {

                    if (
                        status ===
                        google.maps.DirectionsStatus.OK
                    ) {



                        directionsRenderer
                            .setDirections(
                                response
                            );

                    } else {

                        console.error(
                            'Directions error:',
                            status
                        );

                        const bounds =
                            new google.maps.LatLngBounds();

                        routePoints.forEach(
                            point => {

                                bounds.extend({
                                    lat: parseFloat(
                                        point.lat
                                    ),
                                    lng: parseFloat(
                                        point.lng
                                    )
                                });

                            }
                        );

                        map.fitBounds(
                            bounds
                        );
                    }
                }
            );
        }


        if (
            window.google &&
            window.google.maps
        ) {

            initializeMap();

        } else {

            window.addEventListener(
                'load',
                initializeMap
            );
        }
    </script>

@endsection
