const {chromium}=require('playwright');const fs=require('fs');
const stub='window.MChat={mounts:[],mount:function(el,id){this.mounts.push(id);el.innerHTML="<div id=mounted>chat "+id+"</div>"},badge:function(){},cycleSound:function(){},soundLabel:function(){return "Sound on"},refresh:function(){return Promise.resolve()},ico:{}};window.MSla={chip:function(){return ""}};';
const html=fs.readFileSync('page.html','utf8').replace('__WJS__',stub);
const now=Date.now(),iso=m=>new Date(now+m*60000).toISOString();
const base={channel:'facebook',channel_name:'Facebook',source:'DutyFreeBD',phone:'017',avatar:null,unread:1,replied:false,stale:false,last_dir:'in',ai:true,assigned_to:null,assigned_name:null,orders:2,intent:null,mood:null,needs_human:false,reported:false,report_solved:false,sla_w:5,sla_r:15,handoff_at:null,person:false,follow_at:null,follow_note:null,follow_due:false,waiting_since:null};
const T=(o)=>Object.assign({},base,o);
const open=[
 T({id:1,name:'A New',status:'new',awaiting:true,person:true,waiting_since:iso(-3),last:'order chai',last_at:iso(-3)}),
 T({id:2,name:'B AI',status:'open',awaiting:true,person:false,waiting_since:iso(-4),last:'ok',last_at:iso(-4),channel:'whatsapp'}),
 T({id:3,name:'C Work',status:'open',awaiting:true,person:true,assigned_to:2,assigned_name:'Tania',waiting_since:iso(-30),last:'refund?',last_at:iso(-30),reported:true,mood:'upset'}),
 T({id:4,name:'D Wait',status:'waiting',awaiting:false,unread:0,replied:true,assigned_to:1,assigned_name:'Rafi',last:'sent',last_dir:'out',last_at:iso(-50)}),
 T({id:5,name:'E FollowDue',status:'waiting',awaiting:false,unread:0,assigned_to:1,assigned_name:'Rafi',follow_at:iso(-35),follow_due:true,follow_note:'stock',last:'x',last_at:iso(-200)}),
 T({id:6,name:'F FollowLater',status:'waiting',awaiting:false,unread:0,assigned_to:2,assigned_name:'Tania',follow_at:iso(90),last:'y',last_at:iso(-100)}),
 T({id:8,name:'H Taken no reply',status:'open',awaiting:false,unread:0,assigned_to:1,assigned_name:'Rafi',last:'z',last_at:iso(-5)}),
 T({id:9,name:'I Idle AI',status:'open',awaiting:false,unread:0,last:'hi',last_dir:'out',last_at:iso(-9),channel:'web'}),
 T({id:10,name:'J Instagram idle',status:'open',awaiting:false,unread:0,last:'hi',last_at:iso(-9),channel:'instagram'})];
