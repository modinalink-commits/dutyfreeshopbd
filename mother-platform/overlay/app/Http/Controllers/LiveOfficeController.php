<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * 3D Live Office (3 Dec 2026): a read-only 3D view of the office next to the Live Dashboard.
 * ADMIN ONLY, enforced here on the server (roles super/admin) as well as by ModulePermission (path falls to the admin-only 'users' module) and by the hidden menu link.
 * The numbers are real, read-only counts from the existing tables; anything not connected is returned as null and shown as "সংযুক্ত নয়" (never invented).
 */
class LiveOfficeController extends Controller
{
  private function guard(): void {
    $u = auth()->user();
    if (!$u || !in_array($u->role, ['super', 'admin'], true)) abort(403, 'শুধু অ্যাডমিন');
  }

  public function index() { $this->guard(); return view('live_office'); }

  public function data() {
    $this->guard();
    $d = Cache::remember('lo.data.v3', 8, function () {
      $o = ['t' => time()];
      $ds = now('Asia/Dhaka')->startOfDay()->setTimezone(config('app.timezone', 'UTC'));
      $q = function (callable $f) { try { return $f(); } catch (\Throwable $e) { return null; } };
      $o['orders_today'] = $q(fn() => (int)DB::table('orders')->where('created_at', '>=', $ds)->whereNotIn('status', ['Cancel', 'Incomplete'])->count());
      $o['sales_today'] = $q(fn() => (int)round((float)DB::table('orders')->where('created_at', '>=', $ds)->whereNotIn('status', ['Cancel', 'Incomplete'])->sum('total')));
      $st = $q(fn() => DB::table('orders')->groupBy('status')->selectRaw('status, count(*) n')->pluck('n', 'status')->all()) ?? [];
      $o['stage'] = ['new' => (int)($st['New'] ?? 0), 'pending' => (int)($st['Pending'] ?? 0), 'approved' => (int)($st['Approved'] ?? 0), 'packaging' => (int)($st['Packaging'] ?? 0), 'shipment' => (int)($st['Shipment'] ?? 0), 'late' => (int)($st['Late Delivery'] ?? 0)];
      $ap = $q(fn() => DB::table('orders')->where('status', 'Approved')->groupBy('approval_source')->selectRaw("coalesce(approval_source,'') s, count(*) n")->pluck('n', 's')->all()) ?? [];
      $o['approved_ai'] = (int)($ap['AI'] ?? 0); $o['approved_manual'] = (int)($ap['MANUAL'] ?? 0);
      $lg = fn(string $to) => $q(fn() => (int)DB::table('order_status_logs')->where('to_status', $to)->where('created_at', '>=', $ds)->distinct()->count('order_id'));
      $o['packed_today'] = $lg('Shipment'); $o['delivered_today'] = $lg('Delivered');
      $o['chat_waiting'] = $q(fn() => (int)DB::table('chat_threads')->where('awaiting_reply', true)->where('status', '!=', 'resolved')->where('last_at', '>=', now()->subHours(22))->count());
      $b = intdiv(time(), 300); $fr = (time() % 300) / 300;
      $o['visitors_now'] = $q(fn() => (int)round((int)Cache::get('lb.vc.' . $b, 0) + (int)Cache::get('lb.vc.' . ($b - 1), 0) * (1 - $fr)));
      $o['visitors_today'] = $q(fn() => (int)Cache::get('lb.vdc.' . now('Asia/Dhaka')->format('Ymd'), 0));
      // live storefront funnel (same anonymous events the Sales Funnel page uses): distinct visitors in the last 15 minutes and today
      $fq = function ($from) { $r = []; foreach (DB::select("select event_type, count(distinct visitor_id) v from product_analytics_events where created_at >= ? and event_type in ('product_view','add_to_cart','checkout_started') group by event_type", [$from]) as $x) $r[$x->event_type] = (int)$x->v; return $r; };
      $f15 = $q(fn() => $fq(now()->subMinutes(15))) ?? []; $fd = $q(fn() => $fq(now('Asia/Dhaka')->startOfDay()->utc())) ?? [];
      $o['funnel'] = ['product' => $f15['product_view'] ?? null, 'cart' => $f15['add_to_cart'] ?? null, 'checkout' => $f15['checkout_started'] ?? null,
        'product_d' => $fd['product_view'] ?? null, 'cart_d' => $fd['add_to_cart'] ?? null, 'checkout_d' => $fd['checkout_started'] ?? null];
      $o['recent'] = $q(fn() => DB::table('orders')->orderByDesc('id')->limit(6)->get(['id', 'status', 'total', 'approval_source', 'created_at'])->map(fn($r) => ['id' => $r->id, 'status' => $r->status, 'total' => (int)round($r->total), 'src' => $r->approval_source, 'at' => (string)$r->created_at])->all());
      // ---- who is doing what (read-only, from the same logs the system already keeps) ----
      $now = time(); $day = now('Asia/Dhaka')->format('Ymd'); $since = now()->subHours(2);
      $users = $q(fn() => DB::table('users')->get(['id', 'name', 'role'])) ?? collect();
      $act = []; $ev = [];
      $put = function ($uid, $ts, $kind, $task, $ref) use (&$act, &$ev, $users) {
        if (!$uid || !$ts) return; $t = strtotime((string)$ts); if (!$t) return;
        if (!isset($act[$uid]) || $t > $act[$uid]['t']) $act[$uid] = ['t' => $t, 'kind' => $kind, 'task' => $task, 'ref' => $ref];
        $ev[] = ['t' => $t, 'uid' => $uid, 'task' => $task];
      };
      foreach (($q(fn() => DB::table('order_activity_logs')->where('created_at', '>=', $since)->whereNotNull('staff_id')->orderByDesc('id')->limit(120)->get(['staff_id', 'order_id', 'action_type', 'new_value', 'created_at'])) ?? []) as $r) {
        $nv = mb_substr((string)$r->new_value, 0, 28); $nv = preg_match('/^[\w \-\.\/]*$/u', $nv) ? $nv : '';
        $put((int)$r->staff_id, $r->created_at, 'order', 'অর্ডার #' . $r->order_id . ' · ' . $r->action_type . ($nv !== '' ? ' → ' . $nv : ''), '#' . $r->order_id);
      }
      foreach (($q(fn() => DB::table('chat_messages')->where('dir', 'out')->whereNotNull('user_id')->where('created_at', '>=', $since)->orderByDesc('id')->limit(80)->get(['user_id', 'thread_id', 'created_at'])) ?? []) as $r)
        $put((int)$r->user_id, $r->created_at, 'chat', 'চ্যাট #' . $r->thread_id . ' · উত্তর পাঠিয়েছেন', 'চ্যাট #' . $r->thread_id);
      foreach (($q(fn() => DB::table('order_scan_logs')->whereNotNull('user_id')->where('created_at', '>=', $since)->orderByDesc('id')->limit(80)->get(['user_id', 'invoice', 'result', 'created_at'])) ?? []) as $r)
        $put((int)$r->user_id, $r->created_at, 'scan', 'প্যাকিং স্ক্যান · ' . ($r->invoice ?: '—') . ' (' . $r->result . ')', (string)$r->invoice);
      $keys = ['sakib' => ['sakib', 'সাকিব'], 'niham' => ['niham', 'নিহাম'], 'mehedi' => ['mehedi', 'mehedy', 'মেহেদী', 'মেহেদি'], 'islam' => ['islam', 'ইসলাম'], 'mamun' => ['mamun', 'মামুন']];
      $live = []; foreach (($q(fn() => \App\Support\StaffLive::rows()['rows']) ?? []) as $lr) $live[$lr['id']] = $lr;
      $staff = []; $taken = []; $keyOf = [];
      foreach ($users as $u) {
        $nm = mb_strtolower((string)$u->name); $key = null;
        foreach ($keys as $k => $needles) foreach ($needles as $n) if (mb_strpos($nm, $n) !== false) $key = $key ?? $k;
        if (!$key && ($u->role === 'super' || (int)$u->id === 1 || mb_strpos($nm, 'faruk') !== false || mb_strpos($nm, 'ফারুক') !== false)) $key = 'ceo';
        if (!$key || isset($taken[$key])) continue; $taken[$key] = 1; $keyOf[$u->id] = $key;
        $lr = $live[$u->id] ?? null; $w = (int)Cache::get('staff.idle.w.' . $u->id . '.' . $day, 0);
        $a = $act[$u->id] ?? null; $last = max($w, $a['t'] ?? 0);
        $ls = $lr['state'] ?? 'Offline';
        $state = $ls === 'On break' ? 'break' : ($ls === 'Offline' ? 'offline' : ($ls === 'Away' ? 'away' : ($last > 0 && $now - $last <= 300 ? 'working' : 'waiting')));
        $staff[] = ['key' => $key, 'uid' => (int)$u->id, 'name' => $u->name, 'state' => $state, 'last' => $last ?: null, 'task' => $a['task'] ?? null, 'ref' => $a['ref'] ?? null, 'kind' => $a['kind'] ?? null, 'at' => $a['t'] ?? null,
          'page' => $lr['page'] ?? '', 'page_min' => $lr['page_min'] ?? null, 'seen_min' => $lr['seen_min'] ?? null, 'active_min' => $lr['active_min'] ?? 0, 'first' => $lr['first'] ?? null, 'call' => $lr['call'] ?? null, 'chat_wait' => (int)($lr['waiting'] ?? 0)];
      }
      // AI desks: only what the logs really show
      $ai = [];
      $r1 = $q(fn() => DB::table('order_status_logs')->whereNull('user_id')->where('created_at', '>=', $since)->orderByDesc('id')->first(['order_id', 'to_status', 'created_at']));
      $t1 = $r1 ? strtotime((string)$r1->created_at) : 0;
      $ai[] = ['key' => 'ordersai', 'state' => $t1 && $now - $t1 <= 300 ? 'working' : 'waiting', 'task' => $r1 ? 'অর্ডার #' . $r1->order_id . ' → ' . $r1->to_status : null, 'ref' => $r1 ? '#' . $r1->order_id : null, 'at' => $t1 ?: null];
      $r2 = $q(fn() => DB::table('chat_messages')->where('dir', 'out')->where('is_ai', true)->where('created_at', '>=', $since)->orderByDesc('id')->first(['thread_id', 'created_at']));
      $t2 = $r2 ? strtotime((string)$r2->created_at) : 0;
      $ai[] = ['key' => 'supportai', 'state' => $t2 && $now - $t2 <= 300 ? 'working' : 'waiting', 'task' => $r2 ? 'চ্যাট #' . $r2->thread_id . ' · AI উত্তর দিয়েছে' : null, 'ref' => $r2 ? 'চ্যাট #' . $r2->thread_id : null, 'at' => $t2 ?: null];
      $r3 = $q(fn() => DB::table('chat_follow_events')->where('created_at', '>=', $since)->orderByDesc('id')->first(['thread_id', 'event', 'created_at']));
      $t3 = $r3 ? strtotime((string)$r3->created_at) : 0;
      $ai[] = ['key' => 'followai', 'state' => $t3 && $now - $t3 <= 300 ? 'working' : 'waiting', 'task' => $r3 ? 'চ্যাট #' . $r3->thread_id . ' · ফলো-আপ ' . $r3->event : null, 'ref' => $r3 ? 'চ্যাট #' . $r3->thread_id : null, 'at' => $t3 ?: null, 'nolog' => !$r3 && !$q(fn() => \Illuminate\Support\Facades\Schema::hasTable('chat_follow_events'))];
      $o['ai'] = $ai;
      // assigned work (the existing staff_tasks table, same one the staff app uses)
      $tasks = [];
      foreach (($q(fn() => DB::table('staff_tasks')->whereIn('status', ['open', 'in_progress', 'waiting'])->orderByRaw("case priority when 'urgent' then 0 when 'high' then 1 when 'normal' then 2 else 3 end")->orderBy('id')->limit(60)->get()) ?? []) as $t) {
        $dept = (string)$t->department; $k = $keyOf[$t->assigned_to] ?? (in_array($dept, ['research', 'recharge'], true) ? $dept : null);
        $tasks[] = ['id' => (int)$t->id, 'title' => $t->title, 'desc' => $t->description, 'prio' => $t->priority, 'status' => $t->status, 'dept' => $dept, 'to' => $t->assigned_to ? (int)$t->assigned_to : null, 'key' => $k, 'due' => $t->due_at ? strtotime((string)$t->due_at) : null, 'at' => strtotime((string)$t->created_at)];
      }
      $o['tasks'] = $tasks;
      // cost & salary centre: real rows only (employees, expense ledger). AI/API usage has no ledger yet, so it is reported as not connected.
      $mon = now('Asia/Dhaka')->format('Y-m'); $m1 = $mon . '-01';
      $emp = $q(fn() => DB::table('employees')->where('active', true)->get(['name', 'department', 'salary'])) ?? collect();
      $dep = []; foreach ($emp as $e) { $k = trim((string)$e->department) ?: 'অন্যান্য'; $dep[$k]['n'] = ($dep[$k]['n'] ?? 0) + 1; $dep[$k]['sum'] = ($dep[$k]['sum'] ?? 0) + (float)$e->salary; }
      $exp = $q(fn() => DB::table('account_entries as a')->leftJoin('expense_purposes as p', 'p.id', '=', 'a.purpose_id')->where('a.direction', 'expense')->where('a.entry_date', '>=', $m1)->groupBy('p.name')->orderByDesc(DB::raw('sum(a.amount)'))->get([DB::raw("coalesce(p.name,'অন্যান্য') as name"), DB::raw('sum(a.amount) as amt'), DB::raw('count(*) as n')])) ?? collect();
      $o['cost'] = ['month' => $mon,
        'salary' => collect($dep)->map(fn($v, $k) => ['dept' => $k, 'n' => $v['n'], 'sum' => round($v['sum'])])->values()->all(),
        'salary_total' => round((float)$emp->sum('salary')), 'staff_n' => $emp->count(),
        'expense' => $exp->map(fn($r) => ['name' => $r->name, 'amt' => round((float)$r->amt), 'n' => (int)$r->n])->all(),
        'expense_total' => round((float)$exp->sum('amt')), 'ai_api' => $q(fn() => \App\Support\AiUsage::month())];
      $o['depts'] = Cache::remember('lo.depts.v1', 60, fn() => $q(fn() => \App\Support\OfficeDepts::build()) ?? []);
      $o['people'] = $users->map(fn($u) => ['id' => (int)$u->id, 'name' => $u->name, 'role' => $u->role])->values()->all();
      $o['staff'] = $staff;
      $names = []; foreach ($users as $u) $names[$u->id] = $u->name;
      usort($ev, fn($x, $y) => $y['t'] <=> $x['t']);
      $o['events'] = array_map(fn($e) => ['t' => $e['t'], 'who' => $names[$e['uid']] ?? '—', 'text' => $e['task']], array_slice($ev, 0, 8));
      return $o;
    });
    return response()->json($d)->header('Cache-Control', 'no-store');
  }

