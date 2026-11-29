<?php
namespace App\Support;

/**
 * One masker for everything the AI learns from chats (owner 30 Nov 2026, step 1). Used before ANY customer text is sent to the AI provider, kept as a
 * learning example, or shown in a review screen. It removes what could identify a person: phone numbers, e-mail addresses, links, order / invoice
 * references, transaction and tracking codes, OTP / PIN codes, long numbers (cards, accounts), street addresses and the customer's own name.
 * Pure PHP, no database: safe to call anywhere and easy to test. It errs on the side of masking too much.
 */
class AiMask
{
  private const BN = ['০'=>'0', '১'=>'1', '২'=>'2', '৩'=>'3', '৪'=>'4', '৫'=>'5', '৬'=>'6', '৭'=>'7', '৮'=>'8', '৯'=>'9'];
  /** Words that start an address: the cue and the next few words are replaced. */
  private const ADDR = 'বাসা|বাড়ি|বাড়ী|ফ্ল্যাট|ফ্লাট|রোড|সড়ক|গলি|হোল্ডিং|মহল্লা|পাড়া|গ্রাম|থানা|উপজেলা|পোস্ট অফিস|পোষ্ট অফিস|ওয়ার্ড|সেক্টর|ব্লক|তলা|house|flat|apartment|apt|road|rd|lane|block|sector|ward|village|thana|upazila|upazilla|post office|floor|holding';
  private const GENERIC_NAME = ['user', 'messenger', 'whatsapp', 'facebook', 'instagram', 'customer', 'guest', 'web', 'sms', 'test', 'sir', 'madam'];

  /** Masked text. $names = names to remove (the customer's own); $counts gets how many of each kind were masked. */
  public static function text(string $s, array $names = [], int $max = 600, ?array &$counts = null): string {
    $counts = ['phone'=>0, 'email'=>0, 'link'=>0, 'order'=>0, 'code'=>0, 'number'=>0, 'address'=>0, 'name'=>0];
    $s = trim(mb_substr($s, 0, $max)); if ($s === '') return '';
    $s = strtr($s, self::BN);
    $r = function (string $re, string $to, string $k) use (&$s, &$counts) { $s = preg_replace_callback($re, function ($m) use ($to, $k, &$counts) { $counts[$k]++; return str_replace('$1', $m[1] ?? '', $to); }, $s) ?? $s; };
    $r('~https?://\S+|www\.\S+~iu', '[লিংক]', 'link');
    $r('~[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+~u', '[ইমেইল]', 'email');
    $r('~(otp|pin|code|কোড|পিন|ওটিপি|password|পাসওয়ার্ড)(\s*[:=\-]?\s*)\d{3,8}~iu', '$1 [গোপন কোড]', 'code');
    $r('~(?<![\d])(?:\+?88)?[\s\-]?0?1[3-9][\d\s\-]{8,12}(?!\d)~u', '[ফোন]', 'phone');
    $r('~(?:invoice|inv|order|অর্ডার|ইনভয়েস|ইনভয়েজ)\s*(?:no\.?|number|নং|নম্বর)?\s*[#:\-]?\s*\d{3,}~iu', '[অর্ডার নং]', 'order');
    $r('~#\s?\d{3,}~u', '[অর্ডার নং]', 'order');
    $r('~\b(?=[A-Za-z0-9]*\d)(?=[A-Za-z0-9]*[A-Za-z])[A-Za-z0-9]{8,}\b~u', '[কোড]', 'code');
    $r('~\+?\d[\d\s\-()]{6,}\d~u', '[ফোন]', 'phone');
    $r('~\d{5,}~u', '[নম্বর]', 'number');
    // addresses: the cue word and up to 8 more words (or the end of the sentence)
    $r('~(?<![\p{L}\p{M}])(?:'.self::ADDR.')(?![\p{L}\p{M}])[^\n।.!?]{0,80}~iu', '[ঠিকানা]', 'address');
    foreach (self::nameTokens($names) as $n) $r('~(?<![\p{L}\p{M}])'.preg_quote($n, '~').'(?![\p{L}\p{M}])~iu', '[নাম]', 'name');
    $r('~(my name is|amar nam(?: hocche)?|আমার নাম|নাম)\s+[\p{L}\p{M}]+(?:\s+[\p{L}\p{M}]+)?~iu', '$1 [নাম]', 'name');
    return trim(preg_replace('/\s+/u', ' ', $s));
  }
  /** True if the text still looks like it holds a number, address or contact detail (use to refuse a line instead of keeping it). */
  public static function residual(string $s): bool {
    $t = strtr($s, self::BN);
    return (bool)preg_match('~\d{5,}|@|https?:|www\.|(?<![\p{L}\p{M}])(?:'.self::ADDR.')(?![\p{L}\p{M}])~iu', $t);
  }
  public static function hasAddress(string $s): bool { return (bool)preg_match('~(?<![\p{L}\p{M}])(?:'.self::ADDR.')(?![\p{L}\p{M}])~iu', $s); }
  /** Name pieces worth removing: at least 2 letters, not a generic label such as "Facebook Messenger user". */
  public static function nameTokens(array $names): array {
    $out = [];
    foreach ($names as $n) foreach (preg_split('/[\s,._\-]+/u', (string)$n) as $p) { $p = trim($p); if (mb_strlen($p) >= 2 && !ctype_digit($p) && !in_array(mb_strtolower($p), self::GENERIC_NAME, true)) $out[mb_strtolower($p)] = $p; }
    return array_values($out);
  }
}
