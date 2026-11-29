@extends('layout')@section('title','AI Learning Review')
@section('body')
<h1 style="margin:0 0 4px">AI Learning Review</h1>
<p style="font-size:13px;color:#6B7280;margin:0 0 12px"><a href="/admin/ai-chat">← AI Chat</a> · New words and questions the AI found in customer chats wait here. Nothing goes live until you approve it. Samples are masked: phone numbers, addresses, names, order and payment references are removed before anything is stored or sent to the AI.</p>
@if(session('ok'))<div class="card" style="color:#166534;margin-bottom:12px">{{ session('ok') }}</div>@endif
@if(session('bad'))<div class="card err" style="margin-bottom:12px">{{ session('bad') }}</div>@endif
@if(!$ready)<div class="card">The review tables are being set up. Open this page again in a few minutes.</div>@else
<style>.rv td,.rv th{padding:6px 8px;border-bottom:1px solid #E5E7EB;font-size:13px;vertical-align:top;text-align:left}.rv th{font-size:11.5px;color:#6B7280;font-weight:600;position:sticky;top:0;background:#fff}.rv input[type=text]{width:100%;font-size:13px;padding:5px 7px}.rv .n{text-align:right;white-space:nowrap}.rv button{padding:5px 10px;font-size:12.5px}.rvw{overflow-x:auto}.pill{display:inline-block;font-size:11px;padding:1px 7px;border-radius:999px;border:1px solid #E5E7EB;color:#475569}
@media(max-width:700px){.rv thead{display:none}.rv tr{display:block;border-bottom:1px solid #E5E7EB;padding:8px 0}.rv td{display:block;border:0;padding:3px 0}.rv .n{text-align:left}.rv button{min-height:40px;padding:8px 14px}}</style>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr));margin:0 0 14px"><div class="card k" style="margin:0"><span style="font-size:13px">Waiting for review</span><b style="font-size:22px">{{ count($pending) }}</b></div><div class="card k" style="margin:0"><span style="font-size:13px">Live learned lines</span><b style="font-size:22px">{{ $live }}</b></div><div class="card k" style="margin:0"><span style="font-size:13px">Nightly run (Dhaka)</span><form method="post" action="/admin/ai-chat/review" style="display:flex;gap:6px;align-items:center;margin-top:4px">@csrf<input type="hidden" name="act" value="hour"><input type="number" name="hour" min="0" max="23" value="{{ $hour }}" style="width:70px"><span style="font-size:12px">:00</span><button class="g">Save</button></form></div></div>

<div class="card" style="margin-bottom:14px"><div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap"><b>Waiting for review ({{ count($pending) }})</b>
@if(count($pending))<form method="post" action="/admin/ai-chat/review" onsubmit="return confirm('Approve every line in this list?')">@csrf<input type="hidden" name="act" value="approve_all"><button class="g">Approve all</button></form>@endif</div>
<div class="rvw"><table class="rv" style="width:100%;margin-top:8px"><thead><tr><th style="min-width:280px">Line (you can correct it before approving)</th><th class="n">Times</th><th class="n">Chats</th><th>Last seen</th><th style="min-width:200px">Masked sample</th><th></th></tr></thead><tbody>
@forelse($pending as $c)<tr><td><form method="post" action="/admin/ai-chat/review" id="f{{ $c->id }}">@csrf<input type="hidden" name="id" value="{{ $c->id }}"><input type="text" name="line" value="{{ $c->line }}" maxlength="300"></form><span class="pill">{{ $c->kind === 'question' ? 'Question' : 'Word' }}</span></td><td class="n">{{ $c->hits }}</td><td class="n">{{ $c->threads }}</td><td style="white-space:nowrap">{{ $c->last_seen_at ? \Carbon\Carbon::parse($c->last_seen_at)->timezone('Asia/Dhaka')->format('d M, h:i A') : '' }}</td><td style="color:#475569">{{ $c->sample }}</td><td style="white-space:nowrap"><button form="f{{ $c->id }}" name="act" value="approve">Approve</button> <button form="f{{ $c->id }}" name="act" value="reject" class="g">Reject</button></td></tr>
@empty<tr><td colspan="6" style="color:#6B7280">Nothing is waiting. New lines appear here after the nightly run.</td></tr>@endforelse
</tbody></table></div></div>

<div class="card" style="margin-bottom:14px"><b>Daily report (latest runs)</b>
<div class="rvw"><table class="rv" style="width:100%;margin-top:8px"><thead><tr><th>Started (Dhaka)</th><th class="n">Messages</th><th class="n">Chats</th><th class="n">Messages masked</th><th class="n">New lines</th><th class="n">Seen again</th><th>Result</th></tr></thead><tbody>
@forelse($runs as $x)<tr><td style="white-space:nowrap">{{ $x->started_at ? \Carbon\Carbon::parse($x->started_at)->timezone('Asia/Dhaka')->format('d M, h:i A') : '' }}@if($x->attempt > 1) <span class="pill">try {{ $x->attempt }}</span>@endif</td><td class="n">{{ $x->messages }}</td><td class="n">{{ $x->conversations }}</td><td class="n">{{ $x->masked }}</td><td class="n">{{ $x->new_candidates }}</td><td class="n">{{ $x->seen_again }}</td><td style="color:{{ $x->ok ? '#166534' : '#B91C1C' }}">{{ $x->ok ? 'OK' : ($x->finished_at ? 'Failed: '.$x->error : 'Running…') }}</td></tr>
@empty<tr><td colspan="7" style="color:#6B7280">No run yet.</td></tr>@endforelse
</tbody></table></div></div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:14px">
<div class="card"><b>Decided (latest 60)</b><div class="rvw"><table class="rv" style="width:100%;margin-top:8px"><thead><tr><th>Line</th><th>Decision</th><th>By</th></tr></thead><tbody>
@forelse($decided as $c)<tr><td>{{ $c->line }}</td><td style="color:{{ $c->status === 'rejected' ? '#B91C1C' : '#166534' }}">{{ ucfirst($c->status) }}</td><td style="white-space:nowrap">{{ $c->decided_by }}</td></tr>@empty<tr><td colspan="3" style="color:#6B7280">Nothing yet.</td></tr>@endforelse
</tbody></table></div></div>
<div class="card"><b>Version history of the live list</b><p style="font-size:12px;color:#6B7280;margin:4px 0">Every change keeps the list as it was before. Restore brings that list back (the current one is kept as a new version first).</p><div class="rvw"><table class="rv" style="width:100%"><thead><tr><th>When (Dhaka)</th><th>Why</th><th class="n">Lines</th><th></th></tr></thead><tbody>
@forelse($versions as $v)<tr><td style="white-space:nowrap">{{ $v->created_at ? \Carbon\Carbon::parse($v->created_at)->timezone('Asia/Dhaka')->format('d M, h:i A') : '' }}</td><td>{{ $v->reason }}@if($v->by) · {{ $v->by }}@endif</td><td class="n">{{ $v->lines }}</td><td><form method="post" action="/admin/ai-chat/review" onsubmit="return confirm('Restore the learned list to this version?')">@csrf<input type="hidden" name="act" value="restore"><input type="hidden" name="id" value="{{ $v->id }}"><button class="g">Restore</button></form></td></tr>@empty<tr><td colspan="4" style="color:#6B7280">No change recorded yet.</td></tr>@endforelse
</tbody></table></div></div>
</div>
@endif
@endsection
