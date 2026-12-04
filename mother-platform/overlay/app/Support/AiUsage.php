<?php
namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/** Owner 3 Dec 2026: every AI API call is counted (agent, model, tokens) so the Live Office cost centre can show real AI/API usage.
 *  One Guzzle middleware on the Laravel HTTP client watches calls to api.anthropic.com only; it never changes a request or a response and never throws.
 *  Money is NOT invented: cost is computed only when the owner has set the price per million tokens (settings ai_price_in_usd / ai_price_out_usd) and a rate (usd_bdt). */
class AiUsage {
  public static function install(): void {
    try {
      Http::globalMiddleware(function (callable $handler) {
        return function ($request, array $options) use ($handler) {
          $promise = $handler($request, $options);
          try {
            if (stripos((string)$request->getUri()->getHost(), 'anthropic.com') === false) return $promise;
            $body = (string)$request->getBody(); $request->getBody()->rewind(); $model = (string)(json_decode($body, true)['model'] ?? '');
            $agent = self::agent();
            return $promise->then(function ($response) use ($model, $agent) {
              try {
                $raw = (string)$response->getBody(); $response->getBody()->rewind(); $j = json_decode($raw, true);
                self::log($agent, $model, (int)($j['usage']['input_tokens'] ?? 0), (int)($j['usage']['output_tokens'] ?? 0), $response->getStatusCode() < 300);
              } catch (\Throwable $e) {}
              return $response;
            });
          } catch (\Throwable $e) { return $promise; }
        };
      });
    } catch (\Throwable $e) {}
  }
  private static function agent(): string {
    $map = ['MarketingHub' => 'মার্কেটিং AI', 'AiChat' => 'Support AI (চ্যাট)', 'Chat' => 'চ্যাট · ছবি চেনা', 'AiBrief' => 'AI ব্রিফ', 'AiMemory' => 'AI মেমরি', 'PayProof' => 'পেমেন্ট প্রুফ যাচাই', 'ProductImageAIService' => 'প্রোডাক্ট ছবি AI', 'AiLearn' => 'AI শেখা', 'AiVerify' => 'অর্ডার যাচাই AI', 'AiAgent' => 'AI এজেন্ট'];
    foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 14) as $f) { $c = isset($f['class']) ? substr(strrchr('\\' . $f['class'], '\\'), 1) : ''; if ($c !== '' && isset($map[$c])) return $map[$c]; }
    return 'অন্যান্য AI';
  }
  public static function log(string $agent, string $model, int $in, int $out, bool $ok = true): void {
    try { DB::table('ai_usage_logs')->insert(['agent' => mb_substr($agent, 0, 60), 'provider' => 'anthropic', 'model' => mb_substr($model, 0, 80), 'input_tokens' => $in, 'output_tokens' => $out, 'ok' => $ok, 'created_at' => now()]); } catch (\Throwable $e) {}
  }
  /** Per-agent totals for the current Dhaka month; cost only when prices are set. */
  public static function month(): array {
    $pin = (float)Procure::set('ai_price_in_usd', '0'); $pout = (float)Procure::set('ai_price_out_usd', '0'); $rate = (float)Procure::set('usd_bdt', '0');
    $from = now('Asia/Dhaka')->startOfMonth()->utc(); $rows = [];
    foreach (DB::table('ai_usage_logs')->where('created_at', '>=', $from)->groupBy('agent')->selectRaw('agent, count(*) calls, sum(input_tokens) i, sum(output_tokens) o, sum(case when ok then 0 else 1 end) failed')->orderByDesc(DB::raw('sum(input_tokens)+sum(output_tokens)'))->get() as $r) {
      $usd = ($pin > 0 || $pout > 0) ? ((int)$r->i / 1e6 * $pin + (int)$r->o / 1e6 * $pout) : null;
      $rows[] = ['agent' => $r->agent, 'calls' => (int)$r->calls, 'in' => (int)$r->i, 'out' => (int)$r->o, 'failed' => (int)$r->failed, 'usd' => $usd === null ? null : round($usd, 4), 'bdt' => ($usd !== null && $rate > 0) ? round($usd * $rate) : null];
    }
    $priced = ($pin > 0 || $pout > 0);
    return ['rows' => $rows, 'price' => ['in' => $pin, 'out' => $pout, 'rate' => $rate], 'priced' => $priced, 'rate' => $rate > 0, 'usd_total' => $priced ? round(array_sum(array_map(fn($r) => (float)$r['usd'], $rows)), 4) : null,
      'bdt_total' => ($priced && $rate > 0) ? round(array_sum(array_map(fn($r) => (float)$r['bdt'], $rows))) : null, 'calls' => array_sum(array_column($rows, 'calls')), 'tokens' => array_sum(array_column($rows, 'in')) + array_sum(array_column($rows, 'out'))];
  }
}
