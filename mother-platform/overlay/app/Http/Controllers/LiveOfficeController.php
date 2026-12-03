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
    $d = Cache::remember('lo.data.v2', 8, function () {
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
      $staff = []; $taken = [];
      foreach ($users as $u) {
        $nm = mb_strtolower((string)$u->name); $key = null;
        foreach ($keys as $k => $needles) foreach ($needles as $n) if (mb_strpos($nm, $n) !== false) $key = $key ?? $k;
        if (!$key) $key = $u->role === 'super' ? 'ceo' : ($u->role === 'admin' ? 'admin' : null);
        if (!$key || isset($taken[$key])) continue; $taken[$key] = 1;
        $seen = (int)Cache::get('staff.idle.s.' . $u->id . '.' . $day, 0); $w = (int)Cache::get('staff.idle.w.' . $u->id . '.' . $day, 0);
        $a = $act[$u->id] ?? null; $last = max($w, $a['t'] ?? 0);
        $online = $seen > 0 && $now - $seen <= 600;
        $state = !$online ? 'offline' : ($last > 0 && $now - $last <= 300 ? 'working' : 'waiting');
        $staff[] = ['key' => $key, 'name' => $u->name, 'state' => $state, 'last' => $last ?: null, 'task' => $a['task'] ?? null, 'ref' => $a['ref'] ?? null, 'kind' => $a['kind'] ?? null, 'at' => $a['t'] ?? null];
      }
      $o['staff'] = $staff;
      $names = []; foreach ($users as $u) $names[$u->id] = $u->name;
      usort($ev, fn($x, $y) => $y['t'] <=> $x['t']);
      $o['events'] = array_map(fn($e) => ['t' => $e['t'], 'who' => $names[$e['uid']] ?? '—', 'text' => $e['task']], array_slice($ev, 0, 8));
      return $o;
    });
    return response()->json($d)->header('Cache-Control', 'no-store');
  }
}
