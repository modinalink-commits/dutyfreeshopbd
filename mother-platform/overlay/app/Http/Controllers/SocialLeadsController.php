<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Social & WhatsApp Leads (owner 30 Nov 2026): everyone who wrote to us on WhatsApp, Facebook or Instagram, with or without an order.
 *  Read-only list built on the conversations the inbox already keeps (name, user name, photo, channel, mobile and e-mail when the person gave them).
 *  No second customer database: a lead with a mobile number is the same person as the customer with that number. Sends nothing to anybody. */
class SocialLeadsController extends Controller {
  const CH = ['whatsapp'=>'WhatsApp', 'facebook'=>'Facebook', 'instagram'=>'Instagram'];
  public function index(Request $r) {
    $f = ['ch'=>(string)$r->query('ch', ''), 'type'=>(string)$r->query('type', 'lead'), 'phone'=>(string)$r->query('phone', ''), 'q'=>trim((string)$r->query('q', ''))];
    if (!isset(self::CH[$f['ch']])) $f['ch'] = ''; if (!in_array($f['type'], ['lead', 'buyer', 'all'], true)) $f['type'] = 'lead'; if (!in_array($f['phone'], ['yes', 'no'], true)) $f['phone'] = '';
    $hasEmail = false; try { $hasEmail = Schema::hasColumn('chat_threads', 'email'); } catch (\Throwable $e) {}
    $ordered = fn($q) => $q->select(DB::raw(1))->from('orders as o')->whereNotNull('t.phone')->whereRaw('right(o.phone, 11) = t.phone'); // orders keep the number with or without +88: compare the last 11 digits (indexed)
    $base = fn() => DB::table('chat_threads as t')->whereIn('t.channel', array_keys(self::CH));
    $apply = function ($q) use ($f, $ordered) {
      if ($f['ch'] !== '') $q->where('t.channel', $f['ch']);
      if ($f['type'] === 'lead') $q->whereNotExists($ordered); elseif ($f['type'] === 'buyer') $q->whereExists($ordered);
      if ($f['phone'] === 'yes') $q->whereNotNull('t.phone'); elseif ($f['phone'] === 'no') $q->whereNull('t.phone');
      if ($f['q'] !== '') { $like = '%'.$f['q'].'%'; $q->where(fn($x) => $x->where('t.name', 'ilike', $like)->orWhere('t.phone', 'like', $like)->orWhere('t.username', 'ilike', $like)); }
      return $q;
    };
    $cols = ['t.id', 't.channel', 't.name', 't.username', 't.avatar', 't.phone', 't.customer_id', 't.page_ref', 't.status', 't.created_at', 't.last_at'];
    if ($hasEmail) $cols[] = 't.email';
    $rows = $apply($base())->orderByDesc('t.last_at')->orderByDesc('t.id')->paginate(50, $cols)->withQueryString();
    // order history for the people on this page only (successful = Delivered)
    $phones = collect($rows->items())->pluck('phone')->filter()->unique()->values()->all(); $ord = [];
    if ($phones) foreach (DB::table('orders')->whereIn(DB::raw('right(phone, 11)'), $phones)->groupByRaw('right(phone, 11)')->selectRaw("right(phone, 11) p, count(*) n, count(*) filter (where status = 'Delivered' or (status = 'Partial Delivered' and coalesce(collected_amount, 0) > 0)) ok")->get() as $o) $ord[$o->p] = $o;
    $src = []; try { $src = \App\Support\Chat::cards(DB::table('chat_threads')->whereIn('id', collect($rows->items())->pluck('id')->all())->get()); $src = collect($src)->pluck('source', 'id')->all(); } catch (\Throwable $e) { $src = []; }
    // counts for the cards: every count opens the list it describes
    $st = [];
    foreach (['' => 'All channels'] + self::CH as $k => $l) {
      $q = $base(); if ($k !== '') $q->where('t.channel', $k);
      $st[$k] = ['label'=>$l, 'all'=>(clone $q)->count(), 'lead'=>(clone $q)->whereNotExists($ordered)->count(), 'phone'=>(clone $q)->whereNotExists($ordered)->whereNotNull('t.phone')->count()];
    }
    return view('social_leads', ['rows'=>$rows, 'f'=>$f, 'st'=>$st, 'ord'=>$ord, 'src'=>$src, 'ch'=>self::CH, 'hasEmail'=>$hasEmail]);
  }
}
