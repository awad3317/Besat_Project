@extends('layouts.app')
@section('title', 'لوحة التحكم')
@section('Breadcrumb', 'معلومات السائق')
@section('style')
    <style>
        .entity-profile-link {
            transition: color 0.15s ease-in-out;
        }
        .entity-profile-link:hover {
            color: #dc6803 !important;
            text-decoration: underline;
        }
    </style>
@endsection
@section('content')

    <div class="p-4 mx-auto max-w-(--breakpoint-2xl) md:p-6">
      
             <livewire:drivers.settlements :driverId="$driver->id" />
        <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03] lg:p-6">
            <div class="mb-6 rounded-2xl border border-gray-200 dark:border-gray-800 lg:p-6">


                <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between">

                    <div class="flex flex-col w-full xl:flex-row xl:justify-between">
                        <div class="flex gap-6">
                            <div
                                class="overflow-hidden relative w-20 h-20 rounded-full border border-gray-200 dark:border-gray-800">
                                @php
                                    $defaultAvatar = asset('tailadmin/build/src/images/user/SO.jpg');
                                    $driverAvatar = $defaultAvatar;
                                    if (!empty($driver->driver_image) && !str_contains($driver->driver_image, 'default_driver1.png')) {
                                        $driverAvatar = str_starts_with($driver->driver_image, 'http')
                                            ? $driver->driver_image
                                            : url($driver->driver_image);
                                    }
                                @endphp
                                <img src="{{ $driverAvatar }}" alt="{{ $driver->name }}"
                                    class="object-cover w-full h-full"
                                    onerror="this.onerror=null;this.src='{{ $defaultAvatar }}';" />


                            </div>
                            <div>
                                <h4 class="mb-2 text-lg font-semibold text-gray-800 dark:text-white/90">
                                    {{ $driver->name }} (<span
                                        class="text-warning-500 dark:text-warning/90">{{ $driver->vehicle->type }}</span>)
                                </h4>
                                <div class="flex gap-3 items-center">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ $driver->phone }}
                                    </p>
                                    <div class="w-px h-3.5 bg-gray-300 dark:bg-gray-700"></div>
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        {{ $driver->city }}
                                    </p>
                                </div>
                                <!-- التقييم -->
                                <div class="flex gap-2 items-center mt-2">
                                    <div class="flex">
                                        @for ($i = 1; $i <= 5; $i++)
                                            @if ($i <= $fullStars)
                                                {{-- نجمة كاملة --}}
                                                <svg class="w-4 h-4" fill="#dc6803" viewBox="0 0 20 20">
                                                    <path
                                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                            @elseif($hasHalfStar && $i == $fullStars + 1)
                                                {{-- نصف نجمة --}}
                                                <svg class="w-4 h-4" viewBox="0 0 20 20">
                                                    <defs>
                                                        <linearGradient id="half{{ $driver->id }}">
                                                            <stop offset="50%" stop-color="#dc6803" />
                                                            <stop offset="50%" stop-color="#e5e7eb" />
                                                        </linearGradient>
                                                    </defs>
                                                    <path fill="url(#half{{ $driver->id }})"
                                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                            @else
                                                {{-- نجمة فارغة --}}
                                                <svg class="w-4 h-4" fill="#e5e7eb" viewBox="0 0 20 20">
                                                    <path
                                                        d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                </svg>
                                            @endif
                                        @endfor
                                    </div>
                                    <span class="text-sm text-gray-600 dark:text-gray-400">
                                        ({{ number_format($averageRating, 1) }})
                                        @if ($ratingsCount > 0)
                                            <span class="text-xs">({{ $ratingsCount }} تقييم)</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            <div class="p-5 mb-6 rounded-2xl border border-gray-200 dark:border-gray-800 lg:p-6">
                <div class="mb-6 text-center">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                        <span class="text-warning-500 dark:text-warning/90">الطلبات</span>
                    </h3>
                </div>
                <div class="overflow-x-auto w-full">
                    <table class="min-w-full">
                        <!-- table header start -->
                        <thead>
                            <tr class="border-gray-100 border-y dark:border-gray-800">
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            رقم الطلب
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            العميل
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex col-span-2 items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            السعر
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex col-span-2 items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            حالة الطلب
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex col-span-2 items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            تاريخ الطلب
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex justify-center items-center space-x-4">
                                        <div class="flex items-center">
                                            <p class="ml-1 font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                                من
                                            </p>
                                        </div>
                                        <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                                        </svg>
                                        <div class="flex items-center">
                                            <p class="ml-1 font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                                الى
                                            </p>
                                        </div>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex justify-center items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            الإجراءات
                                        </p>
                                    </div>
                                </th>
                            </tr>
                        </thead>
                        <!-- table header end -->

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($requests as $request)
                                <tr>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            <p class="text-gray-500 text-theme-sm dark:text-gray-400">
                                                #{{ $request->id }}
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            <div class="flex gap-3 items-center">
                                                @if ($request->user)
                                                    @php
                                                        $customerPhone = preg_replace('/_deleted_\d+$/', '', $request->user->phone ?? '');
                                                    @endphp
                                                    <div>
                                                        <div class="flex items-center gap-1.5">
                                                            <a href="{{ route('users.show', $request->user->id) }}"
                                                                class="font-medium text-gray-800 text-theme-sm dark:text-white/90 entity-profile-link">
                                                                {{ $request->user->name }}
                                                            </a>
                                                            @if ($request->user->trashed())
                                                                <span class="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-600 dark:bg-red-500/15 dark:text-red-400">
                                                                    محذوف
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <span class="text-gray-500 text-theme-xs dark:text-gray-400">
                                                            {{ $customerPhone }}
                                                        </span>
                                                    </div>
                                                @else
                                                    <div>
                                                        <p class="font-medium text-gray-500 text-theme-sm dark:text-gray-400">
                                                            مستخدم محذوف
                                                        </p>
                                                    </div>
                                                @endif
                                            </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            <p class="text-gray-500 text-theme-sm dark:text-gray-400">
                                                {{ $request->final_price . ' ري ' }}
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            <div class="flex items-center">
                                                <p
                                                    class="rounded-full px-2 py-0.5 text-theme-xs font-medium {{ $request->status_class }}">
                                                    {{ $request->status_text }}
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            <p
                                                class="px-2 py-0.5 font-medium rounded-full bg-error-50 text-theme-xs text-error-600 dark:bg-error-500/15 dark:text-error-500">
                                                {{ $request->created_at->format('Y/m/d') }}
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex justify-center items-center space-x-2">
                                            <p
                                                class="px-2 py-0.5 font-medium rounded-full bg-warning-50 text-theme-xs text-warning-600 dark:bg-warning-500/15 dark:text-orange-400">
                                                {{ $request->start_address }}
                                            </p>
                                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                                            </svg>
                                            <p
                                                class="px-2 py-0.5 font-medium rounded-full bg-blue-light-50 text-theme-xs text-blue-light-500 dark:bg-blue-light-500/15 dark:text-blue-light-500">
                                                {{ $request->end_address }}
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex justify-center items-center">
                                            <a href="{{ route('request.show', $request->id) }}"
                                                class="flex gap-1 items-center px-3 py-1.5 font-medium text-gray-700 bg-white rounded-lg border border-gray-300 transition-all text-theme-xs hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                تفاصيل
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="p-2">
                                        <div class="flex flex-col justify-center items-center text-center">
                                            <div
                                                class="flex justify-center items-center mb-3 w-16 h-16 bg-gray-100 rounded-full dark:bg-gray-800">
                                                <svg class="ml-10" fill="#dc6803" width="30" height="30"
                                                    viewBox="0 0 32 32" id="icon"
                                                    xmlns="http://www.w3.org/2000/svg">
                                                    <g id="SVGRepo_bgCarrier" stroke-width="0"></g>
                                                    <g id="SVGRepo_tracerCarrier" stroke-linecap="round"
                                                        stroke-linejoin="round"></g>
                                                    <g id="SVGRepo_iconCarrier">
                                                        <defs>
                                                            <style>
                                                                .cls-1 {
                                                                    fill: none;
                                                                }
                                                            </style>
                                                        </defs>
                                                        <title>request</title>
                                                        <path
                                                            d="M22,22v6H6V4H16V2H6A2,2,0,0,0,4,4V28a2,2,0,0,0,2,2H22a2,2,0,0,0,2-2V22Z"
                                                            transform="translate(0)"></path>
                                                        <path
                                                            d="M29.54,5.76l-3.3-3.3a1.6,1.6,0,0,0-2.24,0l-14,14V22h5.53l14-14a1.6,1.6,0,0,0,0-2.24ZM14.7,20H12V17.3l9.44-9.45,2.71,2.71ZM25.56,9.15,22.85,6.44l2.27-2.27,2.71,2.71Z"
                                                            transform="translate(0)"></path>
                                                        <rect id="_Transparent_Rectangle_"
                                                            data-name="&lt;Transparent Rectangle&gt;" class="cls-1"
                                                            width="32" height="32">
                                                        </rect>
                                                    </g>
                                                </svg>
                                            </div>
                                            <p class="font-medium text-gray-500 text-theme-sm dark:text-gray-400">
                                                لا توجد طلبات حتى الآن
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                            <!-- table body end -->
                        </tbody>
                    </table>

                </div>

                @if ($requests->hasPages())
                    <div class="px-4 py-3 mt-4 border-t border-gray-200 dark:border-gray-700">
                        {{ $requests->links() }}
                    </div>
                @endif

            </div>

            {{-- جدول تقييمات السائق --}}
            <div class="p-5 rounded-2xl border border-gray-200 dark:border-gray-800 lg:p-6">
                <div class="mb-6 text-center">
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
                        <span class="text-warning-500 dark:text-warning/90">تقييمات السائق</span>
                    </h3>
                </div>
                <div class="overflow-x-auto w-full">
                    <table class="min-w-full">
                        <thead>
                            <tr class="border-gray-100 border-y dark:border-gray-800">
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            رقم التقييم
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            اسم العميل
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            التقييم
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            التعليق
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            رقم الرحلة
                                        </p>
                                    </div>
                                </th>
                                <th class="py-3">
                                    <div class="flex items-center">
                                        <p class="font-medium text-gray-500 text-theme-xs dark:text-gray-400">
                                            وقت التقييم
                                        </p>
                                    </div>
                                </th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            @forelse ($ratings as $rating)
                                <tr>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            <p class="text-gray-500 text-theme-sm dark:text-gray-400">
                                                #{{ $rating->id }}
                                            </p>
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex gap-3 items-center">
                                            @if ($rating->user)
                                                @php
                                                    $raterPhone = preg_replace('/_deleted_\d+$/', '', $rating->user->phone ?? '');
                                                @endphp
                                                <div>
                                                    <div class="flex gap-1.5 items-center">
                                                        <a href="{{ route('users.show', $rating->user->id) }}"
                                                            class="font-medium text-gray-800 text-theme-sm dark:text-white/90 entity-profile-link">
                                                            {{ $rating->user->name }}
                                                        </a>
                                                        @if ($rating->user->trashed())
                                                            <span class="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-[11px] font-medium text-red-600 dark:bg-red-500/15 dark:text-red-400">
                                                                محذوف
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if ($raterPhone)
                                                        <span class="text-gray-500 text-theme-xs dark:text-gray-400">
                                                            {{ $raterPhone }}
                                                        </span>
                                                    @endif
                                                </div>
                                            @else
                                                <p class="font-medium text-gray-500 text-theme-sm dark:text-gray-400">
                                                    مستخدم محذوف
                                                </p>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex gap-1.5 items-center">
                                            <div class="flex items-center">
                                                @for ($star = 1; $star <= 5; $star++)
                                                    <svg class="w-4 h-4"
                                                        fill="{{ $star <= (int) $rating->rating_value ? '#dc6803' : '#e5e7eb' }}"
                                                        viewBox="0 0 20 20">
                                                        <path
                                                            d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                                    </svg>
                                                @endfor
                                            </div>
                                            <span class="text-xs font-medium text-gray-600 dark:text-gray-400">
                                                ({{ (int) $rating->rating_value }}/5)
                                            </span>
                                        </div>
                                    </td>
                                    <td class="py-3 max-w-xs">
                                        @if (!empty($rating->comment))
                                            <p class="text-gray-700 text-theme-sm dark:text-gray-300">
                                                {{ $rating->comment }}
                                            </p>
                                        @else
                                            <span class="text-gray-400 text-theme-xs">لا يوجد تعليق</span>
                                        @endif
                                    </td>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            @if ($rating->request_id)
                                                <a href="{{ route('request.show', $rating->request_id) }}"
                                                    class="inline-flex gap-1 items-center px-2.5 py-1 font-medium rounded-full transition bg-warning-50 text-theme-xs text-warning-600 hover:bg-warning-100 dark:bg-warning-500/15 dark:text-orange-400">
                                                    #{{ $rating->request_id }}
                                                </a>
                                            @else
                                                <span class="text-gray-400 text-theme-xs">—</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3">
                                        <div class="flex items-center">
                                            <p class="px-2 py-0.5 font-medium rounded-full bg-gray-100 text-theme-xs text-gray-600 dark:bg-gray-800 dark:text-gray-400" dir="ltr">
                                                {{ $rating->created_at ? $rating->created_at->format('Y/m/d h:i A') : '—' }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="p-4 text-center">
                                        <p class="font-medium text-gray-500 text-theme-sm dark:text-gray-400">
                                            لا توجد تقييمات لهذا السائق حتى الآن
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($ratings->hasPages())
                    <div class="px-4 py-3 mt-4 border-t border-gray-200 dark:border-gray-700">
                        {{ $ratings->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
