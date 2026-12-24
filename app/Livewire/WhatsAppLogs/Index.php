<?php

namespace App\Livewire\WhatsAppLogs;

use App\Models\Driver;
use App\Models\User;
use App\Models\WhatsAppInstance;
use App\Models\WhatsAppMessageLog;
use App\Services\WhatsApp\WhatsAppMessageLogService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'custom-pagination';

    private const ALLOWED_PER_PAGE = [25, 50, 100];

    private const SENSITIVE_KEYS = [
        'apikey',
        'api_key',
        'authorization',
        'token',
        'access_token',
        'secret',
        'password',
    ];

    // ── Filters ──
    public string $search = '';
    public string $authOutcome = 'all';
    public string $purpose = 'all';
    public string $status = 'all';
    public string $errorCode = 'all';
    public string $senderFilter = 'all';
    public string $userType = 'all';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $datePreset = '7d';
    public int $perPage = 25;

    // ── Details Modal ──
    public ?int $selectedLogId = null;
    public bool $detailsModalOpen = false;

    // ملاحظة: لا نُدرج 'page' هنا لتجنب أي ReflectionException في Livewire 3؛ WithPagination يتولاها تلقائياً
    protected $queryString = [
        'search' => ['except' => ''],
        'authOutcome' => ['except' => 'all'],
        'purpose' => ['except' => 'all'],
        'status' => ['except' => 'all'],
        'errorCode' => ['except' => 'all'],
        'senderFilter' => ['except' => 'all'],
        'userType' => ['except' => 'all'],
        'dateFrom' => ['except' => ''],
        'dateTo' => ['except' => ''],
        'datePreset' => ['except' => '7d'],
        'perPage' => ['except' => 25],
    ];

    public function mount(): void
    {
        $this->ensureSuperAdmin();

        if (! in_array($this->perPage, self::ALLOWED_PER_PAGE, true)) {
            $this->perPage = 25;
        }

        if ($this->datePreset === '7d' && $this->dateFrom === '' && $this->dateTo === '') {
            $this->dateFrom = now()->subDays(6)->toDateString();
            $this->dateTo = now()->toDateString();
        }
    }

    public function hydrate(): void
    {
        $this->ensureSuperAdmin();
    }

    private function ensureSuperAdmin(): void
    {
        abort_unless(Auth::user()?->type === 'superAdmin', 403);
    }

    // ── Filter Update Hooks (Always Reset Page) ──
    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAuthOutcome(): void
    {
        $this->resetPage();
    }

    public function updatedPurpose(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedErrorCode(): void
    {
        $this->resetPage();
    }

    public function updatedSenderFilter(): void
    {
        $this->resetPage();
    }

    public function updatedUserType(): void
    {
        $this->resetPage();
    }

    public function updatedDateFrom(): void
    {
        $this->datePreset = 'custom';
        $this->resetPage();
    }

    public function updatedDateTo(): void
    {
        $this->datePreset = 'custom';
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        if (! in_array($this->perPage, self::ALLOWED_PER_PAGE, true)) {
            $this->perPage = 25;
        }
        $this->resetPage();
    }

    public function setDatePreset(string $preset): void
    {
        $this->ensureSuperAdmin();

        switch ($preset) {
            case 'today':
                $this->datePreset = 'today';
                $this->dateFrom = now()->toDateString();
                $this->dateTo = now()->toDateString();
                break;
            case '7d':
                $this->datePreset = '7d';
                $this->dateFrom = now()->subDays(6)->toDateString();
                $this->dateTo = now()->toDateString();
                break;
            case '30d':
                $this->datePreset = '30d';
                $this->dateFrom = now()->subDays(29)->toDateString();
                $this->dateTo = now()->toDateString();
                break;
            case 'all':
                $this->datePreset = 'all';
                $this->dateFrom = '';
                $this->dateTo = '';
                break;
            default:
                return;
        }

        $this->resetPage();
    }

    public function applyQuickFilter(string $kpi): void
    {
        $this->ensureSuperAdmin();

        $this->status = 'all';
        $this->authOutcome = 'all';
        $this->errorCode = 'all';

        switch ($kpi) {
            case 'sent':
                $this->status = WhatsAppMessageLog::STATUS_SENT;
                break;
            case 'failed':
                $this->status = WhatsAppMessageLog::STATUS_FAILED;
                break;
            case 'bypassed':
                $this->authOutcome = WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP;
                break;
            case 'verified':
                $this->authOutcome = WhatsAppMessageLog::OUTCOME_VERIFIED_WITH_OTP;
                break;
            case 'not_registered':
                $this->errorCode = WhatsAppMessageLog::ERROR_NOT_REGISTERED;
                break;
            case 'total':
            default:
                break;
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->ensureSuperAdmin();

        $this->search = '';
        $this->authOutcome = 'all';
        $this->purpose = 'all';
        $this->status = 'all';
        $this->errorCode = 'all';
        $this->senderFilter = 'all';
        $this->userType = 'all';
        $this->perPage = 25;
        $this->datePreset = '7d';
        $this->dateFrom = now()->subDays(6)->toDateString();
        $this->dateTo = now()->toDateString();
        $this->resetPage();
    }

    public function openDetails(int $logId): void
    {
        $this->ensureSuperAdmin();

        $this->selectedLogId = $logId;
        $this->detailsModalOpen = true;
    }

    public function closeDetails(): void
    {
        $this->detailsModalOpen = false;
        $this->selectedLogId = null;
    }

    // ── Computed: Dynamic Sender Instances (Never select api_key) ──
    #[Computed]
    public function instances(): Collection
    {
        try {
            return WhatsAppInstance::query()
                ->select(['id', 'name', 'label', 'phone_number', 'status', 'is_active'])
                ->orderBy('id')
                ->get();
        } catch (\Throwable $e) {
            Log::warning('WhatsAppLogs: failed loading instances list: ' . $e->getMessage());

            return collect();
        }
    }

    // ── Computed: KPI Stats scoped to selected date range ──
    #[Computed]
    public function stats(): array
    {
        try {
            $query = $this->applyDateRange(WhatsAppMessageLog::query());

            $sentStatus = WhatsAppMessageLog::STATUS_SENT;
            $failedStatus = WhatsAppMessageLog::STATUS_FAILED;
            $bypassedOutcome = WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP;
            $verifiedOutcome = WhatsAppMessageLog::OUTCOME_VERIFIED_WITH_OTP;
            $notRegisteredError = WhatsAppMessageLog::ERROR_NOT_REGISTERED;

            $row = $query->selectRaw("
                COUNT(*) as total,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as sent_count,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as failed_count,
                COALESCE(SUM(CASE WHEN auth_outcome = ? THEN 1 ELSE 0 END), 0) as bypassed_count,
                COALESCE(SUM(CASE WHEN auth_outcome = ? THEN 1 ELSE 0 END), 0) as verified_count,
                COALESCE(SUM(CASE WHEN error_code = ? THEN 1 ELSE 0 END), 0) as not_registered_count
            ", [
                $sentStatus,
                $failedStatus,
                $bypassedOutcome,
                $verifiedOutcome,
                $notRegisteredError,
            ])->first();

            $total = (int) ($row->total ?? 0);
            $sent = (int) ($row->sent_count ?? 0);

            return [
                'total' => $total,
                'sent' => $sent,
                'success_rate' => $total > 0 ? round(($sent / $total) * 100, 1) : 0.0,
                'failed' => (int) ($row->failed_count ?? 0),
                'bypassed' => (int) ($row->bypassed_count ?? 0),
                'verified' => (int) ($row->verified_count ?? 0),
                'not_registered' => (int) ($row->not_registered_count ?? 0),
            ];
        } catch (\Throwable $e) {
            Log::warning('WhatsAppLogs: failed computing stats: ' . $e->getMessage());

            return [
                'total' => 0,
                'sent' => 0,
                'success_rate' => 0.0,
                'failed' => 0,
                'bypassed' => 0,
                'verified' => 0,
                'not_registered' => 0,
            ];
        }
    }

    public function render()
    {
        $perPage = in_array($this->perPage, self::ALLOWED_PER_PAGE, true) ? $this->perPage : 25;

        $query = $this->buildFilteredQuery();
        $logs = $query->orderByDesc('id')->paginate($perPage);

        $selectedLog = null;
        $correlationChain = collect();

        if ($this->detailsModalOpen && $this->selectedLogId) {
            $selectedLog = WhatsAppMessageLog::query()
                ->with(['whatsappInstance:id,name,label,phone_number'])
                ->find($this->selectedLogId);

            if ($selectedLog) {
                $correlationChain = WhatsAppMessageLog::query()
                    ->with(['whatsappInstance:id,name,label,phone_number'])
                    ->where('correlation_id', $selectedLog->correlation_id)
                    ->orderBy('id')
                    ->get();
            }
        }

        // جمع أسماء الحسابات دفعة واحدة لمنع N+1 (فقط لصفوف الصفحة الحالية + سلسلة التفاصيل إن كانت مفتوحة)
        $rowsForAccounts = collect($logs->items());
        if ($selectedLog) {
            $rowsForAccounts->push($selectedLog);
        }
        if ($correlationChain->isNotEmpty()) {
            $rowsForAccounts = $rowsForAccounts->merge($correlationChain);
        }

        $accountMap = $this->resolveAccountsMap($rowsForAccounts);

        $activeKpi = $this->resolveActiveKpi();

        return view('livewire.whatsapp-logs.index', [
            'logs' => $logs,
            'accountMap' => $accountMap,
            'selectedLog' => $selectedLog,
            'correlationChain' => $correlationChain,
            'activeKpi' => $activeKpi,
            'formattedRequestPayload' => $selectedLog ? $this->formatPrettyJson($selectedLog->request_payload) : null,
            'formattedResponsePayload' => $selectedLog ? $this->formatPrettyJson($selectedLog->response_payload) : null,
        ]);
    }

    private function buildFilteredQuery(): Builder
    {
        $query = WhatsAppMessageLog::query()
            ->with(['whatsappInstance:id,name,label,phone_number']);

        $this->applyDateRange($query);

        $search = trim($this->search);
        if ($search !== '') {
            $like = '%' . $search . '%';
            $normalizedDigits = app(WhatsAppMessageLogService::class)->normalizePhone($search);

            $matchedUserIds = User::withTrashed()
                ->where('name', 'like', $like)
                ->limit(200)
                ->pluck('id');

            $matchedDriverIds = Driver::query()
                ->where('name', 'like', $like)
                ->limit(200)
                ->pluck('id');

            $query->where(function (Builder $q) use ($like, $normalizedDigits, $matchedUserIds, $matchedDriverIds) {
                $q->where('recipient_phone', 'like', $like)
                    ->orWhere('raw_recipient_phone', 'like', $like)
                    ->orWhere('ip_address', 'like', $like)
                    ->orWhere('correlation_id', 'like', $like);

                if ($normalizedDigits !== '' && $normalizedDigits !== trim($this->search)) {
                    $q->orWhere('recipient_phone', 'like', '%' . $normalizedDigits . '%');
                }

                if ($matchedUserIds->isNotEmpty()) {
                    $q->orWhere(function (Builder $sub) use ($matchedUserIds) {
                        $sub->whereIn('user_type', ['user', 'admin'])
                            ->whereIn('user_id', $matchedUserIds);
                    });
                }

                if ($matchedDriverIds->isNotEmpty()) {
                    $q->orWhere(function (Builder $sub) use ($matchedDriverIds) {
                        $sub->where('user_type', 'driver')
                            ->whereIn('user_id', $matchedDriverIds);
                    });
                }
            });
        }

        if ($this->authOutcome !== 'all') {
            $query->where('auth_outcome', $this->authOutcome);
        }

        if ($this->purpose !== 'all') {
            $query->where('purpose', $this->purpose);
        }

        if ($this->status !== 'all') {
            $query->where('status', $this->status);
        }

        if ($this->errorCode !== 'all') {
            $query->where('error_code', $this->errorCode);
        }

        if ($this->userType !== 'all') {
            $query->where('user_type', $this->userType);
        }

        if ($this->senderFilter !== 'all') {
            if (str_starts_with($this->senderFilter, 'instance:')) {
                $instanceId = (int) substr($this->senderFilter, strlen('instance:'));
                if ($instanceId > 0) {
                    $query->where('whatsapp_instance_id', $instanceId);
                }
            } elseif (in_array($this->senderFilter, [
                WhatsAppMessageLog::PROVIDER_META,
                WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY,
                WhatsAppMessageLog::PROVIDER_NONE,
            ], true)) {
                $query->where('provider', $this->senderFilter);
            }
        }

        return $query;
    }

    private function applyDateRange(Builder $query): Builder
    {
        if ($this->dateFrom !== '') {
            try {
                $query->where('created_at', '>=', Carbon::parse($this->dateFrom)->startOfDay());
            } catch (\Throwable $e) {
                // تجاهل تاريخ غير صالح
            }
        }

        if ($this->dateTo !== '') {
            try {
                $query->where('created_at', '<=', Carbon::parse($this->dateTo)->endOfDay());
            } catch (\Throwable $e) {
                // تجاهل تاريخ غير صالح
            }
        }

        return $query;
    }

    private function resolveAccountsMap(Collection $logs): array
    {
        $userIds = $logs
            ->filter(fn ($log) => in_array($log->user_type, ['user', 'admin'], true) && ! empty($log->user_id))
            ->pluck('user_id')
            ->unique()
            ->values();

        $driverIds = $logs
            ->filter(fn ($log) => $log->user_type === 'driver' && ! empty($log->user_id))
            ->pluck('user_id')
            ->unique()
            ->values();

        $map = [];

        if ($userIds->isNotEmpty()) {
            $users = User::withTrashed()
                ->select(['id', 'name', 'phone', 'type', 'deleted_at'])
                ->whereIn('id', $userIds)
                ->get();

            foreach ($users as $user) {
                $map["user:{$user->id}"] = [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'deleted' => $user->deleted_at !== null,
                    'url' => route('users.show', $user->id),
                ];
                $map["admin:{$user->id}"] = $map["user:{$user->id}"];
            }
        }

        if ($driverIds->isNotEmpty()) {
            $drivers = Driver::query()
                ->select(['id', 'name', 'phone'])
                ->whereIn('id', $driverIds)
                ->get();

            foreach ($drivers as $driver) {
                $map["driver:{$driver->id}"] = [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'phone' => $driver->phone,
                    'deleted' => false,
                    'url' => route('drivers.show', $driver->id),
                ];
            }
        }

        return $map;
    }

    private function resolveActiveKpi(): ?string
    {
        if ($this->authOutcome === WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP && $this->status === 'all' && $this->errorCode === 'all') {
            return 'bypassed';
        }
        if ($this->authOutcome === WhatsAppMessageLog::OUTCOME_VERIFIED_WITH_OTP && $this->status === 'all' && $this->errorCode === 'all') {
            return 'verified';
        }
        if ($this->status === WhatsAppMessageLog::STATUS_SENT && $this->authOutcome === 'all' && $this->errorCode === 'all') {
            return 'sent';
        }
        if ($this->status === WhatsAppMessageLog::STATUS_FAILED && $this->authOutcome === 'all' && $this->errorCode === 'all') {
            return 'failed';
        }
        if ($this->errorCode === WhatsAppMessageLog::ERROR_NOT_REGISTERED && $this->status === 'all' && $this->authOutcome === 'all') {
            return 'not_registered';
        }
        if ($this->status === 'all' && $this->authOutcome === 'all' && $this->errorCode === 'all') {
            return 'total';
        }

        return null;
    }

    private function formatPrettyJson(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $sanitized = $this->redactSensitive($decoded);

                return json_encode($sanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: $value;
            }

            return $value;
        }

        if (is_array($value)) {
            $sanitized = $this->redactSensitive($value);

            return json_encode($sanitized, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: null;
        }

        return (string) $value;
    }

    private function redactSensitive(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $val) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
                continue;
            }

            $clean[$key] = is_array($val) ? $this->redactSensitive($val) : $val;
        }

        return $clean;
    }

    // ── Arabic Labels ──
    public function purposeLabel(?string $purpose): string
    {
        return match ($purpose) {
            'otp_register' => 'تسجيل حساب جديد',
            'otp_login' => 'تسجيل دخول',
            'otp_resend' => 'إعادة إرسال رمز',
            'otp_forgot_password' => 'استعادة كلمة المرور',
            'otp' => 'رمز تحقق (OTP)',
            'notification' => 'إشعار نظام',
            default => $purpose ?: '—',
        };
    }

    public function authOutcomeLabel(?string $outcome): string
    {
        return match ($outcome) {
            WhatsAppMessageLog::OUTCOME_BYPASSED_WITHOUT_OTP => 'دخل بدون تحقق',
            WhatsAppMessageLog::OUTCOME_VERIFIED_WITH_OTP => 'تحقق بـ OTP',
            WhatsAppMessageLog::OUTCOME_PENDING => 'معلّق',
            WhatsAppMessageLog::OUTCOME_NOT_APPLICABLE => 'غير منطبق',
            default => $outcome ?: '—',
        };
    }

    public function errorCodeLabel(?string $code): string
    {
        return match ($code) {
            WhatsAppMessageLog::ERROR_NOT_REGISTERED => 'غير مسجّل في واتساب',
            WhatsAppMessageLog::ERROR_463 => 'تقييد واتساب (463)',
            WhatsAppMessageLog::ERROR_DEVICE_JID_MISSING => 'الجلسة مفصولة (JID)',
            WhatsAppMessageLog::ERROR_TIMEOUT => 'انتهاء المهلة (Timeout)',
            WhatsAppMessageLog::ERROR_CONNECTION_REFUSED => 'تعذر الاتصال بالسيرفر',
            WhatsAppMessageLog::ERROR_BAD_REQUEST_400 => 'طلب غير صالح (400)',
            WhatsAppMessageLog::ERROR_NO_ACTIVE_INSTANCE => 'لا توجد نسخة متصلة',
            WhatsAppMessageLog::ERROR_OTP_DISABLED => 'OTP معطّل بالإعدادات',
            WhatsAppMessageLog::ERROR_OTHER => 'خطأ آخر',
            null, '' => '—',
            default => $code,
        };
    }

    public function providerLabel(?string $provider): string
    {
        return match ($provider) {
            WhatsAppMessageLog::PROVIDER_EVOLUTION => 'Evolution',
            WhatsAppMessageLog::PROVIDER_EVOLUTION_LEGACY => 'Evolution (Legacy)',
            WhatsAppMessageLog::PROVIDER_META => 'Meta Cloud',
            WhatsAppMessageLog::PROVIDER_NONE => 'بدون مزوّد',
            default => $provider ?: '—',
        };
    }

    public function userTypeLabel(?string $type): string
    {
        return match ($type) {
            'user' => 'عميل',
            'driver' => 'سائق',
            'admin' => 'مشرف',
            default => 'غير محدد',
        };
    }
}
