<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The customer answers our WhatsApp "please confirm this order" request: by tapping the Yes button, or by clearly writing "কনফার্ম করছি".
 *  The answer is matched to ONE order (the request we sent last in that chat, same mobile number). Only when the confirmation is recorded on that order is the chat closed,
 *  and then no "please wait" message is sent. The order itself is never approved or cancelled here. Anything unclear (no match, record failed, other question, other topic) is left open for the team. */
class OrderConfirmReply {
  /** Set by the WhatsApp webhook for the one message being ingested: a tapped button ['order'=>id, 'yes'=>bool]. */
  public static ?array $btn = null;
  const DONE = ['Cancel', 'Cancelled', 'Return', 'Returned', 'Incomplete', 'Delivered'];
  const SENSITIVE = ['complaint', 'refund', 'cancel', 'change_order', 'payment', 'human_request', 'order_request'];

  private static function tok(string $b): ?array {
    $b = mb_strtolower(trim($b)); if ($b === '' || mb_strlen($b) > 60 || preg_match('/[?？\d০-৯]/u', $b)) return null;
    $b = preg_replace('/[^\p{L}\p{M}\s]+/u', ' ', $b); // punctuation, emoji
    $t = preg_split('/\s+/u', trim($b), -1, PREG_SPLIT_NO_EMPTY); return $t ?: null;
  }
  /** A clear, plain "I confirm" and nothing else: no question, no number, no "but / change / cancel / not". */
  public static function isTypedConfirm(string $body): bool {
    $t = self::tok($body); if (!$t || count($t) > 6) return false;
    $key = ['কনফার্ম', 'কনফার্মড', 'কনফার্মেশন', 'নিশ্চিত', 'confirm', 'confirmed', 'konfirm', 'confirmd'];
    $verb = ['করছি', 'করলাম', 'করেছি', 'করে', 'দিলাম', 'দিচ্ছি', 'দিছি', 'করা', 'korchi', 'korlam', 'korsi', 'koresi', 'kore', 'dilam', 'dichhi', 'dilam', 'ed', 'হলো', 'হল'];
    $fill = ['জি', 'জী', 'জ্বি', 'হ্যাঁ', 'হ্যা', 'হা', 'ji', 'jee', 'yes', 'ok', 'okay', 'ওকে', 'আচ্ছা', 'স্যার', 'ভাই', 'ভাইয়া', 'sir', 'vai', 'bhai', 'ধন্যবাদ', 'thanks', 'thank', 'you', 'i', 'আমি', 'ami', 'অর্ডার', 'order', 'অর্ডারটি', 'অর্ডারটা', 'ta', 'টা', 'টি', 'এখন', 'now'];
    $has = false;
    foreach ($t as $w) { if (in_array($w, $key, true)) $has = true; elseif (!in_array($w, $verb, true) && !in_array($w, $fill, true)) return false; }
    return $has;
  }

  private static function ready(): bool { try { return OrderWaConfirm::ready() && Schema::hasTable('order_activity_logs') && Schema::hasTable('chat_messages'); } catch (\Throwable $e) { return false; } }

  /** Which order is this reply about? [order, confirmationRow] or [null, reason]. $beforeId = the customer message id: our request must be the last thing we sent before it. */
  public static function match(object $t, int $beforeId, ?int $hint = null, int $maxHours = 72): array {
    if (($t->channel ?? '') !== 'whatsapp') return [null, 'not whatsapp'];
    $wa = WhatsApp::norm((string)$t->external_id);
    $out = DB::table('chat_messages')->where('thread_id', $t->id)->where('dir', 'out')->where('status', '<>', 'failed')->where('id', '<', $beforeId)->orderByDesc('id')->first(['id', 'ext_id', 'created_at']);
    if (!$out || empty($out->ext_id)) return [null, 'our last message is not an order confirm request'];
    if ($out->created_at < now()->subHours($maxHours)->toDateTimeString()) return [null, 'request older than '.$maxHours.'h'];
    $c = DB::table('order_whatsapp_confirmations')->where('external_message_id', $out->ext_id)->where('confirmation_type', 'ORDER_CONFIRM_REQ')->first();
    if (!$c) return [null, 'our last message is not an order confirm request'];
    if ($hint && (int)$c->order_id !== $hint) return [null, 'button belongs to another order'];
    $o = DB::table('orders')->find((int)$c->order_id); if (!$o) return [null, 'order not found'];
    if (WhatsApp::norm((string)$o->phone) !== $wa) return [null, 'order mobile number differs from this chat'];
    if (in_array((string)$o->status, self::DONE, true)) return [null, 'order is '.$o->status];
    // a second customer message between the request and this one means it is not a simple answer
    return [[$o, $c], null];
  }

