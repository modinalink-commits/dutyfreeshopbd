<?php
namespace App\Http\Controllers;
use App\Support\MarketingHub as H;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Marketing Hub (Live Office desks): ads ROAS, TikTok spend, creative drafts, Facebook post scheduler + reach. Admin only (spend data); every change audited. */
class MarketingHubController extends Controller
{
  private function guard(): void { $u = auth()->user(); if (!$u || !in_array($u->role, ['super', 'admin'], true)) abort(403, 'শুধু অ্যাডমিন'); }
  public function index() { $this->guard(); return view('marketing_hub'); }
  public function data(Request $r) {
    $this->guard(); $days = in_array((int)$r->query('days'), [7, 14, 30], true) ? (int)$r->query('days') : 7;
    return response()->json([
      'ads' => H::summary($days),
      'tiktok' => DB::table('tiktok_spend_daily')->orderByDesc('day')->limit(30)->get(['day', 'spend', 'source']),
      'creatives' => DB::table('marketing_creatives')->orderByDesc('id')->limit(40)->get(),
      'posts' => DB::table('social_posts')->orderByDesc('id')->limit(40)->get(),
      'pages' => DB::table('chat_pages')->orderBy('name')->get(['page_id', 'name']),
      'report' => DB::table('marketing_reports')->where('kind', 'ad_review')->orderByDesc('id')->first(['for_date', 'body', 'status', 'created_at']),
      'ai' => (bool)\App\Support\Sms::secret('ai_key'),
    ])->header('Cache-Control', 'no-store');
  }
  public function tiktok(Request $r) {
    $this->guard(); $d = $r->validate(['day' => 'required|date', 'spend' => 'required|numeric|min:0|max:100000000']);
    DB::table('tiktok_spend_daily')->updateOrInsert(['day' => $d['day']], ['spend' => $d['spend'], 'currency' => 'BDT', 'source' => 'manual', 'by' => auth()->user()->name ?? null, 'updated_at' => now(), 'created_at' => now()]);
    H::audit('tiktok.spend', $d['day'] . ' ' . $d['spend']); return response()->json(['ok' => true]);
  }
  public function creative(Request $r, $id) {
    $this->guard(); $d = $r->validate(['status' => 'required|in:draft,approved,rejected']);
    DB::table('marketing_creatives')->where('id', (int)$id)->update(['status' => $d['status'], 'decided_by' => auth()->user()->name ?? null, 'updated_at' => now()]);
    H::audit('creative.' . $d['status'], '#' . (int)$id); return response()->json(['ok' => true]);
  }
  /** Create a post. With "when" it is scheduled (the admin pressed schedule = approval); without, it stays a draft. */
  public function postStore(Request $r) {
    $this->guard(); $d = $r->validate(['page_id' => 'required|string|max:40|exists:chat_pages,page_id', 'message' => 'required|string|max:5000', 'link' => 'nullable|url|max:500', 'image_url' => 'nullable|url|max:500', 'when' => 'nullable|date', 'creative_id' => 'nullable|integer']);
    $name = DB::table('chat_pages')->where('page_id', $d['page_id'])->value('name');
    $at = !empty($d['when']) ? \Illuminate\Support\Carbon::parse($d['when'], 'Asia/Dhaka')->utc() : null;
    $id = DB::table('social_posts')->insertGetId(['page_id' => $d['page_id'], 'page_name' => $name, 'message' => $d['message'], 'link' => $d['link'] ?? null, 'image_url' => $d['image_url'] ?? null, 'scheduled_at' => $at, 'status' => $at ? 'scheduled' : 'draft', 'creative_id' => $d['creative_id'] ?? null, 'created_by' => auth()->user()->name ?? null, 'created_at' => now(), 'updated_at' => now()]);
    H::audit($at ? 'post.schedule' : 'post.draft', '#' . $id . ' ' . $name); return response()->json(['ok' => true, 'id' => $id]);
  }
  public function postCancel($id) {
    $this->guard(); DB::table('social_posts')->where('id', (int)$id)->whereIn('status', ['draft', 'scheduled', 'failed'])->update(['status' => 'cancelled', 'updated_at' => now()]);
    H::audit('post.cancel', '#' . (int)$id); return response()->json(['ok' => true]);
  }
  /** Run one job now (admin button). */
  public function run($job) {
    $this->guard(); $out = null;
    if ($job === 'insights') $out = H::syncInsights(7); elseif ($job === 'reach') { H::syncReach(); $out = 1; } elseif ($job === 'review') $out = H::adReview(); elseif ($job === 'creatives') $out = H::draftCreatives(); elseif ($job === 'publish') { H::publishDue(); $out = 1; } else abort(404);
    H::audit('run.' . $job, (string)$out); return response()->json(['ok' => $out !== null, 'n' => $out]);
  }
}
