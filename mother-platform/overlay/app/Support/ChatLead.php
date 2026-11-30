<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/** Lead details (owner 30 Nov 2026): every chat is a lead, so its name, mobile, e-mail and address must be kept without staff typing.
 *  - Facebook / Instagram name: read from the platform profile; a failed read is retried (it used to be tried once only, so the chat stayed "Facebook Messenger user" for ever).
 *  - Name, address, e-mail and mobile that the customer writes in the chat are kept on the conversation and copied into the customer profile when the profile has none (never overwrites what staff or the customer already saved). */
class ChatLead {
  const RETRY_MIN = 30;
  public static function generic(?string $n): bool { $n = trim((string)$n); return $n === '' || str_ends_with($n, ' user') || preg_match('/^(WhatsApp|Facebook|Instagram|Visitor|Website)/i', $n) && preg_match('/user$/i', $n); }
  private static function cols(): array { static $c = null; if ($c === null) { try { $c = ['t'=>Schema::hasColumn('chat_threads', 'address'), 'p'=>Schema::hasColumn('chat_threads', 'profile_tried_at')]; } catch (\Throwable $e) { $c = ['t'=>false, 'p'=>false]; } } return $c; }
  private static function bn(string $s): string { return strtr($s, ['০'=>'0','১'=>'1','২'=>'2','৩'=>'3','৪'=>'4','৫'=>'5','৬'=>'6','৭'=>'7','৮'=>'8','৯'=>'9']); }

  /** Called for every incoming message (after the thread exists). Never throws. */
  public static function onMessage(object $t, string $body): void {
    try {
      $upd = [];
      if ($body !== '') {
        if (self::generic($t->name) && ($n = self::findName($body))) { $upd['name'] = $n; $t->name = $n; }
        if (self::cols()['t'] && empty($t->address) && ($a = self::findAddress($body))) { $upd['address'] = $a; $t->address = $a; }
      }
      if ($upd) DB::table('chat_threads')->where('id', $t->id)->update($upd + ['updated_at'=>now()]);
      self::syncCustomer($t);
      if (in_array($t->channel, ['facebook', 'instagram'], true) && self::generic($t->name)) {
        $f = fn() => self::refreshProfile((int)$t->id);
        if (function_exists('app') && app()->bound('events')) app()->terminating($f); else $f();
      }
    } catch (\Throwable $e) { report($e); }
  }

  public static function findName(string $b): ?string {
    $b = trim($b);
    if (!preg_match('/(?:আমার\s*নাম(?:\s*(?:হলো|হল|হচ্ছে))?|নাম|my\s*name\s*is|name|ami|আমি)\s*[:：\-–]?\s*([^\n\r,।;:\d@]{2,40})/iu', $b, $m)) return null;
    if (!preg_match('/(?:আমার\s*নাম|নাম\s*[:：]|my\s*name\s*is|name\s*[:：\-])/iu', $b)) return null; // a bare word "name" / "নাম" in a question is not a name
    $n = trim(preg_replace('/\s+(?:মোবাইল|ফোন|নাম্বার|নম্বর|ঠিকানা|address|phone|mobile|number|email|ইমেইল|এবং|আর|and).*$/iu', '', $m[1]));
    $n = trim($n, " .-–:：\"'");
    if (mb_strlen($n) < 2 || count(preg_split('/\s+/u', $n)) > 4) return null;
    if (preg_match('/\?|কি\b|কী\b|কত|কেন|জানতে|দাম|price|order|অর্ডার/iu', $n)) return null;
    return mb_substr($n, 0, 60);
  }
  public static function findAddress(string $b): ?string {
    if (preg_match('/(?:ঠিকানা|address|delivery\s*address)\s*[:：\-–]\s*(.{8,300})/iu', $b, $m)) { $a = trim(preg_replace('/\s+/u', ' ', preg_replace('/\s*(?:মোবাইল|ফোন|phone|mobile|email|ইমেইল)\s*[:：\-].*$/iu', '', $m[1]))); if (mb_strlen($a) >= 8) return mb_substr($a, 0, 300); }
    // a message that has a mobile number and a line made of address words is an address too
    if (preg_match('/(?<!\d)(?:\+?88)?01[3-9]\d{8}(?!\d)/', self::bn($b))) foreach (preg_split('/\R/u', $b) as $ln) {
      $ln = trim($ln); if (mb_strlen($ln) < 12 || mb_strlen($ln) > 300) continue;
      if (preg_match_all('/(রোড|থানা|জেলা|গ্রাম|বাজার|এলাকা|বাসা|বাড়ি|ওয়ার্ড|উপজেলা|পোস্ট|ফ্ল্যাট|ব্লক|সেক্টর|road|thana|house|ward|upazila|district|flat|block|sector|village|post)/iu', $ln) >= 2 && !preg_match('/^(?:\+?88)?01\d{9}$/', self::bn($ln))) return $ln;
    }
    return null;
  }