  /** Record the confirmation on the order once. Returns true when it is recorded (now or earlier); false when it could not be. Never approves or cancels the order. */
  public static function record(object $o, object $c, int $tid, string $how): bool {
    try {
      $exists = fn() => DB::table('order_activity_logs')->where('order_id', $o->id)->where('action_type', 'customer_wa_confirmed')->exists();
      if ($exists()) return true; // already recorded (button earlier, or an earlier audit): never twice
      $prev = OrderActivity::$system; OrderActivity::$system = true;
      try { OrderActivity::log((int)$o->id, 'customer_wa_confirmed', null, null, $how === 'button' ? 'কাস্টমার WhatsApp-এ বাটন চেপে অর্ডার নিশ্চিত করেছে' : 'কাস্টমার WhatsApp-এ লিখে অর্ডার নিশ্চিত করেছে (মিলিয়ে নেওয়া হয়েছে)', ['thread'=>$tid, 'how'=>$how]); } finally { OrderActivity::$system = $prev; }
      if (!$exists()) return false;
      try { DB::table('order_whatsapp_confirmations')->where('id', $c->id)->update(['resend_reason'=>'CUSTOMER CONFIRMED', 'updated_at'=>now()]); } catch (\Throwable $e) {}
      return true;
    } catch (\Throwable $e) { report($e); return false; }
  }

