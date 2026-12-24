<?php

namespace Tests\Feature;

use App\Livewire\WhatsAppLogs\Index as WhatsAppLogsIndex;
use App\Models\Driver;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\WhatsAppInstance;
use App\Models\WhatsAppMessageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppMessageLogsTest extends TestCase
{
    use RefreshDatabase;

    private function createAccount(string $type = 'superAdmin', string $phone = '967770000001', string $name = 'Test Account'): User
    {
        $user = new User([
            'name' => $name,
            'phone' => $phone,
            'type' => $type,
            'gender' => 'male',
            'is_banned' => false,
            'password' => Hash::make('password123'),
        ]);
        $user->save();

        return $user;
    }

    private function createDriver(string $phone = '967730000001', string $name = 'Test Driver'): Driver
    {
        $vehicle = Vehicle::forceCreate([
            'type' => 'صالون',
            'max_passengers' => 4,
            'min_price' => 500,
        ]);

        return Driver::create([
            'vehicle_id' => $vehicle->id,
            'name' => $name,
            'phone' => $phone,
            'password' => Hash::make('password123'),
            'city' => 'المكلا',
            'district' => 'فوة',
            'identity_image' => 'drivers/identities/test.jpg',
            'identity_number' => 'ID-' . Str::random(6),
            'plate_number' => 'PL-' . Str::random(5),
            'is_active' => true,
            'is_banned' => false,
            'is_online' => true,
        ]);
    }

    private function createInstance(array $overrides = []): WhatsAppInstance
    {
        return WhatsAppInstance::create(array_merge([
            'name' => 'inst_main',
            'label' => 'الرقم الرئيسي',
            'api_key' => 'TOP_SECRET_INSTANCE_API_KEY_112233',
            'phone_number' => '967781152674',
            'status' => 'connected',
            'is_active' => true,
        ], $overrides));
    }

    private function createLog(array $overrides = []): WhatsAppMessageLog
    {
        return WhatsAppMessageLog::create(array_merge([
            'correlation_id' => (string) Str::uuid(),
            'user_id' => null,
            'user_type' => 'user',
            'purpose' => 'otp_login',
            'whatsapp_instance_id' => null,
            'provider' => WhatsAppMessageLog::PROVIDER_EVOLUTION,
            'sender_name' => 'inst_main',
            'sender_phone' => '967781152674',
            'recipient_phone' => '967771234567',
            'raw_recipient_phone' => null,
            'message_body' => 'كود التحقق الخاص بك هو: *123456*',
            'status' => WhatsAppMessageLog::STATUS_SENT,
            'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
            'request_url' => 'http://evolution.local/send/text',
            'request_payload' => ['number' => '967771234567', 'text' => 'hello'],
            'http_status' => 200,
            'response_payload' => '{"status":"sent"}',
            'error_code' => null,
            'error_message' => null,
            'duration_ms' => 420,
            'ip_address' => '192.168.1.50',
            'device_id' => 'device-abc-123',
        ], $overrides));
    }

    public function test_three_layer_super_admin_authorization(): void
    {
        $superAdmin = $this->createAccount('superAdmin', '967770000001', 'Super Admin');
        $regularAdmin = $this->createAccount('admin', '967770000002', 'Regular Admin');
        $regularUser = $this->createAccount('user', '967770000003', 'Regular User');

        // 1. زائر -> تحويل لتسجيل الدخول
        $this->get(route('whatsapp-logs.index'))->assertRedirect('/login');

        // 2. سوبر أدمن -> يرى الرابط في Sidebar ويفتح الصفحة 200
        $superResponse = $this->actingAs($superAdmin)->get(route('whatsapp-logs.index'));
        $superResponse->assertOk();
        $superResponse->assertSee('سجلات رسائل الواتساب');
        $superResponse->assertSee(route('whatsapp-logs.index'), false);

        // 3. المشرف العادي -> لا يرى الرابط في Sidebar، وممنوع 403 من الرابط ومن مكوّن Livewire مباشرة
        $adminDashboard = $this->actingAs($regularAdmin)->get(route('dashboard.index'));
        $adminDashboard->assertOk();
        $adminDashboard->assertDontSee('سجلات رسائل الواتساب');
        $adminDashboard->assertDontSee(route('whatsapp-logs.index'), false);

        $this->actingAs($regularAdmin)->get(route('whatsapp-logs.index'))->assertForbidden();

        Livewire::actingAs($regularAdmin)
            ->test(WhatsAppLogsIndex::class)
            ->assertForbidden();

        // 4. المستخدم العادي -> ممنوع 403
        $this->actingAs($regularUser)->get(route('whatsapp-logs.index'))->assertForbidden();

        Livewire::actingAs($regularUser)
            ->test(WhatsAppLogsIndex::class)
            ->assertForbidden();
    }

    public function test_filters_kpis_search_and_details_modal_work_without_leaking_api_key(): void
    {
        $superAdmin = $this->createAccount('superAdmin', '967770000010', 'Boss');
        $customer = $this->createAccount('user', '967771112223', 'خالد العميل');
        $driver = $this->createDriver('967735556667', 'صالح السائق');
        $instance = $this->createInstance(['api_key' => 'NEVER_EXPOSE_INSTANCE_SECRET_999']);

        $sharedCorrelation = (string) Str::uuid();

        $failedFirst = $this->createLog([
            'correlation_id' => $sharedCorrelation,
            'user_id' => $customer->id,
            'user_type' => 'user',
            'purpose' => 'otp_login',
            'whatsapp_instance_id' => $instance->id,
            'recipient_phone' => '967771112223',
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'auth_outcome' => WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP,
            'error_code' => WhatsAppMessageLog::ERROR_463,
            'error_message' => 'Reach-out timelock error 463',
            'http_status' => 463,
            'request_payload' => ['number' => '967771112223', 'apikey' => 'SHOULD_BE_REDACTED'],
            'ip_address' => '10.0.0.77',
        ]);

        $this->createLog([
            'correlation_id' => $sharedCorrelation,
            'user_id' => $customer->id,
            'user_type' => 'user',
            'purpose' => 'otp_login',
            'whatsapp_instance_id' => $instance->id,
            'recipient_phone' => '967771112223',
            'status' => WhatsAppMessageLog::STATUS_SENT,
            'auth_outcome' => WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP,
            'http_status' => 200,
            'ip_address' => '10.0.0.77',
        ]);

        $this->createLog([
            'user_id' => $driver->id,
            'user_type' => 'driver',
            'purpose' => 'otp_forgot_password',
            'provider' => WhatsAppMessageLog::PROVIDER_META,
            'sender_name' => 'busat_otp',
            'recipient_phone' => '967735556667',
            'status' => WhatsAppMessageLog::STATUS_FAILED,
            'auth_outcome' => WhatsAppMessageLog::OUTCOME_PENDING,
            'error_code' => WhatsAppMessageLog::ERROR_NOT_REGISTERED,
            'error_message' => 'Number is not registered on WhatsApp',
        ]);

        $this->createLog([
            'user_id' => null,
            'user_type' => 'admin',
            'purpose' => 'notification',
            'provider' => WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY,
            'recipient_phone' => '967776947168',
            'status' => WhatsAppMessageLog::STATUS_SENT,
            'auth_outcome' => WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE,
        ]);

        $component = Livewire::actingAs($superAdmin)->test(WhatsAppLogsIndex::class);

        // KPI check: 4 total, 2 sent (50%), 2 failed, 2 bypassed, 0 verified, 1 not_registered
        $component->assertOk()
            ->assertSee('خالد العميل')
            ->assertSee('صالح السائق')
            ->assertDontSee('NEVER_EXPOSE_INSTANCE_SECRET_999');

        $stats = $component->instance()->stats;
        $this->assertSame(4, $stats['total']);
        $this->assertSame(2, $stats['sent']);
        $this->assertSame(50.0, $stats['success_rate']);
        $this->assertSame(2, $stats['failed']);
        $this->assertSame(2, $stats['bypassed']);
        $this->assertSame(0, $stats['verified']);
        $this->assertSame(1, $stats['not_registered']);

        // Filter: bypassed_without_otp
        $component->set('authOutcome', WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP)
            ->assertSee('خالد العميل')
            ->assertDontSee('صالح السائق');

        // Filter: purpose = otp_forgot_password
        $component->call('resetFilters')
            ->set('purpose', 'otp_forgot_password')
            ->assertSee('صالح السائق')
            ->assertDontSee('خالد العميل');

        // Filter: error_code = not_registered
        $component->call('resetFilters')
            ->set('errorCode', WhatsAppMessageLog::ERROR_NOT_REGISTERED)
            ->assertSee('غير مسجّل في واتساب')
            ->assertSee('صالح السائق')
            ->assertDontSee('خالد العميل');

        // Filter: senderFilter = meta
        $component->call('resetFilters')
            ->set('senderFilter', 'meta')
            ->assertSee('صالح السائق')
            ->assertDontSee('خالد العميل');

        // Search by IP and driver name
        $component->call('resetFilters')
            ->set('search', '10.0.0.77')
            ->assertSee('خالد العميل')
            ->assertDontSee('صالح السائق');

        $component->call('resetFilters')
            ->set('search', 'صالح')
            ->assertSee('صالح السائق')
            ->assertDontSee('خالد العميل');

        // Details modal shows correlation chain and redacts sensitive keys
        $component->call('resetFilters')
            ->call('openDetails', $failedFirst->id)
            ->assertSee($sharedCorrelation)
            ->assertSee('2 محاولة مرتبطة')
            ->assertSee('Reach-out timelock error 463')
            ->assertSee('[REDACTED]')
            ->assertDontSee('SHOULD_BE_REDACTED')
            ->assertDontSee('NEVER_EXPOSE_INSTANCE_SECRET_999');
    }

    public function test_pagination_page_two_refresh_works_without_reflection_exception(): void
    {
        $superAdmin = $this->createAccount('superAdmin', '967770000020', 'Admin');

        for ($i = 1; $i <= 60; $i++) {
            $this->createLog([
                'recipient_phone' => '96777000' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
            ]);
        }

        // تحديث الصفحة مباشرة على ?page=2 بدون ReflectionException
        $pageTwo = $this->actingAs($superAdmin)->get(route('whatsapp-logs.index', ['page' => 2]));
        $pageTwo->assertOk();
        $pageTwo->assertSee('عرض 51 – 60 من أصل 60 سجل');

        // التحقق من عرض 50 سجلاً افتراضياً في الصفحة الأولى وتغيير الحجم إلى 100
        Livewire::actingAs($superAdmin)
            ->test(WhatsAppLogsIndex::class)
            ->assertSee('عرض 1 – 50 من أصل 60 سجل')
            ->set('perPage', 100)
            ->assertSee('عرض 1 – 60 من أصل 60 سجل');
    }

    public function test_mass_prunable_deletes_only_logs_older_than_90_days(): void
    {
        $oldLog = $this->createLog(['recipient_phone' => '967770000091']);
        $oldLog->forceFill(['created_at' => now()->subDays(91), 'updated_at' => now()->subDays(91)])->saveQuietly();

        $recentLog = $this->createLog(['recipient_phone' => '967770000092']);
        $recentLog->forceFill(['created_at' => now()->subDays(89), 'updated_at' => now()->subDays(89)])->saveQuietly();

        $prunedCount = (new WhatsAppMessageLog())->pruneAll();

        $this->assertSame(1, $prunedCount);
        $this->assertDatabaseMissing('whatsapp_message_logs', ['id' => $oldLog->id]);
        $this->assertDatabaseHas('whatsapp_message_logs', ['id' => $recentLog->id]);
    }
}