const done=[T({id:7,name:'G Done',status:'resolved',awaiting:false,unread:0,last:'thanks',last_at:iso(-300)})];
const A=(c,m)=>console.log((c?'PASS ':'FAIL ')+m);
const fsx=fs;fs.mkdirSync('shots',{recursive:true});
open.push(T({id:11,name:'K Reopened',status:'open',awaiting:true,person:true,reopened:true,queue:true,needs_human:true,waiting_since:iso(-50),last:'আবার সমস্যা হয়েছে, অর্ডার এখনো আসেনি',last_at:iso(-50),lcm:iso(-50),follow_note:'কুরিয়ার কল করে জানাব',follow_at:iso(-5)}));
(async()=>{const b=await chromium.launch();
for(const vp of [{width:1366,height:768,n:'desktop'},{width:390,height:844,n:'m390'}]){const tg='['+vp.n+'] ';
 const p=await b.newPage({viewport:{width:vp.width,height:vp.height},deviceScaleFactor:vp.n==='desktop'?1:2});const errs=[];p.on('pageerror',e=>errs.push(e.message));const calls=[];
 await p.route('**/admin/chat/threads**',r=>{const u=new URL(r.request().url());const f=u.searchParams.get('f');calls.push(f);r.fulfill({contentType:'application/json',body:JSON.stringify({follow:2,follow_due:1,ai_now:2,mine:3,queue:1,wait_cust:1,our_pending:2,overdue:2,reopened:1,me_id:1,threads:open,unread:3,order_requests:0,human:2,reports:1,ai_handled:1,svc:null,share:null})})});
 await p.route('**/follow-history',r=>r.fulfill({contentType:'application/json',body:JSON.stringify({ok:true,events:[{event:'cancelled',due:iso(-5),reason:'Customer wrote again',note:'কুরিয়ার কল করে জানাব',by:'Rafi',at:iso(-2)},{event:'failed',due:iso(-60),reason:'Send refused: customer window closed',note:null,by:null,at:iso(-59)},{event:'set',due:iso(-5),reason:'Set by Rafi',note:'কুরিয়ার কল করে জানাব',by:'Rafi',at:iso(-120)}]})}));
 await p.route('**/admin/**',r=>{const u=r.request().url();if(u.includes('/chat/threads')||u.includes('follow-history'))return r.fallback();r.fulfill({contentType:'application/json',body:'{}'})});
 await p.goto('http://stg.test/admin/chat').catch(()=>{});await p.setContent(html,{waitUntil:'domcontentloaded'});await p.waitForTimeout(700);
 await p.locator('#ibvw button[data-v=inbox]').click();await p.waitForTimeout(500);
 A(await p.evaluate(()=>['Waiting for Customer','Our Action Pending','Overdue','Reopened'].every(n=>[...document.querySelectorAll('#ibfb a[data-f]')].some(a=>a.textContent.includes(n)))),tg+'four new filters are shown');
 A(await p.evaluate(()=>document.querySelectorAll('#ibl .lg').length>0&&/Rafi|Tania/.test(document.querySelector('#ibl').textContent)&&/Question open/.test(document.querySelector('#ibl').textContent)&&/Next follow-up|Follow-up overdue/.test(document.querySelector('#ibl').textContent)),tg+'row shows owner, open question and next follow-up');
 A(await p.evaluate(()=>/Task: কুরিয়ার/.test(document.querySelector('#ibl').textContent)&&/Reopened/.test(document.querySelector('#ibl').textContent)),tg+'row shows the open task and Reopened');
 await p.screenshot({path:'shots/inbox_'+vp.n+'.png'});
 A(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),tg+'no sideways page scroll');
 await p.locator('#ibl .fhb').first().click();await p.waitForTimeout(250);
 A(await p.evaluate(()=>{var o=document.getElementById('chFh');return !!o&&/Cancelled/.test(o.textContent)&&/Customer wrote again/.test(o.textContent)&&/Failed/.test(o.textContent)&&/Planned for/.test(o.textContent)}),tg+'history shows planned time, result and cancel/fail reasons');
 await p.screenshot({path:'shots/history_'+vp.n+'.png'});
 A(await p.evaluate(()=>{var r=document.querySelector('#chFh .bx').getBoundingClientRect();return r.left>=0&&r.right<=innerWidth}),tg+'history panel fits the screen');
 await p.evaluate(()=>document.querySelector('#chFh .hd button').click());
 for(const k of ['waitcust','ourpending','overdue','reopened']){await p.evaluate(k=>{document.querySelector('#ibfb a[data-f='+k+']').click()},k);await p.waitForTimeout(250);}
 A(['waitcust','ourpending','overdue','reopened'].every(k=>calls.includes(k)),tg+'each new filter asks the server for its own list');
 await p.locator('#ibvw button[data-v=board]').click();await p.waitForTimeout(200);A(await p.evaluate(()=>document.querySelectorAll('#ibk .kc .lg').length>0),tg+'board cards show the same glance line');await p.screenshot({path:'shots/board_'+vp.n+'.png'});
 console.log('['+vp.n+'] errors',JSON.stringify(errs));}
await b.close()})();