  /** Owner rule 30 Nov 2026: when a RETURNING customer confirms the order on WhatsApp (button or a plain written "কনফার্ম করছি"), the order moves New -> Approved by itself,
   *  so nobody has to call in the morning. Source is saved as SYSTEM (never mixed with AI or MANUAL). Switch: setting wa_confirm_auto_approve (default on).
   *  "Returning" = successfully received orders (not raw order count), at least wa_confirm_min_received (default 1).
   *  Held for a person: not New any more, approved once before, duplicate, Suspended / Review Required customer, AI Verify High Risk or Failed, incomplete order data. */
  public static function approveOnConfirm(object $o, int $tid, string $how): bool {
    try {
      if (Procure::set('wa_confirm_auto_approve', '1') === '0') return false;
      $o = DB::table('orders')->find((int)$o->id); if (!$o || $o->status !== 'New' || !empty($o->duplicate_of_order_id) || !empty($o->approved_at)) return false;
      $hold = null;
      $cb = CustomerBenefit::check((string)$o->phone, null, (int)$o->id); $min = max(1, (int)Procure::set('wa_confirm_min_received', '1'));
      if ((int)($cb['received'] ?? 0) < $min) return false; // a new customer: the usual steps stay as they are, nothing is logged
      if (in_array($cb['status'] ?? '', ['Suspended', 'Review Required'], true)) $hold = 'কাস্টমার Review/Suspended';
      // owner 30 Nov 2026: only a customer with a good success ratio ("Eligible") whose LAST earlier order was delivered is approved by writing confirm
      if (!$hold && ($cb['status'] ?? '') !== 'Eligible') $hold = 'কাস্টমারের সাকসেস রেশিও ভালো না ('.($cb['status'] ?? '?').')';
      if (!$hold) { $last = DB::table('orders')->whereIn('phone', [(string)$o->phone, substr(preg_replace('/\D/', '', (string)$o->phone), -11), '+88'.substr(preg_replace('/\D/', '', (string)$o->phone), -11), '88'.substr(preg_replace('/\D/', '', (string)$o->phone), -11)])->where('id', '<>', $o->id)->orderByDesc('id')->first(['status', 'collected_amount']); if ($last && !($last->status === 'Delivered' || ($last->status === 'Partial Delivered' && (float)($last->collected_amount ?? 0) > 0))) $hold = 'আগের শেষ অর্ডার ডেলিভারড না ('.$last->status.')'; }
      if (!$hold && !empty($o->customer_id)) { $cu = DB::table('customers')->find($o->customer_id); if ($cu && !empty($cu->blocked)) $hold = 'কাস্টমার ব্লক করা'; }
      if (!$hold) { $v = DB::table('order_ai_verifications')->where('order_id', $o->id)->first(); $ai = $v ? ($v->override_status ?: $v->verification_status) : null; if (in_array($ai, ['high', 'failed'], true)) $hold = 'AI Verify: '.(AiVerify::LABEL[$ai] ?? $ai);
        // the customer's "confirm" settles only the confirmation call. Payment still to verify, stock short, price under the protected margin, a parcel already on the way or a fraud / cancel pattern stay a person's decision.
        elseif ($ai !== 'verified') { $rc = (string)($v->reason_codes ?? ''); foreach (['PAYMENT_REVIEW'=>'পেমেন্ট যাচাই বাকি', 'PAYMENT_MISMATCH'=>'পেমেন্ট মিলছে না', 'STOCK_SHORTAGE'=>'স্টক কম', 'LOW_MARGIN'=>'দাম সুরক্ষিত মার্জিনের নিচে', 'COURIER_IN_TRANSIT'=>'আগের পার্সেল কুরিয়ারে', 'FRAUD_SCORE_MEDIUM'=>'ফ্রড ঝুঁকি মাঝারি', 'FRAUD_SCORE_HIGH'=>'ফ্রড ঝুঁকি বেশি', 'CANCEL_RATE_HIGH'=>'বাতিলের হার বেশি', 'RETURN_RATE_HIGH'=>'রিটার্ন বেশি'] as $code => $txt) if (str_contains($rc, $code)) { $hold = 'AI Verify: '.$txt; break; } if (!$hold && !$v) $hold = 'AI Verify হয়নি'; } }
      if (!$hold && (trim((string)$o->customer_name) === '' || trim((string)$o->address) === '' || (float)$o->total <= 0 || DB::table('order_items')->where('order_id', $o->id)->count() < 1)) $hold = 'অর্ডারের তথ্য অসম্পূর্ণ';
      if (!$hold && ($db = DupGuard::block($o, 'Approved'))) $hold = 'ডুপ্লিকেট অর্ডার';
      $prev = OrderActivity::$system; OrderActivity::$system = true;
      try {
        if ($hold) { if (!DB::table('order_activity_logs')->where('order_id', $o->id)->where('action_type', 'wa_confirm_approve_held')->exists()) OrderActivity::log((int)$o->id, 'wa_confirm_approve_held', null, null, 'কাস্টমার নিশ্চিত করেছে, কিন্তু অটো অ্যাপ্রুভ হয়নি · '.$hold.' · স্টাফ দেখবেন'); return false; }
        $moved = DB::transaction(function () use ($o, $cb, $how) {
          if (!DB::table('orders')->where('id', $o->id)->where('status', 'New')->whereNull('approved_at')->update(['status' => 'Approved', 'approved_at' => now(), 'updated_at' => now()])) return false;
          DB::table('order_status_logs')->insert(['order_id' => $o->id, 'user_id' => null, 'user_name' => 'System', 'from_status' => 'New', 'to_status' => 'Approved', 'note' => 'Automatically approved: returning customer confirmed on WhatsApp ('.$how.') · received orders '.(int)$cb['received'], 'created_at' => now(), 'updated_at' => now()]);
          ApprovalSource::stamp((int)$o->id, 'SYSTEM', null, 'WA-CONFIRM', 'Returning customer confirmed on WhatsApp ('.$how.')', 'System');
          return true;
        });
        if ($moved) {
          try { OrderWaConfirm::onCustomerConfirmed((int)$o->id); } catch (\Throwable $e) { report($e); } // approved order: the customer gets the order details (owner rule 8 Nov, confirmed 30 Nov)
          OrderActivity::log((int)$o->id, 'wa_confirm_auto_approve', 'New', 'Approved', 'পুরাতন কাস্টমার WhatsApp-এ নিশ্চিত করেছে · অর্ডার নিজে থেকে Approved', ['thread' => $tid, 'how' => $how, 'received' => (int)$cb['received']]);
          try { DB::table('audit_logs')->insert(['user_id' => null, 'user_name' => 'System (rules)', 'action' => 'order.wa_confirm_approve', 'subject' => 'Order '.($o->invoice ?? $o->id).' approved: returning customer confirmed on WhatsApp', 'ip' => null, 'created_at' => now(), 'updated_at' => now()]); } catch (\Throwable $e) {}
        }
        return (bool)$moved;
      } finally { OrderActivity::$system = $prev; }
    } catch (\Throwable $e) { report($e); return false; }
  }

