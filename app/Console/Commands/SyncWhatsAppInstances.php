<?php

namespace App\Console\Commands;

use App\Models\WhatsAppInstance;
use App\Services\Evolution\EvolutionApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncWhatsAppInstances extends Command
{
    /**
     * الافتراضي يفحص المفصولة فقط؛ وخيار --all يفحص كل الأرقام المفعّلة عند الحاجة.
     */
    protected $signature = 'whatsapp:sync-instances {--all : فحص جميع النسخ المفعلة وليس المفصولة فقط}';

    protected $description = 'فحص حالة نسخ الواتساب المفصولة وتحديثها تلقائياً عند عودة الاتصال';

    public function handle(EvolutionApiService $evolutionApiService): int
    {
        $query = WhatsAppInstance::where('is_active', true);

        if (! $this->option('all')) {
            $query->whereIn('status', ['disconnected', 'connecting']);
        }

        $instances = $query->get();

        if ($instances->isEmpty()) {
            $this->info('لا توجد نسخ مفصولة تحتاج إلى فحص.');
            return self::SUCCESS;
        }

        foreach ($instances as $instance) {
            $result = $evolutionApiService->checkConnectionState(
                $instance->name,
                $instance->api_key
            );

            $state = $result['instance']['state'] ?? 'close';

            if ($state === 'open') {
                $phoneNumber = $this->extractPhoneFromJid($result['jid'] ?? null);
                $instance->markConnected($phoneNumber);

                $this->info("[{$instance->name}] عاد للاتصال وتم تحديثه إلى connected.");
                Log::info("WhatsApp instance [{$instance->name}] reconnected automatically.", [
                    'phone_number' => $phoneNumber,
                ]);
            } elseif ($this->option('all') && $instance->status === 'connected') {
                $instance->markDisconnected('Instance state returned close during sync.');
                $this->warn("[{$instance->name}] تم اكتشاف انقطاعه وتحديثه إلى disconnected.");
            } else {
                $this->line("[{$instance->name}] ما زال مفصولاً.");
            }
        }

        return self::SUCCESS;
    }

    /**
     * استخراج رقم الجوال الصافي من صيغة JID مثل: 967781152674:70@s.whatsapp.net
     */
    private function extractPhoneFromJid(?string $jid): ?string
    {
        if (empty($jid)) {
            return null;
        }

        $clean = preg_replace('/[:@].*$/', '', $jid);

        return preg_match('/^\d{7,15}$/', (string) $clean) ? $clean : null;
    }
}