  /** Compliance documents (company papers + expiry). Admin only; every change is audited. */
  public function docStore(Request $r) {
    $this->guard(); $d = $r->validate(['name' => 'required|string|max:160', 'kind' => 'nullable|string|max:30', 'number' => 'nullable|string|max:120', 'issued_on' => 'nullable|date', 'expires_on' => 'nullable|date', 'note' => 'nullable|string|max:300']);
    $id = DB::table('compliance_documents')->insertGetId(['name' => $d['name'], 'kind' => $d['kind'] ?? 'license', 'number' => $d['number'] ?? null, 'issued_on' => $d['issued_on'] ?? null, 'expires_on' => $d['expires_on'] ?? null, 'note' => $d['note'] ?? null, 'status' => 'active', 'created_by' => auth()->user()->name ?? null, 'created_at' => now(), 'updated_at' => now()]);
    $this->audit('doc.create', '#' . $id . ' ' . $d['name']); Cache::forget('lo.depts.v1'); Cache::forget('lo.data.v3');
    return response()->json(['ok' => true, 'id' => $id]);
  }
  public function docDelete($id) {
    $this->guard(); DB::table('compliance_documents')->where('id', (int)$id)->update(['status' => 'archived', 'updated_at' => now()]);
    $this->audit('doc.archive', '#' . (int)$id); Cache::forget('lo.depts.v1'); Cache::forget('lo.data.v3');
    return response()->json(['ok' => true]);
  }

