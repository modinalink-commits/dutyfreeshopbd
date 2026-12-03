<!doctype html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>3D Live Office · DutyFreeBD</title>
<meta name="robots" content="noindex,nofollow">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&display=swap" rel="stylesheet">
<style>
:root{--bg:#0F1B2D;--panel:rgba(255,255,255,.92);--fg:#14283C;--mut:#5B6E82;--ac:#E8590C;--ok:#12A150;--line:rgba(20,40,60,.12)}
*{box-sizing:border-box}
html,body{margin:0;height:100%;background:var(--bg);color:var(--fg);font-family:"Hind Siliguri",system-ui,sans-serif;overflow:hidden}
#stage{position:fixed;inset:0}
canvas{display:block;width:100%;height:100%;touch-action:none}
.hud{position:fixed;z-index:5}
#top{left:12px;right:12px;top:10px;display:flex;align-items:center;justify-content:space-between;gap:10px;pointer-events:none;flex-wrap:wrap}
#top>*{pointer-events:auto}
.glass{background:var(--panel);backdrop-filter:blur(14px);border:1px solid rgba(255,255,255,.7);border-radius:14px;box-shadow:0 8px 28px rgba(5,15,40,.28)}
.brand{display:flex;align-items:center;gap:10px;padding:7px 14px;font-weight:700}
.brand i{width:28px;height:28px;border-radius:8px;background:var(--ac);color:#fff;font-style:normal;display:grid;place-items:center;font-size:12px}
.pill{font-size:12px;font-weight:600;border-radius:999px;padding:2px 10px}
.live{background:#E6F6EC;color:#0A6B37}.admin{background:#FDE9DC;color:#9A3A06}.samp{background:#FFF4D6;color:#7A5200}
.btns{display:flex;gap:6px;padding:6px;flex-wrap:wrap}
button{font:inherit;font-size:13px;font-weight:600;border-radius:10px;border:1px solid var(--line);background:#fff;color:var(--fg);padding:6px 12px;cursor:pointer}
button.pri{background:var(--ac);border-color:var(--ac);color:#fff}
button:hover{filter:brightness(.97)}
#left{left:12px;top:70px;width:250px;display:flex;flex-direction:column;gap:10px}
.card{padding:10px 12px}
.card h4{margin:0 0 6px;font-size:12px;color:var(--mut);letter-spacing:.04em;font-weight:700}
.stat{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.stat div{background:#F2F6FB;border-radius:10px;padding:6px 10px}
.stat b{display:block;font-size:20px;line-height:1.1}.stat small{color:var(--mut);font-size:11px}
.bar{height:8px;background:#E4EBF3;border-radius:6px;overflow:hidden}.bar i{display:block;height:100%;background:linear-gradient(90deg,#FF8A3D,#E8590C)}
.mission{font-size:13px;margin-bottom:8px}.mission:last-child{margin:0}
#feed{left:12px;bottom:12px;width:320px;max-height:200px;overflow:hidden}
#feed .row{font-size:12px;padding:3px 0;border-bottom:1px solid var(--line);display:flex;gap:6px}
#feed .row:last-child{border:0}#feed time{color:var(--mut);flex:none}
#side{right:12px;top:70px;width:300px;max-height:calc(100% - 90px);overflow:auto;padding:14px}
#side h2{margin:2px 0 2px;font-size:20px}
#side dl{display:grid;grid-template-columns:92px 1fr;gap:6px 10px;font-size:13px;margin:10px 0 0}
#side dt{color:var(--mut)}#side dd{margin:0;font-weight:600}
.chip{display:inline-block;border-radius:999px;padding:1px 10px;font-size:12px;font-weight:700}
.src{display:flex;align-items:center;gap:8px;font-size:13px;margin:4px 0}.src span.n{width:80px}.src .bar{flex:1}
.stg{display:flex;align-items:center;gap:8px;border-radius:10px;padding:6px 10px;font-size:13px;margin:5px 0;border:1px solid var(--line)}
.stg.cur{background:#FFF1E6;border-color:var(--ac)}.stg.done{background:#EAF7EF}
.stg i{width:10px;height:10px;border-radius:50%;background:#C5D0DA}.stg.cur i{background:var(--ac)}.stg.done i{background:var(--ok)}
.hint{font-size:11px;color:var(--mut);margin-top:8px}
@media(max-width:900px){#left{display:none}#side{top:auto;bottom:10px;width:auto;left:10px;max-height:40%}#feed{display:none}}

#labels{position:fixed;inset:0;pointer-events:none;overflow:hidden;z-index:3}
.tg{position:absolute;left:0;top:0;pointer-events:auto;cursor:pointer;display:flex;align-items:center;gap:5px;background:rgba(255,255,255,.96);border-radius:999px;padding:2px 9px 2px 7px;font-size:12px;font-weight:700;box-shadow:0 2px 8px rgba(10,30,70,.28);border:1.5px solid transparent;white-space:nowrap;will-change:transform}
.tg.on{border-color:#E8590C}.tg i{width:8px;height:8px;border-radius:50%;background:#E8A03A}.tg.work i{background:#12A150}
.tg.ai span.nm{color:#5B2FC9}.tg small{font-size:10px;font-weight:600;color:#5B6E82;display:none}.tg.on small{display:inline}
.ty{display:none;gap:2px}.tg.work .ty{display:flex}.ty b{width:4px;height:4px;border-radius:50%;background:#E8590C;animation:bl 1s infinite}.ty b:nth-child(2){animation-delay:.2s}.ty b:nth-child(3){animation-delay:.4s}
@keyframes bl{0%,100%{opacity:.25}50%{opacity:1}}
.fl{position:absolute;left:0;top:0;font-weight:700;font-size:15px;pointer-events:none;white-space:nowrap;text-shadow:0 1px 4px rgba(255,255,255,.95)}
.vb{position:absolute;left:0;top:0;pointer-events:none;background:rgba(255,255,255,.95);border-radius:9px;padding:1px 7px;font-size:11px;font-weight:600;box-shadow:0 2px 6px rgba(10,30,70,.25);white-space:nowrap}
</style>
</head>
<body>
<div id="stage"></div><div id="labels"></div>
<div id="top" class="hud">
  <div class="glass brand"><img src="/dutyfree-bd-logo-v3.png" alt="DutyFreeBD" style="height:18px;width:auto;display:block"><span>DutyFreeBD অফিস লাইভ</span><span class="pill live">● লাইভ</span><span class="pill admin">শুধু অ্যাডমিন</span><span class="pill samp" title="মানুষ/রোবটের চলাফেরা ডেমো অ্যানিমেশন; বাঁ পাশের সংখ্যাগুলো রিয়েল">অ্যানিমেশন নমুনা · সংখ্যা রিয়েল</span><a href="/admin/live-dashboard" style="font-size:12px;margin-left:8px;color:var(--mut)">← Live Dashboard</a></div>
  <div class="glass btns">
    <span id="clock" style="align-self:center;padding:0 8px;font-size:13px;color:var(--mut)"></span>
    <button class="pri" id="d1">ডেমো ১ · AI থেকে Sales Agent</button>
    <button class="pri" id="d2">ডেমো ২ · চেকআউট থেকে প্যাকিং</button>
    <button id="snd">🔇 টাইপিং সাউন্ড · Sound</button><button id="zin">＋</button><button id="zout">－</button><button id="zfit">পুরো অফিস</button>
  </div>
</div>
<div id="left" class="hud">
  <div class="glass card"><h4>আজকের স্কোরবোর্ড · Scoreboard (রিয়েল)</h4><div class="stat" id="stats"></div><div class="hint" id="lostat"></div></div>
  <div class="glass card"><h4>অর্ডার পাইপলাইন · Order pipeline (রিয়েল)</h4><div id="pipe" style="font-size:12px"></div></div>
  <div class="glass card"><h4>মিশন · Missions (ডেমো)</h4><div id="missions"></div></div>
</div>
<div id="feed" class="hud glass card"><h4>লাইভ ঘটনা · Live feed (রিয়েল স্টাফ কাজ)</h4><div id="feedrows"></div></div>
<div id="side" class="hud glass"></div>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/build/three.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/three@0.128.0/examples/js/controls/OrbitControls.js"></script>
<script>
const NUM=n=>new Intl.NumberFormat('bn-BD').format(n);
const TFMT=new Intl.DateTimeFormat('bn-BD',{timeZone:'Asia/Dhaka',hour:'2-digit',minute:'2-digit',second:'2-digit'});
const SC={night:false};
const MX=16,MY=14;
const COLX=[5,7.1,9.2,11.3,13.4];
const STEPS=[{id:'browse',label:'Browse',base:42,src:[['Facebook',18],['Instagram',9],['সরাসরি',8],['গুগল',7]],cities:['ঢাকা','চট্টগ্রাম','সিলেট','খুলনা']},
 {id:'product',label:'Product View',base:27,src:[['Facebook',12],['Instagram',6],['সরাসরি',5],['গুগল',4]],cities:['ঢাকা','চট্টগ্রাম','রাজশাহী']},
 {id:'cart',label:'Cart',base:11,src:[['Facebook',5],['Instagram',3],['সরাসরি',2],['গুগল',1]],cities:['ঢাকা','চট্টগ্রাম']},
 {id:'checkout',label:'Checkout',base:6,src:[['Facebook',3],['Instagram',1],['সরাসরি',2],['গুগল',0]],cities:['ঢাকা','কুমিল্লা']},
 {id:'ordered',label:'Order',base:4,src:[['Facebook',2],['Instagram',1],['সরাসরি',1],['গুগল',0]],cities:['ঢাকা','চট্টগ্রাম']}];
const ZONES=[
 {n:'Sales & Support',c:'#4C8DFF',x:1.2,y:2.8,w:5.6,h:3.2},{n:'AI Operations',c:'#8B5CF6',x:7.2,y:2.8,w:8.2,h:3.2},
 {n:'Packing & Courier',c:'#12A150',x:1.2,y:7.2,w:5.6,h:3.4},{n:'Purchase',c:'#F59E0B',x:7.2,y:7.2,w:2.6,h:3.4},
 {n:'Research',c:'#0EA5B7',x:10.1,y:7.2,w:2.6,h:3.4},{n:'Recharge',c:'#E8590C',x:13,y:7.2,w:2.4,h:3.4},
 {n:'Management',c:'#14283C',x:1.2,y:11.0,w:14.2,h:2.7}];
const SK=['#F2C9A5','#E3B089','#C98F66','#F6D3B4'],HR=['#2B2118','#6B3F1E','#1F1A17','#A05A2C'];
function mk(id,name,role,zone,kind,dx,dy,col,src,task,ref,next,st){return {id,name,role,zone,kind,dx,dy,x:dx+1,y:dy-.45,hx:dx+1,hy:dy-.45,col,src,task,ref,next,status:st||'working',upd:Date.now(),hist:[],carry:null,idx:0}}
let AG=[
 mk('sakib','সাকিব','Sales Agent','Sales & Support','মানব',2,3.6,'#2F6BFF','Messages Inbox','চ্যাট WA-S4807: দাম জানতে চান','WA-S4807','দাম জানিয়ে অর্ডারের প্রস্তাব দিন'),
 mk('niham','নিহাম','Sales Agent','Sales & Support','মানব',4.4,3.6,'#2F6BFF','Messages Inbox','নতুন চ্যাটের অপেক্ষা','—','হস্তান্তর এলে গ্রহণ করুন','waiting'),
 mk('supportai','Support AI','চ্যাট সহকারী','AI Operations','AI',7.8,3.6,'#8B5CF6','AI সার্ভিস লগ','চ্যাট FB-S2210: খসড়া উত্তর','FB-S2210','কর্মী দেখে পাঠাবেন'),
 mk('ordersai','অর্ডার যাচাই AI','অর্ডার যাচাই','AI Operations','AI',10.4,3.6,'#8B5CF6','Orders ও AI Verify','অর্ডারের অপেক্ষা','—','নতুন অর্ডার ধরুন','waiting'),
 mk('followai','ফলো-আপ AI','ফলো-আপ','AI Operations','AI',13,3.6,'#8B5CF6','AI সার্ভিস লগ','পরবর্তী ফলো-আপের অপেক্ষা','—','নির্ধারিত সময়ে বার্তা','waiting'),
 mk('mehedi','মেহেদী','Packing Desk','Packing & Courier','মানব',2,8,'#12A150','Packaging Scan','প্যাকিং: অর্ডারের অপেক্ষা','—','লেবেল লাগিয়ে স্ক্যানে দিন','waiting'),
 mk('islam','ইসলাম','Courier Handover','Packing & Courier','মানব',4.4,8,'#12A150','Packaging Scan ও কুরিয়ার','হস্তান্তরের অপেক্ষা','—','পার্সেল স্ক্যান করে বুঝে নিন','waiting'),
 mk('ceo','মোহাম্মদ ফারুক','CEO / Founder','Management','মানব',5.6,11.8,'#14283C','Dashboard · Reports','অর্ডার, বিজ্ঞাপন ও বিক্রির রিভিউ','—','সিদ্ধান্ত ও অনুমোদন'),
 mk('admin','অ্যাডমিন','Admin','Management','মানব',9.4,11.8,'#E8590C','Admin Panel','অর্ডার অনুমোদন ও স্টাফ সমন্বয়','—','পেন্ডিং অনুমোদন দেখুন'),
 mk('mamun','মামুন','Purchase Manager','Purchase','মানব',7.7,8,'#F59E0B','Purchase মডিউল','সরবরাহকারীর দর যাচাই','PO-S-77','ক্রয়ের আদেশ চূড়ান্ত'),
 mk('research','গবেষক','Research','Research','মানব',10.6,8,'#0EA5B7','Research টাস্ক','নতুন পণ্যের বাজারদর তুলনা','RS-S-12','সংক্ষিপ্ত তালিকা পাঠান'),
 mk('recharge','রিচার্জ অপারেটর','Recharge','Recharge','মানব',13.1,8,'#E8590C','Recharge অনুরোধ','রিচার্জ অনুরোধ যাচাই','R-S-12','মালিকের অনুমোদনের জন্য পাঠান')];
AG.forEach((a,i)=>{a.idx=i});
const byId=id=>AG.find(a=>a.id===id);
let VIS=[],ORD=[],FLY=[],FLOAT=[],BIKES=[],FEED=[],T=0,vcount=3000,ocount=1040,ordersToday=32,packed=9,shipped=7;
let sel={t:'agent',id:'sakib'};
const stepCount=i=>STEPS[i].base+VIS.filter(v=>v.step===i&&v.live!==false).length;
function log(who,text){if(window.LOLIVE)return;FEED.unshift({t:new Date(),who,text});FEED.length=30;}
function setA(a,patch,text){if(a.real&&a.kind==='মানব')return;Object.assign(a,patch,{upd:Date.now()});if(text){log(a.name,text);a.hist.unshift({t:new Date(),text});a.hist.length=5;}a.glow=1;}
function spawnVisitor(fast){const v={id:'V-'+(++vcount),x:.8,y:1.7,step:-1,tx:COLX[0],state:'walk',dwell:0,fast:!!fast,skin:Math.floor(Math.random()*4),shirt:['#F97316','#06B6D4','#A855F7','#EAB308','#EC4899','#22C55E'][Math.floor(Math.random()*6)],src:['Facebook','Instagram','সরাসরি','গুগল'][Math.floor(Math.random()*4)],city:['ঢাকা','চট্টগ্রাম','সিলেট','খুলনা','কুমিল্লা'][Math.floor(Math.random()*5)]};VIS.push(v);return v;}
function newOrder(fast){const o={id:'S-'+(++ocount),stage:0,t:0,fast:!!fast,city:'ঢাকা'};ORD.unshift(o);ORD.length=Math.min(ORD.length,8);ordersToday++;float(10.4+1,3.2,'+১ অর্ডার','#E8590C');log('Storefront','নতুন অর্ডার '+o.id+' এসেছে');
  setA(byId('ordersai'),{status:'working',task:'অর্ডার '+o.id+' যাচাই',ref:o.id,next:'অনুমোদনের সুপারিশ'},'অর্ডার '+o.id+' যাচাই শুরু');return o;}
function float(x,y,text,col){FLOAT.push({x,y,text,col,t:0});}
function handoff(fast){const s=byId('supportai');const target=byId('niham').status==='waiting'?byId('niham'):byId('sakib');const ref='WA-S'+(4800+Math.floor(Math.random()*90));
  setA(s,{status:'working',task:'চ্যাট '+ref+': গ্রাহক মানুষ চান',ref,next:'Sales Agent-কে হস্তান্তর'},'AI: গ্রাহক মানুষ চেয়েছেন ('+ref+')');
  FLY.push({from:s,to:target,t:0,delay:fast?0.6:2.5,ref,done:false});}
// ---------- update
function update(dt){T+=dt;
  // visitors
  VIS.forEach(v=>{const sp=v.fast?4.2:1.7;const dx=v.tx-v.x,dy=(v.ty||1.7)-v.y,d=Math.hypot(dx,dy);
    if(v.state==='walk'){if(d<.08){v.state='dwell';v.dwell=v.fast?1.2:2+Math.random()*2.4;if(v.step>=0)v.arrived=true;}else{v.x+=dx/d*sp*dt;v.y+=dy/d*sp*dt;v.wb=(v.wb||0)+dt*9;}}
    else if(v.state==='dwell'){v.dwell-=dt;if(v.dwell<=0){const p=[.78,.62,.52,.72][Math.max(0,v.step)];
      if(v.step===4){v.state='leave';v.tx=16.8;v.ty=1.7;}
      else if(v.step>=0&&!v.fast&&Math.random()>p){v.state='leave';v.tx=16.8;v.ty=1.7;}
      else{v.step++;v.tx=COLX[v.step];v.state='walk';if(v.step===4){/* order will be created on arrival */}}}
      if(v.step===4&&v.state==='dwell'&&!v.ordered){v.ordered=true;newOrder(v.fast);}}
    else if(v.state==='leave'){v.x+=sp*dt;v.wb=(v.wb||0)+dt*9;if(v.x>16.6)v.gone=true;}
  });
  VIS=VIS.filter(v=>!v.gone);
  if(VIS.length<7&&Math.random()<dt*.28)spawnVisitor(false);
  // orders pipeline
  ORD.forEach(o=>{if(o.stage>=4)return;o.t+=dt;const k=o.fast?.35:1;
    if(o.stage===0&&o.t>4*k){o.stage=1;o.t=0;setA(byId('ordersai'),{status:'waiting',task:o.id+' যাচাই শেষ',next:'পরবর্তী অর্ডার'},o.id+' অনুমোদনের জন্য প্রস্তুত');}
    else if(o.stage===1&&o.t>2.5*k){o.stage=2;o.t=0;setA(byId('mehedi'),{status:'working',task:'প্যাকিং: অর্ডার '+o.id,ref:o.id,next:'লেবেল লাগিয়ে স্ক্যানে দিন'},'অর্ডার '+o.id+' প্যাকিং ডেস্কে এসেছে');}
    else if(o.stage===2&&o.t>6*k){o.stage=3;o.t=0;packed++;float(2.2+1,8,'প্যাক ✓','#12A150');setA(byId('mehedi'),{status:'waiting',task:o.id+' প্যাক শেষ',next:'পরবর্তী অর্ডার'},'অর্ডার '+o.id+' প্যাক হয়েছে');
      const is=byId('islam');setA(is,{status:'working',task:'হস্তান্তর: অর্ডার '+o.id,ref:o.id,next:'পার্সেল স্ক্যান করে বুঝে নিন'},'অর্ডার '+o.id+' কুরিয়ারে যাচ্ছে');is.carry=o.id;is.walk=[[15.2,11.2],[is.hx,is.hy]];is.walkSpeed=o.fast?4:2.2;o.islam=true;}
    else if(o.stage===3&&!byId('islam').carry){o.stage=4;shipped++;float(15,10.8,'+১ পার্সেল রওনা','#12A150');BIKES.push({x:15.2,y:11.4,t:0});setA(byId('islam'),{status:'waiting',task:'হস্তান্তর সম্পন্ন',next:'পরবর্তী পার্সেল'},'অর্ডার '+o.id+' কুরিয়ার বুঝে নিয়েছে');}
  });
  // islam walking
  const is=byId('islam');if(is.walk&&is.walk.length){const [tx,ty]=is.walk[0];const dx=tx-is.x,dy=ty-is.y,d=Math.hypot(dx,dy);const sp=is.walkSpeed||2.2;if(d<.1){is.walk.shift();if(!is.walk.length){is.walk=null;}else if(is.walk.length===1)is.carry=null;}else{is.x+=dx/d*sp*dt;is.y+=dy/d*sp*dt;is.wb=(is.wb||0)+dt*9;}}
  // flying chat tokens
  FLY.forEach(f=>{if(f.delay>0){f.delay-=dt;return;}f.t+=dt/1.1;if(f.t>=1&&!f.done){f.done=true;const to=f.to,s=f.from;
      setA(s,{status:'waiting',task:'হস্তান্তর সম্পন্ন, নতুন চ্যাটের অপেক্ষা',next:'পরের চ্যাট ধরুন'},'চ্যাট '+f.ref+' '+to.name+'-কে হস্তান্তর করল');
      setA(to,{status:'working',task:'চ্যাট '+f.ref+' গ্রহণ',ref:f.ref,next:'গ্রাহককে উত্তর দিন (পাঠানোর আগে অপেক্ষায় থাকে)'},to.name+' চ্যাট '+f.ref+' গ্রহণ করলেন');float(to.dx+1,to.dy-1,'হস্তান্তর ✓','#2F6BFF');
      to.releaseAt=T+14;}});
  FLY=FLY.filter(f=>!(f.done&&f.t>1.2));
  [byId('niham'),byId('sakib')].forEach(a=>{if(a.releaseAt&&T>a.releaseAt&&a.id==='niham'){a.releaseAt=0;setA(a,{status:'waiting',task:'নতুন চ্যাটের অপেক্ষা',ref:'—',next:'হস্তান্তর এলে গ্রহণ করুন'},a.name+': চ্যাট সম্পন্ন');}});
  const sa=byId('supportai');if(sa.status==='waiting'&&Math.random()<dt*.04)handoff(false);
  // background chatter
  if(Math.random()<dt*.05){const m=byId('mamun');const L=['সরবরাহকারীর দর যাচাই','পণ্য রিস্টকের অর্ডার তৈরি','স্টক রিপোর্ট দেখা'];setA(m,{task:L[Math.floor(Math.random()*3)]},'');}
  if(Math.random()<dt*.04){const r=byId('research');const L=['নতুন পণ্যের বাজারদর তুলনা','প্রতিযোগীর দাম দেখা','SEO কীওয়ার্ড তালিকা'];setA(r,{task:L[Math.floor(Math.random()*3)]},'');}
  if(Math.random()<dt*.03&&byId('followai').status==='waiting'){setA(byId('followai'),{status:'working',task:'ফলো-আপ বার্তা প্রস্তুত',ref:'FU-S-'+Math.floor(Math.random()*90)},'ফলো-আপ AI: বার্তা প্রস্তুত');setTimeout(()=>setA(byId('followai'),{status:'waiting',task:'পরবর্তী ফলো-আপের অপেক্ষা',ref:'—'},''),6000);}
  BIKES.forEach(b=>{b.t+=dt;b.x+=dt*2.6;b.y+=dt*1.3;});BIKES=BIKES.filter(b=>b.t<4);
  FLOAT.forEach(f=>f.t+=dt);FLOAT=FLOAT.filter(f=>f.t<2.2);
  AG.forEach(a=>{if(a.glow>0)a.glow-=dt*.5;});
}
// ---------- HUD / panel
let LIVE=null;
const NA='সংযুক্ত নয়';
function nv(x){return x==null?'—':NUM(x)}
function statsHtml(){const L=LIVE||{};return [[nv(L.visitors_now),'অনলাইন ভিজিটর · Visitors'],[nv(L.orders_today),'আজকের অর্ডার · Orders'],[nv(L.packed_today),'প্যাক/শিপমেন্ট · Packed'],[nv(L.delivered_today),'ডেলিভার্ড · Delivered'],[nv(L.chat_waiting),'উত্তরের অপেক্ষায় চ্যাট · Chats waiting'],[L.sales_today==null?'—':'৳'+NUM(L.sales_today),'আজকের বিক্রি · Sales']].map(([b,s])=>`<div><b>${b}</b><small>${s}</small></div>`).join('')}
function applyStaff(L){(L.staff||[]).forEach(s=>{const a=AG.find(x=>x.id===s.key);if(!a)return;a.real=true;a.realName=s.name;
  a.status=s.state==='working'?'working':'waiting';a.task=s.state==='offline'?'অফলাইন · Offline (সিস্টেমে নেই)':(s.task||(s.state==='working'?'কাজ করছেন':'অনলাইন · কাজের অপেক্ষায়'));a.ref=s.ref||'—';a.next=s.state==='working'?'চলমান':'নতুন কাজের অপেক্ষা';a.src='ডিউটিফ্রি সিস্টেম লগ';a.upd=(s.last||Math.floor(Date.now()/1000))*1000;a.offline=s.state==='offline';});
  const ev=L.events||[];if(ev.length){FEED.length=0;ev.forEach(e=>FEED.push({t:new Date(e.t*1000),who:e.who,text:e.text}));}}
function pipeHtml(){const L=LIVE;if(!L)return 'লোড হচ্ছে…';const g=L.stage||{};const rows=[['নিউ · New',g.new],['পেন্ডিং · Pending',g.pending],['অ্যাপ্রুভড · Approved (AI '+NUM(L.approved_ai||0)+' / MANUAL '+NUM(L.approved_manual||0)+')',g.approved],['প্যাকেজিং · Packaging',g.packaging],['শিপমেন্ট · Shipment',g.shipment],['লেট ডেলিভারি · Late',g.late]];
  let h=rows.map(([l,n])=>`<div style="display:flex;justify-content:space-between;padding:2px 0"><span>${l}</span><b>${nv(n)}</b></div>`).join('');
  if(L.recent&&L.recent.length)h+='<div style="margin-top:6px;color:var(--mut);font-weight:700">সর্বশেষ অর্ডার</div>'+L.recent.map(r=>`<div style="display:flex;justify-content:space-between;padding:1px 0"><span>#${r.id} · ${r.status}${r.src?' · '+r.src:''}</span><b>৳${NUM(r.total)}</b></div>`).join('');
  return h}
async function poll(){try{const r=await fetch('/admin/live-office/data',{headers:{'Accept':'application/json'},credentials:'same-origin'});if(!r.ok)throw 0;LIVE=await r.json();window.LOLIVE=1;applyStaff(LIVE);document.getElementById('pipe').innerHTML=pipeHtml();document.getElementById('lostat').textContent='রিয়েল ডেটা · '+TFMT.format(new Date())+' (প্রতি ১০ সেকেন্ডে)'}catch(e){document.getElementById('lostat').textContent='রিয়েল ডেটা পড়া যায়নি — আবার চেষ্টা হবে'}}
poll();setInterval(poll,10000);
let lastHud=0;
function hudUpdate(now){if(now-lastHud<250)return;lastHud=now;
  document.getElementById('clock').textContent=TFMT.format(new Date())+' · ঢাকা'+(SC.night?' · রাত':' · দিন');
  const online=VIS.length+38;document.getElementById('stats').innerHTML=statsHtml();
  const ms=[['১০টি অর্ডার প্যাক করুন',Math.min(packed,10),10],['৫টি পার্সেল কুরিয়ারে দিন',Math.min(shipped,5),5],['সব চ্যাটের উত্তরে হস্তান্তর',Math.min(2+FEED.filter(f=>f.text.includes('হস্তান্তর')).length,5),5]];
  document.getElementById('missions').innerHTML=ms.map(([t,v,m])=>`<div class="mission">${t} <b style="float:right">${NUM(v)}/${NUM(m)}</b><div class="bar"><i style="width:${v/m*100}%"></i></div></div>`).join('');
  document.getElementById('feedrows').innerHTML=FEED.slice(0,6).map(f=>`<div class="row"><time>${TFMT.format(f.t)}</time><span><b>${f.who}</b> · ${f.text}</span></div>`).join('')||'<div class="row">অপেক্ষা…</div>';
  side();}
function side(){const el=document.getElementById('side');let h='';
  if(sel.t==='agent'){const a=byId(sel.id);const c=a.status==='working'?['কাজ চলছে','#E3F5EA','#0A6B37']:['অপেক্ষায়','#FFF4D6','#7A5200'];
    h=`<div style="font-size:12px;color:var(--mut)">${a.role} · ${a.zone}</div><h2>${a.name} <span class="chip" style="background:${c[1]};color:${c[2]}">${c[0]}</span></h2>
    <dl><dt>বর্তমান কাজ</dt><dd>${a.task}</dd><dt>রেফারেন্স</dt><dd>${a.ref}</dd><dt>শেষ আপডেট</dt><dd>${TFMT.format(new Date(a.upd))}</dd><dt>পরবর্তী ধাপ</dt><dd>${a.next}</dd><dt>ডেটার উৎস</dt><dd>${a.src}${a.real?' (রিয়েল)':' (নমুনা)'}</dd></dl>
    <div style="font-size:12px;color:var(--mut);margin:12px 0 4px">সাম্প্রতিক ঘটনা</div>${a.hist.map(e=>`<div style="font-size:12px;margin:3px 0"><span style="color:var(--mut)">${TFMT.format(e.t)}</span> ${e.text}</div>`).join('')||'<div style="font-size:12px;color:var(--mut)">এখনও কিছু নেই</div>'}`;}
  else if(sel.t==='step'){const i=STEPS.findIndex(s=>s.id===sel.id),s=STEPS[i];const mx=Math.max(...s.src.map(x=>x[1]),1);
    h=`<div style="font-size:12px;color:var(--mut)">Storefront ধাপ</div><h2>${s.label}</h2><div class="stat"><div><b>${NUM(stepCount(i))}</b><small>সক্রিয় ভিজিটর</small></div><div><b style="font-size:16px">${s.label}</b><small>বর্তমান ধাপ</small></div></div>
    <div style="font-size:12px;color:var(--mut);margin:12px 0 4px">ট্রাফিকের উৎস</div>${s.src.map(x=>`<div class="src"><span class="n">${x[0]}</span><div class="bar"><i style="width:${x[1]/mx*100}%"></i></div><b>${NUM(x[1])}</b></div>`).join('')}
    <div style="font-size:12px;color:var(--mut);margin:12px 0 4px">আনুমানিক শহর</div>${s.cities.map(c=>`<span class="chip" style="background:#EEF3FA;margin:2px">${c}</span>`).join('')}<div class="hint">ভিজিটর নামবিহীন; আইপি, ফোন বা নাম দেখানো হয় না।</div>`;}
  else{const o=ORD.find(x=>x.id===sel.id)||ORD[0];if(!o){h='<h2>কোনো অর্ডার নেই</h2>';}else{const N=['অর্ডার যাচাই','অনুমোদন','প্যাকিং','কুরিয়ার'];h=`<div style="font-size:12px;color:var(--mut)">অর্ডার (নমুনা)</div><h2>${o.id}</h2>`+N.map((g,i)=>`<div class="stg ${i<o.stage?'done':i===o.stage?'cur':''}"><i></i><b>${g}</b><span style="margin-left:auto;font-size:12px">${i<o.stage?'সম্পন্ন':i===o.stage?'এখন এখানে':'বাকি'}</span></div>`).join('')+(o.stage>=4?'<div class="hint">কুরিয়ারে রওনা হয়েছে</div>':'');}}
  if(el.dataset.h!==h){el.innerHTML=h;el.dataset.h=h;}}
// ================= 3D scene =================
const stageEl=document.getElementById('stage'),labelsEl=document.getElementById('labels');
const R=new THREE.WebGLRenderer({antialias:true});
R.setPixelRatio(Math.min(2,window.devicePixelRatio||1));R.shadowMap.enabled=true;R.shadowMap.type=THREE.PCFSoftShadowMap;
R.outputEncoding=THREE.sRGBEncoding;R.toneMapping=THREE.ACESFilmicToneMapping;R.toneMappingExposure=1.08;
stageEl.appendChild(R.domElement);
const scene=new THREE.Scene();scene.background=new THREE.Color(0xcfe0f5);scene.fog=new THREE.Fog(0xcfe0f5,55,120);
const camera=new THREE.PerspectiveCamera(32,1,.1,300);
const controls=new THREE.OrbitControls(camera,R.domElement);controls.enableDamping=true;controls.dampingFactor=.08;controls.maxPolarAngle=1.38;controls.minDistance=6;controls.maxDistance=70;
const M=(c,r=.6,m=0,o)=>new THREE.MeshStandardMaterial(Object.assign({color:c,roughness:r,metalness:m},o||{}));
function add(par,geo,mat,x,y,z,shadow){const me=new THREE.Mesh(geo,mat);me.position.set(x||0,y||0,z||0);me.castShadow=shadow!==false;me.receiveShadow=true;par.add(me);return me;}
const BX=(w,h,d)=>new THREE.BoxGeometry(w,h,d);
function ctex(w,h,fn){const c=document.createElement('canvas');c.width=w;c.height=h;fn(c.getContext('2d'),w,h);const t=new THREE.CanvasTexture(c);t.encoding=THREE.sRGBEncoding;t.anisotropy=8;return t;}
function rr(c,x,y,w,h,r){c.beginPath();c.moveTo(x+r,y);c.arcTo(x+w,y,x+w,y+h,r);c.arcTo(x+w,y+h,x,y+h,r);c.arcTo(x,y+h,x,y,r);c.arcTo(x,y,x+w,y,r);c.closePath();}
// lights
const hemi=new THREE.HemisphereLight(0xffffff,0xb5c7e3,.85);scene.add(hemi);
const sun=new THREE.DirectionalLight(0xfff3e0,1.5);sun.position.set(22,30,14);sun.castShadow=true;sun.shadow.mapSize.set(2048,2048);
Object.assign(sun.shadow.camera,{left:-20,right:20,top:20,bottom:-20,near:1,far:90});sun.shadow.bias=-.0004;sun.shadow.normalBias=.03;sun.target.position.set(8,0,6);scene.add(sun,sun.target);
const warm=[];[[4,3.2,4],[12,3.2,4],[4,3.2,9],[11,3.2,9]].forEach(p=>{const l=new THREE.PointLight(0xffd9a0,0,14,2);l.position.set(...p);scene.add(l);warm.push(l);});
// ground + slab
const ground=new THREE.Mesh(new THREE.PlaneGeometry(400,400),M(0xc4d3e8,1));ground.rotation.x=-Math.PI/2;ground.position.y=-.42;ground.receiveShadow=true;scene.add(ground);
const floorTex=ctex(1600,1200,(c,w,h)=>{const g=c.createLinearGradient(0,0,w,h);g.addColorStop(0,'#f1f0ec');g.addColorStop(1,'#e4e6ea');c.fillStyle=g;c.fillRect(0,0,w,h);
  for(let i=0;i<9000;i++){c.fillStyle='rgba(120,130,150,'+(Math.random()*.05)+')';c.fillRect(Math.random()*w,Math.random()*h,2,2);}
  c.strokeStyle='rgba(120,135,160,.28)';c.lineWidth=2;for(let x=0;x<=16;x++){c.beginPath();c.moveTo(x*100,0);c.lineTo(x*100,h);c.stroke();}for(let y=0;y<=12;y++){c.beginPath();c.moveTo(0,y*100);c.lineTo(w,y*100);c.stroke();}});
const slab=add(scene,BX(16.6,.4,14.6),[M(0xdde5f0),M(0xdde5f0),M(0xffffff,.28,.05,{map:floorTex}),M(0xb9c6d8),M(0xcfd9e8),M(0xcfd9e8)],8,-.2,7,false);slab.receiveShadow=true;
// zone rugs
ZONES.forEach(z=>{const tx=ctex(512,Math.round(512*z.h/z.w),(c,w,h)=>{c.fillStyle=z.c+'38';rr(c,6,6,w-12,h-12,26);c.fill();c.strokeStyle=z.c+'aa';c.lineWidth=6;c.stroke();c.fillStyle=z.c;c.font='700 '+Math.round(34*Math.min(1,6/z.w)*(z.w>10?0.42:1)*(z.w>10?2.4:1)/1)+'px "Hind Siliguri",sans-serif';c.fillText(z.n,26,h-26);});
  const m=new THREE.Mesh(new THREE.PlaneGeometry(z.w,z.h),new THREE.MeshStandardMaterial({map:tx,transparent:true,roughness:.9,depthWrite:false}));m.rotation.x=-Math.PI/2;m.position.set(z.x+z.w/2,.012,z.y+z.h/2);m.receiveShadow=true;scene.add(m);});
(function(){const tx=ctex(1024,100,(c,w,h)=>{c.fillStyle='rgba(232,89,12,.16)';rr(c,2,2,w-4,h-4,20);c.fill();c.fillStyle='#B8470B';c.font='700 34px "Hind Siliguri",sans-serif';c.fillText('গ্রাহক লবি',24,64);});
  const m=new THREE.Mesh(new THREE.PlaneGeometry(15.6,1.3),new THREE.MeshStandardMaterial({map:tx,transparent:true,depthWrite:false}));m.rotation.x=-Math.PI/2;m.position.set(8.2,.014,1.75);scene.add(m);
  const g=ctex(256,100,(c,w,h)=>{c.fillStyle='#4A6280';c.font='700 38px "Hind Siliguri",sans-serif';c.fillText('কুরিয়ার গেট ›',10,60);});
  const m2=new THREE.Mesh(new THREE.PlaneGeometry(2.4,.9),new THREE.MeshBasicMaterial({map:g,transparent:true}));m2.rotation.x=-Math.PI/2;m2.position.set(14.3,.02,11.3);scene.add(m2);})();
// walls
const wallM=M(0xfafcff,.8);
add(scene,BX(16.6,3.6,.22),[wallM,wallM,wallM,wallM,wallM,wallM],8,1.8,-.11);
add(scene,BX(16.6,.12,.24),M(0xe8590c,.5),8,.06,-.11,false);
(function leftWall(){add(scene,BX(.22,1.0,14.6),wallM,-.11,.5,7);add(scene,BX(.24,.12,14.6),M(0xe8590c,.5),-.11,.06,7,false);add(scene,BX(.26,.12,14.6),wallM,-.11,3.54,7);
  const gl=M(0xbfe0ff,.05,.2,{transparent:true,opacity:.22});add(scene,BX(.05,2.5,14.6),gl,-.03,2.25,7,false);
  for(let i=0;i<=4;i++)add(scene,BX(.14,2.5,.08),M(0xe9eef6,.5),-.08,2.25,i*3.1-.1);})();
// brand sign + storefront screen
const signTex=ctex(1024,200,(c,w,h)=>{c.fillStyle='#E8590C';rr(c,10,40,120,120,26);c.fill();c.fillStyle='#fff';c.font='700 56px "Hind Siliguri",sans-serif';c.fillText('DF',32,120);c.fillStyle='#14283C';c.font='700 76px "Hind Siliguri",sans-serif';c.fillText('DutyFreeBD',160,125);c.fillStyle='#5B6E82';c.font='500 34px "Hind Siliguri",sans-serif';c.fillText('Mother Commerce HQ',164,170);});
(function(){const lm=new THREE.MeshBasicMaterial({map:signTex,transparent:true});const m=new THREE.Mesh(new THREE.PlaneGeometry(4.2,.82),lm);m.position.set(2.6,2.6,.02);scene.add(m);
  new THREE.TextureLoader().load('/dutyfree-bd-logo-v3.png',t=>{t.encoding=THREE.sRGBEncoding;t.anisotropy=8;lm.map=t;lm.needsUpdate=true;m.geometry=new THREE.PlaneGeometry(2.5,2.5*469/2047);m.position.set(2.1,2.55,.02)});})();
const SCRW=1024,SCRH=300;const scrCanvas=document.createElement('canvas');scrCanvas.width=SCRW;scrCanvas.height=SCRH;const scrCtx=scrCanvas.getContext('2d');
const scrTex=new THREE.CanvasTexture(scrCanvas);scrTex.encoding=THREE.sRGBEncoding;scrTex.anisotropy=8;let scrBtns=[];
const scrFrame=add(scene,BX(9.5,2.9,.12),M(0x0e1b2f,.4,.3),9,2.0,.06);
const scrMesh=new THREE.Mesh(new THREE.PlaneGeometry(9.1,9.1*SCRH/SCRW),new THREE.MeshBasicMaterial({map:scrTex,toneMapped:false}));scrMesh.position.set(9,2.0,.13);scene.add(scrMesh);scrMesh.userData.screen=true;
function drawScreen(){const c=scrCtx;const g=c.createLinearGradient(0,0,0,SCRH);g.addColorStop(0,'#17315A');g.addColorStop(1,'#0C1B36');c.fillStyle=g;c.fillRect(0,0,SCRW,SCRH);
  c.fillStyle='#fff';c.font='700 30px "Hind Siliguri",sans-serif';c.fillText('STOREFRONT · লাইভ ভিজিটর',28,46);c.fillStyle='#7FE3A6';c.beginPath();c.arc(SCRW-40,34,9+Math.sin(T*4)*2,0,7);c.fill();
  scrBtns=[];for(let i=0;i<5;i++){const bx=28+i*196,by=70,bw=180,bh=120;const on=sel.t==='step'&&sel.id===STEPS[i].id;c.fillStyle=on?'#E8590C':'rgba(255,255,255,.12)';rr(c,bx,by,bw,bh,18);c.fill();
    c.fillStyle='#fff';c.textAlign='center';c.font='600 26px "Hind Siliguri",sans-serif';c.fillText(STEPS[i].label,bx+bw/2,by+38);c.font='700 54px "Hind Siliguri",sans-serif';c.fillText(NUM(stepCount(i)),bx+bw/2,by+98);
    if(i<4){c.fillStyle='rgba(255,255,255,.5)';c.font='700 34px sans-serif';c.fillText('›',bx+bw+8,by+70);}c.textAlign='left';scrBtns.push({x:bx,y:by,w:bw,h:bh,t:'step',id:STEPS[i].id});}
  c.fillStyle='#9FB4C6';c.font='600 24px "Hind Siliguri",sans-serif';c.fillText('Recent Orders:',28,246);let ox=210;
  ORD.slice(0,3).forEach(o=>{const on=sel.t==='order'&&sel.id===o.id;const lb=o.id+' · '+(['যাচাই','অনুমোদন','প্যাকিং','কুরিয়ার','রওনা'][o.stage]);c.font='600 24px "Hind Siliguri",sans-serif';const w=c.measureText(lb).width+30;
    c.fillStyle=on?'#E8590C':'rgba(255,255,255,.16)';rr(c,ox,222,w,38,19);c.fill();c.fillStyle='#fff';c.fillText(lb,ox+15,248);scrBtns.push({x:ox,y:222,w,h:38,t:'order',id:o.id});ox+=w+12;});
  scrTex.needsUpdate=true;}
// ---------- builders
function makePerson(cc){const g=new THREE.Group();const skin=M(cc.skin,.55),shirt=M(cc.shirt,.7),pants=M(cc.pants||0x2b3a55,.8),hairM=M(cc.hair,.55),shoe=M(0x1d2433,.5);
  const hip=new THREE.Group();hip.position.y=.95;g.add(hip);
  const leg=sx=>{const th=new THREE.Group();th.position.set(sx*.09,0,0);hip.add(th);const tg=new THREE.CylinderGeometry(.078,.064,.46,12);tg.translate(0,-.23,0);add(th,tg,pants);
    const kn=new THREE.Group();kn.position.y=-.46;th.add(kn);const sg=new THREE.CylinderGeometry(.062,.05,.44,12);sg.translate(0,-.22,0);add(kn,sg,pants);add(kn,BX(.095,.06,.23),shoe,0,-.45,.05);return{th,kn};};
  const L=leg(-1),Rg=leg(1);
  const tg=new THREE.CylinderGeometry(.2,.155,.6,18);tg.translate(0,.3,0);add(hip,tg,shirt);const sh=add(hip,new THREE.SphereGeometry(.2,16,10),shirt,0,.58,0);sh.scale.set(1.05,.34,.62);
  add(hip,new THREE.CylinderGeometry(.045,.052,.1,10),skin,0,.68,0);
  const head=new THREE.Group();head.position.y=.82;hip.add(head);const hd=add(head,new THREE.SphereGeometry(.118,22,16),skin);hd.scale.set(1,1.12,1.04);
  add(head,new THREE.SphereGeometry(.125,22,14,0,Math.PI*2,0,Math.PI*.53),hairM,0,.02,-.008);
  [-1,1].forEach(s=>add(head,new THREE.SphereGeometry(.012,8,6),M(0x1b1b22,.3),s*.042,.015,.112,false));
  const arm=sx=>{const sh=new THREE.Group();sh.position.set(sx*.235,.58,0);hip.add(sh);const ug=new THREE.CylinderGeometry(.052,.044,.3,10);ug.translate(0,-.15,0);add(sh,ug,shirt);
    const el=new THREE.Group();el.position.y=-.3;sh.add(el);const fg=new THREE.CylinderGeometry(.043,.036,.27,10);fg.translate(0,-.135,0);add(el,fg,skin);add(el,new THREE.SphereGeometry(.04,10,8),skin,0,-.28,0);return{sh,el};};
  const aL=arm(-1),aR=arm(1);return{g,hip,L,R:Rg,aL,aR,ai:false};}
function makeRobot(cc){const g=new THREE.Group();const body=M(0xf2f6ff,.25,.1),acc=M(cc.col,.4,.2),dark=M(0x141d33,.2,.3);
  const eyeM=new THREE.MeshStandardMaterial({color:0x22d3ee,emissive:0x22d3ee,emissiveIntensity:1.4});
  const ring=add(g,new THREE.TorusGeometry(.32,.025,8,36),new THREE.MeshBasicMaterial({color:cc.col,transparent:true,opacity:.7}),0,.05,0,false);ring.rotation.x=Math.PI/2;
  const hov=new THREE.Group();g.add(hov);
  const bd=add(hov,new THREE.SphereGeometry(.3,24,18),body,0,.75,0);bd.scale.set(1,1.15,.85);add(hov,new THREE.TorusGeometry(.26,.03,8,28),acc,0,.82,0).rotation.x=Math.PI/2;
  add(hov,new THREE.SphereGeometry(.2,24,18),body,0,1.3,0);const vz=add(hov,new THREE.SphereGeometry(.17,20,14,0,Math.PI*2,0,Math.PI*.6),dark,0,1.3,.04);vz.rotation.x=Math.PI/2.3;
  const eyes=add(hov,BX(.2,.035,.02),eyeM,0,1.32,.17,false);add(hov,new THREE.CylinderGeometry(.012,.012,.14,6),acc,0,1.54,0);const an=add(hov,new THREE.SphereGeometry(.03,10,8),new THREE.MeshStandardMaterial({color:0xf59e0b,emissive:0xf59e0b,emissiveIntensity:1}),0,1.62,0,false);
  [-1,1].forEach(s=>{add(hov,new THREE.SphereGeometry(.08,12,10),acc,s*.36,.9,.08);});
  return{g,hov,eyeM,ai:true,ring,an};}
function pose(p,mode,ph,carry){if(mode==='sit'){p.hip.position.y=.52;[p.L,p.R].forEach(l=>{l.th.rotation.x=-Math.PI/2;l.kn.rotation.x=Math.PI/2});const t=Math.sin(ph*9)*.1;
    p.aL.sh.rotation.x=-1.05;p.aL.el.rotation.x=-.85+t;p.aR.sh.rotation.x=-1.05;p.aR.el.rotation.x=-.85-t;}
  else{const w=mode==='walk';p.hip.position.y=.95-(w?Math.abs(Math.sin(ph))*.035:0);const s=w?Math.sin(ph):0;p.L.th.rotation.x=s*.62;p.R.th.rotation.x=-s*.62;p.L.kn.rotation.x=w?Math.max(0,-s)*.8:0;p.R.kn.rotation.x=w?Math.max(0,s)*.8:0;
    if(carry){p.aL.sh.rotation.x=-1.25;p.aR.sh.rotation.x=-1.25;p.aL.el.rotation.x=-.5;p.aR.el.rotation.x=-.5;}else{p.aL.sh.rotation.x=-s*.55;p.aR.sh.rotation.x=s*.55;p.aL.el.rotation.x=-.2;p.aR.el.rotation.x=-.2;}}}
const texWork=ctex(256,160,(c,w,h)=>{c.fillStyle='#0f2a4a';c.fillRect(0,0,w,h);c.fillStyle='#2b6cb0';c.fillRect(0,0,w,18);for(let i=0;i<7;i++){c.fillStyle=i%2?'#5FE0F5':'#9AD1FF';c.fillRect(14,30+i*17,40+Math.random()*150,8);}c.fillStyle='#E8590C';c.fillRect(w-60,40,44,60);});
const texIdle=ctex(256,160,(c,w,h)=>{c.fillStyle='#202938';c.fillRect(0,0,w,h);c.fillStyle='#2f3a4f';c.fillRect(w/2-30,h/2-6,60,12);});
function makeDesk(a){const g=new THREE.Group();g.position.set(a.dx,0,a.dy);const wood=M(0xf5f7fb,.32,.05),metal=M(0x8a97ab,.3,.7);
  add(g,BX(1.95,.05,.95),wood,1,.76,.5);add(g,BX(.04,.74,.9),wood,.1,.37,.5);add(g,BX(.04,.74,.9),wood,1.9,.37,.5);add(g,BX(1.8,.5,.03),M(0xe3e9f3,.5),1,.5,.12);
  add(g,BX(.5,.55,.78),M(0xdde4f0,.4),1.58,.3,.52).castShadow=true;
  const mats=[];[.55,1.3].forEach(x=>{add(g,new THREE.CylinderGeometry(.09,.1,.015,16),metal,x,.79,.34);add(g,BX(.03,.2,.03),metal,x,.88,.34);
    add(g,BX(.56,.34,.025),M(0x161d2b,.3,.4),x,1.08,.34);const sm=new THREE.MeshBasicMaterial({map:texIdle,toneMapped:false});const sc=new THREE.Mesh(new THREE.PlaneGeometry(.52,.3),sm);sc.rotation.y=Math.PI;sc.position.set(x,1.08,.322);g.add(sc);mats.push(sm);});
  add(g,BX(.42,.014,.14),M(0x2a3345,.5),.92,.79,.62);add(g,new THREE.CylinderGeometry(.04,.035,.09,12),M(0xe8590c,.5),1.7,.82,.7);
  a.mats=mats;g.traverse(o=>{o.userData.agentId=a.id;});scene.add(g);return g;}
function makeChair(a){const g=new THREE.Group();g.position.set(a.hx,0,a.hy);const f=M(0x2a3550,.8);add(g,BX(.48,.07,.46),f,0,.46,0);add(g,BX(.46,.52,.06),f,0,.76,-.24);add(g,new THREE.CylinderGeometry(.03,.03,.38,8),M(0x9aa6b8,.3,.8),0,.24,0);
  for(let i=0;i<5;i++){const b=add(g,BX(.3,.025,.04),M(0x9aa6b8,.3,.8),0,.04,0);b.rotation.y=i*Math.PI*2/5;b.position.set(Math.sin(i*Math.PI*2/5)*.15,.04,Math.cos(i*Math.PI*2/5)*.15);}scene.add(g);return g;}
function makePlant(x,z,s){const g=new THREE.Group();g.position.set(x,0,z);add(g,new THREE.CylinderGeometry(.28*s,.22*s,.5*s,16),M(0xf4f0e8,.6),0,.25*s,0);const lm=M(0x3f9d57,.7);
  for(let i=0;i<9;i++){const l=add(g,new THREE.SphereGeometry(.2*s,10,8),lm,Math.sin(i*2.4)*.2*s,(.7+i*.09)*s,Math.cos(i*2.4)*.2*s);l.scale.set(1,1.5,.5);l.rotation.z=Math.sin(i*2.4)*.5;l.rotation.x=Math.cos(i*2.4)*.4;}scene.add(g);}
function makeParcel(){const g=new THREE.Group();add(g,BX(.55,.4,.4),M(0xd9a25f,.8),0,.2,0);add(g,BX(.12,.41,.41),M(0xf1e3c9,.6),0,.2,0,false);add(g,BX(.56,.02,.06),M(0xc98b3c,.6),0,.4,0,false);g.visible=false;scene.add(g);return g;}
function makeBike(){const g=new THREE.Group();const tire=M(0x15181f,.9);[[-.55],[.55]].forEach(([z])=>{const w=add(g,new THREE.CylinderGeometry(.28,.28,.1,20),tire,0,.28,z);w.rotation.z=Math.PI/2;});
  add(g,BX(.22,.2,1.1),M(0xe8590c,.35,.3),0,.52,0);add(g,BX(.18,.06,.45),M(0x14181f,.7),0,.68,-.15);add(g,BX(.5,.4,.42),M(0xd9a25f,.8),0,.88,-.52);
  const rd=makePerson({skin:0xc98f66,shirt:0xe8590c,hair:0x1f1a17,pants:0x1f2a40});rd.g.position.set(0,.05,.0);rd.g.scale.set(.82,.82,.82);pose(rd,'sit',0);rd.g.children[0].position.y=.62;g.add(rd.g);g.visible=false;scene.add(g);return g;}
// entities
const personOf={},deskOf={},ringOf={},tagOf={};
AG.forEach(a=>{const cc={skin:SK[a.idx%4],shirt:parseInt(a.col.slice(1),16),hair:HR[a.idx%4],col:parseInt(a.col.slice(1),16)};const p=a.kind==='AI'?makeRobot(cc):makePerson(cc);personOf[a.id]=p;p.g.traverse(o=>{o.userData.agentId=a.id;});scene.add(p.g);
  deskOf[a.id]=makeDesk(a);makeChair(a);
  const rg=new THREE.Mesh(new THREE.RingGeometry(.95,1.1,48),new THREE.MeshBasicMaterial({color:0xe8590c,transparent:true,opacity:.9,side:THREE.DoubleSide,depthWrite:false}));rg.rotation.x=-Math.PI/2;rg.position.set(a.dx+1,.03,a.dy+.1);rg.visible=false;scene.add(rg);ringOf[a.id]=rg;
  const el=document.createElement('div');el.className='tg'+(a.kind==='AI'?' ai':'');el.innerHTML='<i></i><span class="nm">'+a.name+'</span><small></small><span class="ty"><b></b><b></b><b></b></span>';el.onclick=ev=>{sel={t:'agent',id:a.id};ev.stopPropagation();};labelsEl.appendChild(el);tagOf[a.id]=el;});
makePlant(.8,11.2,1.3);makePlant(15.3,1.6,1.4);makePlant(15.4,6.6,1.1);makePlant(.8,6.5,1.1);
(function props(){const sh=M(0xe6ebf3,.5);add(scene,BX(.45,2.1,2.4),sh,.3,1.05,9.9);[.4,.95,1.5,2.0].forEach(y=>{add(scene,BX(.5,.04,2.4),M(0x9aa6b8,.4),.32,y,9.9);});
  for(let i=0;i<6;i++)add(scene,BX(.3,.3,.36),M(0xd9a25f,.8),.34,.58+(i%3)*.55,9.2+Math.floor(i/3)*.9);
  add(scene,new THREE.CylinderGeometry(.22,.22,.9,16),M(0xdbeaf8,.2,.1),15.4,.45,3.2);add(scene,new THREE.CylinderGeometry(.18,.18,.4,16),M(0x7fc2f0,.1,.1,{transparent:true,opacity:.7}),15.4,1.1,3.2);
  const sofa=M(0x394a6b,.85);add(scene,BX(2.4,.4,.8),sofa,12.8,.25,.6);add(scene,BX(2.4,.45,.18),sofa,12.8,.62,.2);})();
const PARC={},BIKEM={},VISM={},FLM={};
// labels pools
const floatEls=[],visEls={};
function mkFloatEl(){const e=document.createElement('div');e.className='fl';labelsEl.appendChild(e);return e;}
// picking
const ray=new THREE.Raycaster(),mouse=new THREE.Vector2();let down=null;
R.domElement.addEventListener('pointerdown',e=>{down={x:e.clientX,y:e.clientY};focus3=null;});
R.domElement.addEventListener('pointerup',e=>{if(!down)return;const mv=Math.abs(e.clientX-down.x)+Math.abs(e.clientY-down.y);down=null;if(mv>6)return;pick(e.clientX,e.clientY);});
function pick(mx,my){mouse.set(mx/innerWidth*2-1,-(my/innerHeight)*2+1);ray.setFromCamera(mouse,camera);const hits=ray.intersectObjects(scene.children,true);
  for(const h of hits){if(h.object===scrMesh){const u=h.uv.x*SCRW,v=(1-h.uv.y)*SCRH;for(const b of scrBtns){if(u>=b.x&&u<=b.x+b.w&&v>=b.y&&v<=b.y+b.h){sel={t:b.t,id:b.id};return;}}return;}
    let o=h.object;while(o){if(o.userData&&o.userData.agentId){sel={t:'agent',id:o.userData.agentId};return;}o=o.parent;}}}
// camera presets / focus
let focus3=null;
const DEF={t:new THREE.Vector3(8,0,6),p:new THREE.Vector3(26,19,27)};
function goto(t,p){focus3={t:new THREE.Vector3(...t),p:new THREE.Vector3(...p)};}
controls.addEventListener('start',()=>{focus3=null;});
function fit(){const asp=innerWidth/innerHeight;const k=asp<1.3?1.45:1.12;goto([8,0,6.4],[8+15*k,11.4*k,6.4+16*k]);}
function resize(){const w=innerWidth,h=innerHeight;R.setSize(w,h);camera.aspect=w/h;camera.updateProjectionMatrix();}
// ---------- sync + render
const tmp=new THREE.Vector3();
function proj(x,y,z){tmp.set(x,y,z).project(camera);return [(tmp.x*.5+.5)*innerWidth,(-tmp.y*.5+.5)*innerHeight,tmp.z];}
function setTransform(el,x,y){el.style.transform='translate('+x.toFixed(1)+'px,'+y.toFixed(1)+'px) translate(-50%,-100%)';}
const last={};
function sync(dt){const tt=T;
  AG.forEach(a=>{const p=personOf[a.id],walking=!!(a.walk&&a.walk.length);const work=a.status==='working';
    if(a.kind==='AI'){p.g.position.set(a.hx,.0,a.hy);p.g.rotation.y=0;p.hov.position.y=.12+Math.sin(tt*2+a.idx)*.04;p.eyeM.emissiveIntensity=work?1.6+Math.sin(tt*8)*.4:.25;p.eyeM.color.setHex(work?0x22d3ee:0x6b7a90);p.eyeM.emissive.setHex(work?0x22d3ee:0x6b7a90);p.ring.material.opacity=work?.9:.35;}
    else{if(walking){const lp=last[a.id]||{x:a.x,y:a.y};const dx=a.x-lp.x,dz=a.y-lp.y;if(Math.abs(dx)+Math.abs(dz)>1e-4)p.g.rotation.y=Math.atan2(dx,dz);last[a.id]={x:a.x,y:a.y};p.g.position.set(a.x,0,a.y);pose(p,'walk',a.wb||0,!!a.carry);}
      else{last[a.id]=null;p.g.position.set(a.hx,0,a.hy+.05);p.g.rotation.y=0;pose(p,'sit',tt+a.idx,false);}}
    const tex=work?texWork:texIdle;a.mats.forEach(m=>{if(m.map!==tex){m.map=tex;m.needsUpdate=true;}m.color.setScalar(work?(.85+Math.sin(tt*9+a.idx)*.1):.55);});
    const rg=ringOf[a.id],isel=sel.t==='agent'&&sel.id===a.id;rg.visible=isel||a.glow>0;if(rg.visible){rg.material.opacity=a.glow>0?Math.min(1,a.glow)*.5+.45:.8;rg.scale.setScalar(1+Math.sin(tt*5)*.04);}
    const el=tagOf[a.id];el.classList.toggle('on',isel);el.classList.toggle('work',work);el.querySelector('small').textContent=work?'কাজ চলছে':'অপেক্ষায়';
    const hy=a.kind==='AI'?1.95:(walking?2.0:1.72);const q=proj(p.g.position.x,hy,p.g.position.z);el.style.zIndex=Math.round(1000-q[2]*500);setTransform(el,q[0],q[1]);});
  // visitors
  const seen={};VIS.forEach(v=>{seen[v.id]=1;let m=VISM[v.id];if(!m){m=makePerson({skin:SK[v.skin],shirt:parseInt(v.shirt.slice(1),16),hair:HR[v.skin],pants:0x3a4256});m.ph=Math.random()*6;scene.add(m.g);VISM[v.id]=m;const b=document.createElement('div');b.className='vb';labelsEl.appendChild(b);visEls[v.id]=b;}
    const walking=v.state==='walk'||v.state==='leave';if(walking){const dx=(v.state==='leave'?1:(v.tx-v.x)),dz=(v.state==='leave'?0:((v.ty||1.7)-v.y));if(Math.abs(dx)+Math.abs(dz)>.01)m.g.rotation.y=Math.atan2(dx,dz);}else m.g.rotation.y=Math.PI*0;
    m.g.position.set(v.x,0,v.y);if(walking)pose(m,'walk',v.wb||0,false);else pose(m,'stand',0,false);
    const b=visEls[v.id];if(v.state==='dwell'&&v.step>=0){b.style.display='block';const q=proj(v.x,2.0,v.y);setTransform(b,q[0],q[1]);b.textContent=STEPS[v.step].label;}else b.style.display='none';});
  Object.keys(VISM).forEach(id=>{if(!seen[id]){scene.remove(VISM[id].g);delete VISM[id];if(visEls[id]){visEls[id].remove();delete visEls[id];}}});
  // parcels
  ORD.forEach(o=>{let m=PARC[o.id];if(!m)m=PARC[o.id]=makeParcel();const is=byId('islam');let vis=true;
    if(o.stage<=1){const a=byId('ordersai');m.position.set(a.dx+1.4,.785,a.dy+.5);}else if(o.stage===2){const a=byId('mehedi');m.position.set(a.dx+1.2,.785,a.dy+.5);}
    else if(o.stage===3&&is.carry===o.id){m.position.set(is.x+Math.sin(personOf.islam.g.rotation.y)*.35,.82,is.y+Math.cos(personOf.islam.g.rotation.y)*.35);m.rotation.y=personOf.islam.g.rotation.y;}else vis=false;m.visible=vis;});
  // bikes
  BIKES.forEach((b,i)=>{let m=BIKEM[b.k];if(!b.k){b.k='b'+Math.random();m=BIKEM[b.k]=makeBike();}m.visible=true;m.position.set(b.x,0,b.y);m.rotation.y=Math.atan2(2.6,1.3);});
  Object.keys(BIKEM).forEach(k=>{if(!BIKES.find(b=>b.k===k)){scene.remove(BIKEM[k]);delete BIKEM[k];}});
  // chat tokens
  FLY.forEach(f=>{let m=FLM[f.ref+f.to.id];if(!m){m=FLM[f.ref+f.to.id]=new THREE.Group();const s=new THREE.Mesh(new THREE.SphereGeometry(.2,16,12),new THREE.MeshBasicMaterial({color:0x2f6bff}));m.add(s);const h=new THREE.Mesh(new THREE.SphereGeometry(.34,16,12),new THREE.MeshBasicMaterial({color:0x6ea0ff,transparent:true,opacity:.3}));m.add(h);
      for(let i=0;i<3;i++){const d=new THREE.Mesh(new THREE.SphereGeometry(.035,8,6),new THREE.MeshBasicMaterial({color:0xffffff}));d.position.set(-.09+i*.09,0,.2);m.add(d);}scene.add(m);}
    m.visible=f.delay<=0;const A=new THREE.Vector3(f.from.dx+1,1.9,f.from.dy),B=new THREE.Vector3(f.to.dx+1,1.9,f.to.dy);const t=Math.min(1,f.t);m.position.lerpVectors(A,B,t);m.position.y+=Math.sin(t*Math.PI)*1.8;m.lookAt(camera.position);});
  Object.keys(FLM).forEach(k=>{if(!FLY.find(f=>f.ref+f.to.id===k)){scene.remove(FLM[k]);delete FLM[k];}});
  // floats
  while(floatEls.length<FLOAT.length)floatEls.push(mkFloatEl());floatEls.forEach((e,i)=>{const f=FLOAT[i];if(!f){e.style.display='none';return;}e.style.display='block';e.textContent=f.text;e.style.color=f.col;e.style.opacity=Math.max(0,1-f.t/2.2);const q=proj(f.x,2.2+f.t*.9,f.y);e.style.transform='translate('+q[0].toFixed(1)+'px,'+q[1].toFixed(1)+'px) translate(-50%,-100%)';});
}
let dn=0;
function lighting(){const h=parseInt(new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Dhaka',hour:'2-digit',hour12:false}).format(new Date()));SC.night=h>=18||h<6;const n=SC.night?1:0;dn+=(n-dn)*.02;
  sun.intensity=1.5*(1-dn)+.18*dn;hemi.intensity=.85*(1-dn)+.4*dn;warm.forEach(l=>l.intensity=dn*1.4);R.toneMappingExposure=1.08*(1-dn)+.95*dn;
  const bg=new THREE.Color(0xcfe0f5).lerp(new THREE.Color(0x0b1530),dn);scene.background.copy(bg);scene.fog.color.copy(bg);}
function frame(){requestAnimationFrame(frame);const now=performance.now();const dt=Math.min(.05,(now-(frame.l||now))/1000);frame.l=now;update(dt);sync(dt);lighting();
  if(focus3){controls.target.lerp(focus3.t,Math.min(1,dt*2.6));camera.position.lerp(focus3.p,Math.min(1,dt*2.6));if(camera.position.distanceTo(focus3.p)<.05)focus3=null;}
  controls.update();if((frame.s=(frame.s||0)+dt)>.25){frame.s=0;drawScreen();}R.render(scene,camera);hudUpdate(now);}
// ---------- buttons
document.getElementById('zin').onclick=()=>{focus3=null;const d=camera.position.clone().sub(controls.target).multiplyScalar(.8);camera.position.copy(controls.target.clone().add(d));};
document.getElementById('zout').onclick=()=>{focus3=null;const d=camera.position.clone().sub(controls.target).multiplyScalar(1.25);camera.position.copy(controls.target.clone().add(d));};
document.getElementById('zfit').onclick=fit;
document.getElementById('d1').onclick=()=>{sel={t:'agent',id:'supportai'};handoff(true);goto([9,0,4],[21,11,20]);setTimeout(()=>{sel={t:'agent',id:FLY[0]?FLY[0].to.id:'niham'}},2200);};
document.getElementById('d2').onclick=()=>{const v=spawnVisitor(true);sel={t:'step',id:'browse'};goto([8,0,3],[20,10,19]);
  const w=setInterval(()=>{if(v.gone){clearInterval(w);return;}if(v.step>=0&&v.step<4&&v.state!=='leave')sel={t:'step',id:STEPS[v.step].id};if(v.step===4&&ORD[0])sel={t:'order',id:ORD[0].id};const o=ORD[0];if(o&&o.stage===2){sel={t:'agent',id:'mehedi'};goto([4,0,8],[15,10,21]);clearInterval(w);}},300);};
addEventListener('resize',resize);
resize();fit();camera.position.copy(focus3.p);controls.target.copy(focus3.t);focus3=null;
spawnVisitor(false);VIS[0].x=5;spawnVisitor(false);VIS[1].x=9;log('সিস্টেম','নমুনা ডেটা দিয়ে লাইভ অফিস চলছে');
(document.fonts&&document.fonts.load?document.fonts.load('700 30px "Hind Siliguri"').catch(()=>{}):Promise.resolve()).then(()=>{drawScreen();requestAnimationFrame(frame);});

// ---------- Typing sound (synthesised keyboard; starts only after a click because browsers block auto-audio)
const SND={ctx:null,on:false,buf:null};
function sndInit(){if(SND.ctx)return;const C=window.AudioContext||window.webkitAudioContext;if(!C)return;SND.ctx=new C();const n=SND.ctx.sampleRate*0.06,b=SND.ctx.createBuffer(1,n,SND.ctx.sampleRate),d=b.getChannelData(0);for(let i=0;i<n;i++)d[i]=(Math.random()*2-1)*Math.pow(1-i/n,3);SND.buf=b}
function key(big,pan,vol){const c=SND.ctx,t=c.currentTime,g=c.createGain(),f=c.createBiquadFilter(),s=c.createBufferSource(),p=c.createStereoPanner?c.createStereoPanner():null;
  s.buffer=SND.buf;s.playbackRate.value=big?0.7:0.9+Math.random()*0.5;f.type='bandpass';f.frequency.value=(big?1400:2400)+Math.random()*900;f.Q.value=1.1;
  g.gain.setValueAtTime(vol*(0.55+Math.random()*0.45),t);g.gain.exponentialRampToValueAtTime(0.0001,t+0.07);
  s.connect(f);f.connect(g);if(p){p.pan.value=pan;g.connect(p);p.connect(c.destination)}else g.connect(c.destination);s.start(t);
  const o=c.createOscillator(),og=c.createGain();o.type='sine';o.frequency.value=big?110:160+Math.random()*40;og.gain.setValueAtTime(vol*0.5,t);og.gain.exponentialRampToValueAtTime(0.0001,t+0.05);o.connect(og);og.connect(c.destination);o.start(t);o.stop(t+0.06)}
const typists={};
setInterval(()=>{if(!SND.on||!SND.ctx||document.hidden)return;const w=AG.filter(a=>a.status==='working'&&a.kind==='মানব');
  w.slice(0,5).forEach((a,i)=>{const st=typists[a.id]||(typists[a.id]={burst:0,pause:0});
    if(st.pause>0){st.pause--;return}
    if(st.burst<=0){st.burst=6+Math.floor(Math.random()*14);}
    if(Math.random()<0.7){key(Math.random()<0.08,(i-2)*0.35,0.10);st.burst--;if(st.burst<=0)st.pause=4+Math.floor(Math.random()*12);}});},70);
document.getElementById('snd').onclick=function(){sndInit();if(SND.ctx&&SND.ctx.state==='suspended')SND.ctx.resume();SND.on=!SND.on;this.textContent=SND.on?'🔊 টাইপিং সাউন্ড · ON':'🔇 টাইপিং সাউন্ড · Sound';try{localStorage.setItem('lo.snd',SND.on?'1':'0')}catch(e){}};
</script>
</body>
</html>
