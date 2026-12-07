@extends('layout')@section('title', $c->name . ' · Channel Report')
@section('body')
@php
  $n = fn($v) => number_format((float)$v);
  $pc = fn($a, $b) => (float)$b > 0 ? number_format(100 * (float)$a / (float)$b, 1) . '%' : '—';
  $K = $K; $orgV = $vis ? (int)($V->organic ?? 0) : null;
  $stClass = ['Delivered' => 'ok', 'Cancel' => 'bad', 'Returned' => 'bad', 'Return Pending' => 'bad'];
  $realOrders = max(0, (int)$K->orders - (int)$K->cancelled);
@endphp
<style>
.cr{font-size:13px}
.cr .top{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:12px}
.cr .top h1{margin:0;font-size:20px}
.cr .chip{display:inline-block;border-radius:999px;padding:2px 9px;font-size:11px;font-weight:700;background:#F3F4F6;color:#4B5563}
.cr .chip.live{background:#DCFCE7;color:#166534}.cr .chip.preview{background:#FFF1E8;color:#C93F00}.cr .chip.paused{background:#FEE2E2;color:#B91C1C}
.cr form.rng{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-left:auto}
.cr input[type=date]{height:34px;border:1px solid #D1D5DB;border-radius:8px;padding:0 8px;font:inherit}
.cr .kp{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px;margin-bottom:12px}
.cr .k{background:#fff;border:1px solid #E3E6EC;border-radius:10px;padding:10px 12px;box-shadow:0 1px 2px rgba(15,27,51,.04)}
.cr .k small{display:block;font-size:11px;letter-spacing:.05em;text-transform:uppercase;color:#6B7280;font-weight:700}
.cr .k b{display:block;font-size:20px;margin-top:2px;color:#0F1B33}
.cr .k i{display:block;font-style:normal;font-size:11.5px;color:#6B7280;margin-top:1px}
.cr .k.o b{color:#C93F00}
.cr .g2{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:10px;margin-bottom:12px}
.cr .bx{background:#fff;border:1px solid #E3E6EC;border-radius:10px;overflow:hidden;margin-bottom:12px}
.cr .g2 .bx{margin-bottom:0}
.cr .bx h2{margin:0;padding:9px 12px;font-size:12px;letter-spacing:.06em;text-transform:uppercase;color:#6B7280;background:#F7F8FA;border-bottom:1px solid #E3E6EC}
.cr .sc{overflow-x:auto}
.cr table{width:100%;border-collapse:collapse}
.cr th,.cr td{padding:7px 10px;border-bottom:1px solid #EEF0F4;text-align:left;vertical-align:top;white-space:nowrap}
.cr th{font-size:11px;color:#6B7280;text-transform:uppercase;letter-spacing:.04em}
.cr td.r,.cr th.r{text-align:right}
.cr td.w{white-space:normal;min-width:180px}
.cr .pill{display:inline-block;border-radius:6px;padding:1px 7px;font-size:11.5px;font-weight:700;background:#F3F4F6;color:#374151}
.cr .pill.ok{background:#DCFCE7;color:#166534}.cr .pill.bad{background:#FEE2E2;color:#B91C1C}
.cr .nt{font-size:12px;color:#6B7280;padding:8px 12px}
.cr .warn{background:#FFF7ED;border:1px solid #FED7AA;color:#7A2A00;border-radius:10px;padding:9px 12px;margin-bottom:12px}
.cr .bar{height:6px;border-radius:3px;background:#EEF0F4;overflow:hidden;min-width:60px}.cr .bar span{display:block;height:100%;background:#C93F00}
</style>
<div class="cr">
<div class="top">
  <div><a href="/admin/channels" style="font-size:12px;color:#6B7280;text-decoration:none">← Sales Channels</a><h1>{{ $c->name }} <span class="chip {{ $c->status }}">{{ $statuses[$c->status] ?? $c->status }}</span></h1><span style="color:#6B7280">{{ $host ?: 'no domain set' }} · {{ $f }} to {{ $to }} (Dhaka days)</span></div>
  <form class="rng" method="get" action="/admin/channels/{{ $c->id }}/report">
    <a class="btn g" href="/admin/channels/{{ $c->id }}/report?from={{ \Illuminate\Support\Carbon::parse($today)->subDays(6)->toDateString() }}&to={{ $today }}">7 days</a>
    <a class="btn g" href="/admin/channels/{{ $c->id }}/report?from={{ \Illuminate\Support\Carbon::parse($today)->subDays(9)->toDateString() }}&to={{ $today }}">10 days</a>
    <a class="btn g" href="/admin/channels/{{ $c->id }}/report?from={{ \Illuminate\Support\Carbon::parse($today)->subDays(29)->toDateString() }}&to={{ $today }}">30 days</a>
    <input type="date" name="from" value="{{ $f }}" aria-label="From"><input type="date" name="to" value="{{ $to }}" aria-label="To"><button class="btn" type="submit">Show</button>
    <a class="btn g" href="/admin/channels/{{ $c->id }}/edit">Settings</a>
  </form>
</div>

@if(!$vis)<div class="warn">Visitor numbers are not available yet: the visit table has no domain column on this server (run the pending migration) or this channel has no domain. Orders below are complete.</div>
@elseif($firstVisit)<div class="nt" style="padding:0 0 8px">Visitor data for this domain starts {{ \Illuminate\Support\Carbon::parse($firstVisit)->timezone('Asia/Dhaka')->format('j M Y, H:i') }}. Visits are counted by the page script, bots are left out. Earlier days show 0 visits only because nothing was recorded then.</div>
@else<div class="nt" style="padding:0 0 8px">No visit has been recorded for this domain yet (recording starts after this update is live and the first visitor arrives).</div>@endif

<div class="kp">
  <div class="k o"><small>Orders</small><b>{{ $n($K->orders) }}</b><i>{{ $n($realOrders) }} not cancelled</i></div>
  <div class="k"><small>Sales (valid)</small><b>৳{{ $n($K->sales) }}</b><i>excl. cancelled / returned</i></div>
  <div class="k"><small>Delivered</small><b>{{ $n($K->delivered) }}</b><i>{{ $pc($K->delivered, $K->orders) }} of orders · ৳{{ $n($K->del_sales) }}</i></div>
  <div class="k"><small>Cancelled</small><b>{{ $n($K->cancelled) }}</b><i>{{ $pc($K->cancelled, $K->orders) }} · ৳{{ $n($K->can_sales) }}</i></div>
  <div class="k"><small>Returned</small><b>{{ $n($K->returned) }}</b><i>{{ $pc($K->returned, $K->orders) }}</i></div>
  <div class="k"><small>In progress</small><b>{{ $n($K->open_n) }}</b><i>new / approved / shipped</i></div>
  <div class="k"><small>Avg valid order</small><b>৳{{ $realOrders > 0 ? $n((float)$K->sales / max(1, (int)$K->orders - (int)$K->cancelled - (int)$K->returned)) : '0' }}</b><i>sales / valid orders</i></div>
  @if($vis)
  <div class="k o"><small>Visits</small><b>{{ $n($V->visits) }}</b><i>{{ $n($V->people) }} different browsers</i></div>
  <div class="k o"><small>Organic (search)</small><b>{{ $n($orgV) }}</b><i>{{ $pc($orgV, $V->visits) }} of visits · Google + other search</i></div>
  <div class="k"><small>Visit → order</small><b>{{ $pc($K->orders, $V->visits) }}</b><i>orders / visits</i></div>
  @endif
  @if($orgOrders !== null)<div class="k"><small>Organic orders</small><b>{{ $n($orgOrders) }}</b><i>orders that arrived from search</i></div>@endif
</div>

@if($vis)
<div class="g2">
  <div class="bx"><h2>Where visitors come from</h2><div class="sc"><table>
    <tr><th>Source</th><th class="r">Visits</th><th class="r">Add to cart</th><th class="r">Checkout</th><th class="r">Ordered</th><th class="r">Avg time</th></tr>
    @forelse($src as $x)<tr><td><b>{{ $x->source }}</b>@if(in_array($x->source, ['Google search','Other search'], true)) <span class="pill ok">organic</span>@endif</td><td class="r">{{ $n($x->n) }}</td><td class="r">{{ $n($x->cart) }}</td><td class="r">{{ $n($x->checkout) }}</td><td class="r">{{ $n($x->ordered) }}</td><td class="r">{{ $x->secs ? $n($x->secs) . ' s' : '—' }}</td></tr>
    @empty<tr><td colspan="6" class="nt">No visits in this range.</td></tr>@endforelse
  </table></div></div>
  <div class="bx"><h2>Visit funnel</h2><div class="sc"><table>
    @php $fv = max(1, (int)$V->visits); @endphp
    @foreach([['Visited', $V->visits], ['Added to cart', $V->cart], ['Opened checkout', $V->checkout], ['Placed order', $V->ordered]] as $row)
    <tr><td>{{ $row[0] }}</td><td class="r"><b>{{ $n($row[1]) }}</b></td><td style="width:45%"><div class="bar"><span style="width:{{ min(100, 100 * (int)$row[1] / $fv) }}%"></span></div></td><td class="r">{{ $pc($row[1], $V->visits) }}</td></tr>
    @endforeach
    <tr><td>Left within 10 s</td><td class="r"><b>{{ $n($V->bounce) }}</b></td><td></td><td class="r">{{ $pc($V->bounce, $V->visits) }}</td></tr>
  </table></div></div>
</div>
<div class="g2">
  <div class="bx"><h2>Top landing pages</h2><div class="sc"><table>
    <tr><th>Page</th><th>Type</th><th class="r">Visits</th><th class="r">Left fast</th></tr>
    @forelse($land as $x)<tr><td class="w">{{ $x->land_path ?: '/' }}</td><td>{{ $x->land_type }}</td><td class="r">{{ $n($x->n) }}</td><td class="r">{{ $n($x->bounce) }}</td></tr>@empty<tr><td colspan="4" class="nt">No visits in this range.</td></tr>@endforelse
  </table></div></div>
  <div class="bx"><h2>Devices and referring sites</h2><div class="sc"><table>
    @foreach($dev as $x)<tr><td>Device: {{ $x->device }}</td><td class="r">{{ $n($x->n) }}</td></tr>@endforeach
    @foreach($refs as $x)<tr><td>Referrer: {{ $x->ref_host }}</td><td class="r">{{ $n($x->n) }}</td></tr>@endforeach
    @if(!count($dev) && !count($refs))<tr><td class="nt">Nothing recorded in this range.</td></tr>@endif
  </table></div>
  <div class="nt">Search keywords are not recorded by the site. Use Google Search Console for the words people searched.</div></div>
</div>
@endif

<div class="bx"><h2>Day by day</h2><div class="sc"><table>
  <tr><th>Day</th><th class="r">Visits</th><th class="r">Organic</th><th class="r">Orders</th><th class="r">Delivered</th><th class="r">Cancelled</th><th class="r">Sales (valid)</th></tr>
  @foreach($daily as $x)<tr><td>{{ \Illuminate\Support\Carbon::parse($x->day)->format('D j M') }}</td><td class="r">{{ $vis ? $n($x->visits) : '—' }}</td><td class="r">{{ $vis ? $n($x->organic) : '—' }}</td><td class="r"><b>{{ $n($x->orders) }}</b></td><td class="r">{{ $n($x->delivered) }}</td><td class="r">{{ $n($x->cancelled) }}</td><td class="r">৳{{ $n($x->sales) }}</td></tr>@endforeach
</table></div></div>

<div class="g2">
  <div class="bx"><h2>Top products ordered</h2><div class="sc"><table>
    <tr><th>Product</th><th class="r">Qty</th><th class="r">Orders</th><th class="r">Amount</th></tr>
    @forelse($prods as $x)<tr><td class="w">{{ $x->name }}</td><td class="r">{{ $n($x->qty) }}</td><td class="r">{{ $n($x->orders) }}</td><td class="r">৳{{ $n($x->amt) }}</td></tr>@empty<tr><td colspan="4" class="nt">No orders in this range.</td></tr>@endforelse
  </table></div></div>
</div>

<div class="bx"><h2>Orders ({{ count($orders) }}{{ count($orders) >= 300 ? ', newest 300 shown' : '' }})</h2><div class="sc"><table>
  <tr><th>Invoice</th><th>Time</th><th>Customer</th><th>Product</th><th class="r">Total</th><th>Status</th><th>Payment</th><th>Courier</th>@if($acq)<th>Came from</th>@endif</tr>
  @forelse($orders as $o)<tr>
    <td><a href="/admin/orders?q={{ $o->invoice }}" style="color:#C93F00;font-weight:700">{{ $o->invoice }}</a></td>
    <td>{{ \Illuminate\Support\Carbon::parse($o->created_at)->timezone('Asia/Dhaka')->format('j M, H:i') }}</td>
    <td>{{ $o->customer_name }}<div style="font-size:11.5px;color:#6B7280">{{ $o->phone }}@if($acq && $o->new_customer) · new customer @endif</div></td>
    <td class="w">{{ $o->items }}</td>
    <td class="r">৳{{ $n($o->total) }}</td>
    <td><span class="pill {{ $stClass[$o->status] ?? '' }}">{{ $o->status }}</span></td>
    <td>{{ $o->payment_method ?: '—' }}</td>
    <td>{{ $o->courier_stage ?: '—' }}</td>
    @if($acq)<td>{{ $o->acq_source ?: '—' }}</td>@endif
  </tr>@empty<tr><td colspan="9" class="nt">No orders from this channel in this range.</td></tr>@endforelse
</table></div></div>
<div class="nt">Orders count every order tagged with this channel, test orders included. Sales exclude cancelled and returned orders. Days follow Dhaka time.</div>
</div>
@endsection
