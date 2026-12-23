<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class WhatsAppInstance extends Model
{
    protected $table = 'whatsapp_instances';
    protected $fillable = [
        'name',
        'label',
        'api_key',
        'phone_number',
        'status',
        'is_active',
        'last_used_at',
        'cooldown_until',
        'last_error',
        'sent_count',
    ];
    protected $casts = [
        'is_active' => 'boolean',
        'last_used_at' => 'datetime',
        'cooldown_until' => 'datetime',
    ];
    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where('status', 'connected')
            ->where(function (Builder $q) {
                $q->whereNull('cooldown_until')
                  ->orWhere('cooldown_until', '<=', now());
            })
            ->orderByRaw('last_used_at IS NOT NULL, last_used_at ASC');
    }
    public function markUsed(): void
    {
        $this->update([
            'last_used_at' => now(),
            'last_error' => null,
            'sent_count' => $this->sent_count + 1,
        ]);
    }
     public function markConnected(?string $phoneNumber = null): void
    {
        $data = [
            'status' => 'connected',
            'cooldown_until' => null,
            'last_error' => null,
        ];

        if ($phoneNumber) {
            $data['phone_number'] = $phoneNumber;
        }

        $this->update($data);
    }

    public function markDisconnected(string $error): void
    {
        $this->update([
            'status' => 'disconnected',
            'last_error' => $error,
            'cooldown_until' => now()->addMinutes(15),
        ]);
    }

    public function markCooldown(string $error, int $minutes = 10): void
    {
        $this->update([
            'last_error' => $error,
            'cooldown_until' => now()->addMinutes($minutes),
        ]);
    }
}
