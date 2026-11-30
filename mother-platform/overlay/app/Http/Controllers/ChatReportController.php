<?php
namespace App\Http\Controllers;
use App\Support\ProfitFloor;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Chat History Report (owner 30 Nov 2026): for a day (or 7 days) every conversation gets a plain, rule-based "was it solved" score, and every staff member gets a score and a list of what went wrong.
 *  Everything is read from the messages, threads, orders and call logs the system already keeps; nothing is invented and nothing is sent. Admin only (staff scores). */
class ChatReportController extends Controller {
  const CH = ['web', 'whatsapp', 'facebook', 'instagram'];
  const AI = ['Claude AI', 'System (rules)', 'Automation'];
  const FAST = 10;  // minutes: first reply target for a person
  const GAP = 30;   // minutes: a customer waiting longer than this for a person is a miss
  const STALE = 60; // minutes: still unanswered after this is a miss
  const OPEN = 10;  // office hours (owner 30 Nov 2026): staff waiting time counts only from 10:00 to 21:00 Dhaka time; a customer who writes at night starts the clock at 10:00 next morning
  const CLOSE = 21;

  private function range(string $d): array {
    $tz = 'Asia/Dhaka'; $n = Carbon::now($tz);
    if ($d === 'yesterday') { $s = $n->copy()->subDay()->startOfDay(); $e = $s->copy()->endOfDay(); $label = 'Yesterday'; }
    elseif ($d === '7') { $s = $n->copy()->subDays(6)->startOfDay(); $e = $n->copy()->endOfDay(); $label = 'Last 7 days'; }
    elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) { try { $s = Carbon::parse($d, $tz)->startOfDay(); $e = $s->copy()->endOfDay(); $label = $s->format('d M Y'); } catch (\Throwable $x) { return $this->range('today'); } }
    else { $s = $n->copy()->startOfDay(); $e = $n->copy()->endOfDay(); $label = 'Today'; }
    return [$s, $e, $label];
  }
  private static function kind($m): string {
    if ($m->dir === 'in') return 'c';
    if ($m->user_id) return 's';
    $n = (string)$m->user_name;
    if ($n === 'Page inbox') return 's'; // a person answered from the Page inbox app (no staff id)
    if (in_array($n, self::AI, true) || $n === '') return 'a';
    return 'x'; // system notices, order updates: not a reply to the customer's question
  }
  private static function mins(Carbon $a, Carbon $b): int { return max(0, (int)floor($a->diffInSeconds($b) / 60)); }
  /** Minutes between two moments that fall inside office hours (10:00-21:00 Dhaka). */
  private static function office(Carbon $a, Carbon $b): int {
    $a = $a->copy()->timezone('Asia/Dhaka'); $b = $b->copy()->timezone('Asia/Dhaka'); if ($b->lte($a)) return 0; $tot = 0; $d = $a->copy()->startOfDay();
    for ($i = 0; $i < 40 && $d->lte($b); $i++, $d->addDay()) { $o = $d->copy()->setTime(self::OPEN, 0); $c = $d->copy()->setTime(self::CLOSE, 0); $s = $a->gt($o) ? $a : $o; $e = $b->lt($c) ? $b : $c; if ($e->gt($s)) $tot += (int)floor($s->diffInSeconds($e) / 60); }
    return $tot;
  }
  private static function fmt(int $m): string { return $m < 60 ? $m . ' min' : intdiv($m, 60) . ' h ' . ($m % 60) . ' min'; }

  public function index(Request $r) {
    abort_unless(ProfitFloor::admin(), 403);
    [$s, $e, $label] = $this->range((string)$r->query('d', 'today'));
    $su = $s->copy()->utc(); $eu = $e->copy()->utc(); $now = Carbon::now('Asia/Dhaka');
    $msgs = DB::table('chat_messages as m')->join('chat_threads as t', 't.id', '=', 'm.thread_id')->whereIn('t.channel', self::CH)->whereBetween('m.created_at', [$su, $eu])
      ->orderBy('m.thread_id')->orderBy('m.id')->limit(30000)->get(['m.id', 'm.thread_id', 'm.dir', 'm.kind', 'm.body', 'm.user_id', 'm.user_name', 'm.created_at']);
    $by = $msgs->groupBy('thread_id');
    $th = DB::table('chat_threads')->whereIn('id', $by->keys()->all())->get()->keyBy('id');
    $phones = $th->pluck('phone')->filter()->unique()->values()->all(); $ord = [];
    if ($phones) foreach (DB::table('orders')->whereIn(DB::raw('right(phone, 11)'), $phones)->where('created_at', '>=', $su->copy()->subDay())->where('created_at', '<=', $eu->copy()->addDays(2))->get(['id', 'invoice', 'status', 'phone']) as $o) $ord[substr(preg_replace('/\D/', '', (string)$o->phone), -11)][] = $o;
    $rows = []; $staff = []; $cust = [];
    foreach ($by as $tid => $list) {
      $t = $th[$tid] ?? null; if (!$t) continue;
      $pending = null; $first = null; $firstBy = null; $outs = ['s' => [], 'a' => 0]; $flags = []; $gaps = [];
      foreach ($list as $m) {
        $k = self::kind($m); $at = Carbon::parse($m->created_at)->timezone('Asia/Dhaka');
        if ($k === 'c') { if ($pending === null) $pending = $at; continue; }
        if ($k === 'x') continue;
        if ($k === 's') $outs['s'][(string)($m->user_name ?: 'Staff')] = ($outs['s'][(string)($m->user_name ?: 'Staff')] ?? 0) + 1; else $outs['a']++;
        if ($pending !== null) {
          $g = self::office($pending, $at); if ($first === null) { $first = $g; $firstBy = $k; }
          if ($k === 's') { $gaps[] = [$g, (string)($m->user_name ?: 'Staff')]; }
          $pending = null;
        }
      }
      $staffNames = array_keys($outs['s']); arsort($outs['s']); $handler = $outs['s'] ? array_key_first($outs['s']) : ($outs['a'] ? 'AI' : '-');
      $ordered = $ord[(string)$t->phone] ?? [];
      $resolved = $t->status === 'resolved' || $ordered !== [];
      $waitNow = $pending !== null && $t->status !== 'resolved' ? self::office($pending, $now) : null;
      $stuck = !empty($t->needs_human) && !$outs['s'] && $t->status !== 'resolved';
      $out = $resolved ? 'solved' : (($waitNow !== null || $stuck) ? 'open' : 'partial');
      // rule-based score, 100 points (the same rules for every chat)
      $hasX = $list->contains(fn($m) => self::kind($m) === 'x'); $sysOnly = !$outs['s'] && !$outs['a'] && $hasX && !$stuck && $waitNow === null; if ($sysOnly) $handler = 'System';
      $replied = $first !== null || $outs['a'] || $outs['s'] || $sysOnly;
      $speed = $sysOnly ? 25 : ($first === null ? 0 : ($firstBy === 'a' ? 25 : ($first <= 2 ? 25 : ($first <= self::FAST ? 20 : ($first <= 30 ? 12 : ($first <= 60 ? 6 : 0))))));
      $bd = [['Replied', $replied ? 25 : 0, 25], ['First reply speed', $speed, 25], ['Nobody left waiting', $waitNow === null ? 20 : 0, 20], ['Solved / order placed', $resolved ? 20 : 0, 20], ['Not stuck in queue', $stuck ? 0 : 10, 10]];
      $score = array_sum(array_column($bd, 1));
      // staff misses (only conversations a person handled or should handle)
      $human = $outs['s'] || $stuck || !empty($t->assigned_to);
      $owner = $handler !== 'AI' && $handler !== '-' ? $handler : ((string)($t->assigned_name ?? '') ?: 'No owner');
      if ($human) {
        if ($firstBy === 's' && $first > self::FAST) $flags[] = ['t' => 'First reply took ' . self::fmt($first) . ' (target ' . self::FAST . ' min)', 'who' => $owner];
        foreach ($gaps as [$g, $who]) if ($g > self::GAP && !($firstBy === 's' && $g === $first)) $flags[] = ['t' => 'Customer waited ' . self::fmt($g) . ' for a reply', 'who' => $who];
        if ($waitNow !== null && $waitNow > self::STALE) $flags[] = ['t' => 'Still unanswered after ' . self::fmt($waitNow), 'who' => $owner];
        if ($stuck && ($waitNow ?? 0) > self::GAP) $flags[] = ['t' => 'Waiting in the staff queue, no reply from staff (' . self::fmt((int)$waitNow) . ' of office time)', 'who' => $owner];
      }
      $name = trim((string)$t->name) ?: 'No name';
      $row = ['id' => $tid, 'ch' => $t->channel, 'name' => $name, 'phone' => $t->phone, 'at' => Carbon::parse($list->first()->created_at)->timezone('Asia/Dhaka'), 'out' => $out, 'score' => $score, 'bd' => $bd, 'handler' => $handler, 'first' => $first, 'firstBy' => $firstBy,
        'flags' => $flags, 'orders' => $ordered, 'status' => $t->status, 'msgs' => $list->take(40)->map(fn($m) => ['k' => self::kind($m), 'who' => $m->dir === 'in' ? 'Customer' : ((string)($m->user_name ?: 'AI')), 'at' => Carbon::parse($m->created_at)->timezone('Asia/Dhaka')->format('h:i A'), 'body' => mb_substr((string)$m->body, 0, 220)])->all(), 'more' => max(0, $list->count() - 40)];
      $rows[] = $row;
      $ck = $t->phone ?: ('t' . $tid); $c = $cust[$ck] ?? ['name' => $name, 'phone' => $t->phone, 'n' => 0, 'sum' => 0, 'open' => 0, 'flags' => 0, 'topics' => []]; $c['n']++; $c['sum'] += $score; $c['open'] += $out === 'open' ? 1 : 0; $c['flags'] += count($flags); $cust[$ck] = $c;
      if ($human) foreach ($staffNames ?: [$owner] as $sn) $staff[$sn]['chats'][] = $tid;
      foreach ($gaps as [$g, $who]) { $staff[$who]['first'][] = $g; }
      foreach ($flags as $f) $staff[$f['who']]['flags'][] = ['t' => $f['t'], 'name' => $name, 'id' => $tid];
    }
    // WhatsApp calls nobody called back (missed call, no outgoing call to that number afterwards within 2 hours)
    $missed = [];
    try { if (Schema::hasTable('wa_calls')) foreach (DB::table('wa_calls')->where('status', 'missed')->where('direction', '!=', 'BUSINESS_INITIATED')->whereBetween('created_at', [$su, $eu])->orderBy('created_at')->limit(300)->get(['from_wa', 'from_name', 'created_at']) as $c) {
      $ca = Carbon::parse($c->created_at);
      $back = DB::table('wa_calls')->where('from_wa', $c->from_wa)->where('direction', 'BUSINESS_INITIATED')->where('created_at', '>', $ca)->where('created_at', '<=', $ca->copy()->addHours(2))->exists() || DB::table('chat_messages as m')->join('chat_threads as t', 't.id', '=', 'm.thread_id')->where('t.external_id', $c->from_wa)->where('m.dir', 'out')->where('m.created_at', '>', $ca)->where('m.created_at', '<=', $ca->copy()->addHours(2))->exists();
      if (!$back && self::office($ca, Carbon::now()) >= 120) $missed[] = ['name' => trim((string)$c->from_name) ?: 'WhatsApp user', 'phone' => substr(preg_replace('/\D/', '', (string)$c->from_wa), -11), 'at' => $ca->timezone('Asia/Dhaka')->format('d M h:i A')];
    } } catch (\Throwable $x) { $missed = []; }
    foreach ($missed as $mc) $staff['No owner (missed calls)']['flags'][] = ['t' => 'Missed WhatsApp call from ' . $mc['name'] . ' not called back within 2 office hours', 'name' => $mc['name'], 'id' => 0];
    // staff table
    $st = [];
    foreach ($staff as $n => $v) {
      $g = $v['first'] ?? []; $fl = $v['flags'] ?? []; $late = count(array_filter($g, fn($x) => $x > self::FAST));
      $sc = max(0, 100 - min(30, 3 * $late) - min(70, 5 * count($fl))); $st[] = ['name' => $n, 'chats' => count(array_unique($v['chats'] ?? [])), 'avg' => $g ? (int)round(array_sum($g) / count($g)) : null, 'flags' => $fl, 'score' => $sc];
    }
    // AI scorecard (owner 30 Nov 2026): the AI is rated like a staff member, from the same records
    $aiRows = array_values(array_filter($rows, fn($x) => $x['handler'] === 'AI')); $an = count($aiRows);
    $aSolved = count(array_filter($aiRows, fn($x) => $x['out'] === 'solved')); $aOpen = count(array_filter($aiRows, fn($x) => $x['out'] === 'open')); $aOrd = count(array_filter($aiRows, fn($x) => $x['orders'] !== []));
    $aHand = 0; foreach ($aiRows as $x) { $tt = $th[$x['id']] ?? null; if ($tt && (!empty($tt->needs_human) || !empty($tt->handoff_at))) $aHand++; }
    $rq = ['made' => 0, 'created' => 0, 'dismissed' => 0, 'review' => 0];
    try { if (Schema::hasTable('chat_order_requests')) foreach (DB::table('chat_order_requests')->whereBetween('created_at', [$su, $eu])->selectRaw('status, count(*) n')->groupBy('status')->get() as $q) { $rq['made'] += (int)$q->n; if (isset($rq[$q->status])) $rq[$q->status] = (int)$q->n; } } catch (\Throwable $x) {}
    $ai = ['chats' => $an, 'solved' => $aSolved, 'open' => $aOpen, 'handoff' => $aHand, 'orders' => $aOrd, 'rq' => $rq, 'avg' => $an ? (int)round(array_sum(array_column($aiRows, 'score')) / $an) : null,
      'score' => $an ? (int)round(50 * $aSolved / $an + 30 * ($an - $aHand) / $an + 20 * ($an - $aOpen) / $an) : null];
    usort($st, fn($a, $b) => $a['score'] <=> $b['score']);
    usort($rows, fn($a, $b) => [$a['score'], $b['at']->timestamp] <=> [$b['score'], $a['at']->timestamp]);
    $cl = collect($cust)->map(fn($c) => $c + ['avg' => (int)round($c['sum'] / max(1, $c['n']))])->sortBy('avg')->values()->all();
    $n = count($rows); $solved = count(array_filter($rows, fn($x) => $x['out'] === 'solved')); $firsts = array_filter(array_column($rows, 'first'), fn($x) => $x !== null);
    $kpi = ['n' => $n, 'solved' => $solved, 'open' => count(array_filter($rows, fn($x) => $x['out'] === 'open')), 'avg' => $n ? (int)round(array_sum(array_column($rows, 'score')) / $n) : 0, 'flags' => array_sum(array_map(fn($x) => count($x['flags']), $rows)) + count($missed), 'first' => $firsts ? (int)round(array_sum($firsts) / count($firsts)) : null, 'ai' => count(array_filter($rows, fn($x) => $x['handler'] === 'AI'))];
    return view('chat_report', ['rows' => $rows, 'cust' => $cl, 'staff' => $st, 'kpi' => $kpi, 'missed' => $missed, 'label' => $label, 'd' => (string)$r->query('d', 'today'), 'tab' => in_array($r->query('v'), ['cust', 'staff', 'miss'], true) ? $r->query('v') : 'chat', 'fast' => self::FAST, 'open' => self::OPEN, 'close' => self::CLOSE, 'ai' => $ai]);
  }
}
