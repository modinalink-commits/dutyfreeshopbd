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
    $d = Cache::remember('lo.data.v1', 8, function () {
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
      return $o;
    });
    return response()->json($d)->header('Cache-Control', 'no-store');
  }
}
