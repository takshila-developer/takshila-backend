<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiUsage;
use App\Services\Ai\ProviderGate;
use App\Services\Design\Studio\StudioMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * GET /api/health for uptime checks (the Takshila hub calls it every 5 minutes). 200 when the
 * database answers, 503 when it does not. A caller that signs the request with the hub key
 * (X-TH-Signature: t=<unix>,v1=<hex HMAC-SHA256 of "<t>.health">) also gets the studio's AI
 * state of the last 15 minutes and the alerts the hub should raise.
 */
class HealthController extends Controller
{
    public const WINDOW_MINUTES = 15;

    public const BALANCES_CACHE = 'studio:ai-balances';

    private const SIGNATURE_MAX_AGE = 300;

    public function show(Request $request): JsonResponse
    {
        $checks = ['database' => $this->database(), 'cache' => $this->cache()];
        $ok = $checks['database'] === 'ok';

        $body = [
            'status' => $ok ? 'ok' : 'down',
            'service' => 'backend',
            'time' => now()->toIso8601String(),
            'checks' => $checks,
        ];
        if ($ok && $this->signed($request)) {
            $body['studio'] = $this->studio();
        }

        return response()->json($body, $ok ? 200 : 503, ['Cache-Control' => 'no-store']);
    }

    private function database(): string
    {
        try {
            DB::select('select 1');

            return 'ok';
        } catch (\Throwable $e) {
            Log::error('Health check: database down', ['error' => $e->getMessage()]);

            return 'down';
        }
    }

    private function cache(): string
    {
        try {
            Cache::put('health:ping', 1, 60);

            return Cache::get('health:ping') === 1 ? 'ok' : 'down';
        } catch (\Throwable) {
            return 'down';
        }
    }

    private function signed(Request $request): bool
    {
        $key = (string) config('services.health.key');
        $header = (string) $request->header('X-TH-Signature', '');
        if ($key === '' || ! preg_match('/(?:^|,)\s*t=(\d+)/', $header, $t) || ! preg_match('/(?:^|,)\s*v1=([0-9a-f]{64})/', $header, $v)) {
            return false;
        }
        if (abs(time() - (int) $t[1]) > self::SIGNATURE_MAX_AGE) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $t[1].'.health', $key), $v[1]);
    }

    /**
     * @return array<string, mixed>
     */
    public function studio(): array
    {
        $model = StudioMetrics::sum('understand.model', self::WINDOW_MINUTES);
        $rules = StudioMetrics::sum('understand.rules', self::WINDOW_MINUTES);
        $replies = $model + $rules;

        $calls = ['total' => 0, 'failed' => 0, 'credit_errors' => 0, 'by_kind' => []];
        try {
            $rows = ApiUsage::query()
                ->where('created_at', '>=', now()->subMinutes(self::WINDOW_MINUTES))
                ->get(['kind', 'success', 'status_code', 'error_message', 'provider_code']);
            foreach ($rows as $row) {
                $kind = (string) $row->kind;
                $calls['total']++;
                $calls['by_kind'][$kind] ??= ['total' => 0, 'failed' => 0];
                $calls['by_kind'][$kind]['total']++;
                if (! $row->success) {
                    $calls['failed']++;
                    $calls['by_kind'][$kind]['failed']++;
                    if ($this->isCreditError($row->status_code, (string) $row->error_message)) {
                        $calls['credit_errors']++;
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Health check: api_usages unreadable', ['error' => $e->getMessage()]);
        }

        $rulesShare = $replies > 0 ? round($rules / $replies, 2) : null;
        $failureShare = $calls['total'] > 0 ? round($calls['failed'] / $calls['total'], 2) : null;
        $providers = ProviderGate::snapshot();
        $balances = Cache::get(self::BALANCES_CACHE, []);

        $alerts = [];
        if ($rules >= 3 && $rulesShare !== null && $rulesShare >= (float) config('services.health.rules_share_alert', 0.5)) {
            $alerts[] = ['code' => 'chat_on_rules', 'message' => "{$rules} of {$replies} studio chat replies in the last 15 minutes came from the keyword rules, not the text model."];
        }
        if ($calls['total'] >= 5 && $failureShare !== null && $failureShare >= (float) config('services.health.failure_share_alert', 0.3)) {
            $alerts[] = ['code' => 'ai_failures', 'message' => "{$calls['failed']} of {$calls['total']} AI calls failed in the last 15 minutes."];
        }
        $rested = array_values(array_filter($providers, fn (array $p) => $p['state'] === 'exhausted'));
        if ($calls['credit_errors'] > 0 || $rested !== []) {
            $names = array_unique(array_map(fn (array $p) => $p['label'], $rested));
            $alerts[] = ['code' => 'ai_credit', 'message' => 'An AI account answered "no credit" or refused its key'.($names ? ': '.implode(', ', $names) : '').'. Top it up or check the key.'];
        }
        foreach ((array) $balances as $balance) {
            if (is_array($balance) && isset($balance['credits']) && (float) $balance['credits'] <= 0) {
                $alerts[] = ['code' => 'ai_balance', 'message' => ucfirst((string) ($balance['provider'] ?? 'An AI')).' account '.($balance['account_id'] ?? '').' has no credit left.'];
            }
        }

        return [
            'window_minutes' => self::WINDOW_MINUTES,
            'chat' => ['model' => $model, 'rules' => $rules, 'rules_share' => $rulesShare],
            'ai_calls' => $calls + ['failure_share' => $failureShare],
            'providers' => $providers,
            'balances' => $balances,
            'alerts' => $alerts,
        ];
    }

    private function isCreditError(?int $status, string $message): bool
    {
        return $status === 402
            || ($status === 429 && preg_match('/insufficient_quota|credit|billing|quota|prepayment|exhausted/i', $message) === 1)
            || preg_match('/out of credit|insufficient_quota|credit_balance|prepayment credits/i', $message) === 1;
    }
}
