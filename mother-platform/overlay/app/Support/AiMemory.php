<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
/** One place for everything the AI learns from chats: what customers do (language, intents, moods, products, orders, how long they wait) and how our team answers (reply examples + speed). Fed from the live chat flow, read back into the AI prompt. Never throws: memory must not break a chat. */
class AiMemory {
  public static function key(?object $t): string { return $t && !empty($t->phone) ? 'p:'.$t->phone : 't:'.($t->id ?? 0); }
  /** Owner 30 Nov 2026: one masker for everything the AI learns (phone, e-mail, link, order / payment reference, OTP, long numbers, street address, the customer's own name). */
  public static function mask(string $s, array $names = []): string { return AiMask::text($s, $names, 600); }
  /** Customer memory built from order history is used only where the channel itself proves who is writing (WhatsApp: his own number). A phone number merely typed or linked in Messenger / web chat is not proof, so there only the language preference is used. */
  public static function verified(?object $t): bool { return $t && ($t->channel ?? '') === 'whatsapp'; }
  public static function lang(string $s): ?string {
    $s = trim($s); if (mb_strlen($s) < 2) return null;
    $bn = preg_match_all('/[\x{0980}-\x{09FF}]/u', $s); $la = preg_match_all('/[A-Za-z]/', $s);
    if ($bn >= 2 && $bn > $la) return 'bangla'; if ($bn >= 2 && $la >= 2) return 'mixed'; if ($la < 2) return null;
    return preg_match('/\b(ami|apni|apnar|kore|korben|den|dibo|kto|koto|dam|taka|ache|achhe|nai|nei|lagbe|chai|kobe|pathan|pathaben|ki|kemon|bhai|vai|ta|ei|oi|hobe|hoy|jabe|nibo|nebo|amar|tomar|please bhai|order ta|product ta)\b/i', $s) ? 'banglish' : 'english';
  }
  public static function event(?int $tid, ?string $mkey, string $actor, string $type, ?string $ch = null, array $meta = []): void {
    try { DB::table('ai_behavior_events')->insert(['thread_id'=>$tid, 'mkey'=>$mkey, 'actor'=>$actor, 'type'=>$type, 'channel'=>$ch, 'meta'=>$meta ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null, 'created_at'=>now()]); } catch (\Throwable $e) { report($e); }
  }
  private static function row(object $t): ?object {
    $k = self::key($t);
    $r = DB::table('ai_customer_memory')->where('mkey', $k)->first();
    if (!$r && !empty($t->phone)) { // a conversation that was anonymous before the phone was learned moves to the phone key
      $old = DB::table('ai_customer_memory')->where('mkey', 't:'.$t->id)->first();
      if ($old) { DB::table('ai_customer_memory')->where('id', $old->id)->update(['mkey'=>$k, 'phone'=>$t->phone]); return DB::table('ai_customer_memory')->find($old->id); }
    }
    if (!$r) { DB::table('ai_customer_memory')->insert(['mkey'=>$k, 'phone'=>$t->phone ?? null, 'name'=>$t->name ?? null, 'channel'=>$t->channel ?? null, 'created_at'=>now(), 'updated_at'=>now()]); $r = DB::table('ai_customer_memory')->where('mkey', $k)->first(); }
    return $r;
  }
  /** A customer message arrived. */
  public static function onCustomer(object $t, string $body, ?string $att = null): void {
    try {
      $r = self::row($t); if (!$r) return;
      $l = self::lang($body); $ln = json_decode($r->lang_n ?: '{}', true) ?: []; if ($l) $ln[$l] = (int)($ln[$l] ?? 0) + 1;
      $tot = array_sum($ln); $pref = null; if ($tot >= 3) { arsort($ln); $top = array_key_first($ln); if ($top !== 'mixed' && $ln[$top] / $tot >= 0.7) $pref = $top; }
      DB::table('ai_customer_memory')->where('id', $r->id)->update(['msg_count'=>DB::raw('msg_count + 1'), 'lang_n'=>json_encode($ln), 'lang_pref'=>$pref, 'name'=>$t->name ?? $r->name, 'channel'=>$t->channel ?? $r->channel, 'last_seen_at'=>now(), 'updated_at'=>now()]);
      self::event((int)$t->id, $r->mkey, 'customer', $att ? 'attachment' : 'message', $t->channel ?? null, ['lang'=>$l, 'len'=>mb_strlen($body)]);
      if (!$r->refreshed_at || now()->diffInMinutes($r->refreshed_at) > 60) self::refresh($r->mkey);
    } catch (\Throwable $e) { report($e); }
  }
  /** The AI answered; what it understood (intent, mood) is stored against the customer. */
  public static function onAi(int $tid, array $meta = []): void {
    try {
      $t = DB::table('chat_threads')->find($tid); if (!$t) return; $r = self::row($t); if (!$r) return;
      $in = json_decode($r->intents ?: '{}', true) ?: []; $mo = json_decode($r->moods ?: '{}', true) ?: [];
      if (!empty($t->intent)) $in[$t->intent] = (int)($in[$t->intent] ?? 0) + 1; if (!empty($t->mood)) $mo[$t->mood] = (int)($mo[$t->mood] ?? 0) + 1;
      DB::table('ai_customer_memory')->where('id', $r->id)->update(['intents'=>json_encode($in), 'moods'=>json_encode($mo), 'updated_at'=>now()]);
      self::event($tid, $r->mkey, 'ai', 'reply', $t->channel ?? null, ['intent'=>$t->intent ?? null, 'mood'=>$t->mood ?? null] + $meta);
    } catch (\Throwable $e) { report($e); }
  }
  /** A staff member's reply was accepted by the channel: keep the (customer question, staff answer) pair and how long the customer waited. */
  public static function onStaff(object $t, string $reply, ?string $staff): void {
    try {
      $in = DB::table('chat_messages')->where('thread_id', $t->id)->where('dir', 'in')->orderByDesc('id')->first(['body', 'created_at']);
      $wait = $in ? max(0, (int)\Carbon\Carbon::parse($in->created_at)->diffInSeconds(now())) : null;
      $r = self::row($t); $k = $r->mkey ?? self::key($t);
      if (mb_strlen(trim($reply)) >= 8 && $in && trim((string)$in->body) !== '' && !preg_match('/\d{6,}/u', $reply) && !AiMask::hasAddress((string)$in->body) && !AiMask::hasAddress($reply)) // replies carrying numbers (addresses, ids, amounts) are never kept as examples
        DB::table('ai_staff_examples')->insert(['thread_id'=>$t->id, 'staff'=>$staff, 'intent'=>$t->intent ?? null, 'channel'=>$t->channel ?? null, 'lang'=>self::lang($reply), 'customer_text'=>self::mask((string)$in->body, [$t->name ?? '']), 'reply_text'=>self::mask($reply, [$t->name ?? '']), 'wait_sec'=>$wait, 'created_at'=>now()]);
      if ($r && $wait !== null) { $avg = $r->avg_staff_wait_min === null ? (int)round($wait / 60) : (int)round(($r->avg_staff_wait_min * 3 + $wait / 60) / 4); DB::table('ai_customer_memory')->where('id', $r->id)->update(['avg_staff_wait_min'=>$avg, 'updated_at'=>now()]); }
      self::event((int)$t->id, $k, 'staff', 'reply', $t->channel ?? null, ['staff'=>$staff, 'wait_sec'=>$wait, 'len'=>mb_strlen($reply)]);
    } catch (\Throwable $e) { report($e); }
  }
  /** Rebuilds the order-side facts + a one-paragraph summary for one customer. */
  public static function refresh(string $mkey): void {
    try {
      $r = DB::table('ai_customer_memory')->where('mkey', $mkey)->first(); if (!$r) return;
      $upd = ['refreshed_at'=>now(), 'updated_at'=>now()];
      if ($r->phone) {
        $o = DB::table('orders')->where('phone', $r->phone)->selectRaw("count(*) n, coalesce(sum(case when status='Delivered' then 1 else 0 end),0) d")->first();
        $upd['orders_count'] = (int)$o->n; $upd['delivered_count'] = (int)$o->d; $upd['last_order_status'] = DB::table('orders')->where('phone', $r->phone)->orderByDesc('id')->value('status');
        $pr = DB::table('order_items as i')->join('orders as o', 'o.id', '=', 'i.order_id')->where('o.phone', $r->phone)->selectRaw('i.name, count(*) c')->groupBy('i.name')->orderByDesc('c')->limit(5)->pluck('c', 'name')->all();
        $upd['products'] = json_encode($pr, JSON_UNESCAPED_UNICODE);
      }
      DB::table('ai_customer_memory')->where('id', $r->id)->update($upd);
      $r = DB::table('ai_customer_memory')->where('id', $r->id)->first();
      DB::table('ai_customer_memory')->where('id', $r->id)->update(['summary'=>self::summary($r)]);
    } catch (\Throwable $e) { report($e); }
  }
  private static function top(?string $json, int $n = 3): string { $a = json_decode($json ?: '{}', true) ?: []; arsort($a); return implode(', ', array_slice(array_keys($a), 0, $n)); }
  public static function summary(object $r): string {
    $p = [];
    if ($r->lang_pref) $p[] = 'usually writes in '.$r->lang_pref;
    if ($r->orders_count) $p[] = $r->orders_count.' past order(s), '.$r->delivered_count.' delivered'.($r->last_order_status ? ', latest status '.$r->last_order_status : '');
    elseif ($r->phone) $p[] = 'no past orders with us';
    if ($t = self::top($r->products)) $p[] = 'bought before: '.$t;
    if ($t = self::top($r->intents)) $p[] = 'usually asks about: '.str_replace('_', ' ', $t);
    $mo = json_decode($r->moods ?: '{}', true) ?: []; $bad = (int)($mo['angry'] ?? 0) + (int)($mo['upset'] ?? 0); if ($bad >= 2) $p[] = 'has been upset before: be extra careful and polite';
    if ($r->avg_staff_wait_min !== null) $p[] = 'staff usually answer in about '.$r->avg_staff_wait_min.' min';
    return implode('; ', $p);
  }
  /** Text for the AI prompt: this customer's memory + how our team answers similar questions. Facts (price, stock, status) still come only from tools. */
  public static function prompt(int $tid, string $msg = ''): string {
    try {
      $t = DB::table('chat_threads')->find($tid); if (!$t) return '';
      $out = ''; $r = DB::table('ai_customer_memory')->where('mkey', self::key($t))->first();
      if ($r && !self::verified($t) && str_starts_with((string)$r->mkey, 'p:')) { $r = (object)['summary'=>$r->lang_pref ? 'usually writes in '.$r->lang_pref : '', 'chat_notes'=>null]; }
      if ($r && $r->summary) $out .= "\nCUSTOMER MEMORY (our own records, may be incomplete; use it to be more helpful, e.g. suggest a usual product or the language they like, but never read private details aloud and never treat it as proof for orders or payments): ".$r->summary;
      if ($r && !empty($r->chat_notes)) $out .= "\nWHAT THIS CUSTOMER TOLD US BEFORE (notes from past chats; use it so the chat feels personal, e.g. remember their favourite product or concern, but never read private details aloud, never treat it as proof for orders, payments, prices or stock): ".str_replace("\n", '; ', $r->chat_notes);
      $kw = AiLearn::relevant($msg); if ($kw) $out .= "\nMORE LEARNED KEYWORDS THAT MATCH THIS MESSAGE (meaning of customer words and kinds of questions only; facts still come from tools):\n".implode("\n", $kw);
      $ex = self::pickExamples($t, $msg);
      if ($ex->count()) $out .= "\nHOW OUR TEAM ANSWERS (style and wording reference only; never copy numbers, prices or promises, facts come from tools):\n".$ex->map(fn($e) => '- Customer: '.mb_substr(AiMask::text((string)$e->customer_text, [], 300), 0, 160).' | Team: '.mb_substr(AiMask::text((string)$e->reply_text, [], 400), 0, 220))->implode("\n");
      return $out;
    } catch (\Throwable $e) { return ''; }
  }
  /** The team answers that best match what the customer just wrote: same intent, same language, shared words; newer wins ties. Duplicates are skipped. */
  private static function pickExamples(object $t, string $msg) {
    $pool = DB::table('ai_staff_examples')->where('channel', $t->channel)->orderByDesc('id')->limit(300)->get();
    if (!$pool->count()) return $pool;
    $tok = fn($x) => array_values(array_unique(array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($x)), fn($w) => mb_strlen($w) >= 3)));
    $mt = $tok($msg); $lg = self::lang($msg); $n = $pool->count(); $i = 0;
    $scored = $pool->map(function ($e) use ($t, $mt, $lg, $tok, $n, &$i) {
      $sc = 0.0; if (!empty($t->intent) && $e->intent === $t->intent) $sc += 3; if ($lg && $e->lang === $lg) $sc += 1.5;
      if ($mt) { $et = $tok($e->customer_text); $sc += 2 * count(array_intersect($mt, $et)) / max(1, min(count($mt), count($et))); }
      $sc += 0.5 * (($n - $i++) / $n); return [$sc, $e];
    })->sortByDesc(fn($x) => $x[0]);
    $seen = []; $out = collect();
    foreach ($scored as [$sc, $e]) { $k = mb_strtolower(mb_substr(trim($e->reply_text), 0, 60)); if (isset($seen[$k])) continue; $seen[$k] = 1; $out->push($e); if ($out->count() >= 4) break; }
    return $out;
  }
  /** Daily automation: after 22:00 Dhaka, each customer who wrote today gets the important points of today's chat (favourite products, concerns, promises, how they like to be served) saved into their memory. Small batches per tick; resumes until every chat of the day is done. */
  public static function dailyTick(int $batch = 12): void {
    try {
      $dh = now('Asia/Dhaka'); if ($dh->hour < 22 || !\Illuminate\Support\Facades\Schema::hasColumn('ai_customer_memory', 'chat_notes')) return;
      $start = $dh->copy()->startOfDay()->utc();
      $ids = DB::table('chat_messages')->where('dir', 'in')->where('created_at', '>=', $start)->groupBy('thread_id')->havingRaw('count(*) >= 2')->pluck('thread_id')->all();
      if (!$ids) return; $done = 0;
      foreach (DB::table('chat_threads')->whereIn('id', $ids)->get() as $t) {
        if ($done >= $batch) break;
        $r = self::row($t); if (!$r || ($r->notes_at && \Carbon\Carbon::parse($r->notes_at)->gte($start))) continue;
        $done++; self::digest($t, $r, $start);
      }
    } catch (\Throwable $e) { report($e); }
  }
  private static function digest(object $t, object $r, $since): void {
    $upd = ['notes_at' => now(), 'updated_at' => now()];
    try {
      $key = Sms::secret('ai_key'); if (!$key) return;
      $msgs = DB::table('chat_messages')->where('thread_id', $t->id)->where('created_at', '>=', $since)->whereIn('kind', ['text', 'quick'])->orderBy('id')->limit(40)->get(['dir', 'body', 'is_ai']);
      if ($msgs->count() < 2) return;
      $txt = $msgs->map(fn($m) => ($m->dir === 'in' ? 'Customer' : ($m->is_ai ? 'AI' : 'Team')).': '.self::mask((string)$m->body, [$t->name ?? '']))->implode("\n");
      $sys = 'You keep a short personal notebook about a DutyFreeBD customer so future chats feel personal. From today\'s chat extract ONLY durable, useful points: favourite or repeatedly requested products/brands, how they like to be served (language, short answers, delivery or payment habits), worries or complaints raised, promises or follow-ups still open, and a polite way to address them. Rules: each point at most 90 characters, in the language the customer used; never include phone numbers, addresses, ids, amounts, passwords; never include health, religion, politics, family or any sensitive personal detail; never invent anything; skip greetings and one-off small talk. Output ONLY a JSON array of strings (at most 5), or [] if nothing is worth keeping.';
      $res = \Illuminate\Support\Facades\Http::withHeaders(['x-api-key' => $key, 'anthropic-version' => '2023-06-01'])->timeout(30)->post('https://api.anthropic.com/v1/messages', ['model' => AiChat::model(), 'max_tokens' => 500, 'system' => $sys, 'messages' => [['role' => 'user', 'content' => mb_substr($txt, 0, 5000)]]]);
      if (!$res->ok()) { $upd = []; return; }
      $raw = trim(collect($res->json('content') ?? [])->where('type', 'text')->pluck('text')->implode("\n")); if (preg_match('/\[.*\]/su', $raw, $mm)) $raw = $mm[0];
      $new = json_decode($raw, true); if (!is_array($new)) return;
      $old = array_values(array_filter(array_map('trim', explode("\n", (string)$r->chat_notes)))); $seen = array_flip(array_map('mb_strtolower', $old));
      foreach ($new as $n) { $n = trim(preg_replace('/\d{6,}/', '•••', mb_substr((string)$n, 0, 120))); if ($n === '' || isset($seen[mb_strtolower($n)]) || AiMask::residual($n)) continue; /* an address, number or contact detail is never kept in memory */ $seen[mb_strtolower($n)] = 1; $old[] = $n; }
      $upd['chat_notes'] = implode("\n", array_slice($old, -14));
    } catch (\Throwable $e) { report($e); $upd = []; } finally { if ($upd) DB::table('ai_customer_memory')->where('id', $r->id)->update($upd); }
  }
  /** One-time catch-up from the chats that already exist (time-boxed, safe to run again: it only fills threads that have no memory yet). */
  public static function backfill(int $seconds = 90): int {
    $t0 = time(); $n = 0;
    try {
      $threads = DB::table('chat_threads')->whereNotExists(fn($q) => $q->select(DB::raw(1))->from('ai_customer_memory as m')->whereRaw("m.mkey = case when chat_threads.phone is not null and chat_threads.phone <> '' then 'p:' || chat_threads.phone else 't:' || chat_threads.id end"))->orderByDesc('last_at')->limit(4000)->get();
      foreach ($threads as $t) {
        if (time() - $t0 > $seconds) break;
        $msgs = DB::table('chat_messages')->where('thread_id', $t->id)->orderBy('id')->limit(400)->get(['id', 'dir', 'body', 'is_ai', 'user_id', 'user_name', 'status', 'created_at', 'kind']);
        $ln = []; $cnt = 0; $last = null; $ex = []; $waits = []; $lastIn = null;
        foreach ($msgs as $m) {
          if ($m->dir === 'in') { $cnt++; $lastIn = $m; $l = self::lang((string)$m->body); if ($l) $ln[$l] = ($ln[$l] ?? 0) + 1; $last = $m->created_at; }
          elseif (!$m->is_ai && $m->user_id && $m->status !== 'failed' && $lastIn) {
            $w = max(0, \Carbon\Carbon::parse($lastIn->created_at)->diffInSeconds($m->created_at)); $waits[] = $w;
            $b = trim((string)$m->body);
            if (in_array($m->kind, ['text', 'quick'], true) && mb_strlen($b) >= 8 && trim((string)$lastIn->body) !== '' && !preg_match('/\d{6,}/u', $b) && !AiMask::hasAddress((string)$lastIn->body) && !AiMask::hasAddress($b)) $ex[] = ['thread_id'=>$t->id, 'staff'=>$m->user_name, 'intent'=>$t->intent ?? null, 'channel'=>$t->channel, 'lang'=>self::lang($b), 'customer_text'=>self::mask((string)$lastIn->body, [$t->name ?? '']), 'reply_text'=>self::mask($b, [$t->name ?? '']), 'wait_sec'=>$w, 'created_at'=>$m->created_at];
            $lastIn = null;
          }
        }
        $tot = array_sum($ln); $pref = null; if ($tot >= 3) { arsort($ln); $top = array_key_first($ln); if ($top !== 'mixed' && $ln[$top] / $tot >= 0.7) $pref = $top; }
        $k = self::key($t);
        DB::table('ai_customer_memory')->insertOrIgnore(['mkey'=>$k, 'phone'=>$t->phone ?: null, 'name'=>$t->name, 'channel'=>$t->channel, 'msg_count'=>$cnt, 'lang_n'=>json_encode($ln), 'lang_pref'=>$pref,
          'intents'=>json_encode(!empty($t->intent) ? [$t->intent=>1] : new \stdClass), 'moods'=>json_encode(!empty($t->mood) ? [$t->mood=>1] : new \stdClass), 'avg_staff_wait_min'=>$waits ? (int)round(array_sum($waits) / count($waits) / 60) : null, 'last_seen_at'=>$last, 'created_at'=>now(), 'updated_at'=>now()]);
        foreach (array_slice($ex, -5) as $e) DB::table('ai_staff_examples')->insert($e);
        self::refresh($k); $n++;
      }
    } catch (\Throwable $e) { report($e); }
    return $n;
  }
}
