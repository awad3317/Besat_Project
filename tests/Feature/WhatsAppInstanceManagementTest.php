<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsAppInstance;
use App\Services\Evolution\EvolutionApiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as HttpClientRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WhatsAppInstanceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Config::set('services.evolution.base_url', 'http://evolution-test.local');
        Config::set('services.evolution.api_key', 'GLOBAL_FALLBACK_SECRET_KEY');
        Config::set('services.evolution.default_instance', 'default_inst');
        Config::set('services.evolution.timeout', 5);
    }

    private function createAccount(string $type = 'superAdmin', string $phone = '967770000001'): User
    {
        $user = new User([
            'name' => 'Test ' . ucfirst($type),
            'phone' => $phone,
            'type' => $type,
            'gender' => 'male',
            'is_banned' => false,
            'password' => Hash::make('password123'),
        ]);
        $user->save();

        return $user;
    }

    private function createWhatsAppInstance(array $overrides = []): WhatsAppInstance
    {
        return WhatsAppInstance::create(array_merge([
            'name' => 'otp_sender_1',
            'label' => 'رقم OTP الرئيسي',
            'api_key' => 'SUPER_SECRET_INSTANCE_API_KEY_998877',
            'phone_number' => '967781152674',
            'status' => 'disconnected',
            'is_active' => true,
            'sent_count' => 42,
            'last_error' => 'device JID disconnected',
            'cooldown_until' => now()->addMinutes(10),
        ], $overrides));
    }

    public function test_loading_standalone_whatsapp_page_dashboard_and_settings_sends_zero_external_http_requests(): void
    {
        Http::fake();

        $superAdmin = $this->createAccount('superAdmin');
        $this->createWhatsAppInstance();

        // 1. الصفحة المستقلة لإدارة نسخ الواتساب
        $standaloneResponse = $this->actingAs($superAdmin)->get(route('whatsapp-instances.index'));
        $standaloneResponse->assertOk();
        $standaloneResponse->assertSee('إدارة ومتابعة نسخ الواتساب');

        // 2. الداشبورد الرئيسي يعرض بانر التنبيه الآمن مع رابط للصفحة المستقلة بدون أي اتصال خارجي
        $dashboardResponse = $this->actingAs($superAdmin)->get(route('dashboard.index'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('data-testid="dashboard-whatsapp-alert"', false);
        $dashboardResponse->assertSee(route('whatsapp-instances.index'), false);

        // 3. صفحة الإعدادات العامة مستقلة تماماً ولا تحتوي على تبويب أو بطاقات ربط الواتساب
        $settingsResponse = $this->actingAs($superAdmin)->get(route('systems.index'));
        $settingsResponse->assertOk();
        $settingsResponse->assertDontSee('data-testid="whatsapp-reconnect-section"', false);
        $settingsResponse->assertDontSee('whatsappInstancesStandalone', false);

        Http::assertNothingSent();
    }

    public function test_multiple_disconnected_instances_render_isolated_reconnect_divs_and_hide_when_all_active_are_connected(): void
    {
        Http::fake();

        $superAdmin = $this->createAccount('superAdmin');

        $inst1 = $this->createWhatsAppInstance([
            'name' => 'otp_sender_1',
            'label' => 'نسخة الإرسال الأولى',
            'api_key' => 'SECRET_KEY_INST_1',
            'status' => 'disconnected',
            'is_active' => true,
        ]);

        $inst2 = $this->createWhatsAppInstance([
            'name' => 'otp_sender_2',
            'label' => 'نسخة الإرسال الثانية',
            'api_key' => 'SECRET_KEY_INST_2',
            'phone_number' => '967771112233',
            'status' => 'connecting',
            'is_active' => true,
        ]);

        $inst3 = $this->createWhatsAppInstance([
            'name' => 'otp_sender_3',
            'label' => 'نسخة الإرسال الثالثة',
            'api_key' => 'SECRET_KEY_INST_3',
            'phone_number' => '967733445566',
            'status' => 'disconnected',
            'is_active' => true,
        ]);

        $connectedInst = $this->createWhatsAppInstance([
            'name' => 'otp_sender_connected',
            'label' => 'نسخة متصلة فعالة',
            'api_key' => 'SECRET_KEY_INST_4',
            'status' => 'connected',
            'is_active' => true,
            'last_error' => null,
            'cooldown_until' => null,
        ]);

        // 1. التحقق من ظهور بطاقة مستقلة ومعزولة الـ DOM لكل رقم مفصول من الأرقام الثلاثة
        $disconnectedResponse = $this->actingAs($superAdmin)->get(route('whatsapp-instances.index'));
        $disconnectedResponse->assertOk();
        $disconnectedResponse->assertSee('data-testid="whatsapp-reconnect-section"', false);
        $disconnectedResponse->assertSee('تنبيه: أرقام واتساب مفصولة تحتاج إلى إعادة ربط');

        foreach ([$inst1, $inst2, $inst3] as $dInst) {
            $disconnectedResponse->assertSee('id="wa-reconnect-card-' . $dInst->id . '"', false);
            $disconnectedResponse->assertSee('id="qr-box-' . $dInst->id . '"', false);
            $disconnectedResponse->assertSee('id="pairing-box-' . $dInst->id . '"', false);
            $disconnectedResponse->assertSee('id="btn-reconnect-' . $dInst->id . '"', false);
            $disconnectedResponse->assertSee($dInst->label);
        }

        // النسخة المتصلة لا تظهر لها بطاقة فصل، لكنها تظهر في جدول المتابعة السفلي
        $disconnectedResponse->assertDontSee('id="wa-reconnect-card-' . $connectedInst->id . '"', false);
        $disconnectedResponse->assertSee('id="wa-table-row-' . $connectedInst->id . '"', false);

        // 2. عند اتصال جميع النسخ المفعّلة (حتى مع وجود نسخة غير مفعّلة مفصولة) يختفي قسم التنبيه تماماً
        $inst1->markConnected('967781152674');
        $inst2->markConnected('967771112233');
        $inst3->markConnected('967733445566');

        $this->createWhatsAppInstance([
            'name' => 'inactive_disconnected',
            'label' => 'نسخة موقوفة',
            'api_key' => 'SECRET_KEY_INST_5',
            'status' => 'disconnected',
            'is_active' => false,
        ]);

        $connectedResponse = $this->actingAs($superAdmin)->get(route('whatsapp-instances.index'));
        $connectedResponse->assertOk();
        $connectedResponse->assertDontSee('data-testid="whatsapp-reconnect-section"', false);
        $connectedResponse->assertDontSee('تنبيه: أرقام واتساب مفصولة تحتاج إلى إعادة ربط');

        Http::assertNothingSent();
    }

    public function test_api_key_is_never_leaked_in_html_or_any_json_response(): void
    {
        $secretKey = 'ULTRA_CONFIDENTIAL_WA_TOKEN_X91Z82';

        Http::fake([
            '*/instance/reconnect*' => Http::response(['status' => 'reconnecting'], 200),
            '*/instance/status*' => Http::response([
                'data' => ['Connected' => false, 'LoggedIn' => false, 'JID' => null],
            ], 200),
            '*/instance/connect*' => Http::response(['status' => 'ok'], 200),
            '*/instance/qr*' => Http::response([
                'data' => ['Qrcode' => 'iVBORw0KGgoAAAANSUhEUgAAAAUA', 'Code' => 'raw-qr'],
            ], 200),
            '*/instance/pair*' => Http::response([
                'data' => ['PairingCode' => 'WXYZ-5678'],
            ], 200),
            '*/instance/logout*' => Http::response(['status' => 'logged_out'], 200),
        ]);

        $superAdmin = $this->createAccount('superAdmin');
        $instance = $this->createWhatsAppInstance([
            'api_key' => $secretKey,
            'status' => 'disconnected',
        ]);

        // فحص HTML الصفحة المستقلة والداشبورد
        $htmlResponse = $this->actingAs($superAdmin)->get(route('whatsapp-instances.index'));
        $htmlResponse->assertOk();
        $this->assertStringNotContainsString($secretKey, $htmlResponse->getContent());

        $dashResponse = $this->actingAs($superAdmin)->get(route('dashboard.index'));
        $dashResponse->assertOk();
        $this->assertStringNotContainsString($secretKey, $dashResponse->getContent());

        // فحص جميع استجابات JSON
        $reconnectResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.reconnect', $instance));
        $this->assertStringNotContainsString($secretKey, $reconnectResp->getContent());

        $qrResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.qr', $instance));
        $this->assertStringNotContainsString($secretKey, $qrResp->getContent());

        $pairResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.pair', $instance), [
            'phone' => '+967 781-152-674',
        ]);
        $this->assertStringNotContainsString($secretKey, $pairResp->getContent());

        $statusResp = $this->actingAs($superAdmin)->getJson(route('whatsapp-instances.status', $instance));
        $this->assertStringNotContainsString($secretKey, $statusResp->getContent());

        $toggleResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.toggle-active', $instance));
        $this->assertStringNotContainsString($secretKey, $toggleResp->getContent());

        $logoutResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.logout', $instance));
        $this->assertStringNotContainsString($secretKey, $logoutResp->getContent());
    }

    public function test_quick_reconnect_succeeds_when_session_recovers_and_handles_still_closed_session(): void
    {
        Http::fake([
            '*/instance/reconnect*' => Http::response(['data' => ['message' => 'reconnected']], 200),
            '*/instance/status*' => Http::sequence()
                ->push([
                    'data' => [
                        'Connected' => true,
                        'LoggedIn' => true,
                        'JID' => '967781152674:21@s.whatsapp.net',
                    ],
                ], 200)
                ->push([
                    'data' => [
                        'Connected' => false,
                        'LoggedIn' => false,
                        'JID' => null,
                    ],
                ], 200),
        ]);

        $superAdmin = $this->createAccount('superAdmin');

        // 1. حالة استعادة الجلسة بنجاح عبر POST /instance/reconnect
        $instance1 = $this->createWhatsAppInstance([
            'name' => 'reconnect_ok_inst',
            'api_key' => "  reconnect_key_1 \n",
            'status' => 'disconnected',
            'last_error' => 'connection dropped',
            'cooldown_until' => now()->addMinutes(10),
        ]);

        $okResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.reconnect', $instance1));
        $okResp->assertOk()
            ->assertJson([
                'success' => true,
                'connected' => true,
                'status' => 'connected',
                'message' => 'تمت إعادة الاتصال بنجاح.',
            ]);

        $instance1->refresh();
        $this->assertSame('connected', $instance1->status);
        $this->assertNull($instance1->last_error);
        $this->assertNull($instance1->cooldown_until);

        Http::assertSent(function (HttpClientRequest $req) {
            return $req->method() === 'POST'
                && str_contains($req->url(), '/instance/reconnect')
                && ($req->header('apikey')[0] ?? null) === 'reconnect_key_1';
        });

        // 2. حالة بقاء الجلسة مغلقة وتوجيه المستخدم لاستخدام الباركود أو رمز الهاتف
        $instance2 = $this->createWhatsAppInstance([
            'name' => 'reconnect_closed_inst',
            'status' => 'disconnected',
        ]);

        $closedResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.reconnect', $instance2));
        $closedResp->assertOk()
            ->assertJson([
                'success' => false,
                'connected' => false,
                'message' => 'لم تنجح إعادة الاتصال السريع، يرجى الربط عبر الباركود أو رمز الهاتف.',
            ]);
        $this->assertSame('disconnected', $instance2->fresh()->status);
    }

    public function test_request_qr_and_pairing_code_succeed_with_confirmed_endpoints_and_normalize_payloads(): void
    {
        Http::fake([
            '*/instance/status*' => Http::response([
                'data' => ['Connected' => false, 'LoggedIn' => false, 'JID' => null],
            ], 200),
            '*/instance/qr*' => Http::sequence()
                ->push(['data' => ['Qrcode' => 'RAW_BASE64_STRING']], 200)
                ->push(['data' => ['Qrcode' => 'data:image/png;base64,ALREADY_PREFIXED']], 200)
                ->push(['data' => ['Qrcode' => '']], 200)
                ->push(['data' => ['Qrcode' => 'FALLBACK_QR_AFTER_CONNECT']], 200),
            '*/instance/connect*' => Http::response(['data' => ['status' => 'connecting']], 200),
            '*/instance/pair*' => Http::response([
                'data' => ['pairingCode' => 'K9P2-M4L8'],
            ], 200),
        ]);

        $superAdmin = $this->createAccount('superAdmin');
        $instance = $this->createWhatsAppInstance([
            'api_key' => "  trimmed_secret_key_123 \n",
            'status' => 'disconnected',
        ]);

        // 1. طلب QR Code مباشرة عبر GET /instance/qr بدون استدعاء connectInstance عندما يتوفر الباركود مباشرة
        $qrResponse = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.qr', $instance));
        $qrResponse->assertOk()
            ->assertJson([
                'success' => true,
                'already_connected' => false,
                'qr_base64' => 'data:image/png;base64,RAW_BASE64_STRING',
                'status' => 'connecting',
            ]);
        $this->assertSame('connecting', $instance->fresh()->status);
        Http::assertNotSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/instance/connect'));

        // 2. التأكد من عدم تكرار البادئة إذا كانت موجودة أصلاً
        $qrResponse2 = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.qr', $instance));
        $qrResponse2->assertOk()
            ->assertJsonPath('qr_base64', 'data:image/png;base64,ALREADY_PREFIXED');

        // 3. التحقق من الـ fallback لـ connectInstance إذا أعاد GET /instance/qr استجابة فارغة في المرة الأولى
        $qrResponse3 = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.qr', $instance));
        $qrResponse3->assertOk()
            ->assertJsonPath('qr_base64', 'data:image/png;base64,FALLBACK_QR_AFTER_CONNECT');

        // 4. طلب Pairing Code عبر POST /instance/pair مع تنظيف الرقم والـ apikey
        $pairResponse = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.pair', $instance), [
            'phone' => '+967 781-152-674',
        ]);
        $pairResponse->assertOk()
            ->assertJson([
                'success' => true,
                'already_connected' => false,
                'pairing_code' => 'K9P2-M4L8',
                'status' => 'connecting',
            ]);

        Http::assertSent(function (HttpClientRequest $req) {
            if (! str_contains($req->url(), '/instance/pair')) {
                return false;
            }

            return $req->method() === 'POST'
                && $req['phone'] === '967781152674'
                && ($req->header('apikey')[0] ?? null) === 'trimmed_secret_key_123';
        });
    }

    public function test_request_qr_and_pairing_code_handle_already_connected_instance_safely(): void
    {
        Http::fake([
            '*/instance/status*' => Http::response([
                'data' => [
                    'Connected' => true,
                    'LoggedIn' => true,
                    'JID' => '967771234567:44@s.whatsapp.net',
                ],
            ], 200),
        ]);

        $superAdmin = $this->createAccount('superAdmin');
        $instance1 = $this->createWhatsAppInstance([
            'name' => 'inst_qr_open',
            'status' => 'disconnected',
            'last_error' => 'old error',
            'cooldown_until' => now()->addMinutes(15),
        ]);

        $qrResponse = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.qr', $instance1));
        $qrResponse->assertOk()
            ->assertJson([
                'success' => true,
                'already_connected' => true,
                'status' => 'connected',
            ]);

        $instance1->refresh();
        $this->assertSame('connected', $instance1->status);
        $this->assertSame('967771234567', $instance1->phone_number);
        $this->assertNull($instance1->last_error);
        $this->assertNull($instance1->cooldown_until);

        $instance2 = $this->createWhatsAppInstance([
            'name' => 'inst_pair_open',
            'status' => 'disconnected',
        ]);

        $pairResponse = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.pair', $instance2), [
            'phone' => '967771234567',
        ]);
        $pairResponse->assertOk()
            ->assertJson([
                'success' => true,
                'already_connected' => true,
                'status' => 'connected',
            ]);
        $this->assertSame('connected', $instance2->fresh()->status);

        // التأكد أنه لم يتم استدعاء connect أو qr أو pair نهائياً
        Http::assertNotSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/instance/connect'));
        Http::assertNotSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/instance/qr'));
        Http::assertNotSent(fn (HttpClientRequest $req) => str_contains($req->url(), '/instance/pair'));
    }

    public function test_check_status_marks_connected_clears_error_and_cooldown_and_preserves_phone_when_jid_is_empty(): void
    {
        Http::fake([
            '*/instance/status*' => Http::response([
                'data' => [
                    'Connected' => true,
                    'LoggedIn' => true,
                    'JID' => '',
                ],
            ], 200),
        ]);

        $superAdmin = $this->createAccount('superAdmin');
        $instance = $this->createWhatsAppInstance([
            'phone_number' => '967780009988',
            'status' => 'connecting',
            'last_error' => 'Timed out previously',
            'cooldown_until' => now()->addMinutes(12),
        ]);

        $response = $this->actingAs($superAdmin)->getJson(route('whatsapp-instances.status', $instance));

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'connected' => true,
                'status' => 'connected',
                'phone_number' => '967780009988',
            ]);

        $instance->refresh();
        $this->assertSame('connected', $instance->status);
        $this->assertSame('967780009988', $instance->phone_number);
        $this->assertNull($instance->last_error);
        $this->assertNull($instance->cooldown_until);
    }

    public function test_evolution_failures_and_timeouts_return_clean_json_without_unhandled_500_errors(): void
    {
        Http::fake([
            '*/instance/reconnect*' => fn () => throw new ConnectionException('Reconnect timed out'),
            '*/instance/status*' => Http::response(['data' => ['Connected' => false, 'LoggedIn' => false]], 200),
            '*/instance/connect*' => fn () => throw new ConnectionException('Connection timed out'),
            '*/instance/qr*' => Http::response('Internal Server Error', 500),
            '*/instance/pair*' => Http::response(['error' => 'pair failed'], 500),
            '*/instance/logout*' => fn () => throw new ConnectionException('Evolution unreachable'),
        ]);

        $superAdmin = $this->createAccount('superAdmin');
        $instance = $this->createWhatsAppInstance([
            'api_key' => 'SECRET_NO_LEAK_ON_ERROR',
        ]);

        $reconnectResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.reconnect', $instance));
        $reconnectResp->assertStatus(422)
            ->assertJson(['success' => false, 'connected' => false]);
        $this->assertStringNotContainsString('SECRET_NO_LEAK_ON_ERROR', $reconnectResp->getContent());

        $qrResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.qr', $instance));
        $qrResp->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertStringNotContainsString('SECRET_NO_LEAK_ON_ERROR', $qrResp->getContent());

        $pairResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.pair', $instance), [
            'phone' => '967781152674',
        ]);
        $pairResp->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertStringNotContainsString('SECRET_NO_LEAK_ON_ERROR', $pairResp->getContent());

        $logoutResp = $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.logout', $instance));
        $logoutResp->assertStatus(422)
            ->assertJson(['success' => false]);
        $this->assertStringNotContainsString('SECRET_NO_LEAK_ON_ERROR', $logoutResp->getContent());
    }

    public function test_guests_and_unauthorized_users_are_blocked(): void
    {
        Http::fake();

        $instance = $this->createWhatsAppInstance();

        // 1. زائر غير مسجّل الدخول (Guest)
        $this->get(route('whatsapp-instances.index'))->assertRedirect('/login');
        $this->postJson(route('whatsapp-instances.reconnect', $instance))->assertUnauthorized();
        $this->postJson(route('whatsapp-instances.qr', $instance))->assertUnauthorized();
        $this->getJson(route('whatsapp-instances.status', $instance))->assertUnauthorized();

        // 2. مستخدم عادي (user) ممنوع (403)، بينما المشرف (admin) مسموح له بالدخول
        $regularUser = $this->createAccount('user', '967770000010');
        $regularAdmin = $this->createAccount('admin', '967770000011');

        $this->actingAs($regularUser)
            ->get(route('whatsapp-instances.index'))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->postJson(route('whatsapp-instances.reconnect', $instance))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->postJson(route('whatsapp-instances.qr', $instance))
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->postJson(route('whatsapp-instances.pair', $instance), ['phone' => '967781152674'])
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->getJson(route('whatsapp-instances.status', $instance))
            ->assertForbidden();

        // المشرف العادي (admin) يستطيع الوصول إلى الصفحة المستقلة والداشبورد بدون طلبات HTTP خارجية
        $this->actingAs($regularAdmin)
            ->get(route('whatsapp-instances.index'))
            ->assertOk();

        $this->actingAs($regularAdmin)
            ->get(route('dashboard.index'))
            ->assertOk()
            ->assertSee('data-testid="dashboard-whatsapp-alert"', false);

        Http::assertNothingSent();
    }

    public function test_disconnect_instance_endpoint_and_fail_safe_ui_when_whatsapp_table_has_error(): void
    {
        Http::fake([
            '*/instance/disconnect*' => Http::response(['data' => ['status' => 'disconnected']], 200),
        ]);

        $service = app(EvolutionApiService::class);
        $result = $service->disconnectInstance("  temp_disconnect_key \n");
        $this->assertTrue($result['success']);

        Http::assertSent(function (HttpClientRequest $req) {
            return $req->method() === 'POST'
                && str_contains($req->url(), '/instance/disconnect')
                && ($req->header('apikey')[0] ?? null) === 'temp_disconnect_key';
        });

        // عزل الأخطاء (Fail-Safe UI): حتى لو تعطل جدول whatsapp_instances لا ينكسر الداشبورد ولا الصفحة المستقلة
        $superAdmin = $this->createAccount('superAdmin', '967770000099');
        Schema::dropIfExists('whatsapp_instances');

        $this->actingAs($superAdmin)->get(route('dashboard.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('whatsapp-instances.index'))->assertOk();
    }

    public function test_all_whatsapp_actions_are_recorded_in_activity_logs_without_polling_spam(): void
    {
        $secretKey = 'ACTIVITY_LOG_SECRET_KEY_778899';

        Http::fake([
            '*/instance/reconnect*' => Http::response(['status' => 'reconnecting'], 200),
            '*/instance/status*' => Http::sequence()
                ->push(['data' => ['Connected' => false, 'LoggedIn' => false]], 200) // reconnect check
                ->push(['data' => ['Connected' => false, 'LoggedIn' => false]], 200) // qr pre-check
                ->push(['data' => ['Connected' => false, 'LoggedIn' => false]], 200) // pair pre-check
                ->push(['data' => ['Connected' => false, 'LoggedIn' => false]], 200) // manual checkStatus
                ->push(['data' => ['Connected' => false, 'LoggedIn' => false]], 200) // poll while waiting (should NOT log)
                ->push(['data' => ['Connected' => true, 'LoggedIn' => true, 'JID' => '967781152674:10@s.whatsapp.net']], 200), // poll connected (SHOULD log)
            '*/instance/qr*' => Http::response(['data' => ['Qrcode' => 'QR_LOG_TEST']], 200),
            '*/instance/pair*' => Http::response(['data' => ['PairingCode' => 'ABCD-1234']], 200),
            '*/instance/logout*' => Http::response(['status' => 'logged_out'], 200),
        ]);

        $superAdmin = $this->createAccount('superAdmin', '967770000088');
        $instance = $this->createWhatsAppInstance([
            'api_key' => $secretKey,
            'status' => 'disconnected',
        ]);

        // 1. إعادة اتصال سريع
        $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.reconnect', $instance))->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'reconnect',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        // 2. طلب QR (مُستثنى من السجل للسوبر أدمن)
        $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.qr', $instance))->assertOk();
        $this->assertDatabaseMissing('activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'qr_request',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        // 3. طلب Pairing Code (مُستثنى من السجل للسوبر أدمن)
        $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.pair', $instance), [
            'phone' => '967781152674',
        ])->assertOk();
        $this->assertDatabaseMissing('activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'pair_request',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        // 4. فحص الحالة اليدوي (مُستثنى من السجل للسوبر أدمن)
        $this->actingAs($superAdmin)->getJson(route('whatsapp-instances.status', $instance) . '?source=manual')->assertOk();
        $this->assertDatabaseMissing('activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'check_status',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        // 5. الفحص التلقائي (Polling) أثناء الانتظار لا يُغرق جدول السجلات
        $countBeforePoll = \App\Models\activity_log::count();
        $this->actingAs($superAdmin)->getJson(route('whatsapp-instances.status', $instance) . '?source=poll')->assertOk();
        $this->assertSame($countBeforePoll, \App\Models\activity_log::count());

        // 6. الفحص التلقائي (Polling) عند اكتمال الربط يسجل عملية connected
        $this->actingAs($superAdmin)->getJson(route('whatsapp-instances.status', $instance) . '?source=poll')->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'connected',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        // 7. تبديل التفعيل وتسجيل الخروج
        $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.toggle-active', $instance))->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'toggle_active',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        $this->actingAs($superAdmin)->postJson(route('whatsapp-instances.logout', $instance))->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'logout',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        // التأكد من أن عمليات المشرف العادي (admin) في الفحص وطلب الكود تُسجَّل في activity_logs
        $regularAdmin = $this->createAccount('admin', '967770000089');
        Http::fake([
            '*/instance/status*' => Http::response(['data' => ['Connected' => false, 'LoggedIn' => false]], 200),
            '*/instance/qr*' => Http::response(['data' => ['Qrcode' => 'QR_ADMIN_TEST']], 200),
            '*/instance/pair*' => Http::response(['data' => ['PairingCode' => 'EFGH-5678']], 200),
        ]);

        $this->actingAs($regularAdmin)->postJson(route('whatsapp-instances.qr', $instance))->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $regularAdmin->id,
            'action' => 'qr_request',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        $this->actingAs($regularAdmin)->postJson(route('whatsapp-instances.pair', $instance), [
            'phone' => '967781152674',
        ])->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $regularAdmin->id,
            'action' => 'pair_request',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        $this->actingAs($regularAdmin)->getJson(route('whatsapp-instances.status', $instance) . '?source=manual')->assertOk();
        $this->assertDatabaseHas('activity_logs', [
            'admin_id' => $regularAdmin->id,
            'action' => 'check_status',
            'model_name' => 'WhatsAppInstance',
            'model_id' => $instance->id,
        ]);

        // التأكد من عدم تسريب api_key أو رمز الربط داخل وصف السجلات
        $allDescriptions = \App\Models\activity_log::pluck('description')->implode(' ');
        $this->assertStringNotContainsString($secretKey, $allDescriptions);
        $this->assertStringNotContainsString('ABCD-1234', $allDescriptions);
        $this->assertStringNotContainsString('EFGH-5678', $allDescriptions);
    }
}