  /** AI price settings (per 1M tokens, USD) and USD→BDT rate. Admin only; audited. Values are the owner's, never guessed. */
  public function aiPrice(Request $r) {
    $this->guard(); $d = $r->validate(['in' => 'required|numeric|min:0|max:100000', 'out' => 'required|numeric|min:0|max:100000', 'rate' => 'required|numeric|min:0|max:10000']);
    \App\Support\Procure::put('ai_price_in_usd', (string)$d['in']); \App\Support\Procure::put('ai_price_out_usd', (string)$d['out']); \App\Support\Procure::put('usd_bdt', (string)$d['rate']);
    $this->audit('ai.price', 'in=' . $d['in'] . ' out=' . $d['out'] . ' rate=' . $d['rate']); Cache::forget('lo.depts.v1'); Cache::forget('lo.data.v3');
    return response()->json(['ok' => true]);
  }

  private function audit(string $action, string $subject): void {
    try { DB::table('audit_logs')->insert(['user_id' => auth()->id(), 'user_name' => auth()->user()->name ?? null, 'action' => 'liveoffice.' . $action, 'subject' => mb_substr($subject, 0, 200), 'ip' => request()->ip(), 'created_at' => now(), 'updated_at' => now()]); } catch (\Throwable $e) {}
  }
  /** Give a task (or a research topic) to a person or to the Research / Recharge desk. Same table as the staff app's tasks, so staff see it there too. */
  public function taskStore(\Illuminate\Http\Request $r) {
    $this->guard();
    $d = $r->validate(['title' => 'required|string|max:200', 'description' => 'nullable|string|max:1500', 'priority' => 'nullable|in:low,normal,high,urgent', 'assigned_to' => 'nullable|integer|exists:users,id', 'department' => 'nullable|in:research,recharge,general', 'due_at' => 'nullable|date']);
    if (empty($d['assigned_to']) && !in_array($d['department'] ?? '', ['research', 'recharge'], true)) return response()->json(['error' => 'কাকে দেবেন তা বাছুন'], 422);
    $id = DB::table('staff_tasks')->insertGetId(['title' => $d['title'], 'description' => $d['description'] ?? null, 'priority' => $d['priority'] ?? 'normal', 'assigned_to' => $d['assigned_to'] ?? null, 'department' => $d['department'] ?? null, 'due_at' => $d['due_at'] ?? null, 'created_by' => auth()->id(), 'status' => 'open', 'created_at' => now(), 'updated_at' => now()]);
    $this->audit('task.create', '#' . $id . ' ' . $d['title']); Cache::forget('lo.data.v3');
    return response()->json(['ok' => true, 'id' => $id]);
  }
  public function taskUpdate(\Illuminate\Http\Request $r, $id) {
    $this->guard();
    $d = $r->validate(['status' => 'required|in:open,in_progress,waiting,done,cancelled']);
    $upd = ['status' => $d['status'], 'updated_at' => now()]; if ($d['status'] === 'done') $upd['done_at'] = now();
    $n = DB::table('staff_tasks')->where('id', (int)$id)->update($upd); abort_unless($n, 404);
    $this->audit('task.' . $d['status'], '#' . (int)$id); Cache::forget('lo.data.v3');
    return response()->json(['ok' => true]);
  }
}