  /** Copy what the chat knows into the customer profile - only into empty fields. */
  public static function syncCustomer(object $t): void {
    try {
      $cid = $t->customer_id ?? null; if (!$cid) { $cid = !empty($t->phone) ? DB::table('customers')->where('phone', $t->phone)->orderBy('id')->value('id') : null; if (!$cid) return; DB::table('chat_threads')->where('id', $t->id)->update(['customer_id'=>$cid]); }
      $c = DB::table('customers')->where('id', $cid)->first(); if (!$c) return; $u = [];
      if (!empty($t->email) && property_exists($c, 'email') && trim((string)$c->email) === '') $u['email'] = $t->email;
      if (!empty($t->address) && property_exists($c, 'address') && trim((string)$c->address) === '') $u['address'] = $t->address;
      if (!empty($t->name) && !self::generic($t->name) && property_exists($c, 'name') && trim((string)$c->name) === '') $u['name'] = $t->name;
      if ($u) DB::table('customers')->where('id', $cid)->update($u);
    } catch (\Throwable $e) {}
  }

  /** Read the person's name / user name / photo from Facebook or Instagram. Retried every 30 minutes while the name is still generic. Returns true when a name was found. */
  public static function refreshProfile(int $id): bool {
    try {
      $t = DB::table('chat_threads')->find($id); if (!$t || !in_array($t->channel, ['facebook', 'instagram'], true)) return false;
      if (self::cols()['p']) { if ($t->profile_tried_at && now()->diffInMinutes($t->profile_tried_at, true) < self::RETRY_MIN) return false; DB::table('chat_threads')->where('id', $id)->update(['profile_tried_at'=>now()]); }
      $p = Chat::profile($t->channel, (string)$t->external_id, $t->page_ref ?: null);
      if (!$p) { Log::info('chat lead: profile not readable', ['thread'=>$id, 'channel'=>$t->channel]); return false; }
      $u = []; if (!empty($p['name']) && self::generic($t->name)) $u['name'] = mb_substr($p['name'], 0, 60);
      if (!empty($p['username']) && empty($t->username)) $u['username'] = $p['username']; if (!empty($p['avatar']) && empty($t->avatar)) $u['avatar'] = $p['avatar'];
      if ($u) { DB::table('chat_threads')->where('id', $id)->update($u); $t = DB::table('chat_threads')->find($id); self::syncCustomer($t); }
      return !empty($u['name']);
    } catch (\Throwable $e) { return false; }
  }

  /** Background: re-try the oldest generic-name Facebook / Instagram chats, a few at a time. */
  public static function backfill(int $limit = 15): int {
    $n = 0; try {
      $q = DB::table('chat_threads')->whereIn('channel', ['facebook', 'instagram'])->where(fn($w) => $w->where('name', 'like', '% user')->orWhereNull('name'));
      if (self::cols()['p']) $q->where(fn($w) => $w->whereNull('profile_tried_at')->orWhere('profile_tried_at', '<', now()->subHours(6)));
      foreach ($q->orderByDesc('last_at')->limit($limit)->pluck('id') as $id) { if (self::refreshProfile((int)$id)) $n++; }
    } catch (\Throwable $e) {}
    return $n;
  }
}
