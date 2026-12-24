<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppMessageLog extends Model
{
    use MassPrunable;

    protected $table = 'whatsapp_message_logs';

    // حالات الإرسال
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';

    // حالات الدخول (الأهم لتتبع OTP مقابل بدون OTP)
    public const OUTCOME_PENDING = 'pending';
    public const OUTCOME_VERIFIED_WITH_OTP = 'verified_with_otp';
    public const OUTCOME_BYPASSED_WITHOUT_OTP = 'bypassed_without_otp';
    public const OUTCOME_NOT_APPLICABLE = 'not_applicable';

    // المزوّدون
    public const PROVIDER_EVOLUTION = 'evolution';
    public const PROVIDER_EVOLUTION_LEGACY = 'evolution_legacy';
    public const PROVIDER_META = 'meta';
    public const PROVIDER_NONE = 'none';

    // أكواد الأخطاء المصنّفة تلقائياً
    public const ERROR_463 = 'error_463';
    public const ERROR_NOT_REGISTERED = 'not_registered';
    public const ERROR_DEVICE_JID_MISSING = 'device_jid_missing';
    public const ERROR_TIMEOUT = 'timeout';
    public const ERROR_CONNECTION_REFUSED = 'connection_refused';
    public const ERROR_BAD_REQUEST_400 = 'bad_request_400';
    public const ERROR_NO_ACTIVE_INSTANCE = 'no_active_instance';
    public const ERROR_OTP_DISABLED = 'otp_disabled';
    public const ERROR_OTHER = 'other';

    protected $fillable = [
        'correlation_id',
        'user_id',
        'user_type',
        'purpose',
        'whatsapp_instance_id',
        'provider',
        'sender_name',
        'sender_phone',
        'recipient_phone',
        'raw_recipient_phone',
        'message_body',
        'status',
        'auth_outcome',
        'verified_at',
        'request_url',
        'request_payload',
        'http_status',
        'response_payload',
        'error_code',
        'error_message',
        'duration_ms',
        'ip_address',
        'device_id',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'http_status' => 'integer',
        'duration_ms' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subDays(90));
    }

    public function instance(): BelongsTo
    {
        return $this->belongsTo(WhatsAppInstance::class, 'whatsapp_instance_id');
    }

    public function whatsappInstance(): BelongsTo
    {
        return $this->belongsTo(WhatsAppInstance::class, 'whatsapp_instance_id');
    }

    public function scopeSent(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_SENT);
    }

    public function scopeFailed(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED);
    }

    public function scopeVerifiedWithOtp(Builder $query): Builder
    {
        return $query->where('auth_outcome', self::OUTCOME_VERIFIED_WITH_OTP);
    }

    public function scopeBypassedWithoutOtp(Builder $query): Builder
    {
        return $query->where('auth_outcome', self::OUTCOME_BYPASSED_WITHOUT_OTP);
    }
}
