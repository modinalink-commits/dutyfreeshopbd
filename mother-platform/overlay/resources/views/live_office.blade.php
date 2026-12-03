<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>লাইভ অফিস · DutyFreeBD</title>
<link rel="icon" href="/favicon.ico">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{--ink:#14283C;--mut:#526779;--bd:#D8E3E8;--bg:#EDF2F7;--ok:#0A7254;--ai:#1A59A9;--wait:#8B4E06;--off:#6B7C8A;--acc:#E8590C;--teal:#086C5B}
*{box-sizing:border-box}
body{margin:0;font-family:'Noto Sans Bengali','Nirmala UI',system-ui,sans-serif;color:var(--ink);background:var(--bg);font-size:14px}
button,input,select,textarea{font-family:inherit;color:inherit}
button{cursor:pointer}
a{color:inherit}
header.top{height:56px;background:#fff;border-bottom:1px solid var(--bd);display:flex;align-items:center;justify-content:space-between;padding:0 24px;position:sticky;top:0;z-index:20;gap:12px}
.brand{display:flex;align-items:center;gap:12px;font-weight:700;font-size:16px;min-width:0}
.brand img{height:22px;width:auto;display:block}
.pill{border-radius:999px;padding:2px 11px;font-size:12px;font-weight:700;white-space:nowrap}
.pill.live{background:#E3F1EE;color:var(--teal)}.pill.adm{background:#FDE9DC;color:#9A3A06}
.toplinks{display:flex;align-items:center;gap:14px;font-size:13px;color:var(--mut)}
.toplinks a{text-decoration:none;font-weight:600}.toplinks a:hover{color:var(--acc)}
main{max-width:1600px;margin:0 auto;padding:18px 24px 40px;display:flex;flex-direction:column;gap:14px}
.hd{display:flex;align-items:flex-end;justify-content:space-between;gap:16px;flex-wrap:wrap}
.hd small{font-size:12px;color:var(--mut);font-weight:600;letter-spacing:.04em}
.hd h1{margin:2px 0 0;font-size:26px;line-height:1.2}
.kpis{display:flex;gap:10px;flex-wrap:wrap}
.kpi{background:#fff;border:1px solid var(--bd);border-radius:12px;padding:8px 14px;display:flex;align-items:center;gap:10px;min-width:132px}
.kpi b.t{display:inline-flex;align-items:center;justify-content:center;min-width:28px;height:24px;border-radius:999px;color:#fff;font-size:12px;padding:0 8px}
.kpi strong{font-size:20px;display:block;line-height:1.1}.kpi small{color:var(--mut);font-size:12px}
.score{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:10px}
.sc{background:#fff;border:1px solid var(--bd);border-radius:12px;padding:10px 14px}
.sc small{display:block;color:var(--mut);font-size:12px}.sc strong{font-size:22px;line-height:1.2}
.pipe{display:flex;gap:6px;flex-wrap:wrap;font-size:12px;color:var(--mut)}
.pipe span{background:#fff;border:1px solid var(--bd);border-radius:999px;padding:3px 11px}.pipe b{color:var(--ink)}
.cols{display:flex;gap:16px;align-items:flex-start}
.card{background:#fff;border:1px solid var(--bd);border-radius:14px}
.left{flex:1;min-width:0;overflow:hidden}
.right{width:360px;flex:none;display:flex;flex-direction:column;gap:14px}
.lh{display:flex;align-items:center;justify-content:space-between;padding:12px 16px;gap:10px;flex-wrap:wrap}
.lh h2{margin:0;font-size:17px}.lh p{margin:0;font-size:12px;color:var(--mut)}
.seg{display:flex;gap:6px}
.seg button,.btn{border-radius:8px;padding:5px 14px;font-size:13px;font-weight:600;border:1px solid #CAD7E3;background:#fff}
.seg button[aria-pressed=true]{border-color:var(--teal);background:#E3F1EE;color:var(--teal)}
.btn.pri{background:var(--acc);border-color:var(--acc);color:#fff}
.btn:disabled{opacity:.6}
.photo{position:relative;margin:0 12px;border-radius:11px;overflow:hidden;border:1px solid #547789;background:#152C3F;aspect-ratio:1672/941}
.photo img{display:block;width:100%;height:100%;object-fit:contain}
.hs{all:unset;box-sizing:border-box;position:absolute;transform:translate(-50%,-50%);width:28px;height:28px;border-radius:50%;border:2px solid #fff;cursor:pointer;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,.35)}
.hs i{width:8px;height:8px;border-radius:50%;background:#fff;display:block}
.hs.on{box-shadow:0 0 0 4px rgba(175,255,218,.65)}
.hs.work i{animation:ping 1.8s infinite}
.hs .lb{display:none;position:absolute;left:50%;bottom:calc(100% + 6px);transform:translateX(-50%);padding:3px 8px;border-radius:5px;background:#112E40;color:#fff;font-size:12px;white-space:nowrap}
.hs:hover .lb,.hs:focus-visible .lb,.hs.on .lb{display:block}.hs:hover,.hs.on{z-index:4}
.hs:focus-visible,button:focus-visible,a:focus-visible,select:focus-visible,input:focus-visible,textarea:focus-visible{outline:3px solid var(--teal);outline-offset:2px}
@keyframes ping{0%{box-shadow:0 0 0 0 rgba(255,255,255,.7)}100%{box-shadow:0 0 0 9px rgba(255,255,255,0)}}
@media (prefers-reduced-motion:reduce){.hs.work i{animation:none}}
.legend{display:flex;align-items:center;justify-content:space-between;padding:10px 16px 12px;font-size:12px;color:var(--mut);gap:10px;flex-wrap:wrap}
.legend span{display:inline-flex;align-items:center;gap:5px;margin-right:12px}.legend i{width:10px;height:10px;border-radius:50%;display:inline-block}
.panel{padding:14px}
.panel .z{font-size:12px;color:var(--mut)}
.panel h2{margin:2px 0 6px;font-size:21px;line-height:1.2}
.badge{display:inline-block;border-radius:999px;padding:2px 12px;font-size:12px;font-weight:700;color:#fff}
.lkrow{margin:10px 0 0;display:flex;flex-wrap:wrap;gap:6px}
.lk{display:inline-block;padding:4px 10px;border:1px solid var(--bd);border-radius:8px;font-size:12px;font-weight:700;color:var(--acc);text-decoration:none;background:#fff}
.lk:hover{border-color:var(--acc)}
dl{margin:12px 0 0;display:grid;gap:9px;font-size:13px}dt{color:var(--mut);font-size:12px}dd{margin:0;font-weight:600;word-break:break-word}
.sub{margin-top:14px;border-top:1px solid #E3EAF0;padding-top:10px}
.sub h3{margin:0 0 6px;font-size:14px}
.trow{border:1px solid #E3EAF0;border-radius:8px;padding:7px 9px;margin:6px 0;font-size:12px}
.trow button{font-size:11px;padding:2px 8px;border:1px solid #CAD7E3;border-radius:6px;background:#fff}
.chip{display:inline-block;background:#EEF3FA;border-radius:999px;padding:0 8px;font-size:11px;margin-left:4px}
.feed{margin:0;padding:0;list-style:none;display:grid;gap:8px}
.feed li{display:flex;gap:8px;font-size:12px}.feed .d{width:8px;height:8px;border-radius:50%;background:var(--teal);margin-top:5px;flex:none}
.feed .m{flex:1;min-width:0}.feed .m div{color:var(--mut)}.feed time{color:var(--mut);white-space:nowrap}
.tk{padding:14px 16px}.tk h2{margin:0;font-size:15px}
.tkrow{padding:6px 0;border-top:1px solid #EEF2F6;font-size:12px}.tkrow:first-of-type{border-top:0}
.tkrow div{color:var(--mut)}
.sec{padding:14px 18px}
.sec h2{margin:0;font-size:18px}.sec .n{font-size:12px;color:var(--mut)}
.dgrid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin-top:10px}
.dep{border:1px solid #E1EAF0;border-radius:10px;padding:9px 12px;background:#F6F9FB}
.dep .r{display:flex;justify-content:space-between;gap:6px}.dep b{font-size:14px}.dep .s{font-size:12px;color:var(--mut);margin-top:3px}
.ch{border-radius:999px;padding:1px 9px;font-size:11px;font-weight:700;white-space:nowrap}
.ch.y{background:#E3F1EE;color:var(--teal)}.ch.n{background:#FFF4E0;color:var(--wait)}
.cost{display:flex;flex-direction:column;gap:12px}
.csum{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}
.csum div{background:#F6F9FB;border:1px solid #E1EAF0;border-radius:10px;padding:8px 12px}
.csum small{color:var(--mut);font-size:12px}.csum strong{display:block;font-size:18px}
.tw{overflow-x:auto}
table{width:100%;border-collapse:collapse;font-size:13px}
th{text-align:left;padding:7px 10px;background:#F1F5F8;border-bottom:1px solid var(--bd)}
td{padding:7px 10px;border-bottom:1px solid #EAF0F4}
tr.tot td{font-weight:700;background:#FAF3E8}
td.r,th.r{text-align:right}
.fl2{display:block;font-size:11px;color:var(--mut);margin:8px 0 2px}
.panel input,.panel select,.panel textarea{width:100%;padding:6px 8px;border:1px solid #CAD7E3;border-radius:8px;font-size:13px;background:#fff}
.hint{font-size:12px;color:var(--mut);margin-top:6px}
.na{color:var(--mut);font-size:12px}
@media (max-width:1100px){.cols{flex-direction:column}.right{width:100%}.score{grid-template-columns:repeat(3,minmax(0,1fr))}.dgrid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media (max-width:600px){main{padding:12px 14px 32px}header.top{padding:0 14px}.score{grid-template-columns:repeat(2,minmax(0,1fr))}.csum{grid-template-columns:repeat(2,minmax(0,1fr))}.dgrid{grid-template-columns:1fr}.toplinks span{display:none}.hs{width:22px;height:22px}}

.photo{container-type:inline-size}
.sp{position:absolute;overflow:hidden;pointer-events:none;-webkit-mask-image:radial-gradient(ellipse at center,#000 52%,transparent 74%);mask-image:radial-gradient(ellipse at center,#000 52%,transparent 74%)}
.sp i{position:absolute;inset:0;background-repeat:no-repeat;display:block;transform-origin:50% 100%;will-change:transform}
.sp.idle i{animation:spB 5.5s ease-in-out infinite}
.sp.work.k-head i{animation:spH var(--d,3.6s) ease-in-out var(--dl,0s) infinite}
.sp.work.k-talk i{animation:spT var(--d,2.4s) ease-in-out var(--dl,0s) infinite}
.sp.work.k-type i{animation:spK var(--d,.38s) steps(2,end) var(--dl,0s) infinite}
.sp.work.k-body i{animation:spB 3.2s ease-in-out var(--dl,0s) infinite}
.sp.work.k-scan i{animation:spS var(--d,2.2s) ease-in-out var(--dl,0s) infinite}
.sp.work.k-ai i{animation:spA 1.8s ease-in-out infinite;transform-origin:50% 50%}
.sp.work.k-scr i{animation:spG 1.3s ease-in-out var(--dl,0s) infinite;transform-origin:50% 50%}
.sp.idle.k-scr i,.sp.idle.k-ai i{animation:spG 4s ease-in-out infinite}
@keyframes spB{0%,100%{transform:scale(1)}50%{transform:scale(1.012) translateY(-.4%)}}
@keyframes spH{0%,100%{transform:rotate(0) translateY(0)}22%{transform:rotate(-2.4deg) translateY(-1.6%)}48%{transform:rotate(.6deg) translateY(.4%)}72%{transform:rotate(2.2deg) translateY(-.8%)}}
@keyframes spT{0%,100%{transform:rotate(0) translateY(0)}15%{transform:rotate(-1.8deg) translateY(-1.4%)}35%{transform:rotate(1.2deg)}55%{transform:rotate(-1deg) translateY(-1%)}80%{transform:rotate(1.6deg) scale(1.012)}}
@keyframes spK{0%{transform:translate(0,0)}50%{transform:translate(.9%,-2.2%)}}
@keyframes spS{0%,100%{transform:translateX(-1.8%) rotate(-1deg)}50%{transform:translateX(2.4%) rotate(1.2deg)}}
@keyframes spA{0%,100%{transform:scale(1);filter:brightness(1)}50%{transform:scale(1.035);filter:brightness(1.25) saturate(1.2)}}
@keyframes spG{0%,100%{filter:brightness(1)}50%{filter:brightness(1.3) saturate(1.25)}}
.fc{position:absolute;transform:translate(-50%,-50%);text-align:center;background:rgba(5,40,40,.78);border:1px solid rgba(140,255,225,.55);border-radius:.6cqw;color:#E8FFF8;padding:.25cqw .5cqw;min-width:6.4cqw;line-height:1.15;backdrop-filter:blur(2px);pointer-events:none}
.fc b{display:block;font-size:max(9px,1.55cqw)}.fc small{display:block;font-size:max(7px,.72cqw);opacity:.85;white-space:nowrap}
.fc.on{animation:fcP 2s ease-in-out infinite;border-color:#7CFFD0}
.fc.na b{font-size:max(8px,.9cqw);opacity:.8}
@keyframes fcP{0%,100%{box-shadow:0 0 0 0 rgba(124,255,208,.0)}50%{box-shadow:0 0 .9cqw .1cqw rgba(124,255,208,.55)}}
.fo{position:absolute;transform:translate(-50%,-50%);width:7.4cqw;background:rgba(5,40,40,.8);border:1px solid rgba(140,255,225,.5);border-radius:.5cqw;color:#E8FFF8;padding:.3cqw .4cqw;font-size:max(6.5px,.66cqw);line-height:1.3;pointer-events:none;overflow:hidden}
.fo div{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.fo div.new{animation:fcN 2.4s ease-out 1}
@keyframes fcN{0%{background:rgba(124,255,208,.6)}100%{background:transparent}}
.fun{display:flex;gap:6px;flex-wrap:wrap;padding:0 16px 10px;font-size:12px;color:var(--mut)}
.fun span{background:#F1F7F6;border:1px solid var(--bd);border-radius:999px;padding:2px 11px}.fun b{color:var(--teal)}
@media (prefers-reduced-motion:reduce){.sp i,.fc,.fo div{animation:none!important}}

.pf{position:absolute;pointer-events:none}
.pf img{position:absolute;inset:0;width:100%;height:100%;display:block;user-select:none}
.pf .fg{position:absolute;inset:0;transform-origin:50% 100%;will-change:transform}
.pf.idle .fg{animation:fgI calc(5s/var(--s)) ease-in-out infinite}
.pf.work .fg{animation:fgW calc(2.6s/var(--s)) ease-in-out infinite}
.pf.work.m-type .fg{animation:fgK calc(1.1s/var(--s)) ease-in-out infinite}
.pf.work.m-scan .fg{animation:fgS calc(2.4s/var(--s)) ease-in-out infinite}
.pf.work.m-ai .fg{animation:fgF 2.2s ease-in-out infinite;transform-origin:50% 50%}
.pf.work.m-read .fg{animation:fgR calc(3s/var(--s)) ease-in-out infinite}
.pf.work .hd{animation:hdT calc(1.9s/var(--s)) ease-in-out infinite}
.pf.work.m-type .hd{animation:hdN calc(1.4s/var(--s)) ease-in-out infinite}
.pf.work.m-ai .hd{animation:hdA 2.6s ease-in-out infinite}
.pf.work.m-talk .am{animation:amT calc(2.2s/var(--s)) ease-in-out infinite}
.pf.work.m-scan .am{animation:amS calc(1.5s/var(--s)) ease-in-out infinite}
.pf.work.m-type .am{animation:amK calc(.55s/var(--s)) ease-in-out infinite}
.pf.work.m-read .am{animation:amR calc(3.4s/var(--s)) ease-in-out infinite}
.pf.idle .hd{animation:hdI 6s ease-in-out infinite}
@keyframes fgI{0%,100%{transform:scale(1)}50%{transform:scale(1.012,1.02)}}
@keyframes fgW{0%,100%{transform:translateY(0) rotate(0)}30%{transform:translateY(-1.8%) rotate(-1.6deg)}65%{transform:translateY(.5%) rotate(1.4deg)}}
@keyframes fgK{0%,100%{transform:translateY(0) rotate(0)}30%{transform:translateY(-1.6%) rotate(-1.3deg)}60%{transform:translateY(.4%) rotate(1.2deg)}}
@keyframes fgS{0%,100%{transform:translateX(-3.5%)}50%{transform:translateX(3.5%) translateY(-1%)}}
@keyframes fgF{0%,100%{transform:translateY(0)}50%{transform:translateY(-6%)}}
@keyframes fgR{0%,100%{transform:translateY(0) rotate(0)}50%{transform:translateY(-1.5%) rotate(1.2deg)}}
@keyframes hdT{0%,100%{transform:rotate(0)}20%{transform:rotate(-6deg) translateY(-2%)}50%{transform:rotate(4deg)}78%{transform:rotate(-3deg) translateY(-1%)}}
@keyframes hdN{0%,100%{transform:rotate(0) translateY(0)}35%{transform:rotate(5deg) translateY(2%)}70%{transform:rotate(-4deg) translateY(-1%)}}
@keyframes hdA{0%,100%{transform:rotate(0)}30%{transform:rotate(-12deg)}70%{transform:rotate(11deg)}}
@keyframes hdI{0%,100%{transform:rotate(0)}50%{transform:rotate(1.2deg)}}
@keyframes amT{0%,100%{transform:rotate(0)}40%{transform:rotate(-6deg) translateY(-2%)}75%{transform:rotate(4deg)}}
@keyframes amS{0%,100%{transform:rotate(-16deg)}50%{transform:rotate(14deg)}}
@keyframes amK{0%,100%{transform:translate(0,0) rotate(0)}50%{transform:translate(2%,-3%) rotate(-3deg)}}
@keyframes amR{0%,100%{transform:rotate(0)}50%{transform:rotate(-7deg) translateY(-3%)}}
@media (prefers-reduced-motion:reduce){.pf .fg,.pf .hd,.pf .am{animation:none!important}}
.dbtn{all:unset;box-sizing:border-box;display:block;border:1px solid #E1EAF0;border-radius:10px;padding:9px 12px;background:#F6F9FB;cursor:pointer}.dbtn:hover{border-color:var(--teal)}.dbtn:focus-visible{outline:3px solid var(--teal);outline-offset:2px}
.dbtn .r{display:flex;justify-content:space-between;gap:6px}.dbtn b{font-size:14px}.dbtn .s{font-size:12px;color:var(--mut);margin-top:3px}
.ch.p{background:#FFF4E0;color:var(--wait)}.ch.r{background:#E8EEF8;color:var(--ai)}
.mo{position:fixed;inset:0;background:rgba(10,30,45,.45);z-index:50;display:flex;justify-content:flex-end}.mo[hidden]{display:none}
.mb{background:#fff;width:min(720px,100%);height:100%;overflow:auto;padding:22px 24px;position:relative}
.mx{position:absolute;top:12px;right:14px;border:1px solid var(--bd);background:#fff;border-radius:8px;width:32px;height:32px}
.g2{display:grid;grid-template-columns:1fr 1fr;gap:0 18px}@media(max-width:700px){.g2{grid-template-columns:1fr}}
.dl{margin:4px 0 0;padding-left:18px;font-size:13px;line-height:1.55}.dl.chk{list-style:none;padding-left:0}.dl.chk li.ok{color:var(--ok)}.dl.chk li.no{color:var(--mut)}
</style>
</head>
<body>
<header class="top">
  <div class="brand"><img src="/dutyfree-bd-logo-v3.png" alt="DutyFreeBD"><span>লাইভ অফিস</span><span class="pill live">● লাইভ</span><span class="pill adm">শুধু অ্যাডমিন</span></div>
  <div class="toplinks"><span id="clock"></span><a href="/admin/live-dashboard">← Live Dashboard</a><a href="/admin">অ্যাডমিন</a></div>
</header>
<main>
  <div class="hd">
    <div><small>DutyFreeBD Operations</small><h1>লাইভ অপারেশন</h1></div>
    <div class="kpis" id="kpis"></div>
  </div>
  <div class="score" id="score"></div>
  <div class="pipe" id="pipe"></div>

  <div class="cols">
    <section class="card left">
      <div class="lh"><div><h2>অফিস</h2><p id="deskcount"></p></div>
        <div class="seg" role="group" aria-label="ডেস্ক ফিল্টার"><button data-f="all" aria-pressed="true">সব</button><button data-f="human" aria-pressed="false">মানব</button><button data-f="ai" aria-pressed="false">AI</button></div></div>
      <div class="photo"><img src="/live-office-clean.webp" alt="Sales ও Support ডেস্ক, AI Operations, Packing Room এবং স্টোরফ্রন্টের স্ক্রিনসহ DutyFreeBD অফিস" width="1672" height="941"><div id="sp"></div><div id="ps"></div><div id="fn"></div><div id="hs" style="position:absolute;inset:0"></div></div>
      <div class="fun" id="funrow"></div>
      <div class="legend"><div><span><i style="background:var(--ok)"></i>মানব কাজে</span><span><i style="background:var(--ai)"></i>AI কাজে</span><span><i style="background:var(--wait)"></i>অপেক্ষায়</span><span><i style="background:var(--off)"></i>অফলাইন / সংযুক্ত নয়</span></div><div id="lostat"></div></div>
    </section>
    <aside class="right">
      <section class="card panel" id="side"></section>
      <section class="card tk"><div style="display:flex;justify-content:space-between;align-items:center;gap:8px"><h2>কাজ বণ্টন</h2><button class="btn pri" id="newtask">＋ কাজ দিন</button></div><div id="tasks" style="margin-top:6px"></div></section>
      <section class="card tk"><h2>সাম্প্রতিক কাজ</h2><ol class="feed" id="feed" style="margin-top:8px"></ol></section>
    </aside>
  </div>

  <section class="card sec"><div style="display:flex;align-items:baseline;justify-content:space-between;gap:10px;flex-wrap:wrap"><h2>ছবির বাইরের বিভাগ</h2><span class="n">উৎস সংযুক্ত না হলে “সংযুক্ত নয়” দেখায়। কোনো সংখ্যা বানানো নয়।</span></div><div class="dgrid" id="deps"></div></section>

  <section class="card sec cost" id="costsec">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap"><div><h2>খরচ ও বেতন কেন্দ্র</h2><div class="n" style="color:#B42318;font-weight:600;margin-top:2px">শুধু অ্যাডমিন দেখতে পারে · সব সংখ্যা ডাটাবেস থেকে</div></div>
      <div class="seg" id="ctabs"><button data-c="salary" aria-pressed="true">বেতন</button><button data-c="expense" aria-pressed="false">এই মাসের খরচ</button><button data-c="ads" aria-pressed="false">বিজ্ঞাপন</button><button data-c="ai" aria-pressed="false">AI / API</button></div></div>
    <div class="csum" id="csum"></div>
    <div class="tw" id="ctable"></div>
  </section>
</main>
<div id="dm" class="mo" hidden><div class="mb" role="dialog" aria-modal="true" aria-label="বিভাগের বিস্তারিত"><button id="dmx" class="mx" aria-label="বন্ধ করুন">✕</button><div id="dmb"></div></div></div>

<script>
const NUM=n=>new Intl.NumberFormat('bn-BD').format(n);
const TF=new Intl.DateTimeFormat('bn-BD',{timeZone:'Asia/Dhaka',hour:'2-digit',minute:'2-digit',second:'2-digit'});
const esc=t=>String(t==null?'':t).replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const nv=x=>x==null?'—':NUM(x);
const TK=n=>'৳ '+NUM(Math.round(n||0));
const MIN=n=>n==null?'—':NUM(n)+' মি.';
const COL={work_h:'#0A7254',work_a:'#1A59A9',wait:'#8B4E06',off:'#6B7C8A'};
const PRI={urgent:'জরুরি',high:'উচ্চ',normal:'সাধারণ',low:'নিম্ন'};
// desk = a place on the photo. key = the id used by /admin/live-office/data (staff.key / ai.key). x,y = % position on the photo.
const DESKS=[
 {id:'ceo',name:'CEO Office',role:'মোহাম্মদ ফারুক · CEO / Founder',kind:'human',x:12,y:44,links:[['Live Dashboard','/admin/live-dashboard'],['স্টাফ লগ','/admin/staff-log'],['অর্ডার','/admin/orders']]},
 {id:'admin',name:'AI অ্যাডমিন',role:'সবকিছুর সমন্বয়',kind:'ai',x:29,y:42,links:[['স্টাফ লগ','/admin/staff-log'],['টাস্ক','/admin/tasks'],['Live Dashboard','/admin/live-dashboard']]},
 {id:'sakib',name:'সাকিব',role:'Sales Agent',kind:'human',x:21,y:60,links:[['চ্যাট ইনবক্স','/admin/chat'],['অর্ডার','/admin/orders'],['আমার দিন','/admin/my-day']]},
 {id:'niham',name:'নিহাম',role:'Sales Agent',kind:'human',x:29,y:63,links:[['চ্যাট ইনবক্স','/admin/chat'],['অর্ডার','/admin/orders'],['আমার দিন','/admin/my-day']]},
 {id:'mamun',name:'মামুন',role:'Purchase Manager',kind:'human',x:38,y:43,links:[['ক্রয় রিপোর্ট','/admin/purchase-report'],['সরবরাহকারী','/admin/suppliers']]},
 {id:'marketing',name:'Marketing',role:'মার্কেটিং ডেস্ক',kind:'human',x:46,y:39,nosrc:true,links:[['ব্রিফ','/admin/ai-brief']]},
 {id:'supportai',name:'Support AI',role:'চ্যাট সহকারী',kind:'ai',x:54,y:37,links:[['AI চ্যাট','/admin/ai-chat'],['চ্যাট ইনবক্স','/admin/chat']]},
 {id:'ordersai',name:'অর্ডার যাচাই AI',role:'অর্ডার যাচাই',kind:'ai',x:60,y:35,links:[['অর্ডার','/admin/orders'],['AI চ্যাট','/admin/ai-chat']]},
 {id:'followai',name:'ফলো-আপ AI',role:'ফলো-আপ',kind:'ai',x:67,y:38,links:[['AI চ্যাট','/admin/ai-chat'],['চ্যাট ইনবক্স','/admin/chat']]},
 {id:'recharge',name:'রিচার্জ ডেস্ক',role:'Recharge',kind:'human',x:38,y:70,desk:true,links:[['টাস্ক','/admin/tasks']]},
 {id:'research',name:'গবেষণা ডেস্ক',role:'Research',kind:'human',x:81,y:66,desk:true,links:[['টাস্ক','/admin/tasks'],['ব্রিফ','/admin/ai-brief']]},
 {id:'mehedi',name:'মেহেদী',role:'Packing Desk',kind:'human',x:87,y:46,links:[['প্যাকিং স্ক্যান','/admin/packing-scan'],['অর্ডার','/admin/orders']]},
 {id:'islam',name:'ইসলাম',role:'Courier Handover',kind:'human',x:94,y:44,links:[['কুরিয়ার','/admin/courier'],['প্যাকিং স্ক্যান','/admin/packing-scan']]}
];
const DEPT_OF={marketing:'marketing',followai:'followai',ceo:'legal',admin:'aiapi'};
let LIVE=null,filter='all',sel='sakib',mode='desk',ctab='salary';
const byId=id=>DESKS.find(d=>d.id===id);
function view(d){ // desk merged with live data
  const L=LIVE||{};const s=(L.staff||[]).find(x=>x.key===d.id)||(L.ai||[]).find(x=>x.key===d.id)||null;
  const o={d,s,name:(s&&s.name)||d.name,state:'off',task:'',ref:'—',at:0,mon:null,uid:s&&s.uid};
  if(d.id==='marketing'){const dm=deptBy('marketing'),run=dm&&dm.raw?dm.raw.running:null;o.state=run>0?'work':'wait';o.task=run>0?'চলমান/নির্ধারিত SMS ক্যাম্পেইন: '+NUM(run):'এখন কোনো চলমান ক্যাম্পেইন নেই';o.ref='মার্কেটিং ডেস্ক';return o;}
  if(d.desk){const t=tasksFor(d.id);o.state=t.length?'work':'wait';o.task=t.length?t[0].title:'কোনো কাজ দেওয়া নেই';o.at=0;return o;}
  if(!s){o.state=LIVE?'off':'wait';o.task=LIVE?'এই মুহূর্তে লগ নেই':'লোড হচ্ছে…';return o;}
  o.state=s.state==='working'?'work':s.state==='offline'?'off':s.state==='away'||s.state==='break'?'away':'wait';
  o.task=s.nolog?'আলাদা লগ সংযুক্ত নয়':(s.task||(s.state==='offline'?'অফলাইন · সিস্টেমে নেই':s.state==='away'?'দূরে আছেন':s.state==='break'?'বিরতিতে':d.kind==='ai'?'কাজের অপেক্ষায়':'অনলাইন · কাজের অপেক্ষায়'));
  o.ref=s.ref||'—';o.at=(s.last||s.at||0)*1000;
  if(d.kind==='human'&&s.page!==undefined)o.mon={page:s.page,page_min:s.page_min,seen_min:s.seen_min,active_min:s.active_min,first:s.first,chat_wait:s.chat_wait};
  return o;}
function deptBy(id){return((LIVE&&LIVE.depts)||[]).find(x=>x.id===id);}
function tasksFor(id){const d=byId(id);return((LIVE&&LIVE.tasks)||[]).filter(t=>t.key===id);}
function stInfo(v){const k=v.d.kind;
  if(v.state==='work')return[k==='ai'?'AI কাজ করছে':'কাজ করছেন',k==='ai'?COL.work_a:COL.work_h];
  if(v.state==='wait')return['অপেক্ষায়',COL.wait];
  if(v.state==='away')return['দূরে / বিরতি',COL.off];
  if(v.state==='nosrc')return['সংযুক্ত নয়',COL.off];
  return['অফলাইন',COL.off];}
function renderKpis(){const vs=DESKS.map(view);const n=(k,st)=>vs.filter(v=>v.d.kind===k&&v.state===st).length;
  const items=[['H','মানব কাজে',n('human','work'),COL.work_h],['AI','AI কাজে',n('ai','work'),COL.work_a],['◷','অপেক্ষায়',vs.filter(v=>v.state==='wait').length,COL.wait],['–','অফলাইন / দূরে',vs.filter(v=>v.state==='off'||v.state==='away'||v.state==='nosrc').length,COL.off]];
  document.getElementById('kpis').innerHTML=items.map(i=>`<div class="kpi"><b class="t" style="background:${i[3]}">${i[0]}</b><div><strong>${NUM(i[2])}</strong><small>${i[1]}</small></div></div>`).join('');}
function renderScore(){const L=LIVE||{};const st=L.stage||{};
  const it=[['অনলাইন ভিজিটর',L.visitors_now],['আজকের অর্ডার',L.orders_today],['আজকের বিক্রি',L.sales_today==null?null:TK(L.sales_today),1],['প্যাক / শিপমেন্ট',L.packed_today],['ডেলিভার্ড',L.delivered_today],['উত্তরের অপেক্ষায় চ্যাট',L.chat_waiting]];
  document.getElementById('score').innerHTML=it.map(x=>`<div class="sc"><small>${x[0]}</small><strong>${x[2]?(x[1]==null?'—':x[1]):nv(x[1])}</strong></div>`).join('');
  document.getElementById('pipe').innerHTML=LIVE?[['নিউ',st.new],['পেন্ডিং',st.pending],['অ্যাপ্রুভড',st.approved+' (AI '+NUM(L.approved_ai||0)+' / MANUAL '+NUM(L.approved_manual||0)+')'],['প্যাকেজিং',st.packaging],['শিপমেন্ট',st.shipment],['লেট ডেলিভারি',st.late]].map(([l,n])=>`<span>${l} <b>${typeof n==='string'?n:nv(n)}</b></span>`).join(''):'';}
function renderHs(){const vis=DESKS.filter(d=>filter==='all'||d.kind===filter);
  document.getElementById('deskcount').textContent=NUM(vis.length)+'টি ডেস্ক · ছবির মার্কারে ক্লিক করুন';
  document.getElementById('hs').innerHTML=vis.map(d=>{const v=view(d);const [t,c]=stInfo(v);return `<button class="hs${v.state==='work'?' work':''}${sel===d.id&&mode==='desk'?' on':''}" data-id="${d.id}" style="left:${d.x}%;top:${d.y}%;background:${c}" aria-label="${esc(v.name)} · ${t}"><i></i><span class="lb">${esc(v.name)} · ${t}</span></button>`}).join('');
  document.querySelectorAll('#hs .hs').forEach(b=>b.onclick=()=>{sel=b.dataset.id;mode='desk';renderAll();});}
function taskRow(t){const due=t.due?' · শেষ '+TF.format(new Date(t.due*1000)):'';const who=t.key&&byId(t.key)?view(byId(t.key)).name:'—';
  return `<div class="trow"><b>${esc(t.title)}</b><span class="chip">${PRI[t.prio]||esc(t.prio)}</span><div style="font-size:11px;color:var(--mut)">${who} · ${t.status==='in_progress'?'চলছে':t.status==='waiting'?'অপেক্ষায়':'খোলা'}${due}</div><div style="margin-top:4px;display:flex;gap:4px"><button data-t="${t.id}" data-s="in_progress">শুরু</button><button data-t="${t.id}" data-s="done">সম্পন্ন</button><button data-t="${t.id}" data-s="cancelled">বাতিল</button></div></div>`;}
function renderSide(){const el=document.getElementById('side');let h='';
  if(mode==='assign'){const P=(LIVE&&LIVE.people)||[];const pre=window.__pre||'';
    h=`<h2>নতুন কাজ দিন</h2><div class="hint">কাজটি staff_tasks-এ যায়; স্টাফ নিজের টাস্ক পেজেও দেখবে। প্রতিটি কাজ অডিট লগে থাকে।</div>
    <label class="fl2" for="tf_to">কাকে</label><select id="tf_to"><option value="">— বাছুন —</option>${P.map(p=>`<option value="u${p.id}"${pre==='u'+p.id?' selected':''}>${esc(p.name)} (${esc(p.role)})</option>`).join('')}<option value="research"${pre==='research'?' selected':''}>গবেষণা ডেস্ক · Research</option><option value="recharge"${pre==='recharge'?' selected':''}>রিচার্জ ডেস্ক · Recharge</option></select>
    <label class="fl2" for="tf_t">কাজ / গবেষণার বিষয়</label><input id="tf_t" maxlength="200" placeholder="যেমন: ইলেকট্রনিক্সের প্রতিযোগী দাম তুলনা">
    <label class="fl2" for="tf_d">বিস্তারিত</label><textarea id="tf_d" rows="3" maxlength="1500"></textarea>
    <label class="fl2" for="tf_p">অগ্রাধিকার</label><select id="tf_p"><option value="normal">সাধারণ</option><option value="high">উচ্চ</option><option value="urgent">জরুরি</option><option value="low">নিম্ন</option></select>
    <label class="fl2" for="tf_due">শেষ সময় (ঐচ্ছিক)</label><input id="tf_due" type="datetime-local">
    <div style="margin-top:10px;display:flex;gap:6px"><button class="btn pri" id="tf_go">কাজ দিন</button><button class="btn" id="tf_x">বাতিল</button></div><div id="tf_m" class="hint" role="status"></div>`;}
  else{const d=byId(sel)||DESKS[0];const v=view(d);const [t,c]=stInfo(v);const tk=tasksFor(d.id);const m=v.mon;
    h=`<div class="z">${esc(d.role)} · ${d.kind==='ai'?'AI এজেন্ট':'মানব'}</div><h2>${esc(v.name)}</h2><span class="badge" style="background:${c}">${t}</span>
    <div class="lkrow">${d.links.map(l=>`<a class="lk" href="${l[1]}" target="_blank" rel="noopener">${l[0]} ↗</a>`).join('')}</div>
    <dl><div><dt>বর্তমান কাজ</dt><dd>${esc(v.task)}</dd></div><div><dt>রেফারেন্স</dt><dd>${esc(v.ref)}</dd></div><div><dt>শেষ কাজ · ঢাকা</dt><dd>${v.at?TF.format(new Date(v.at)):'—'}</dd></div>`+
    (m?`<div><dt>মনিটর · এখন খোলা পেজ</dt><dd>${esc(m.page||'—')}${m.page_min!=null?' · '+MIN(m.page_min):''}</dd></div><div><dt>আজ সক্রিয় সময়</dt><dd>${MIN(m.active_min)}${m.first?' · প্রথম লগইন '+esc(m.first):''}</dd></div><div><dt>সর্বশেষ দেখা গেছে</dt><dd>${m.seen_min==null?'—':(m.seen_min<1?'এইমাত্র':MIN(m.seen_min)+' আগে')}</dd></div>`+(m.chat_wait?`<div><dt>উত্তরের অপেক্ষায় চ্যাট</dt><dd>${NUM(m.chat_wait)}</dd></div>`:''):'')+`</dl>
    ${DEPT_OF[d.id]?`<button class="btn" style="margin-top:10px" data-dept="${DEPT_OF[d.id]}">বিভাগের সংযোগ ও বিশ্লেষণ ↗</button>`:''}<div class="sub"><h3>দেওয়া কাজ (${NUM(tk.length)})</h3>${tk.map(taskRow).join('')||'<div class="na">কোনো খোলা কাজ নেই</div>'}<button class="btn pri" style="margin-top:8px" id="assignhere">＋ ${esc(v.name)}-কে কাজ দিন</button></div>`;}
  if(el.dataset.h!==h){el.innerHTML=h;el.dataset.h=h;bind();}}
function bind(){
  document.querySelectorAll('[data-dept]').forEach(b=>b.onclick=()=>openDept(b.dataset.dept));
  const a=document.getElementById('assignhere');if(a)a.onclick=()=>{const d=byId(sel),v=view(d);window.__pre=v.uid?'u'+v.uid:(d.id==='research'||d.id==='recharge'?d.id:'');mode='assign';renderSide();};
  document.querySelectorAll('[data-t]').forEach(b=>b.onclick=async()=>{try{await post('/admin/live-office/task/'+b.dataset.t,{status:b.dataset.s});await poll();}catch(e){}});
  const g=document.getElementById('tf_go');if(!g)return;
  document.getElementById('tf_x').onclick=()=>{mode='desk';renderSide();};
  g.onclick=async()=>{const v=document.getElementById('tf_to').value,m=document.getElementById('tf_m');const b={title:document.getElementById('tf_t').value.trim(),description:document.getElementById('tf_d').value,priority:document.getElementById('tf_p').value};const du=document.getElementById('tf_due').value;if(du)b.due_at=du;
    if(v.startsWith('u'))b.assigned_to=+v.slice(1);else if(v)b.department=v;else{m.textContent='কাকে দেবেন তা বাছুন';return;}if(!b.title){m.textContent='কাজের বিষয় লিখুন';return;}
    try{g.disabled=true;await post('/admin/live-office/task',b);m.textContent='কাজ দেওয়া হয়েছে ✓';await poll();setTimeout(()=>{const hit=DESKS.find(d=>{const x=view(d);return x.uid&&('u'+x.uid)===v})||byId(v==='research'||v==='recharge'?v:'ceo');sel=hit.id;mode='desk';renderAll();},700);}catch(e){m.textContent='ব্যর্থ: '+e.message;g.disabled=false;}};}
async function post(url,body){const r=await fetch(url,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify(body)});const j=await r.json().catch(()=>({}));if(!r.ok)throw new Error(j.error||(j.errors&&Object.values(j.errors)[0][0])||'ব্যর্থ');return j;}
function renderTasks(){const T=(LIVE&&LIVE.tasks)||[];const h=T.slice(0,8).map(t=>{const who=t.key&&byId(t.key)?view(byId(t.key)).name:'—';return `<div class="tkrow"><b>${esc(t.title)}</b><div>${esc(who)} · ${PRI[t.prio]||esc(t.prio)}</div></div>`}).join('')||'<div class="na">কোনো খোলা কাজ নেই। “＋ কাজ দিন” চাপুন।</div>';const e=document.getElementById('tasks');if(e.dataset.h!==h){e.innerHTML=h;e.dataset.h=h;}}
function renderFeed(){const ev=(LIVE&&LIVE.events)||[];document.getElementById('feed').innerHTML=ev.slice(0,6).map(e=>`<li><span class="d"></span><div class="m"><b>${esc(e.who)}</b><div>${esc(e.text)}</div></div><time>${TF.format(new Date(e.t*1000))}</time></li>`).join('')||'<li class="na">অপেক্ষা…</li>';}
const STAT={live:['সংযুক্ত','y'],part:['আংশিক সংযুক্ত','p'],ready:['সেটআপ প্রস্তুত','r']};
const BASE=[['call','কল সেন্টার','PBX ও WhatsApp কল · স্টাফ মনিটরে'],['orders','অর্ডার ডেস্ক',null],['courier','কুরিয়ার ও ডিসপ্যাচ',null],['accounts','হিসাব ও পেমেন্ট',null],['hr','এইচআর ও পে-রোল',null]];
function renderDeps(){const L=LIVE||{},st=L.stage||{},C=L.cost||{};
  const base=[['কল সেন্টার','PBX ও WhatsApp কল · স্টাফ মনিটরে দেখা যায়'],['অর্ডার ডেস্ক','নিউ '+nv(st.new)+' · পেন্ডিং '+nv(st.pending)],['কুরিয়ার ও ডিসপ্যাচ','আজ প্যাক/শিপমেন্ট '+nv(L.packed_today)],['হিসাব ও পেমেন্ট','এই মাসের খরচ '+(C.expense_total==null?'—':TK(C.expense_total))],['এইচআর ও পে-রোল','সক্রিয় কর্মী '+nv(C.staff_n)+' · মাসিক বেতন '+(C.salary_total==null?'—':TK(C.salary_total))]];
  const ds=(L.depts||[]);
  document.getElementById('deps').innerHTML=base.map(([n,s])=>`<div class="dep"><div class="r"><b>${n}</b><span class="ch y">সংযুক্ত</span></div><div class="s">${esc(s)}</div></div>`).join('')+
   ds.map(d=>{const [t,c]=STAT[d.status]||STAT.ready;return `<button class="dep dbtn" data-dept="${d.id}"><div class="r"><b>${esc(d.name)}</b><span class="ch ${c}">${t}</span></div><div class="s">${esc((d.kpis&&d.kpis[0])?d.kpis[0][0]+': '+d.kpis[0][1]:'')}</div></button>`}).join('')||'<div class="na">লোড হচ্ছে…</div>';
  document.querySelectorAll('#deps [data-dept]').forEach(b=>b.onclick=()=>openDept(b.dataset.dept));
  if(window.__od)renderDrawer();}

function openDept(id){window.__od=id;document.getElementById('dm').hidden=false;renderDrawer();document.getElementById('dmx').focus();}
function closeDept(){window.__od=null;document.getElementById('dm').hidden=true;}
function renderDrawer(){const d=deptBy(window.__od);const el=document.getElementById('dmb');if(!d){el.innerHTML='<div class="na">লোড হচ্ছে…</div>';return;}
  const [t,c]=STAT[d.status]||STAT.ready;const L=(a)=>(a||[]).map(x=>`<li>${esc(x)}</li>`).join('');
  let h=`<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap"><h2 style="margin:0;font-size:20px">${esc(d.name)}</h2><span class="ch ${c}">${t}</span></div>
  <div class="csum" style="margin-top:12px">${(d.kpis||[]).map(k=>`<div><small>${esc(k[0])}</small><strong style="font-size:16px">${esc(k[1])}</strong></div>`).join('')}</div>`;
  if((d.insights||[]).length)h+=`<div class="sub"><h3>এখনকার বিশ্লেষণ (আসল ডেটা থেকে)</h3><ul class="dl">${L(d.insights)}</ul></div>`;
  h+=`<div class="g2"><div class="sub"><h3>কীভাবে সংযোগ হবে</h3><ol class="dl">${L(d.flow)}</ol></div><div class="sub"><h3>কী কাজ করবে</h3><ul class="dl">${L(d.does)}</ul></div></div>
  <div class="g2"><div class="sub"><h3>কী অ্যানালাইসিস করবে</h3><ul class="dl">${L(d.analysis)}</ul></div>
  <div class="sub"><h3>সেটআপ অবস্থা</h3><ul class="dl chk">${(d.setup||[]).map(x=>`<li class="${x.ok?'ok':'no'}">${x.ok?'✓':'○'} ${esc(x.t)}</li>`).join('')}</ul></div></div>`;
  if(d.id==='legal'){h+=`<div class="sub"><h3>নথি</h3>${(d.docs||[]).map(x=>`<div class="trow"><b>${esc(x.name)}</b> <span class="chip">${esc(x.kind)}</span> ${x.number?'· '+esc(x.number):''}<div style="font-size:11px;color:var(--mut)">মেয়াদ: ${x.expires?esc(x.expires):'নির্ধারিত নয়'} <button data-arch="${x.id}" style="margin-left:6px">আর্কাইভ</button></div></div>`).join('')||'<div class="na">এখনো কোনো নথি যোগ হয়নি (কোনো নথি আগে থেকে ভরা নেই)</div>'}
   <div class="panel" style="padding:8px 0 0"><label class="fl2" for="dn">নথির নাম (যেমন: ট্রেড লাইসেন্স)</label><input id="dn" maxlength="160"><label class="fl2" for="dk">ধরন</label><select id="dk"><option value="license">লাইসেন্স</option><option value="tax">কর (TIN/VAT)</option><option value="registration">নিবন্ধন (DBID ইত্যাদি)</option><option value="bank">ব্যাংক</option><option value="other">অন্যান্য</option></select>
   <label class="fl2" for="dno">নম্বর (ঐচ্ছিক)</label><input id="dno" maxlength="120"><label class="fl2" for="dex">মেয়াদ শেষের তারিখ (ঐচ্ছিক)</label><input id="dex" type="date"><div style="margin-top:8px"><button class="btn pri" id="dadd">নথি যোগ করুন</button> <span id="dmsg" class="hint"></span></div></div></div>`;}
  if((d.links||[]).length)h+=`<div class="lkrow" style="margin-top:12px">${d.links.map(l=>`<a class="lk" href="${l[1]}" target="_blank" rel="noopener">${esc(l[0])} ↗</a>`).join('')}</div>`;
  if(el.dataset.h===h)return;el.innerHTML=h;el.dataset.h=h;
  document.querySelectorAll('[data-arch]').forEach(b=>b.onclick=async()=>{try{await post('/admin/live-office/doc/'+b.dataset.arch+'/archive',{});await poll();}catch(e){}});
  const a=document.getElementById('dadd');if(a)a.onclick=async()=>{const m=document.getElementById('dmsg'),n=document.getElementById('dn').value.trim();if(!n){m.textContent='নাম লিখুন';return;}const b={name:n,kind:document.getElementById('dk').value,number:document.getElementById('dno').value};const e=document.getElementById('dex').value;if(e)b.expires_on=e;try{a.disabled=true;await post('/admin/live-office/doc',b);m.textContent='যোগ হয়েছে ✓';await poll();}catch(x){m.textContent='ব্যর্থ: '+x.message;a.disabled=false;}};}
function aiForm(A){const p=(A&&A.price)||{in:0,out:0,rate:0};const v=x=>x>0?x:'';return '<div class="dform" style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap;align-items:center"><span class="hint">দাম ও রেট (আপনার দেওয়া মান):</span><input id="api" type="number" step="any" min="0" placeholder="ইনপুট $/১০ লক্ষ টোকেন" value="'+v(p.in)+'" style="width:170px"><input id="apo" type="number" step="any" min="0" placeholder="আউটপুট $/১০ লক্ষ টোকেন" value="'+v(p.out)+'" style="width:180px"><input id="apr" type="number" step="any" min="0" placeholder="১ ডলার = ? টাকা" value="'+v(p.rate)+'" style="width:130px"><button id="apsave" type="button">সংরক্ষণ</button><span id="apmsg" class="hint"></span></div>';}
function bindAi(){const b=document.getElementById('apsave');if(!b)return;b.onclick=async()=>{const m=document.getElementById('apmsg');try{await post('/admin/live-office/ai-price',{in:+document.getElementById('api').value||0,out:+document.getElementById('apo').value||0,rate:+document.getElementById('apr').value||0});m.textContent='সংরক্ষিত';await poll();}catch(e){m.textContent=e.message;}};}
function renderCost(){const C=(LIVE&&LIVE.cost)||null;const el=document.getElementById('ctable'),cs=document.getElementById('csum');
  document.querySelectorAll('#ctabs button').forEach(b=>b.setAttribute('aria-pressed',String(b.dataset.c===ctab)));
  if(!C){cs.innerHTML='';el.innerHTML='<div class="na">লোড হচ্ছে…</div>';return;}
  cs.innerHTML=[['মাসিক বেতন (সক্রিয় কর্মী)',TK(C.salary_total)],['এই মাসের খরচ ('+C.month+')',TK(C.expense_total)],['দুটি মিলিয়ে',TK((C.salary_total||0)+(C.expense_total||0))],['AI / API খরচ (এই মাস)',(C.ai_api&&C.ai_api.bdt_total!=null)?TK(C.ai_api.bdt_total):(C.ai_api&&C.ai_api.calls?NUM(C.ai_api.tokens)+' টোকেন':'ডেটা জমছে')]].map(([l,v])=>`<div><small>${l}</small><strong>${v}</strong></div>`).join('');
  if(ctab==='salary'){const rows=C.salary||[];el.innerHTML='<table><thead><tr><th>বিভাগ</th><th class="r">জন</th><th class="r">মাসিক বেতন (৳)</th></tr></thead><tbody>'+(rows.map(r=>`<tr><td>${esc(r.dept)}</td><td class="r">${NUM(r.n)}</td><td class="r">${NUM(r.sum)}</td></tr>`).join('')||'<tr><td colspan="3" class="na">কোনো সক্রিয় কর্মী নেই</td></tr>')+`<tr class="tot"><td>মোট</td><td class="r">${NUM(C.staff_n)}</td><td class="r">${NUM(C.salary_total)}</td></tr></tbody></table>`;}
  else if(ctab==='expense'){const rows=C.expense||[];el.innerHTML='<table><thead><tr><th>খাত</th><th class="r">এন্ট্রি</th><th class="r">খরচ (৳)</th></tr></thead><tbody>'+(rows.map(r=>`<tr><td>${esc(r.name)}</td><td class="r">${NUM(r.n)}</td><td class="r">${NUM(r.amt)}</td></tr>`).join('')||'<tr><td colspan="3" class="na">এই মাসে কোনো খরচ এন্ট্রি নেই</td></tr>')+`<tr class="tot"><td>মোট</td><td class="r"></td><td class="r">${NUM(C.expense_total)}</td></tr></tbody></table><div class="hint">হিসাব মডিউলের খরচ এন্ট্রি থেকে (বেতন, বিজ্ঞাপন, সার্ভার ইত্যাদি যেভাবে এন্ট্রি হয়েছে)।</div>`;}
  else if(ctab==='ads'){const rows=(C.expense||[]).filter(r=>/meta|facebook|tiktok|google|ads/i.test(r.name));el.innerHTML='<table><thead><tr><th>খাত</th><th class="r">এন্ট্রি</th><th class="r">এই মাসে (৳)</th></tr></thead><tbody>'+(rows.map(r=>`<tr><td>${esc(r.name)}</td><td class="r">${NUM(r.n)}</td><td class="r">${NUM(r.amt)}</td></tr>`).join('')||'<tr><td colspan="3" class="na">এই মাসে বিজ্ঞাপন খরচ এন্ট্রি নেই</td></tr>')+'</tbody></table><div class="hint">Meta খরচ প্রতিদিন স্বয়ংক্রিয় লেজারে ওঠে। TikTok/Google খরচ আলাদা এন্ট্রি হলে এখানে আসবে।</div>';}
  else{const A=C.ai_api;if(!A||!A.rows||!A.rows.length){el.innerHTML='<div class="na" style="padding:10px 0">টোকেন গণনা চালু হয়েছে; AI কল হলেই এখানে এজেন্ট-ওয়ারি ব্যবহার জমবে।</div>'+aiForm(A);bindAi();return;}
    el.innerHTML='<table><thead><tr><th>এজেন্ট</th><th class="r">কল</th><th class="r">ইনপুট টোকেন</th><th class="r">আউটপুট টোকেন</th><th class="r">খরচ ($)</th><th class="r">খরচ (৳)</th></tr></thead><tbody>'+A.rows.map(r=>`<tr><td>${esc(r.agent)}</td><td class="r">${NUM(r.calls)}</td><td class="r">${NUM(r.in)}</td><td class="r">${NUM(r.out)}</td><td class="r">${r.usd==null?'—':r.usd}</td><td class="r">${r.bdt==null?'—':NUM(r.bdt)}</td></tr>`).join('')+'</tbody></table>'+(A.priced?'':'<div class="hint">খরচ দেখাতে নিচের তিনটি মান দিন; দাম আন্দাজ করা হয়নি।</div>')+aiForm(A);bindAi();}}

// animated people/AI: the photo region is cloned and moved, driven by the desk's real live state (work = moving, waiting = breathing, offline = still)
const PH={w:1672,h:941};
// [desk, anim, x,y,w,h (px on photo), duration, delay]
const SP=[
 ['mamun','head',455,340,150,90,4.6,.3],['marketing','head',600,335,190,95,5,1],
 ['supportai','scr',868,318,104,58,1.3,0],['ordersai','scr',1038,318,104,66,1.3,.4]
];
// real cut-out people: [desk, file, x,y,w,h on the photo, head clip [x,y,w,h]|0, arm clip|0, arm pivot, mode, speed]
const PS=[
 ['ceo','ceo',122,381,123,108,[28,0,45,40],[60,40,63,60],'10% 20%','read',1],
 ['sakib','sakib',53,510,178,251,[57,0,95,110],[107,75,71,80],'30% 90%','talk',1],
 ['niham','niham',347,478,131,170,[3,0,105,108],[93,50,38,55],'30% 90%','talk',1.15],
 ['recharge','recharge',518,564,256,365,[62,1,125,135],0,'50% 50%','type',1],
 ['research','research',1146,536,177,216,[0,0,150,125],[119,84,58,130],'40% 5%','type',1.2],
 ['mehedi','mehedi',1385,325,114,220,[40,0,55,58],[45,68,69,55],'0% 20%','scan',1],
 ['islam','islam',1533,365,83,123,[2,0,65,58],[32,50,51,35],'0% 20%','scan',1.25],
 ['mehedi','packer',1326,332,54,103,0,0,'50% 50%','scan',.8],
 ['robot','robot',971,316,62,75,[9,0,45,45],0,'50% 50%','ai',1]
];
function buildPs(){const el=document.getElementById('ps');
  el.innerHTML=PS.map(([d,f,x,y,w,h,hd,am,pv,m,sp])=>{
    const clip=r=>`clip-path:inset(${r[1]/h*100}% ${(w-r[0]-r[2])/w*100}% ${(h-r[1]-r[3])/h*100}% ${r[0]/w*100}%)`;
    const src=`/office/${f}.webp`;
    return `<div class="pf m-${m}" data-d="${d}" style="left:${x/PH.w*100}%;top:${y/PH.h*100}%;width:${w/PH.w*100}%;height:${h/PH.h*100}%;--s:${sp}"><div class="fg"><img src="${src}" alt="">`+
     (hd?`<img class="hd" src="${src}" alt="" style="${clip(hd)};transform-origin:${(hd[0]+hd[2]/2)/w*100}% ${(hd[1]+hd[3])/h*100}%">`:'')+
     (am?`<img class="am" src="${src}" alt="" style="${clip(am)};transform-origin:${pv}">`:'')+`</div></div>`}).join('');}
function renderPs(){document.querySelectorAll('#ps .pf').forEach(e=>{let st=spState(e.dataset.d);
  if(e.dataset.d==='robot'){st=['admin','supportai','ordersai','followai'].some(k=>spState(k)==='work')?'work':'idle';}
  e.classList.remove('work','idle');if(st!=='off')e.classList.add(st);});}

function spState(id){const d=byId(id);if(!d)return 'off';const v=view(d);return v.state==='work'?'work':(v.state==='wait'?'idle':'off');}
function buildSp(){const el=document.getElementById('sp');
  el.innerHTML=SP.map((p,i)=>{const [,a,x,y,w,h,du,dl]=p;const bx=x/(PH.w-w)*100,by=y/(PH.h-h)*100;
    return `<div class="sp k-${a==='ai'?'ai':a}" data-d="${p[0]}" style="left:${x/PH.w*100}%;top:${y/PH.h*100}%;width:${w/PH.w*100}%;height:${h/PH.h*100}%;--d:${du}s;--dl:${dl}s"><i style="background-image:url(/live-office-clean.webp);background-size:${PH.w/w*100}% auto;background-position:${bx}% ${by}%"></i></div>`}).join('');}
function renderSp(){document.querySelectorAll('#sp .sp').forEach(e=>{let st=spState(e.dataset.d);
  if(e.dataset.d==='admin'){const any=['admin','supportai','ordersai','followai'].some(k=>spState(k)==='work');st=any?'work':'idle';}
  e.classList.remove('work','idle');if(st!=='off')e.classList.add(st);});}
let _fo='';
function renderFn(){const L=LIVE||{},F=L.funnel||{};const el=document.getElementById('fn');
  const card=(x,n,d,lab)=>`<div class="fc ${n==null?'na':(n>0?'on':'')}" style="left:${x}%;top:23.5%"><b>${n==null?'—':NUM(n)}</b><small>${lab}${d!=null?' · আজ '+NUM(d):''}</small></div>`;
  const rc=(L.recent||[]).slice(0,4);
  const ids=rc.map(r=>r.id).join(',');const isNew=_fo&&_fo!==ids;_fo=ids;
  el.innerHTML=card(48.8,L.visitors_now,L.visitors_today,'এখন অনলাইন')+card(56.5,F.product,F.product_d,'প্রোডাক্ট দেখছে')+card(64.5,F.cart,F.cart_d,'কার্টে যোগ')+card(73.3,F.checkout,F.checkout_d,'চেকআউটে')+
   `<div class="fo" style="left:83%;top:17.2%">${rc.map((r,i)=>`<div class="${isNew&&i===0?'new':''}">✓ #${esc(r.id)} ৳${NUM(r.total)} · ${esc(r.status)}</div>`).join('')||'<div>অর্ডার নেই</div>'}</div>`;
  document.getElementById('funrow').innerHTML=LIVE?`<span>এখন অনলাইন <b>${nv(L.visitors_now)}</b></span><span>প্রোডাক্ট (১৫ মি.) <b>${nv(F.product)}</b></span><span>কার্ট (১৫ মি.) <b>${nv(F.cart)}</b></span><span>চেকআউট (১৫ মি.) <b>${nv(F.checkout)}</b></span><span>আজ অর্ডার <b>${nv(L.orders_today)}</b></span>`:'';}

function renderAll(){renderPs();renderSp();renderFn();renderKpis();renderScore();renderHs();renderSide();renderTasks();renderFeed();renderDeps();renderCost();}
async function poll(){try{const r=await fetch('/admin/live-office/data',{headers:{'Accept':'application/json'},credentials:'same-origin'});if(!r.ok)throw 0;LIVE=await r.json();document.getElementById('lostat').textContent='রিয়েল ডেটা · '+TF.format(new Date())+' · প্রতি ১০ সেকেন্ডে';renderAll();}catch(e){document.getElementById('lostat').textContent='ডেটা পড়া যায়নি — আবার চেষ্টা হবে';}}
document.querySelectorAll('.seg [data-f]').forEach(b=>b.onclick=()=>{filter=b.dataset.f;document.querySelectorAll('.seg [data-f]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));renderHs();});
document.querySelectorAll('#ctabs button').forEach(b=>b.onclick=()=>{ctab=b.dataset.c;renderCost();});
document.getElementById('dmx').onclick=closeDept;document.getElementById('dm').onclick=e=>{if(e.target.id==='dm')closeDept();};document.addEventListener('keydown',e=>{if(e.key==='Escape')closeDept();});
document.getElementById('newtask').onclick=()=>{window.__pre='';mode='assign';renderSide();};
setInterval(()=>{document.getElementById('clock').textContent=TF.format(new Date())+' · ঢাকা';},1000);
buildPs();buildSp();renderAll();poll();setInterval(poll,10000);
</script>
</body>
</html>