  /** The chat may be closed by this rule only if nothing else is open in it. */
  public static function closable(object $t): bool {
    try {
      if (in_array((string)($t->intent ?? ''), self::SENSITIVE, true)) return false;
      if (!empty($t->reported_at) && empty($t->report_solved_at)) return false;
      if (!empty($t->handoff_reason) && $t->handoff_reason !== 'Reply to an order message') return false;
      if (Schema::hasTable('chat_handoffs') && DB::table('chat_handoffs')->where('thread_id', $t->id)->whereIn('status', ['open', 'accepted'])->where('reason', '<>', 'Reply to an order message')->exists()) return false;
      if (Schema::hasTable('chat_order_requests') && DB::table('chat_order_requests')->where('thread_id', $t->id)->where('status', 'review')->exists()) return false;
      return true;
    } catch (\Throwable $e) { return false; }
  }
  public static function closeThread(object $t, string $why, string $who = 'System (rules)'): void {
    $tid = (int)$t->id;
    Chat::fuEnd($t, 'Conversation closed', 'ended');
    DB::table('chat_threads')->where('id', $tid)->update(['status'=>'resolved', 'unread'=>0, 'awaiting_reply'=>false, 'needs_human'=>false, 'handoff_at'=>null, 'handoff_reason'=>null, 'ai_paused'=>false, 'updated_at'=>now()] + Chat::fuClear() + (Chat::v3Ready() ? ['reopened_at'=>null] : []));
    try { ChatOwner::system($tid, null, 'release', 'Closed: the customer confirmed the order.'); } catch (\Throwable $e) {}
    try { if (Schema::hasTable('chat_handoffs')) DB::table('chat_handoffs')->where('thread_id', $tid)->whereIn('status', ['open', 'accepted'])->update(['status'=>'done', 'updated_at'=>now()]); } catch (\Throwable $e) {}
    try { DB::table('audit_logs')->insert(['user_id'=>null, 'user_name'=>$who, 'action'=>'chat.confirm_close', 'subject'=>'Conversation #'.$tid.' closed: '.$why.'. Nothing was sent to the customer.', 'ip'=>null, 'created_at'=>now(), 'updated_at'=>now()]); } catch (\Throwable $e) {}
  }

  /** Called from Chat::ingest right after the customer's message is stored. Returns true when the confirmation was recorded AND the chat was closed
   *  (the caller then skips the hand-off rules; the AI worker sees a closed chat and sends nothing). */
  public static function onCustomer(object $t, string $body): bool {
    try {
      $btn = self::$btn; self::$btn = null;
      if (!self::ready()) return false;
      $typed = !$btn && self::isTypedConfirm($body);
      if (!($btn && !empty($btn['yes'])) && !$typed) return false;
      $mid = (int)DB::table('chat_messages')->where('thread_id', $t->id)->where('dir', 'in')->max('id'); if (!$mid) return false;
      [$m, $why] = self::match($t, $mid, $btn['order'] ?? null, 48); if (!$m) return false;
      [$o, $c] = $m;
      if (!self::record($o, $c, (int)$t->id, $btn ? 'button' : 'typed')) return false; // record failed: stays open for the team
      self::approveOnConfirm($o, (int)$t->id, $btn ? 'button' : 'typed'); // owner 30 Nov 2026: a returning customer who confirms is approved at once (no morning call)
      $fresh = DB::table('chat_threads')->find($t->id);
      if (!$fresh || !self::closable($fresh)) return false;
      self::closeThread($fresh, 'customer confirmed order '.($o->invoice ?? $o->id).($btn ? ' with the Yes button' : ' in writing'));
      return true;
    } catch (\Throwable $e) { report($e); return false; }
  }

