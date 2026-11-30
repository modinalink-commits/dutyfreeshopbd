@extends('layout')@section('title','Chat History Report')
@section('body')
@php
  $col = fn($s) => $s >= 80 ? '#15803D' : ($s >= 60 ? '#B45309' : '#B91C1C');
  $bg = fn($s) => $s >= 80 ? '#ECFDF5' : ($s >= 60 ? '#FFFBEB' : '#FEF2F2');
  $OUT = ['solved' => ['Solved', '#15803D', '#ECFDF5'], 'partial' => ['Partly', '#B45309', '#FFFBEB'], 'open' => ['Open', '#B91C1C', '#FEF2F2']];
  $CHN = ['web' => 'Website', 'whatsapp' => 'WhatsApp', 'facebook' => 'Facebook', 'instagram' => 'Instagram'];
  $mn = fn($m) => $m === null ? '-' : ($m < 60 ? $m.' min' : intdiv($m, 60).' h '.($m % 60).' min');
  $q = fn($a) => '?'.http_build_query(array_merge(['d' => $d, 'v' => $tab], $a));
@endphp
<style>.cr th,.cr td{padding:7px 9px;border-bottom:1px solid #E5E7EB;font-size:13px;text-align:left;vertical-align:top}.cr th{font-size:11.5px;color:#6B7280;font-weight:600;white-space:nowrap;background:#F9FAFB}.crk{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:12px}.crk .card{margin:0;padding:10px 12px}.crk .l{font-size:11.5px;color:#6B7280}.crk .v{font-size:22px;font-weight:700}
.crp{display:inline-block;border-radius:999px;padding:1px 9px;font-size:11.5px;font-weight:600;white-space:nowrap}.crt{display:flex;gap:4px;border-bottom:1px solid #E5E7EB;margin-bottom:10px;flex-wrap:wrap}.crt a{padding:8px 14px;text-decoration:none;color:#6B7280;font-weight:600;border-bottom:2px solid transparent;margin-bottom:-1px}.crt a.on{color:#0F172A;border-color:#F97316}
.crb{height:6px;background:#F3F4F6;border-radius:3px;overflow:hidden;min-width:60px}.crb i{display:block;height:100%}.crf{border-left:3px solid #DC2626;background:#FEF2F2;padding:5px 9px;border-radius:0 6px 6px 0;margin:0 0 5px;font-size:12.5px}.crok{border-color:#16A34A;background:#ECFDF5}
.crd{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;padding:10px 4px}.crm{display:grid;grid-template-columns:62px 90px minmax(0,1fr);gap:8px;font-size:12.5px;margin-bottom:4px}.crm .a{color:#EA580C;font-weight:600}.crm .s{color:#15803D;font-weight:600}.crm .c{font-weight:600}
details>summary{cursor:pointer;list-style:none}details>summary::-webkit-details-marker{display:none}.crr{display:grid;grid-template-columns:70px minmax(130px,1fr) 90px minmax(100px,.8fr) 80px 110px minmax(90px,.7fr) 90px;gap:8px;align-items:center;padding:8px 10px;border-bottom:1px solid #E5E7EB;font-size:13px;min-width:900px}
@media(max-width:800px){.crd{grid-template-columns:minmax(0,1fr)}}</style>
<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-bottom:10px">
  <div><h1 style="margin:0">Chat History Report</h1><div style="font-size:12px;color:#6B7280">{{ $label }} · office hours {{ $open }}:00-{{ $close }}:00 · every conversation scored by fixed rules from the system's own records. Staff scores are visible to admins only.</div></div>
  <div style="display:flex;gap:6px;flex-wrap:wrap">@foreach(['today' => 'Today', 'yesterday' => 'Yesterday', '7' => '7 days'] as $k => $l)<a class="btn {{ $d === $k ? '' : 'g' }}" href="{{ $q(['d' => $k]) }}">{{ $l }}</a>@endforeach
  <form method="get" style="display:flex;gap:4px"><input type="hidden" name="v" value="{{ $tab }}"><input type="date" name="d" value="{{ preg_match('/^\d{4}-/', $d) ? $d : '' }}" style="max-width:150px"><button class="g">Go</button></form>
  <a class="btn g" href="/admin/chat">← Inbox</a></div>
</div>
<div class="crk">
  <div class="card"><div class="l">Conversations</div><div class="v">{{ $kpi['n'] }}</div><div class="l">{{ $kpi['ai'] }} handled by AI</div></div>
  <div class="card"><div class="l">Solved</div><div class="v">{{ $kpi['n'] ? round($kpi['solved'] / $kpi['n'] * 100) : 0 }}%</div><div class="l">{{ $kpi['solved'] }} of {{ $kpi['n'] }}</div></div>
  <div class="card"><div class="l">Average score</div><div class="v" style="color:{{ $col($kpi['avg']) }}">{{ $kpi['avg'] }}</div><div class="l">out of 100</div></div>
  <div class="card"><div class="l">Still open</div><div class="v" style="color:{{ $kpi['open'] ? '#B91C1C' : '#15803D' }}">{{ $kpi['open'] }}</div><div class="l">customer waiting or no reply</div></div>
  <div class="card"><div class="l">Staff misses</div><div class="v" style="color:{{ $kpi['flags'] ? '#B91C1C' : '#15803D' }}">{{ $kpi['flags'] }}</div><div class="l">listed with reasons</div></div>
  <div class="card"><div class="l">Average first reply</div><div class="v">{{ $mn($kpi['first']) }}</div><div class="l">target {{ $fast }} min for a person</div></div>
</div>
<div class="crt">@foreach(['chat' => 'Chat-wise', 'cust' => 'Customer-wise', 'staff' => 'Staff-wise', 'miss' => 'Misses & irregularities'] as $k => $l)<a class="{{ $tab === $k ? 'on' : '' }}" href="{{ $q(['v' => $k]) }}">{{ $l }}</a>@endforeach</div>

@if($tab === 'chat')
<div class="card" style="overflow-x:auto;padding:0"><div style="min-width:900px"><div class="crr" style="background:#F9FAFB;font-size:11.5px;color:#6B7280;font-weight:600"><div>Time</div><div>Customer</div><div>Channel</div><div>Result</div><div>Score</div><div></div><div>Handled by</div><div>Misses</div></div>
@forelse($rows as $x) @php $o = $OUT[$x['out']]; @endphp
<details><summary><div class="crr"><div>{{ $x['at']->format('d M h:i') }}</div><div><b>{{ $x['name'] }}</b>@if($x['phone'])<br><small style="color:#6B7280">{{ $x['phone'] }}</small>@endif</div><div>{{ $CHN[$x['ch']] ?? $x['ch'] }}</div>
<div><span class="crp" style="color:{{ $o[1] }};background:{{ $o[2] }}">{{ $o[0] }}</span></div><div><b style="color:{{ $col($x['score']) }}">{{ $x['score'] }}</b></div><div><div class="crb"><i style="width:{{ $x['score'] }}%;background:{{ $col($x['score']) }}"></i></div></div>
<div>{{ $x['handler'] }}<br><small style="color:#6B7280">first reply {{ $mn($x['first']) }}</small></div><div>@if($x['flags'])<span class="crp" style="color:#B91C1C;background:#FEF2F2">{{ count($x['flags']) }}</span>@else<small style="color:#6B7280">none</small>@endif</div></div></summary>
<div class="crd" style="border-bottom:1px solid #E5E7EB;background:#fff"><div><b style="font-size:13px">Full conversation</b><div style="margin-top:6px">@foreach($x['msgs'] as $m)<div class="crm"><span style="color:#6B7280">{{ $m['at'] }}</span><span class="{{ $m['k'] === 'c' ? 'c' : ($m['k'] === 's' ? 's' : 'a') }}">{{ $m['who'] }}</span><span>{{ $m['body'] !== '' ? $m['body'] : '[attachment]' }}</span></div>@endforeach @if($x['more'])<small style="color:#6B7280">+ {{ $x['more'] }} more messages. <a href="/admin/chat?open={{ $x['id'] }}">Open chat</a></small>@endif</div>
@if($x['orders'])<div style="background:#F3F4F6;border-radius:8px;padding:7px 10px;font-size:12.5px;margin-top:8px"><b>Orders of this number (system):</b> @foreach($x['orders'] as $od){{ $od->invoice }} ({{ $od->status }})@if(!$loop->last), @endif @endforeach</div>@endif</div>
<div><b style="font-size:13px">How the score came</b>@foreach($x['bd'] as $b)<div style="display:grid;grid-template-columns:130px minmax(0,1fr) 44px;gap:8px;align-items:center;font-size:12.5px;margin:5px 0"><span>{{ $b[0] }}</span><span class="crb"><i style="width:{{ $b[2] ? $b[1] / $b[2] * 100 : 0 }}%;background:{{ $col($b[2] ? $b[1] / $b[2] * 100 : 0) }}"></i></span><span>{{ $b[1] }}/{{ $b[2] }}</span></div>@endforeach
<b style="font-size:13px;display:block;margin-top:10px">Staff misses in this chat</b>@forelse($x['flags'] as $f)<div class="crf"><b>{{ $f['who'] }}:</b> {{ $f['t'] }}</div>@empty<div class="crf crok">No miss found</div>@endforelse</div></div></details>
@empty<div style="padding:20px;color:#6B7280">No conversations in this period.</div>@endforelse</div></div>

@elseif($tab === 'cust')
<div class="card" style="overflow-x:auto"><table class="cr" style="width:100%;min-width:700px"><thead><tr><th>Customer</th><th>Chats</th><th>Average score</th><th>Open</th><th>Staff misses</th><th>Needs attention</th></tr></thead><tbody>
@forelse($cust as $c)<tr><td><b>{{ $c['name'] }}</b>@if($c['phone'])<br><small style="color:#6B7280">{{ $c['phone'] }}</small>@endif</td><td>{{ $c['n'] }}</td><td><span class="crp" style="color:{{ $col($c['avg']) }};background:{{ $bg($c['avg']) }}">{{ $c['avg'] }}</span></td><td>{{ $c['open'] }}</td><td>{{ $c['flags'] }}</td><td>@if($c['open'] || $c['avg'] < 60)<span class="crp" style="color:#B91C1C;background:#FEF2F2">Yes</span>@else<span class="crp" style="color:#15803D;background:#ECFDF5">No</span>@endif</td></tr>
@empty<tr><td colspan="6" style="color:#6B7280">No conversations in this period.</td></tr>@endforelse</tbody></table></div>

@elseif($tab === 'staff')
@if($ai['chats'])<div class="card" style="margin:0 0 12px;border-left:3px solid #F97316"><div style="display:flex;justify-content:space-between;align-items:baseline"><b style="font-size:15px">AI Assistant (Claude AI)</b><b style="font-size:26px;color:{{ $col($ai['score']) }}">{{ $ai['score'] }}</b></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:8px;font-size:12px;color:#6B7280;margin:8px 0"><div><b style="display:block;color:#111827;font-size:15px">{{ $ai['chats'] }}</b>chats handled</div><div><b style="display:block;color:#111827;font-size:15px">{{ $ai['chats'] ? round($ai['solved'] / $ai['chats'] * 100) : 0 }}%</b>solved ({{ $ai['solved'] }})</div><div><b style="display:block;color:#111827;font-size:15px">{{ $ai['handoff'] }}</b>handed to staff</div><div><b style="display:block;color:#111827;font-size:15px">{{ $ai['open'] }}</b>left waiting</div><div><b style="display:block;color:#111827;font-size:15px">{{ $ai['orders'] }}</b>chats that placed an order</div><div><b style="display:block;color:#111827;font-size:15px">{{ $ai['rq']['made'] }}</b>order requests prepared</div></div>
<div style="font-size:12.5px;color:#374151">Order requests: {{ $ai['rq']['created'] }} turned into orders by staff · {{ $ai['rq']['review'] }} waiting for staff · {{ $ai['rq']['dismissed'] }} dismissed. AI score = 50 x solved + 30 x not handed to staff + 20 x not left waiting (shares of AI chats). Average chat score of AI chats: {{ $ai['avg'] }}.</div></div>@endif
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(320px,1fr));gap:12px">
@forelse($staff as $s)<div class="card" style="margin:0"><div style="display:flex;justify-content:space-between;align-items:baseline"><b style="font-size:15px">{{ $s['name'] }}</b><b style="font-size:26px;color:{{ $col($s['score']) }}">{{ $s['score'] }}</b></div>
<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:6px;font-size:12px;color:#6B7280;margin:6px 0 8px"><div><b style="display:block;color:#111827;font-size:15px">{{ $s['chats'] }}</b>chats</div><div><b style="display:block;color:#111827;font-size:15px">{{ $mn($s['avg']) }}</b>avg wait</div><div><b style="display:block;color:#111827;font-size:15px">{{ count($s['flags']) }}</b>misses</div></div>
@forelse($s['flags'] as $f)<div class="crf"><b>{{ $f['name'] }}:</b> {{ $f['t'] }}@if($f['id']) · <a href="/admin/chat?open={{ $f['id'] }}">open</a>@endif</div>@empty<div class="crf crok">No miss found</div>@endforelse</div>
@empty<div class="card" style="color:#6B7280">No staff-handled conversations in this period.</div>@endforelse</div>
<div style="font-size:12px;color:#6B7280;margin-top:8px">Staff score = 100, minus 3 for each first reply slower than {{ $fast }} min (up to 30) and 5 for each listed miss (up to 70). Same rule for everyone.</div>

@else
<div class="card" style="overflow-x:auto"><table class="cr" style="width:100%;min-width:760px"><thead><tr><th>Who</th><th>Customer</th><th>What went wrong</th></tr></thead><tbody>
@php $any = false; @endphp
@foreach($staff as $s)@foreach($s['flags'] as $f)@php $any = true; @endphp<tr><td><b>{{ $s['name'] }}</b></td><td>{{ $f['name'] }}@if($f['id']) · <a href="/admin/chat?open={{ $f['id'] }}">open</a>@endif</td><td>{{ $f['t'] }}</td></tr>@endforeach @endforeach
@if(!$any)<tr><td colspan="3" style="color:#15803D">No misses found in this period.</td></tr>@endif</tbody></table></div>
@endif
<div style="font-size:12px;color:#6B7280;margin-top:10px;line-height:1.6"><b>Office hours:</b> staff waiting time is counted only from {{ $open }}:00 to {{ $close }}:00 (Dhaka). A customer who writes at night starts the clock at {{ $open }}:00 next morning; nothing counts after {{ $close }}:00. <br><b>How a chat is scored (100):</b> replied 25 · first reply speed 25 · nobody left waiting 20 · solved or order placed 20 · not stuck in the staff queue 10. "Solved" means the chat was closed or the customer's number placed an order. Nothing here is guessed by AI; times come from the message log, orders from the orders table and missed calls from the WhatsApp call log.</div>
@endsection
