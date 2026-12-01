<?php
namespace App\Http\Controllers;
use App\Support\ShurjoPay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
class ShurjoPayController extends Controller {
  private function audit(Request $r, string $a, string $s): void { try { DB::table('audit_logs')->insert(['user_id'=>auth()->id(),'user_name'=>auth()->user()->name,'action'=>$a,'subject'=>$s,'ip'=>$r->ip(),'created_at'=>now(),'updated_at'=>now()]); } catch (\Throwable $e) {} }
  // ---------- admin ----------
  public function settings() {
    $recent = DB::table('orders')->whereNotNull('sp_order_id')->orderByDesc('id')->limit(15)->get(['invoice', 'total', 'pay_status', 'sp_method', 'pay_txn', 'created_at']);
    return view('shurjopay_settings', ['s' => ['enabled' => ShurjoPay::get('enabled') === '1', 'mode' => ShurjoPay::get('mode', 'sandbox'), 'username' => ShurjoPay::get('username', ''), 'prefix' => ShurjoPay::get('prefix', ''), 'has_pw' => (bool)ShurjoPay::get('password')], 'recent' => $recent, 'ready' => ShurjoPay::ready(), 'base' => ShurjoPay::base()]);
  }
  public function save(Request $r) {
    $d = $r->validate(['mode' => 'required|in:sandbox,live', 'username' => 'nullable|string|max:120', 'prefix' => 'nullable|string|max:20', 'password' => 'nullable|string|max:200']);
    ShurjoPay::put('mode', $d['mode']); ShurjoPay::put('username', trim((string)($d['username'] ?? ''))); ShurjoPay::put('prefix', trim((string)($d['prefix'] ?? '')));
    if (!empty($d['password'])) ShurjoPay::put('password', Crypt::encryptString($d['password']));
    ShurjoPay::put('enabled', $r->boolean('enabled') ? '1' : '0');
    $this->audit($r, 'shurjopay.settings', $d['mode'].($r->boolean('enabled') ? ' on' : ' off'));
    return redirect('/admin/shurjopay')->with('ok', 'ShurjoPay settings saved');
  }
  /** Admin recovery: a payment that ShurjoPay shows as successful but the order never recorded (e.g. the customer paid on an earlier attempt). ShurjoPay is asked first; nothing is trusted from the form except the id. */
  public function recover(Request $r) {
    $d = $r->validate(['sp_order_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{6,60}$/']]); $sp = trim($d['sp_order_id']);
    if (!ShurjoPay::ready()) return back()->with('err', 'ShurjoPay is not connected.');
    $v = ShurjoPay::verify($sp); if (!$v) return back()->with('err', 'ShurjoPay did not answer for '.$sp.'.');
    $code = (string)($v['sp_code'] ?? ''); $inv = (string)($v['customer_order_id'] ?? $v['value1'] ?? '');
    $amt = (float)($v['amount'] ?? 0); $pay = (float)($v['payable_amount'] ?? 0);
    $o = $inv !== '' ? DB::table('orders')->where('invoice', $inv)->first() : null;
    $info = ' (ShurjoPay: code '.($code ?: 'n/a').', order '.($inv ?: 'n/a').', amount '.$amt.', payable '.$pay.')';
    if ($code !== '1000') return back()->with('err', 'ShurjoPay does not show this payment as successful.'.$info);
    if (!$o) return back()->with('err', 'No order matches this payment.'.$info);
    if ($o->pay_status === 'Verified') return back()->with('ok', 'Order '.$o->invoice.' is already Verified.');
    $tot = (float)$o->total;
    if (abs($amt - $tot) >= 1.0 && abs($pay - $tot) >= 1.0 && !($amt >= $tot - 1.0)) return back()->with('err', 'The paid amount is lower than the order total ('.$tot.'). Not verified.'.$info);
    DB::table('orders')->where('id', $o->id)->update(['sp_order_id' => $sp, 'updated_at' => now()]);
    $o = DB::table('orders')->where('id', $o->id)->first();
    if (!self::settle($o, $v, $sp)) return back()->with('err', 'The order could not be updated (already settled?).'.$info);
    $this->audit($r, 'shurjopay.recover', $o->invoice.' '.$sp);
    return back()->with('ok', 'Order '.$o->invoice.' is now Verified from ShurjoPay '.$sp.$info);
  }
  /** Authentication check only. No payment is created. */
  public function test(Request $r) {
    if (!ShurjoPay::ready()) return back()->with('err', 'Fill username, password and prefix first.');
    $t = ShurjoPay::token($err);
    return back()->with($t ? 'ok' : 'err', $t ? 'Connection OK ('.ShurjoPay::base().'). Token received.' : 'Connection failed: '.$err);
  }
  // ---------- storefront ----------
  public function start(Request $r, $invoice) {
    $o = DB::table('orders')->where('invoice', $invoice)->first(); abort_unless($o, 404);
    $done = fn() => URL::temporarySignedRoute('order.done', now()->addDays(3), ['invoice' => $invoice]);
    if ($o->pay_status === 'Verified') return redirect($done());
    if (!ShurjoPay::enabled()) return redirect($done());
    [$url, $sp] = ShurjoPay::create($o, url('/pay/shurjopay/return'), url('/pay/shurjopay/cancel'), $r->ip());
    if (!$url) { DB::table('orders')->where('id', $o->id)->update(['pay_status' => 'Failed', 'updated_at' => now()]); $this->log($o, 'ShurjoPay could not start: '.$sp); return redirect($done()); }
    DB::table('orders')->where('id', $o->id)->update(['sp_order_id' => $sp, 'pay_status' => 'Awaiting Payment', 'updated_at' => now()]);
    $this->log($o, 'ShurjoPay attempt '.$sp); // a customer can start paying twice; the money may land on the earlier attempt, so every id is kept
    return redirect()->away($url);
  }
  public function back(Request $r) {
    $sp = trim((string)$r->query('order_id')); abort_unless($sp !== '', 404);
    $o = DB::table('orders')->where('sp_order_id', $sp)->first(); abort_unless($o, 404);
    $done = URL::temporarySignedRoute('order.done', now()->addDays(3), ['invoice' => $o->invoice]);
    if ($o->pay_status === 'Verified') return redirect($done);
    $v = ShurjoPay::verify($sp);
    $code = (string)($v['sp_code'] ?? '');
    if ($code === '1000' && abs((float)($v['amount'] ?? $v['payable_amount'] ?? 0) - (float)$o->total) < 1.0) {
      if (!self::settle($o, $v, $sp)) return redirect($done); // a repeated/simultaneous callback: payment already recorded, nothing to do twice
    } else {
      $st = $code === '1002' ? 'Cancelled' : 'Failed';
      DB::table('orders')->where('id', $o->id)->update(['pay_status' => $st, 'updated_at' => now()]);
      $this->log($o, 'ShurjoPay payment '.strtolower($st).' (code '.($code ?: 'n/a').')');
    }
    return redirect($done);
  }
  /** Records a verified ShurjoPay payment exactly once and approves the order. Used by the customer return page and by the background sweep. */
  public static function settle(object $o, array $v, string $sp): bool {
    $won = DB::table('orders')->where('id', $o->id)->where(fn($q) => $q->whereNull('pay_status')->orWhere('pay_status', '<>', 'Verified'))->update(['pay_status' => 'Verified', 'pay_txn' => (string)($v['bank_trx_id'] ?? $v['invoice_no'] ?? $sp), 'sp_method' => mb_substr((string)($v['method'] ?? ''), 0, 60), 'pay_by' => 'ShurjoPay', 'pay_at' => now(), 'updated_at' => now()]);
    if (!$won) return false;
    self::note($o, 'Online payment received via ShurjoPay'.(!empty($v['method']) ? ' ('.$v['method'].')' : '').', ref '.($v['bank_trx_id'] ?? $sp));
    \App\Support\PaymentSettle::apply((int)$o->id, 'ShurjoPay (backend-verified)');
    try { \App\Support\OrderSms::placed((int)$o->id); } catch (\Throwable $e) {}
    try { \App\Support\Capi::purchase((int)$o->id); } catch (\Throwable $e) {} // server-side Purchase for online-paid orders (same event_id as the browser Purchase, so Meta counts it once)
    return true;
  }
  /** Background safety net: customers who paid but never came back to the site are verified with ShurjoPay and approved automatically. */
  public static function sweep(int $limit = 20): int {
    if (!\App\Support\ShurjoPay::enabled()) return 0;
    $n = 0;
    // Newest first, and every order is re-checked at most once every 3 minutes: orders the customer abandoned never leave "Awaiting Payment",
    // so a fixed oldest-first list let them fill every slot and a customer who paid but did not come back (e.g. 108716) was never looked at.
    $rows = DB::table('orders')->where('pay_status', 'Awaiting Payment')->whereNotNull('sp_order_id')->where('sp_order_id', '<>', '')->where('updated_at', '<', now()->subMinutes(2))->where('created_at', '>', now()->subDays(3))->orderByDesc('id')->limit(60)->get();
    $checked = 0;
    foreach ($rows as $o) {
      if ($checked >= $limit) break;
      if (!\Illuminate\Support\Facades\Cache::add('sp.chk.' . $o->id, 1, 180)) continue;
      $checked++;
      $spId = (string)$o->sp_order_id; $v = \App\Support\ShurjoPay::verify($spId);
      if (!$v || (string)($v['sp_code'] ?? '') !== '1000') { // the current attempt is not paid: look at this order's earlier attempts too
        foreach (DB::table('order_status_logs')->where('order_id', $o->id)->where('note', 'like', 'ShurjoPay attempt %')->orderByDesc('id')->limit(4)->pluck('note') as $nt) {
          $old = trim(substr((string)$nt, 18)); if ($old === '' || $old === $spId) continue;
          $v2 = \App\Support\ShurjoPay::verify($old); if ($v2 && (string)($v2['sp_code'] ?? '') === '1000') { $v = $v2; $spId = $old; break; }
        }
      }
      if (!$v) continue;
      $code = (string)($v['sp_code'] ?? '');
      $amt = (float)($v['amount'] ?? $v['payable_amount'] ?? 0);
      if ($code === '1000' && abs($amt - (float)$o->total) < 1.0) { if (self::settle($o, $v, $spId)) $n++; }
      elseif ($code === '1000') { if (\Illuminate\Support\Facades\Cache::add('sp.mm.' . $o->id, 1, 86400)) self::note($o, 'ShurjoPay says paid, but the amount ('.$amt.') does not match the order total ('.(float)$o->total.'). Not verified automatically: please check.'); }
      elseif ($code === '1002') { DB::table('orders')->where('id', $o->id)->where('pay_status', 'Awaiting Payment')->update(['pay_status' => 'Cancelled', 'updated_at' => now()]); self::note($o, 'ShurjoPay payment cancelled (code 1002)'); }
    }
    return $n;
  }
  private static function note(object $o, string $note): void { DB::table('order_status_logs')->insert(['order_id' => $o->id, 'user_id' => null, 'user_name' => 'ShurjoPay', 'from_status' => $o->status, 'to_status' => $o->status, 'note' => $note, 'created_at' => now(), 'updated_at' => now()]); }
  private function log(object $o, string $note): void { DB::table('order_status_logs')->insert(['order_id' => $o->id, 'user_id' => null, 'user_name' => 'ShurjoPay', 'from_status' => $o->status, 'to_status' => $o->status, 'note' => $note, 'created_at' => now(), 'updated_at' => now()]); }
}