  /** One-time audit of old chats (supervisor tool). Looks at every open WhatsApp chat whose LAST message is the customer's plain written confirmation, right after our request.
   *  $apply=false only reports. Sends nothing to anybody. */
  public static function audit(bool $apply): array {
    $res = ['checked'=>0, 'closed'=>0, 'would_close'=>0, 'recorded'=>0, 'already_recorded'=>0, 'kept_open'=>[], 'closed_ids'=>[]];
    if (!self::ready()) return $res + ['error'=>'tables missing'];
    $rows = DB::select("select t.id from chat_threads t where t.channel = 'whatsapp' and t.status <> 'resolved' and exists (select 1 from chat_messages m where m.thread_id = t.id and m.dir = 'in' and (m.body ilike '%কনফার্ম%' or m.body ilike '%confirm%' or m.body ilike '%নিশ্চিত%')) order by t.id");
    foreach ($rows as $r) {
      $res['checked']++;
      $t = DB::table('chat_threads')->find($r->id); if (!$t) continue;
      $last = DB::table('chat_messages')->where('thread_id', $t->id)->where('dir', 'in')->orderByDesc('id')->first(['id', 'dir', 'body', 'attachment_url']);
      if (!$last) continue;
      // after the customer's confirmation only our own automatic lines may follow (the AI holding / hand-off line, staff-only notes): a person's reply or a customer message means something else happened
      $after = DB::table('chat_messages')->where('thread_id', $t->id)->where('id', '>', $last->id)->get(['dir', 'kind', 'is_ai', 'user_name']);
      if ($after->contains(fn($x) => $x->dir === 'in' || ($x->dir === 'out' && empty($x->is_ai) && $x->kind !== 'note' && !str_contains((string)$x->user_name, '(auto)')))) { $res['kept_open'][] = [$t->id, 'a person replied or the customer wrote again after the confirmation']; continue; }
      if (!empty($last->attachment_url) || !self::isTypedConfirm((string)$last->body)) { $res['kept_open'][] = [$t->id, 'last customer message is not a plain confirmation']; continue; }
      [$m, $why] = self::match($t, (int)$last->id, null, 24 * 30); if (!$m) { $res['kept_open'][] = [$t->id, $why]; continue; }
      [$o, $c] = $m;
      // a third message in between (customer wrote twice) would be an open question
      $between = DB::table('chat_messages')->where('thread_id', $t->id)->where('dir', 'in')->where('id', '<', $last->id)->where('created_at', '>', DB::table('chat_messages')->where('thread_id', $t->id)->where('dir', 'out')->where('ext_id', $c->external_message_id)->value('created_at'))->exists();
      if ($between) { $res['kept_open'][] = [$t->id, 'more than one customer message after the request']; continue; }
      if (!self::closable($t)) { $res['kept_open'][] = [$t->id, 'another request is open in this chat']; continue; }
      $had = DB::table('order_activity_logs')->where('order_id', $o->id)->where('action_type', 'customer_wa_confirmed')->exists();
      if (!$apply) { $res['would_close']++; $had ? $res['already_recorded']++ : $res['recorded']++; $res['closed_ids'][] = [(int)$t->id, (string)($o->invoice ?? $o->id), $had ? 'recorded' : 'to record']; continue; }
      if (!self::record($o, $c, (int)$t->id, 'typed')) { $res['kept_open'][] = [$t->id, 'record failed']; continue; }
      $had ? $res['already_recorded']++ : $res['recorded']++;
      self::closeThread(DB::table('chat_threads')->find($t->id), 'audit: customer confirmed order '.($o->invoice ?? $o->id).' in writing', 'System (audit)');
      $res['closed']++; $res['closed_ids'][] = [(int)$t->id, (string)($o->invoice ?? $o->id), $had ? 'recorded' : 'recorded now'];
    }
    return $res;
  }
}
