@extends('layout')@section('title','Messages')
@section('body')
<style>
.mbx{display:grid;grid-template-columns:340px 1fr;gap:14px;height:calc(100vh / var(--z,1) - 150px);min-height:480px}
.mbx .ls,.mbx .cv{background:#fff;border:1px solid var(--bd);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;min-height:0}
.mbx .ls .stk{flex:none;background:#fff;border-bottom:1px solid #FFE7D6;position:relative;z-index:1}
.fbar{background:#fff;border:1px solid #FDD9C2;border-radius:18px;box-shadow:0 8px 24px rgba(249,85,5,.06);padding:10px 12px;margin:0 0 12px;display:flex;flex-direction:column;gap:8px}
.fbar .fr{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.fbar .fr .sp{flex:1}
.fbar a,.fbar button.fa{display:inline-flex;align-items:center;gap:7px;height:38px;padding:0 15px;border-radius:19px;border:1px solid #E5E7EB;background:#fff;color:#374151;font-size:13px;font-weight:600;text-decoration:none;cursor:pointer;white-space:nowrap;box-sizing:border-box;box-shadow:0 2px 6px rgba(15,23,42,.05);transition:background .15s,box-shadow .15s,transform .1s;font-family:inherit}
.fbar a:hover,.fbar button.fa:hover{background:#FFF1E8;box-shadow:0 4px 10px rgba(15,23,42,.09)}
.fbar a svg,.fbar button.fa svg{width:19px;height:19px;flex:none}
.fbar a.on{background:linear-gradient(135deg,#FF7A1A,#F95505);border-color:#F95505;color:#fff;box-shadow:0 6px 14px rgba(240,82,0,.32)}.fbar a.on svg *{stroke:#fff}.fbar a.on svg .kp{fill:#fff}
.fbar .cn{min-width:20px;height:20px;line-height:20px;border-radius:10px;background:#B91C1C;color:#fff;font-size:11px;font-weight:700;text-align:center;padding:0 6px;box-sizing:border-box}
.fbar a.on .cn{background:#fff;color:#C2410C}
.fbar button.fa:disabled{opacity:.7;cursor:default}.fbar button.fa.ok{color:#166534;border-color:#BBF7D0;background:#DCFCE7}
.mbx .stk{border-bottom:0}
@media(max-width:900px){.fbar .fr{flex-wrap:wrap}.fbar a,.fbar button.fa{height:42px;padding:0 13px}.fbar .fr .sp{display:none}}
.mbx .st2{display:inline-flex;align-items:center;height:17px;line-height:17px;border-radius:9px;padding:0 8px;font-size:10px;font-weight:700}.mbx .st2.aw{background:#FFF1E8;color:#C2410C}.mbx .st2.rp{background:#DCFCE7;color:#166534}.mbx .st2.old{background:#F3F4F6;color:#6B7280}
.mbx .sq{padding:0 10px 9px}.mbx .sq input{height:34px;font-size:12px;border-radius:7px;padding:0 10px;width:100%;box-sizing:border-box}
.mbx .lt{flex:1;overflow:auto;padding:6px 6px 10px}
.mbx .sep{font-size:10.5px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#6B7280;padding:8px 8px 4px}.mbx .sep.u{color:#B91C1C}
.mbx .th{display:grid;grid-template-columns:34px 1fr;gap:0 10px;padding:9px 10px;margin:0 0 4px;border:1px solid #F1E9E2;border-radius:10px;cursor:pointer;background:#fff;transition:background .15s,border-color .15s;box-sizing:border-box}
.mbx .th:hover{background:#FFF1E8;border-color:#E7D5C7}
.mbx .th.un{background:#FFF1E8;border-color:#FAD3B5;box-shadow:inset 3px 0 0 #F95505}.mbx .th.un:hover{background:#FFF1E8;border-color:#F5B98C}
.mbx .th.on{background:#FFF1E8;border-color:#FDBA8C;box-shadow:inset 3px 0 0 #F95505}
.mbx .th.fl8{animation:mbfl 1.6s ease-out}@keyframes mbfl{from{background:#FFE3A8}}
.mbx .av{position:relative;width:34px;height:34px}.mbx .av .mcav{width:34px;height:34px;font-size:14px;background:#FFF1E8}.mbx .av .mcb{position:absolute;right:-4px;bottom:-4px;width:16px;height:16px;border-radius:5px;font-size:9px;border:1.5px solid #fff;box-sizing:content-box}
.mbx .bd{min-width:0}.mbx .l1,.mbx .l2,.mbx .l4{display:flex;align-items:center;gap:6px}
.mbx .nm{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:13px;font-weight:600;color:#0C161F}.mbx .th.un .nm{font-weight:700}
.mbx .tm{font-size:10.5px;color:#6B7280;font-weight:400;flex:none}.mbx .th.un .tm{color:#C2410C}
.mbx .lm{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:#6B7280;margin-top:1px}.mbx .th.un .lm{color:#0C161F;font-weight:600}
.mbx .ub{flex:none;min-width:20px;height:18px;line-height:18px;text-align:center;border-radius:9px;background:#B91C1C;color:#fff;font-size:10px;font-weight:700;padding:0 5px;box-sizing:border-box}
.mbx .l3{font-size:10.5px;font-weight:500;color:#6B7280;margin-top:2px}
.mbx .l4{margin-top:4px}.mbx .bg{display:inline-block;height:17px;line-height:17px;border-radius:9px;padding:0 8px;font-size:10px;font-weight:700}
.mbx .bg.new{background:#E6EFF9;color:#1D5FA8}.mbx .bg.open{background:#FFF1E8;color:#C2410C}.mbx .bg.waiting{background:#FEF3C7;color:#B45309}.mbx .bg.resolved{background:#DCFCE7;color:#166534}
.mbx .bg.ai{background:#E0F2FE;color:#075985}.mbx .bg.human{background:#F3F4F6;color:#4B5563}.mbx .bg.need{background:#FEE2E2;color:#B91C1C}
.mbx .emp{padding:40px 20px;text-align:center;color:#6B7280;font-size:13px}
#ibtop h1{font-size:19px;font-weight:700}#ibtop #ibu .ub{display:inline-block;min-width:20px;height:19px;line-height:19px;border-radius:10px;background:#B91C1C;color:#fff;font-size:11px;font-weight:700;padding:0 8px;margin-left:6px;box-sizing:border-box;vertical-align:middle}
@media(max-width:900px){.mbx{grid-template-columns:1fr;height:auto}.mbx .cv{height:78vh}.mbx .ls{max-height:75vh}.mbx.sel .ls{display:none}.mbx:not(.sel) .cv{display:none}.mbx.sel .cv{height:calc(100vh - 110px);height:calc(100dvh - 110px)}.mbx .th{min-height:64px}#ibback{min-height:44px}}
@media(prefers-reduced-motion:reduce){.mbx .th,.mbx .fl a{transition:none}.mbx .th.fl8{animation:none}}

/* ===== premium inbox list ===== */
.mbx{grid-template-columns:330px 1fr;gap:12px}
.mbx .ls,.mbx .cv{border-radius:12px;border-color:#EFE7E0}
.mbx .stk .tp{padding:10px 10px 0}
#iball{display:inline-flex;align-items:center;gap:6px;height:30px;padding:0 13px;border-radius:999px;border:0;background:linear-gradient(135deg,#FF7A1A,#F95505);color:#fff;font-size:12px;font-weight:700;cursor:pointer;box-shadow:0 3px 8px rgba(240,82,0,.25)}
.mbx .sq input{height:36px;border-radius:8px;border:1px solid #E5E7EB;font-size:12.5px;background:#fff}
.mbx .sep{display:flex;align-items:center;gap:8px;font-size:12.5px;font-weight:600;letter-spacing:0;text-transform:none;color:#0C161F;padding:10px 8px 5px}.mbx .sep.u{color:#0C161F}.mbx .sep b{color:#F95505;font-weight:700;margin-left:auto}
.mbx .sep.u::before{content:"";width:8px;height:8px;border-radius:50%;background:#F95505;flex:none}
.mbx .th{padding:9px 10px;margin:0 0 5px;border-radius:10px;border-color:#F1E9E2;gap:0 10px}
.mbx .th.un{background:#fff;border-color:#F1E9E2;box-shadow:inset 3px 0 0 #F95505}.mbx .th.un:hover{background:#FFF1E8}
.mbx .th.on{background:#FFF1E8;border-color:#FDBA8C;box-shadow:inset 3px 0 0 #F95505}
.mbx .nm{font-size:13.5px;font-weight:600}.mbx .th.un .nm{font-weight:700}
.mbx .lm{font-size:11.5px;color:#6B7280}.mbx .th.un .lm{color:#0C161F;font-weight:600}
.mbx .l3{font-size:11px;color:#6B7280;margin-top:3px}.srcb{display:inline-block;max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:bottom;padding:0 6px;border-radius:6px;font-size:10px;font-weight:600;background:#E6EFF9;color:#5B3FA6}.srcb.s-whatsapp{background:#DCFCE7;color:#166534}.srcb.s-facebook{background:#E6EFF9;color:#1D5FA8}.srcb.s-instagram{background:#FCE7F3;color:#9D174D}
.mbx .l4{flex-wrap:wrap;gap:4px;margin-top:5px}
.mbx .bg,.mbx .st2{height:18px;line-height:18px;padding:0 8px;font-size:10.5px;font-weight:600}
.mbx .st2.aw{background:#FFF1E8;border:1px solid #FDBA8C;color:#C2410C;line-height:16px}
.mbx .bg.open,.mbx .bg.new,.mbx .bg.waiting{background:#FFF1E8;color:#C2410C}.mbx .bg.ai{background:#EAF4FF;color:#1E5FA8}.mbx .bg.human{background:#F3F4F6;color:#4B5563}
.mbx .ub{min-width:20px;height:20px;line-height:20px;border-radius:50%;padding:0;font-size:11px}
.mbx .av .mcb.ico{background:#fff!important;border-radius:50%;width:15px;height:15px;padding:0;right:-3px;bottom:-3px}
.mbx .cv .mc .ms{padding:14px 18px}
@media(max-width:900px){.mbx{grid-template-columns:1fr}}
/* inbox v3 (28 Nov 2026): glance line, new filters, follow-up history. Works at 390px: the line wraps, nothing scrolls sideways. */
.lg{display:flex;flex-wrap:wrap;gap:4px;margin:3px 0 1px;font-size:11px;line-height:1.3}.gl{padding:1px 7px;border-radius:999px;background:#F3F4F6;color:#374151;border:1px solid #E5E7EB;max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.gl.o{background:#EEF4FF;border-color:#C7D7FE;color:#1E3A8A}.gl.k,.gl.u{background:#FFFAEB;border-color:#FEDF89;color:#93370D}.gl.r{background:#FEF3F2;border-color:#F6C4C0;color:#B42318}.gl.t{background:#F9F5FF;border-color:#E9D7FE;color:#53389E}.gl.w{background:#ECFDF3;border-color:#ABEFC6;color:#067647}.fhb{border:1px solid #D0D5DD;background:#fff;border-radius:999px;font-size:11px;padding:1px 8px;cursor:pointer;color:#344054}
#chFh{position:fixed;inset:0;background:rgba(12,22,31,.45);z-index:99999;display:flex;align-items:center;justify-content:center;padding:12px}#chFh .bx{background:#fff;border-radius:12px;max-width:520px;width:100%;max-height:80vh;display:flex;flex-direction:column;box-shadow:0 10px 30px rgba(0,0,0,.2)}#chFh .hd{display:flex;justify-content:space-between;align-items:center;padding:10px 14px;border-bottom:1px solid #E5E7EB;font-weight:700}#chFh .hd button{border:0;background:none;font-size:22px;cursor:pointer;min-width:40px;min-height:40px}#chFh .bd{overflow:auto;padding:8px 14px}#chFh .ci{padding:7px 0;border-bottom:1px solid #F2F4F7;font-size:13px}#chFh .ci .t{display:flex;gap:8px;flex-wrap:wrap;align-items:center}#chFh .ci small{display:block;color:#475467;margin-top:2px;word-break:break-word}#chFh .nt{color:#667085;padding:10px 0}#chFh .fr2.bad{color:#B42318}#chFh .fr2.ok{color:#067647}
@media(max-width:430px){.lg{gap:3px}.fhb{min-height:32px}}
@media(max-width:900px){#ibtop{gap:8px}#ibtop>div:first-child{flex:1 1 100%;min-width:0}#ibtop>div:first-child>span:not(#ibu){display:none}#ibtop .ibvw{flex:1 1 100%}#ibtop .ibvw button{flex:1}#ibtop .ibtl{flex:1 1 100%}#ibtop h1{display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;height:auto!important;min-height:0!important;max-width:100%}#ibtop #ibu{display:flex;flex-wrap:wrap;gap:6px;flex:1 1 100%;max-width:100%}}
#ibback{display:none}@media(max-width:900px){body.ibsel #ibback{display:inline-block}}
@if(request()->boolean('embed'))
.mbx{display:block;height:calc(100vh / var(--z,1) - 20px);min-height:0}.mbx .ls,.mbx .cv{height:100%}.mbx .cv{display:none}
.mbx.sel .ls{display:none}.mbx.sel .cv{display:flex}body.ibsel .mbx{height:calc(100vh / var(--z,1) - 62px)}
#ibtop,#ibsum,#ibk{display:none!important}#ibback{margin:0 0 6px;padding:6px 12px;border-radius:9px;border:1.5px solid #0C161F;background:#fff;color:#0C161F;font-weight:700;font-size:12.5px;cursor:pointer}
@endif
/* Owner request 11 Nov 2026: Bornomala for Bangla (self-hosted), calmer weights, one readable size scale across list, chat and banners */
@font-face{font-family:'Bornomala';src:url('/fonts/Bornomala-Regular.ttf') format('truetype');font-weight:400 500;font-style:normal;font-display:swap;unicode-range:U+0980-09FF,U+200C-200D,U+0964-0965}
@font-face{font-family:'Bornomala';src:url('/fonts/Bornomala-Bold.ttf') format('truetype');font-weight:600 800;font-style:normal;font-display:swap;unicode-range:U+0980-09FF,U+200C-200D,U+0964-0965}
@font-face{font-family:'Inter Chat';src:url('/fonts/InterChat-Regular.woff2?v=2') format('woff2');font-weight:400;font-style:normal;font-display:swap}
@font-face{font-family:'Inter Chat';src:url('/fonts/InterChat-Medium.woff2?v=2') format('woff2');font-weight:500;font-style:normal;font-display:swap}
@font-face{font-family:'Inter Chat';src:url('/fonts/InterChat-SemiBold.woff2?v=2') format('woff2');font-weight:600;font-style:normal;font-display:swap}
@font-face{font-family:'Inter Chat';src:url('/fonts/InterChat-Bold.woff2?v=2') format('woff2');font-weight:700;font-style:normal;font-display:swap}
.mbx,.mbx *,.mbx .mc textarea,.mbx .mc input,.mbx .mc button,.mbx .mc select{font-family:'Bornomala','Inter Chat',Inter,'Segoe UI',system-ui,Arial,sans-serif}
.mbx .mc .b{font-size:16px;line-height:1.65;padding:9px 14px;max-width:78%;font-weight:400}
.mbx .mc .b small{font-size:11.5px}
.mbx .mc .cm textarea,.mbx .mc .cm input[type=text]{font-size:16px}
.mbx .nm{font-size:16px;font-weight:400}.mbx .th.un .nm{font-weight:700}
.mbx .lm{font-size:14.5px;line-height:1.5;font-weight:400}.mbx .th.un .lm{font-weight:400;color:#0C161F}
.mbx .tm{font-size:12.5px}.mbx .l3{font-size:12.5px}.mbx .sep{font-size:14.5px;font-weight:700}
.mbx .bg,.mbx .st2{font-size:12px;height:21px;line-height:21px;font-weight:700}.mbx .sq input{font-size:14.5px;height:40px}.mbx .ub{font-size:12px}
.mbx .mc .hd .r1 b{font-size:16px;font-weight:700}.mbx .mc .hd .r1 small{font-size:12.5px}
.mbx .mc .lk,.mbx .mc .aw,.mbx .mc .rp,.mbx .mc .hd select{font-size:13px}
.mbx .mc .cb summary{font-size:14px}.mbx .mc .cb .ch{font-size:12.5px}
.mbx .mc .cm .tb .tg,.mbx .mc .cm .tb .qrw select{font-size:13.5px}
.mbx .mc .hb{font-size:14.5px!important;line-height:1.55!important}.mbx .mc .sumb{font-size:14px!important;line-height:1.55!important}.mbx .mc .sumb b{font-size:11px!important}.mbx .mc .sumb:not(.x){max-height:44px;box-sizing:content-box}
/* Owner request 10 Nov 2026 (desktop): the Messages page is ONE fixed screen - no page up/down scrolling; only the conversation list and the open chat scroll inside their own panels. Fits the viewport at any zoom. */
@media(min-width:901px){
html,body{height:calc(100vh / var(--z,1));overflow:hidden!important}
body{min-height:0!important}
main{height:calc(100vh / var(--z,1));overflow:hidden;display:flex;flex-direction:column;padding-top:12px!important;padding-bottom:10px!important}
#ibtop{margin-bottom:6px!important}#ibtop h1{font-size:20px}#ibtop span[style]{display:none}
.mbx{flex:1;min-height:0!important;height:auto!important}
.mbx .ls{max-height:none;height:100%;min-height:0;overflow:auto}
.mbx .cv{height:100%!important;min-height:0}
.kbd{flex:1;min-height:0!important;height:auto!important}.ibsum{flex:none;margin-bottom:8px}.ibsum button{padding:6px 12px}.ibsum b{font-size:19px}
}
.mbx .sep.p{color:#7A271A;background:#FEF3F2;border-top:1px solid #F6C4C0;border-bottom:1px solid #F6C4C0;padding:8px 10px;margin:0 0 4px}.mbx .sep.p::before{content:"";width:8px;height:8px;border-radius:50%;background:#D92D20;flex:none}.mbx .sep.p b{color:#B42318}
.mbx .sep.a{color:#1E3A8A;background:#EEF4FF;border-top:1px solid #C7D7FE;border-bottom:1px solid #C7D7FE;padding:8px 10px;margin:8px 0 4px}.mbx .sep.a::before{content:"";width:8px;height:8px;border-radius:50%;background:#1D4ED8;flex:none}.mbx .sep.a b{color:#1D4ED8}
.mbx .sep small{font-weight:500;color:inherit;opacity:.8;margin-left:auto}.mbx .sep small+b{margin-left:8px}
.mbx .th.cp{padding-top:7px;padding-bottom:7px}.mbx .th.cp .l3,.mbx .th.cp .l4{display:none}.mbx .th.cp .nm{font-weight:600}
.mbx .bg.tp{background:#FFF7ED;color:#9A3412}.mbx .bg.md{background:#FDF2FA;color:#9D174D}
.mbx .slb{display:flex;align-items:center;gap:8px;margin-top:5px}.mbx .slb i{flex:1;height:4px;border-radius:99px;background:#D92D20;display:block}.mbx .slb span{font-size:11px;font-weight:700;color:#B42318;white-space:nowrap}
#ibu{display:inline-flex;gap:8px;flex-wrap:wrap;vertical-align:middle;margin-left:8px;font-size:12.5px;font-weight:600}
#ibu .k{display:inline-flex;align-items:center;gap:6px;border-radius:9px;padding:4px 10px;border:1px solid}#ibu .k b{font-size:15px}
/* ===== Inbox v2 skin, version C (14 Nov 2026): calm neutral frame, flat filters, customer panel on the right. Text sizes from the 11 Nov request are kept. ===== */
.fbar{border:1px solid #E5E7EB;border-radius:12px;box-shadow:none;padding:8px 10px;gap:6px;margin-bottom:8px}.fbar .fr{gap:6px}
.fbar a,.fbar button.fa{height:32px!important;padding:0 11px;border-radius:8px;box-shadow:none;font-size:12.5px;border-color:#E5E7EB;color:#344054}
.fbar a svg,.fbar button.fa svg{width:16px;height:16px}.fbar a:hover,.fbar button.fa:hover{background:#F9FAFB;box-shadow:none}
.fbar a.on{background:#0B1B33;border-color:#0B1B33;color:#fff;box-shadow:none}.fbar .cn{min-width:18px;height:18px;line-height:18px;font-size:10.5px;background:#B42318}
.mbx{gap:10px}.mbx .ls,.mbx .cv{border-color:#E5E7EB}
#iball{background:#fff;color:#0B1B33;border:1px solid #D0D5DD;box-shadow:none;border-radius:8px;font-weight:600}
.mbx .sq input{border-color:#D0D5DD;border-radius:8px}
.mbx .th{border-color:#EEF0F3}.mbx .th:hover{background:#F9FAFB;border-color:#E5E7EB}
.mbx .th.un{border-color:#EEF0F3;box-shadow:inset 3px 0 0 #D92D20}.mbx .th.un:hover{background:#F9FAFB}.mbx .th.cp.un{box-shadow:inset 3px 0 0 #1D4ED8}
.mbx .th.on,.mbx .th.on:hover{background:#FFF7ED;border-color:#FDBA8C;box-shadow:inset 3px 0 0 #F26B1D}
.mbx .av .mcav{background:#F2F4F7;color:#0B1B33}
.mbx .mc .hd{border-bottom-color:#E5E7EB;padding:10px 14px}.mbx .mc .hd .r2 .lk,.mbx .mc .hd .r2 select{border-color:#E5E7EB;border-radius:8px}
.mbx .mc .ms{background:#F9FAFB}.mbx .mc .b.in{border-color:#E5E7EB}.mbx .mc .b.out{background:#FFF1E8}.mbx .mc .cm{border-top-color:#E5E7EB}
@media(min-width:901px){.mbx .cv .mc .hd .r2{flex-wrap:wrap;overflow:visible}}
/* keep the conversation itself the biggest part of the screen: compact header buttons, capped hand-off note, slimmer reply tools */
.mbx .mc .hd{gap:6px;padding:8px 12px}.mbx .mc .hd .r2{gap:5px}.mbx .mc .hd .r2 .lk,.mbx .mc .hd .r2 .aw,.mbx .mc .hd .r2 .rp,.mbx .mc .hd .r2 select{height:28px;padding:0 9px;font-size:12.5px}
.mbx .mc .hb{max-height:60px;overflow:auto}
.mbx .mc .cm{padding:8px 10px;gap:6px}.mbx .mc .cm .tb .tg,.mbx .mc .cm .tb .qrw select,.mbx .mc .cm .ax .tg{height:30px;padding:0 9px}.mbx .mc .cm .tb .qrw select{padding-left:28px}.mbx .mc .ms{min-height:180px} /* nothing hides off to the side: the action buttons wrap */
@media(min-width:1280px){
.mbx{grid-template-columns:320px minmax(0,1fr)}
.mbx .cv .mc{display:grid;grid-template-columns:minmax(0,1fr) 300px;grid-template-rows:auto minmax(0,1fr) auto}
.mbx .cv .mc>.mcbd{display:none}
.mbx .cv .mc>.hd{grid-column:1;grid-row:1;min-width:0}.mbx .cv .mc>.ms{grid-column:1;grid-row:2;min-height:0}.mbx .cv .mc>.cm{grid-column:1;grid-row:3;min-width:0}
.mbx .cv .mc #hdt{display:none}
.mbx .cv .mc>details.cb{grid-column:2;grid-row:1/4;align-self:stretch;height:100%;box-sizing:border-box;max-height:none!important;border-bottom:0;border-left:1px solid #E5E7EB;background:#F9FAFB;padding:12px;overflow:auto;min-width:0}
.mbx .cv .mc>details.cb>summary{list-style:none;pointer-events:none;font-size:11.5px;letter-spacing:.04em;text-transform:uppercase;color:#475467;margin-bottom:6px}
.mbx .cv .mc>details.cb>summary::-webkit-details-marker{display:none}
.mbx .cv .mc>details.cb .chips{gap:5px}.mbx .cv .mc>details.cb .ch{height:26px;padding:0 9px;border-color:#E5E7EB;border-radius:8px;white-space:normal}
.mbx .cv .mc>details.cb .cur{flex-wrap:wrap;background:#fff;border-color:#E5E7EB}
.mbx .cv .mc>details.cb table.ot{border:0;display:block}.mbx .cv .mc>details.cb table.ot thead{display:none}.mbx .cv .mc>details.cb table.ot tbody{display:block}
.mbx .cv .mc>details.cb table.ot tr{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:3px 8px;background:#fff;border:1px solid #E5E7EB;border-radius:9px;padding:7px 9px;margin-bottom:6px}
.mbx .cv .mc>details.cb table.ot td{padding:0;border:0}.mbx .cv .mc>details.cb table.ot td.ac{grid-column:1/-1;margin-top:3px;flex-wrap:wrap}
}
/* short laptop screens (e.g. 1366x768): narrower side columns so buttons fit on one row, one-line hand-off note and summary (click to expand), shorter typing box. The page itself stays one fixed screen (10 Nov rule). */
@media(min-width:1280px) and (max-height:860px){
.mbx{grid-template-columns:270px minmax(0,1fr)}.mbx .cv .mc{grid-template-columns:minmax(0,1fr) 250px}
#ibtop{margin-bottom:6px!important}#ibtop>div>span{display:none}
.mbx .mc .hd{gap:4px;padding:6px 10px}.mbx .mc .hb{max-height:34px}.mbx .mc .sumb:not(.x){max-height:22px}.mbx .mc .sumb{margin-top:0!important}
.mbx .mc .cm{padding:6px 10px;gap:4px}.mbx .mc .cm .sd textarea{height:46px;min-height:46px}.mbx .mc .cm .sd button{height:40px!important}
}
/* staff reply share bar: one line, only staff who replied in the period */
#ibsh{display:flex;align-items:center;gap:10px;min-width:0;box-sizing:border-box}
@media(min-width:901px){.fbar{display:grid!important;grid-template-columns:auto minmax(0,1fr);align-items:center;column-gap:14px}.fbar #ibf2{grid-column:1/-1}} /* the bar sits in the free space beside the channel buttons, so it adds no height */
#ibsh .t{font-size:12px;font-weight:700;color:#475467;white-space:nowrap}#ibsh .br{flex:1;min-width:0;height:24px;display:flex;border-radius:7px;overflow:hidden;border:1px solid #E5E7EB}
#ibsh .sg{min-width:max-content;display:flex;align-items:center;padding:0 9px;color:#fff;font-size:12px;font-weight:700;white-space:nowrap;background:#667085;border-right:1px solid #fff;box-sizing:border-box}#ibsh .sg:last-child{border-right:0}
#ibsh .rt{flex:none;font-size:12px;font-weight:600;color:#475467;white-space:nowrap;border:1px solid #E5E7EB;border-radius:7px;padding:2px 8px;order:5}#ibsh .rt b{color:#0B1B33}#ibsh .pd{order:6}
#ibsh .t i{font-style:normal}#ibsh .t .ts{display:none}@media(max-width:1600px){#ibsh .t .tl{display:none}#ibsh .t .ts{display:inline}}#ibsh .br.cmp .sg{padding:0 5px;font-size:11.5px}#ibsh .sg.mr{flex:0 0 auto!important;background:#98A2B3;color:#0B1B33;cursor:help}
#ibsh .sg.s0{background:#F26B1D}#ibsh .sg.s1{background:#0B1B33}#ibsh .sg.s2{background:#475467}
#ibsh .pd{display:flex;border:1px solid #E5E7EB;border-radius:7px;overflow:hidden;flex:none}#ibsh .pd button{border:0;background:#fff;color:#344054;font-size:12px;font-weight:600;padding:4px 9px;cursor:pointer;font-family:inherit}#ibsh .pd button.on{background:#0B1B33;color:#fff}
#ibsh .no{flex:1;font-size:12px;color:#6B7280}
@media(max-width:900px){#ibsh{display:none!important}}
/* very short laptop screens (1366x768 with browser bars is about 650px tall): everything stays visible, only smaller, so the conversation keeps 200px or more */
@media(min-width:1280px) and (max-height:760px){
main{padding-top:6px!important;padding-bottom:6px!important}
#ibtop{margin-bottom:4px!important}#ibtop h1{font-size:17px!important;line-height:1.2}#ibu .k{padding:1px 8px}#ibu .k b{font-size:13px}
.fbar{padding:5px 8px!important;gap:4px!important;margin-bottom:6px!important}.fbar .fr{gap:4px}.fbar a,.fbar button.fa{height:27px!important;padding:0 8px!important;font-size:12px!important}.fbar a svg,.fbar button.fa svg{width:14px;height:14px}.fbar #ibf2 a svg{display:none}
#ibsh .br{height:22px}#ibsh .pd button{padding:2px 8px}
.mbx .mc .hd{gap:3px!important;padding:5px 10px!important}.mbx .mc .hd .r2{gap:4px!important}.mbx .mc .hd .r2 .lk,.mbx .mc .hd .r2 .aw,.mbx .mc .hd .r2 .rp,.mbx .mc .hd .r2 select{height:25px!important;min-height:0!important;padding:0 7px!important;font-size:12px!important}
.mbx .mc .hb{max-height:27px!important;padding-top:2px!important;padding-bottom:2px!important}.mbx .mc .sumb:not(.x){max-height:20px!important}.mbx .mc .sumb{padding-top:3px!important;padding-bottom:3px!important}
.mbx .mc .cm{padding:5px 8px!important;gap:4px!important}.mbx .mc .cm .tb,.mbx .mc .cm .ax{gap:4px!important}.mbx .mc .cm .tb .tg,.mbx .mc .cm .tb .qrw select,.mbx .mc .cm .ax .tg{height:27px!important;min-height:0!important;padding:0 7px!important;font-size:12px!important}.mbx .mc .cm .tb .qrw select{padding-left:26px!important}.mbx .mc .cm .ax .axt{height:27px!important;min-height:0!important}.mbx .mc .cm .ax .axt>*{height:25px!important;min-height:0!important;padding-top:0!important;padding-bottom:0!important;font-size:12px!important}
.mbx .mc .cm .sd textarea{height:40px!important;min-height:40px!important}.mbx .mc .cm .sd button{height:38px!important}
}
#ibu .k.p{background:#FEF3F2;border-color:#F6C4C0;color:#7A271A}#ibu .k.p b{color:#B42318}#ibu .k.a{background:#EEF4FF;border-color:#C7D7FE;color:#1E3A8A}#ibu .k.a b{color:#1D4ED8}#ibu .k.o{background:#fff;border-color:#E5E7EB;color:#4B5563}#ibu .k.o b{color:#B42318;font-size:12.5px}

/* ===== Messenger dashboard v2 (owner 27 Nov 2026): light minimal look, summary cards, Kanban board, follow-up. Layout and colour only; the list, the chat and every rule behind them are unchanged. =====
   Colour meaning, one per job: orange = needs a staff reply, red = late / complaint / follow-up overdue, amber = caution, blue = AI, green = done. */
.fbar{border:1px solid #E5E7EB;border-radius:12px;box-shadow:none;padding:8px 10px}
.fbar a,.fbar button.fa{height:34px;padding:0 12px;border-radius:17px;box-shadow:none;font-weight:500}
.fbar a.on{background:#F95505;border-color:#F95505;box-shadow:none}
.fbar button.fa.mo{border-color:#F95505;color:#C2410C}.fbar button.fa .cn{margin-left:2px}.fbar #ibf2{padding-top:8px;border-top:1px dashed #E5E7EB}
@media(max-width:900px){.fbar #ibf1{flex-wrap:nowrap;overflow-x:auto;padding-bottom:2px}.fbar #ibf1>*{flex:none}}
#iball{background:#F95505;box-shadow:none}
.mbx .ls,.mbx .cv{border-color:#E5E7EB}
.ibvw{display:inline-flex;background:#EEF0F3;border-radius:9px;padding:3px;gap:2px}
.ibvw button{border:0;background:transparent;padding:6px 14px;border-radius:7px;font-weight:600;font-size:13px;color:#6B7280;cursor:pointer;font-family:inherit}
.ibvw button.on{background:#fff;color:#0B1B33;box-shadow:0 1px 2px rgba(11,27,51,.12)}
/* owner 29 Nov 2026: the staff-share line lives in the header, in one row with the title, status chips, Update, Sound and the view switch. Every control in it is 32px high with the same corner and border. */
#ibtop{gap:8px 10px!important}
#ibtop #ibsh{display:flex;align-items:center;gap:8px;flex:0 1 auto;min-width:0;justify-content:flex-end}
#ibtop #ibsh[hidden]{display:none}
#ibtop #ibu .k,#ibtop #ibsh .rt,#ibtop #ibsh .pd,#ibtop #ibsh .br,#ibtop .ibtl button,#ibtop .ibvw{height:32px!important;box-sizing:border-box;border-radius:8px}
#ibtop #ibsh .t{font-size:12.5px}
#ibtop #ibsh .br{flex:0 1 280px!important;align-items:stretch}
#ibtop #ibsh .sg{font-size:12px}
#ibtop #ibsh .rt{display:inline-flex;align-items:center;padding:0 10px;font-size:12.5px;order:5}
#ibtop #ibsh .pd{align-items:stretch}#ibtop #ibsh .pd button{height:100%;padding:0 11px;font-size:12.5px}
#ibtop .ibvw button{height:26px}
.fbar{display:flex!important;flex-direction:column}
@media(max-width:900px){#ibsh{display:none!important}}
.fbar #ibf1{overflow:visible!important;flex-wrap:wrap!important;justify-content:flex-start!important}.fbar #ibf2{display:none!important}.fm{position:relative}.fm .fmb i{font-style:normal;font-size:10px;opacity:.7}.fmenu{position:absolute;top:44px;left:0;z-index:30;min-width:210px;background:#fff;border:1px solid #E5E7EB;border-radius:12px;box-shadow:0 12px 30px rgba(15,23,42,.14);padding:6px;display:flex;flex-direction:column;gap:2px}.fmenu[hidden]{display:none}.fmenu.fmr{left:auto;right:0}.fbar .fmenu a{height:34px;border:0;border-radius:8px;justify-content:space-between;width:100%;box-sizing:border-box}.ibsum{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:10px;background:linear-gradient(100deg,#FFE9DC,#EEF2FF 55%,#E6F6EE);padding:10px;border-radius:14px;margin:0 0 12px}
.ibsum button{all:unset;box-sizing:border-box;cursor:pointer;background:rgba(255,255,255,.62);-webkit-backdrop-filter:blur(10px);backdrop-filter:blur(10px);border:1px solid rgba(255,255,255,.9);border-radius:10px;padding:8px 12px;min-width:0;box-shadow:0 1px 3px rgba(11,27,51,.06);font-family:inherit}
.ibsum button:hover{background:rgba(255,255,255,.85)}.ibsum button.on{background:#fff;border-color:#F95505;box-shadow:0 0 0 1px #F95505}.ibsum button:focus-visible{outline:2px solid #F95505;outline-offset:1px}
.ibsum small{display:block;color:#4B5563;font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.ibsum b{font-size:21px;font-weight:700;line-height:1.2;color:#0B1B33}
.ibsum .w b{color:#C2410C}.ibsum .r b{color:#B42318}.ibsum .b b{color:#1D4ED8}
.mbx .bg.fu{background:#FEF0C7;color:#B54708}.mbx .bg.fud{background:#FEE4E2;color:#B42318}
.kbd{display:grid;grid-template-columns:repeat(6,minmax(205px,1fr));gap:10px;overflow-x:auto;height:calc(100vh / var(--z,1) - 250px);min-height:420px;padding-bottom:4px;scroll-snap-type:x proximity}
/* the board has display:grid, which would otherwise beat the hidden attribute and leave an invisible board taking half the screen in Inbox view */
.kbd[hidden],.fbar .fr[hidden]{display:none!important}
.kbd .kcol{background:#EEF0F3;border-radius:12px;display:flex;flex-direction:column;min-height:0;scroll-snap-align:start}
.kbd .kch{padding:10px 12px;display:flex;justify-content:space-between;align-items:center;gap:6px;font-weight:600;font-size:13.5px;color:#0B1B33}
.kbd .kch small{display:block;font-weight:400;font-size:11px;color:#6B7280}
.kbd .kch em{font-style:normal;font-size:12px;background:#fff;border-radius:999px;padding:0 8px;color:#6B7280}
.kbd .kcb{flex:1;overflow-y:auto;padding:0 8px 8px;display:flex;flex-direction:column;gap:8px;min-height:60px}
.rcv{margin-left:auto;border:1px solid #E5530A;background:#E5530A;color:#fff;border-radius:6px;padding:2px 10px;font-size:11px;font-weight:600;cursor:pointer;line-height:1.5}.rcv:hover{background:#C84608}.rcv:disabled{opacity:.55;cursor:default}.kbd .kc .rcv{margin-left:0}
.kbd .kc{background:#fff;border:1px solid #E5E7EB;border-left:3px solid #CBD5E1;border-radius:10px;padding:9px 10px;cursor:pointer;display:flex;flex-direction:column;gap:5px;font-size:13px}
.kbd .kc:hover{box-shadow:0 3px 10px rgba(11,27,51,.08)}.kbd .kc:focus-visible{outline:2px solid #F95505}
.kbd .kc.w{border-left-color:#F95505}.kbd .kc.l{border-left-color:#B42318}.kbd .kc.b{border-left-color:#3B82F6}.kbd .kc.g{border-left-color:#22C55E}
.kbd .kr{display:flex;justify-content:space-between;gap:8px;align-items:center;min-width:0}
.kbd .kn{font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#0C161F}
.kbd .ks{color:#6B7280;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.45}
.kbd .kt{display:flex;gap:4px;flex-wrap:wrap}
.kbd .tg{font-size:11px;font-weight:600;border-radius:5px;padding:1px 6px;background:#EEF0F3;color:#374151;white-space:nowrap}
.kbd .tg.a{background:#FFF1E8;color:#C2410C}.kbd .tg.r{background:#FEE4E2;color:#B42318}.kbd .tg.y{background:#FEF0C7;color:#B54708}.kbd .tg.b{background:#E0EAFF;color:#1D4ED8}.kbd .tg.g{background:#DCFCE7;color:#15803D}
.kbd .km{font-size:11px;color:#6B7280;white-space:nowrap}
.kbd .kno{color:#6B7280;font-size:12px;text-align:center;padding:14px 6px}
@media(max-width:900px){.ibsum{display:flex;overflow-x:auto;padding:8px}.ibsum button{flex:0 0 132px}.kbd{grid-template-columns:repeat(6,82vw);height:calc(100dvh - 230px)}body.ibsel .ibsum,body.ibsel #ibfb{display:none}}

/* ===== Header and filter bar tidy-up (owner 27 Nov 2026): one straight header line, every button the same height, nothing scattered left and right ===== */
#ibtop{display:flex!important;flex-wrap:wrap!important;align-items:center!important;gap:8px 10px!important;margin-bottom:8px!important}
#ibtop>div:first-child{display:flex;align-items:center;min-width:0}
#ibtop h1{margin:0!important;display:flex;align-items:center;flex-wrap:wrap;gap:6px 8px;line-height:32px!important}
/* the admin layout draws every page title as a grey bar; here the title sits in a toolbar with the status chips, so the bar is removed */
#ibtop h1{background:transparent!important;border:0!important;padding:0!important;border-radius:0!important;box-shadow:none!important;height:32px}
#ibu{margin-left:0!important;align-items:center}
#ibu .k{height:28px;padding:0 10px!important;border-radius:8px;white-space:nowrap}
.ibtl{display:flex;align-items:center;gap:6px}
.ibtl button{display:inline-flex;align-items:center;gap:6px;height:32px;padding:0 12px;border:1px solid #E5E7EB;border-radius:8px;background:#fff;color:#344054;font-size:12.5px;font-weight:600;font-family:inherit;cursor:pointer;white-space:nowrap;transition:background .15s}
.ibtl button:hover{background:#F9FAFB}.ibtl button:disabled{opacity:.7;cursor:default}.ibtl button.ok{color:#166534;border-color:#BBF7D0;background:#DCFCE7}
.ibvw{height:32px;align-items:center;box-sizing:border-box}.ibvw button{height:26px;padding:0 14px;white-space:nowrap}
.fbar{padding:8px 10px!important;row-gap:8px!important}
.fbar .fr{gap:6px!important;align-items:center}
.fbar a,.fbar button.fa{height:30px!important;padding:0 11px!important;border-radius:8px!important;font-size:12.5px!important;font-weight:500;transition:background .15s,border-color .15s}
.fbar #ibf2{padding-top:8px;border-top:1px solid #F1F2F4}
.fbar #ibf2 .vsep{width:1px;height:18px;background:#E5E7EB;margin:0 4px;flex:none}
.fbar .fr{flex-wrap:nowrap!important;overflow-x:auto;scrollbar-width:none;-ms-overflow-style:none}.fbar .fr::-webkit-scrollbar{display:none}.fbar .fr>*{flex:none}
@media(min-width:901px) and (max-width:1819px){.fbar #ibsh{grid-column:1/-1;order:3;overflow-x:auto}}.fbar #ibf1,.fbar #ibf2{min-width:0}.fbar #ibf2[hidden]{display:flex!important}
#ibsh{justify-content:flex-end}#ibsh .br{flex:0 1 260px!important}
@media(max-width:900px){.ibtl{order:3}#ibsh{justify-content:flex-start}}
@media(prefers-reduced-motion:reduce){.fbar a,.fbar button.fa,.ibtl button{transition:none}}

/* ===== Chat panel tidy-up on the Messages page (owner 27 Nov 2026): one identity line, one toolbar line, slim notices, one tools line above the reply box, an even customer panel.
   Layout only (CSS): every control, id and handler of the chat widget is unchanged, and the pop-up chat drawer on other pages keeps its own look. ===== */
@media(min-width:901px){
.mbx .mc #mh{display:flex!important;flex-direction:row!important;flex-wrap:wrap;align-items:center;gap:6px;padding:10px 12px!important;border-bottom:1px solid #E5E7EB;background:#fff}
.mbx .mc #mh>*{order:8;flex:0 0 100%;margin:0!important;box-sizing:border-box}
.mbx .mc #mh>.r1,.mbx .mc #mh>.r2{display:contents!important}
.mbx .mc #mh::before{content:"";order:2;flex:0 0 100%;height:0}
/* line 1: who the customer is, and the two waiting chips on the right */
.mbx .mc #mh .r1>*{order:1}
.mbx .mc #mh .r1>.mcav{flex:none;width:36px;height:36px;font-size:14px}
.mbx .mc #mh .r1>div{flex:1 1 220px!important;min-width:0;line-height:1.3}
.mbx .mc #mh .r1>div b{font-size:15px!important;font-weight:600}
.mbx .mc #mh .r1>div small{display:block;font-size:12.5px!important;color:#6B7280;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mbx .mc #mh .r1>div small b{display:inline!important;font-size:12.5px!important;font-weight:600}
.mbx .mc #mh .r2>.msla,.mbx .mc #mh .r2>.aw,.mbx .mc #mh .r2>.rp,.mbx .mc #mh .r2>.clsd,.mbx .mc #mh .r2>.fuc{order:1;flex:none;height:26px!important;line-height:24px!important;padding:0 10px!important;border-radius:13px!important;font-size:12px!important;font-weight:600;white-space:nowrap;display:inline-flex;align-items:center}
/* line 2: the toolbar. Every control is the same height; Close chat sits at the right end */
.mbx .mc #mh .r2>*{order:3;flex:none}
.mbx .mc #mh::after{content:"";order:7;flex:0 0 100%;height:0}
.mbx .mc #mh .r2>#hdt{display:none!important}
.mbx .mc #mh .r2>select,.mbx .mc #mh .r2>.lk,.mbx .mc #mh .r2>a.lk{height:30px!important;min-height:0!important;line-height:28px!important;padding:0 10px!important;border-radius:8px!important;font-size:12.5px!important;font-weight:600!important;box-shadow:none!important;white-space:nowrap;display:inline-flex;align-items:center;gap:5px;box-sizing:border-box}
.mbx .mc #mh .r2>select{padding:0 6px!important;max-width:170px;border:1px solid #E5E7EB;background-color:#fff;color:#0B1B33;font-family:inherit}
.mbx .mc #mh .r2>a.lk,.mbx .mc #mh .r2>.lk.dt{background:#fff!important;border:1px solid #E5E7EB!important;color:#344054!important;text-decoration:none}
.mbx .mc #mh .r2>a.lk:hover{background:#F9FAFB!important}
.mbx .mc #mh .r2>.lk.rpt{background:#fff!important;border:1px solid #FECDCA!important;color:#B42318!important}
.mbx .mc #mh .r2>.lk.rpt.on{background:#FEE4E2!important}
.mbx .mc #mh .r2>#hcls{order:4;margin-left:auto!important;background:#fff!important;border:1px solid #FECDCA!important;color:#B42318!important}
.mbx .mc #mh .r2>#hcls.rop{border-color:#E5E7EB!important;color:#344054!important}
.mbx .mc #mh .r2>.lk svg{width:14px;height:14px}
/* notices: same shape, one after another, short */
.mbx .mc #mh>.hb,.mbx .mc #mh>.ob,.mbx .mc #mh>.sumb,.mbx .mc #mh>.clsw{border-radius:8px!important;padding:6px 10px!important;font-size:12.5px!important;line-height:1.5!important}
.mbx .mc #mh>.hb{background:#FEF0C7!important;border:1px solid #FEDF89!important;color:#93370D!important;max-height:64px;overflow:auto}
.mbx .mc #mh>.hb b{color:#93370D}
.mbx .mc #mh>.hb button,.mbx .mc #mh>.ob button{height:24px;padding:0 9px!important;border-radius:6px!important;font-size:12px!important;font-weight:600;margin:0 0 0 6px!important;vertical-align:middle;border:1px solid currentColor;background:#fff;color:inherit;cursor:pointer}
.mbx .mc #mh>.ob{background:#F9FAFB!important;border:1px solid #E5E7EB!important;color:#344054!important}
.mbx .mc #mh>.sumb{background:#fff!important;border:1px solid #E5E7EB!important;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.mbx .mc #mh>.sumb:not(.x){max-height:30px!important}
.mbx .mc #mh>.sumb:not(.x) br{display:none}
.mbx .mc #mh>.sumb:not(.x) b{margin-left:10px}.mbx .mc #mh>.sumb:not(.x) b:first-child{margin-left:0}
.mbx .mc #mh>.sumb.x{white-space:normal}
/* reply area: one line of tools, then the box and the two send buttons */
.mbx .mc #mf{display:flex!important;flex-direction:row!important;flex-wrap:wrap;align-items:center;gap:6px;padding:10px 12px!important;border-top:1px solid #E5E7EB;background:#fff}
.mbx .mc #mf>*{order:6;flex:0 0 100%;margin:0!important;box-sizing:border-box}
.mbx .mc #mf>.tb,.mbx .mc #mf>.ax{display:contents!important}
.mbx .mc #mf .ax>.axt{order:1;flex:none}
.mbx .mc #mf::before{content:"";order:2;flex:0 0 100%;height:0}
.mbx .mc #mf .tb>*{order:3;flex:none}
.mbx .mc #mf .ax>.tg{order:1;flex:none}
.mbx .mc #mf .ax>#mad{margin-left:auto!important}
.mbx .mc #mf .tg,.mbx .mc #mf .qrw select,.mbx .mc #mf .axt{height:30px!important;min-height:0!important;border-radius:8px!important;font-size:12.5px!important;box-sizing:border-box}
.mbx .mc #mf .tg{padding:0 10px!important;border:1px solid #E5E7EB!important;background:#fff!important;color:#344054!important;font-weight:600;box-shadow:none!important;display:inline-flex;align-items:center;gap:5px;white-space:nowrap}
.mbx .mc #mf .tg:hover{background:#F9FAFB!important}
.mbx .mc #mf .tg[hidden]{display:none!important}
.mbx .mc #mf .tg svg{width:14px;height:14px}
.mbx .mc #mf .qrw{display:inline-flex;align-items:center}
.mbx .mc #mf .qrw select{max-width:150px}
.mbx .mc #mf .axt{display:inline-flex;align-items:center;padding:2px;background:#EEF0F3;border:0}
.mbx .mc #mf .axt button{height:26px!important;padding:0 10px!important;border-radius:6px!important;font-size:12.5px!important}
.mbx .mc #mf>.sd{display:flex;gap:8px;align-items:stretch}
.mbx .mc #mf>.sd textarea{flex:1;min-height:60px!important;height:60px;border-radius:9px!important;border:1px solid #E5E7EB!important;box-shadow:none!important;font-size:15px!important;padding:9px 11px!important}
.mbx .mc #mf>.sd textarea:focus{border-color:#F95505!important;outline:0}
.mbx .mc #mf>.sd #ms,.mbx .mc #mf>.sd #msn{height:auto!important;min-height:40px;align-self:flex-end;border-radius:9px!important;padding:0 16px!important;font-size:13px!important;white-space:nowrap;box-shadow:none!important}
.mbx .mc #mf>.sd #msn{background:#fff!important;border:1px solid #E5E7EB!important;color:#0B1B33!important}
/* customer panel: even two-column facts, compact order rows */
.mbx .mc #mcu{padding:10px 12px!important;border-left:1px solid #E5E7EB;background:#fff}
.mbx .mc #mcu>summary{font-size:11px!important;letter-spacing:.05em;color:#6B7280;padding:0 0 6px!important}
.mbx .mc #mcu .chips{display:grid!important;grid-template-columns:1fr 1fr;gap:6px!important;margin:0 0 8px!important}
.mbx .mc #mcu .chips .ch{width:100%;min-width:0;height:auto!important;min-height:30px;line-height:1.2;white-space:normal!important;border-radius:8px!important;font-size:12px!important;padding:3px 8px!important;box-sizing:border-box;overflow:hidden;box-shadow:none!important}
.mbx .mc #mcu .cur{border-radius:10px!important;box-shadow:none!important;border:1px solid #E5E7EB!important;margin:8px 0!important}
.mbx .mc #mcu table.ot tr{border-radius:10px}
/* things the widget hides must stay hidden; the rules above set display on these */
.mbx .mc #mf.note #mad,.mbx .mc #mf.note #mfx,.mbx .mc #mf.note #msh,.mbx .mc #mf.note #msn{display:none!important}
.mbx .mc #mh [hidden],.mbx .mc #mf [hidden]{display:none!important}
.mbx .mc #mf>#mer:empty{display:none}
/* the hand-back button stays in view even when the notice is cut to one line */
.mbx .mc #mh>.hb{position:relative;padding-right:132px!important}
.mbx .mc #mh>.hb button{position:absolute;right:8px;top:4px;margin:0!important}
/* keep the conversation itself roomy: notices are one line each (hover, or History, opens them), ownership and summary share a line */
.mbx .mc #mh>.hb{max-height:28px!important;overflow:hidden!important;white-space:nowrap;text-overflow:ellipsis;padding-top:3px!important;padding-bottom:3px!important}
.mbx .mc #mh>.hb:not(:hover) br{display:none}
.mbx .mc #mh>.hb:hover{max-height:none!important;white-space:normal}
.mbx .mc #mh>.hb,.mbx .mc #mh>.ob,.mbx .mc #mh>.sumb{min-height:28px}
.mbx .mc #mh>.hb button,.mbx .mc #mh>.ob button{height:20px!important;min-height:0!important;line-height:18px!important;padding:0 8px!important;font-size:11.5px!important}
.mbx .mc #mh>.hb button{top:3px}
/* ownership notice: its buttons (Release, Take, History) stay in view at the right end of the line */
.mbx .mc #mh>.ob{position:relative}
.mbx .mc #mh>.ob button{position:absolute;top:3px;right:8px;margin:0!important}
.mbx .mc #mh>.ob:has(button){padding-right:88px!important}
.mbx .mc #mh>.ob:has(#hhist) button:not(#hhist){right:76px}
.mbx .mc #mh>.ob:has(#hhist):has(button:not(#hhist)){padding-right:170px!important}
.mbx .mc #mh>.ob{flex:1 1 300px;min-width:0;max-height:28px!important;overflow:hidden;white-space:nowrap;text-overflow:ellipsis;padding-top:3px!important;padding-bottom:3px!important}
.mbx .mc #mh>.ob:hover,.mbx .mc #mh>.ob:has(#hhistb[style*="block"]){flex-basis:100%;max-height:none!important;white-space:normal}
.mbx .mc #mh>.sumb{flex:2 1 360px;min-width:0;padding-top:3px!important;padding-bottom:3px!important}
.mbx .mc #mh>.sumb:not(.x){max-height:28px!important}
.mbx .mc #mh>.sumb.x{flex-basis:100%}
.mbx .mc #mh .r1>div small{line-height:1.25}
.mbx .mc #mf>.sd textarea{min-height:52px!important;height:52px}
}
/* a wide screen has room for the whole toolbar and all reply tools on one line each */
@media(min-width:1740px){.mbx .mc #mf::before{display:none}
.mbx .mc #mf .ax>.tg{order:4}
}
/* a short laptop screen: tighter still, so several messages stay in view */
@media(min-width:901px) and (max-height:760px){.mbx .mc #mh{gap:5px;padding:6px 10px!important}
.mbx .mc #mh .r1>.mcav{width:30px;height:30px;font-size:13px}
.mbx .mc #mh .r2>select,.mbx .mc #mh .r2>.lk,.mbx .mc #mh .r2>a.lk{height:28px!important;line-height:26px!important}
.mbx .mc #mf{gap:5px;padding:6px 10px!important}
.mbx .mc #mf .tg,.mbx .mc #mf .qrw select,.mbx .mc #mf .axt{height:28px!important}
.mbx .mc #mf .axt button{height:24px!important}
.mbx .mc #mf>.sd textarea{min-height:44px!important;height:44px}
.mbx .mc #mf>.sd #ms,.mbx .mc #mf>.sd #msn{min-height:36px}
}
.mbx .lc{display:flex;flex-wrap:wrap;align-items:center;gap:4px 8px;font-size:11px;color:#374151;margin-top:3px;line-height:1.35}
.mbx .lc .lk{color:#6B7280}.mbx .lc .lr{font-weight:600}.mbx .lc .lr.ok{color:#166534}.mbx .lc .lr.bad{color:#B91C1C}.mbx .lc .lr.mid{color:#92400E}
.mbx .lc button,.kc .lc button{border:1px solid #E5E7EB;background:#fff;border-radius:6px;padding:1px 7px;font-size:11px;cursor:pointer;color:#111827}
.kc .lc{display:flex;flex-wrap:wrap;gap:3px 6px;font-size:11px;color:#374151;margin:4px 0;line-height:1.35}
.kc .lc .lr.ok{color:#166534;font-weight:600}.kc .lc .lr.bad{color:#B91C1C;font-weight:600}.kc .lc .lr.mid{color:#92400E;font-weight:600}
#chCalls{position:fixed;inset:0;background:rgba(17,24,39,.35);z-index:99999;display:flex;align-items:center;justify-content:center;padding:16px}
#chCalls .bx{background:#fff;border-radius:12px;width:min(560px,100%);max-height:80vh;display:flex;flex-direction:column;box-shadow:0 10px 40px rgba(0,0,0,.2)}
#chCalls .hd{display:flex;justify-content:space-between;align-items:center;padding:12px 16px;border-bottom:1px solid #E5E7EB;font-weight:700;font-size:14px}
#chCalls .hd button{border:0;background:none;font-size:18px;cursor:pointer}
#chCalls .bd{overflow:auto;padding:4px 16px 12px}
#chCalls .ci{padding:9px 0;border-bottom:1px solid #F3F4F6;font-size:13px;line-height:1.4}
#chCalls .ci .t{display:flex;flex-wrap:wrap;gap:4px 10px;align-items:center}
#chCalls .ci small{color:#6B7280}#chCalls .nt{padding:10px 0;font-size:12px;color:#6B7280}
/* compact list: wider column, one tight row per conversation (fewer lines, more chats on screen) */
@media(min-width:901px){.mbx{grid-template-columns:clamp(300px,25vw,390px) minmax(0,1fr)!important}}
.mbx .stk{display:flex;align-items:center;gap:6px;padding:8px 8px 4px}.mbx .stk .tp{margin:0;padding:0}.mbx .stk .sq{flex:1;min-width:0;padding:0!important}
#iball{height:34px;padding:0 12px}
.mbx .lt{padding:0 0 10px}.mbx .th{grid-template-columns:30px 1fr;gap:0 8px;padding:6px 10px;margin:0;border-radius:0;border-width:0 0 1px 0;border-color:#EEF0F3}
.mbx .av,.mbx .av .mcav{width:30px;height:30px}.mbx .av .mcav{font-size:12px}
.mbx .th .l3{display:none}
.mbx .th .l4{margin-top:2px;flex-wrap:nowrap;overflow:hidden;gap:4px}.mbx .th .l4>*{flex:none}
.mbx .th .l4 .bg.open,.mbx .th .l4 .bg.new,.mbx .th .l4 .bg.resolved,.mbx .th .l4 .bg.waiting,.mbx .th .l4 .bg.human,.mbx .th .l4 .bg.ai,.mbx .th .l4 .st2.aw,.mbx .th .l4 .st2.old{display:none}
.mbx .th .nm{font-size:12.5px}.mbx .th .lm{font-size:11.5px;margin-top:0}
/* v2: call line + status chips stay on one line each; Receive is never clipped */
.mbx .th .l4{flex-wrap:wrap;overflow:visible}.mbx .th .l4 .bg.tp,.mbx .th .l4 .bg.md,.mbx .th .l4 .st2.rp{display:none}
.mbx .th .l4 .rcv{margin-left:auto;order:9}
.mbx .th .lc{flex-wrap:nowrap;overflow:hidden;white-space:nowrap;margin-top:1px}.mbx .th .lc .lch{display:none}.mbx .th .lc>*{flex:none}
.mbx .th .lg{flex-wrap:nowrap;overflow:hidden;margin:2px 0 0}.mbx .th .lg>*{flex:none}
/* owner 30 Nov 2026: mobile number next to the customer name */
.mph{font-size:11px;font-weight:500;color:#667085;letter-spacing:.1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.mbx .th .nm .mph{display:inline;font-size:11px}
</style>
<div id="ibtop" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:12px"><div style="flex:1"><h1 style="margin:0">Messages <span id="ibu"></span></h1><span style="font-size:12px;color:#6B7280">Facebook, Instagram, WhatsApp and Website Chat in one inbox.</span></div><div id="ibsh" hidden></div><div class="ibtl" id="ibtl"><button type="button" id="ibup" title="Fetch the latest messages. This never marks anything as seen.">↻ Update</button><button type="button" id="ibm">🔔 Sound on</button></div><a href="/admin/chat-report" style="font-size:13px;font-weight:600;padding:7px 12px;border:1px solid #E5E7EB;border-radius:8px;text-decoration:none;color:#111827;background:#fff">Daily Report</a><div class="ibvw" id="ibvw" role="tablist"><button type="button" data-v="board">Message Dashboard</button><button type="button" data-v="inbox">Inbox</button></div>
</div>
<div class="ibsum" id="ibsum" hidden style="display:none"></div>
<div class="fbar" id="ibfb"><div class="fr" id="ibf1"></div><div class="fr" id="ibf2"></div></div>
<button type="button" id="ibback">← All conversations</button>
<div class="mbx" id="ibx"><div class="ls"><div class="stk"><div class="tp"><button type="button" id="iball" title="All conversations">All</button></div><div class="sq" style="padding-top:9px"><input id="ibq" type="search" placeholder="Search name, mobile, invoice (Ctrl K)"></div></div><div class="lt" id="ibl" data-keep></div></div>
<div class="cv" id="ibc" data-keep><div class="emp" style="margin:auto">Select a conversation to read and reply.<br>New messages appear here and as a popup anywhere in the dashboard.</div></div></div>
<div class="kbd" id="ibk" hidden></div>
@endsection
@section('js')
@verbatim
<script>
/* channel monograms for the board cards (owner 30 Nov 2026): agents see at a glance where a chat came from */
window.MCHI={
whatsapp:'<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#25D366"/><path fill="#fff" d="M16.7 14.3c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1-1.4-.7-2.4-1.5-3.2-2.9-.1-.2 0-.4.1-.5l.5-.6c.1-.2.1-.3 0-.5l-.7-1.7c-.2-.4-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.7.7-1 1.500-1 2.400 0 1 .7 2.300 1.600 3.300 1.200 1.400 2.600 2.300 4.400 2.900 1.200.4 2.200.2 2.900-.5.4-.4.6-.9.7-1.400 0-.2 0-.3-.2-.400z"/></svg>',
facebook:'<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="#1877F2"/><path fill="#fff" d="M13.2 20v-7h2.3l.4-2.800h-2.700V8.500c0-.8.3-1.300 1.400-1.300H16V4.700c-.3 0-1.100-.1-2.100-.1-2.100 0-3.500 1.300-3.500 3.600v2H8V13h2.400v7z"/></svg>',
instagram:'<svg width="15" height="15" viewBox="0 0 24 24" aria-hidden="true"><defs><linearGradient id="mchig" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#FEC053"/><stop offset=".45" stop-color="#F2203E"/><stop offset="1" stop-color="#B729A8"/></linearGradient></defs><rect x="1.500" y="1.500" width="21" height="21" rx="6" fill="url(#mchig)"/><rect x="6" y="6" width="12" height="12" rx="3.500" fill="none" stroke="#fff" stroke-width="1.700"/><circle cx="12" cy="12" r="3" fill="none" stroke="#fff" stroke-width="1.700"/><circle cx="16.200" cy="7.800" r="1" fill="#fff"/></svg>',
web:'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#F95505" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.800 7L4 20l1.200-4.400A8 8 0 1 1 21 12z"/></svg>',
sms:'<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#0B1B33" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" aria-hidden="true"><path d="M4 5h16v11H9l-5 4z"/></svg>'};
</script>
<style>.kbd .tg.chi{display:inline-flex;align-items:center;gap:4px;background:#fff;border:1px solid #E5E7EB}.kbd .tg.chi svg{flex:0 0 auto;display:block}</style>
<script>
(function(){
var I={sms:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0B1B33" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/></svg>',comments:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1D5FA8" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/><path d="M8.5 11h7M8.5 14h4"/></svg>',human:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#C2410C" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5 11a7 7 0 0 0 14 0M12 18v3"/></svg>',
all:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#F95505" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M12 3 3 8l9 5 9-5-9-5Z"/><path d="m3 12 9 5 9-5"/><path d="m3 16 9 5 9-5"/></svg>',
facebook:'<svg width="20" height="20" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#1877F2"/><path class="kp" d="M13.2 20v-7h2.3l.4-2.8h-2.7V8.5c0-.8.3-1.3 1.4-1.3H16V4.7c-.3 0-1.1-.1-2.1-.1-2.1 0-3.5 1.3-3.5 3.6v2H8v2.8h2.4v7" fill="#fff"/></svg>',
instagram:'<svg width="20" height="20" viewBox="0 0 24 24"><defs><linearGradient id="ig" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#FEC053"/><stop offset=".4" stop-color="#F2203E"/><stop offset=".7" stop-color="#B729A8"/><stop offset="1" stop-color="#5342D6"/></linearGradient></defs><rect x="2" y="2" width="20" height="20" rx="6" fill="none" stroke="url(#ig)" stroke-width="2.2"/><circle cx="12" cy="12" r="4.4" fill="none" stroke="url(#ig)" stroke-width="2.2"/><circle cx="17.4" cy="6.6" r="1.3" fill="#B729A8"/></svg>',
whatsapp:'<svg width="20" height="20" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#25D366"/><path class="kp" d="M16.7 14.3c-.2-.1-1.4-.7-1.6-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1-1.4-.7-2.4-1.5-3.2-3-.1-.2 0-.3.1-.4l.5-.6.2-.4c0-.1 0-.3 0-.4l-.7-1.7c-.2-.4-.4-.4-.6-.4h-.4c-.2 0-.4.1-.6.3-.6.6-.9 1.4-.8 2.3.2 1.1.8 2.1 1.5 3 1.1 1.4 2.5 2.4 4.2 3 .8.2 1.5.2 2.2-.1.6-.3 1.1-.9 1.2-1.5 0-.2 0-.3-.1-.4l-.4-.1Z" fill="#fff"/></svg>',
web:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#F95505" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M21 12a8 8 0 0 1-11.8 7L4 20l1.2-4.4A8 8 0 1 1 21 12Z"/><circle cx="9" cy="12" r=".6" fill="#F95505"/><circle cx="12.2" cy="12" r=".6" fill="#F95505"/><circle cx="15.4" cy="12" r=".6" fill="#F95505"/></svg>',
orders:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4B5563" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M6 3h9l4 4v14H6z"/><path d="M14 3v5h5M9 13h7M9 17h5"/></svg>',
  unread:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4B5563" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>',
assigned:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#4B5563" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><circle cx="12" cy="8" r="4"/><path d="M4.5 20c.8-3.6 3.8-5.5 7.5-5.5s6.7 1.9 7.5 5.5"/></svg>',
late:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#B42318" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
report:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#B91C1C" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M5 21V4M5 4h11l-2 4 2 4H5"/></svg>',
history:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0B1B33" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>',
upset:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#B54708" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M8.5 16c1-1.3 2.2-2 3.5-2s2.5.7 3.5 2M9 10h.01M15 10h.01"/></svg>',
resolved:'<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#16A34A" stroke-width="1.9" stroke-linejoin="round" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="m8 12.3 2.6 2.6L16.2 9"/></svg>'};
var F1=[['all','All'],['facebook','Facebook'],['instagram','Instagram'],['whatsapp','WhatsApp'],['web','Website Chat'],['sms','SMS'],['comments','Facebook Comment']],F2=[['unread','Unread'],['late','Late replies'],['upset','Upset customers'],['report','Complaint'],['missed','Missed calls'],['assigned','My Conversations'],['queue','Queue (unassigned)'],['human','Human Answer'],['followup','Follow-up'],['waitcust','Waiting for Customer'],['ourpending','Our Action Pending'],['overdue','Overdue'],['reopened','Reopened'],['aih','AI handling'],['resolved','Closed'],['history','All History'],['orders','Order Requests']],waiting=0,orq=0,hum=0,rep=0,mine=0,queue=0,fuDue=0,aiNow=0,wcN=0,opN=0,odN=0,roN=0,missedN=0,QS=new URLSearchParams(location.search),EMB=!!QS.get('embed'),view=(EMB||QS.get('open')||QS.get('f'))?'inbox':'board'; /* owner 27 Nov 2026: Messages always opens on the board first; a link to one chat (?open=), a filter link (?f=) and the embedded inbox open the list */
I.followup='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#B54708" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2M9 2h6"/></svg>';I.aih='<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1D4ED8" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round"><rect x="4" y="8" width="16" height="11" rx="3"/><path d="M12 4v4M9 13h.01M15 13h.01M9.5 16h5"/></svg>';
var f=new URLSearchParams(location.search).get('f')||'all',ch=(new URLSearchParams(location.search).get('ch')||''),q='',sel=null,tmr;
function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]})}
var DZ='Asia/Dhaka';
function fmtDT(iso){if(!iso)return '';var d=new Date(iso);if(isNaN(d))return '';function ymd(x){return new Intl.DateTimeFormat('en-CA',{timeZone:DZ}).format(x)}var tm=new Intl.DateTimeFormat('en-US',{timeZone:DZ,hour:'numeric',minute:'2-digit',hour12:true}).format(d),dd=ymd(d),now=new Date();if(dd===ymd(now))return 'Today '+tm;if(dd===ymd(new Date(now.getTime()-864e5)))return 'Yesterday '+tm;var o={timeZone:DZ,day:'numeric',month:'short'};if(dd.slice(0,4)!==ymd(now).slice(0,4))o.year='numeric';return new Intl.DateTimeFormat('en-GB',o).format(d)+' '+tm}
var CRES={answered:['Answered','ok'],missed:['Missed','bad'],rejected:['Rejected','bad'],failed:['Failed','bad'],no_answer:['Not answered','mid'],ongoing:['In progress','mid'],cancelled:['Cancelled','bad'],busy:['Busy','mid']};
function cres(r){return CRES[r]||[String(r||'Unknown').replace(/_/g,' ').replace(/^./,function(c){return c.toUpperCase()}),'mid']}
function durS(n){if(n==null)return '';n=+n;return Math.floor(n/60)+':'+('0'+(n%60)).slice(-2)}
function callBy(c){return c.by?(c.dir==='out'?'by '+c.by:'taken by '+c.by):''}
function callLine(t){var c=t.last_call;if(!c)return '';var r=cres(c.result);return '<div class="lc"><span class="lk">'+(c.src==='wa'?'WhatsApp call':'Phone call')+'</span><span>'+(c.dir==='out'?'Outgoing':'Incoming')+'</span><span class="lr '+r[1]+'">'+r[0]+'</span><span>'+fmtDT(c.at)+'</span>'+(c.by?'<span>'+esc(callBy(c))+'</span>':'')+(c.dur?'<span>'+durS(c.dur)+'</span>':'')+'<button type="button" class="lch" data-id="'+t.id+'" title="Open full call history">Call history</button></div>'}
function openCalls(id,nm){var o=document.getElementById('chCalls');if(o)o.remove();o=document.createElement('div');o.id='chCalls';o.innerHTML='<div class="bx"><div class="hd"><span>Call history'+(nm?' · '+esc(nm):'')+'</span><button type="button" aria-label="Close">×</button></div><div class="bd"><div class="nt">Loading…</div></div></div>';document.body.appendChild(o);function cl(){o.remove()}o.onclick=function(e){if(e.target===o)cl()};o.querySelector('.hd button').onclick=cl;
  fetch('/admin/chat/thread/'+id+'/calls',{headers:{Accept:'application/json'},credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){var b=o.querySelector('.bd');if(!j.has_number){b.innerHTML='<div class="nt">This conversation has no phone number, so no calls can be matched.</div>';return}
    if(!(j.calls||[]).length){b.innerHTML='<div class="nt">No call is recorded for this number.</div>';return}
    b.innerHTML=j.calls.map(function(c){var r=cres(c.result);return '<div class="ci"><div class="t"><b>'+(c.src==='wa'?'WhatsApp':'Phone')+' · '+(c.dir==='out'?'Outgoing':'Incoming')+'</b><span class="lr '+r[1]+'" style="font-weight:600;color:'+(r[1]==='ok'?'#166534':r[1]==='bad'?'#B91C1C':'#92400E')+'">'+r[0]+'</span><span>'+fmtDT(c.at)+'</span>'+(c.dur?'<span>'+durS(c.dur)+'</span>':'')+'</div><small>'+(c.by?esc(callBy(c)):(c.dir==='out'?'Staff member not recorded':'Nobody picked up / staff not recorded'))+(c.note?' · '+esc(c.note):'')+'</small></div>'}).join('')+'<div class="nt">WhatsApp calls and phone calls come from separate logs. WhatsApp keeps no separate "cancelled" status: a call the customer ends before anyone answers is recorded as Missed.</div>'}).catch(function(){o.querySelector('.bd').innerHTML='<div class="nt">Could not load the call history.</div>'})}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.lch');if(!b)return;e.stopPropagation();e.preventDefault();var th=b.closest('[data-id]');openCalls(b.dataset.id,th&&th.querySelector('.nm,.kn')?th.querySelector('.nm,.kn').textContent:'')},true);
function ago(iso){if(!iso)return '';var s=(Date.now()-new Date(iso).getTime())/1000;if(s<60)return 'now';if(s<3600)return Math.floor(s/60)+'m';if(s<86400)return Math.floor(s/3600)+'h';return new Date(iso).toLocaleDateString([], {day:'numeric',month:'short'})}
var CHL={facebook:'f',instagram:'IG',whatsapp:'W',web:'💬',sms:'SMS'};
function pill(x){return '<a data-f="'+x[0]+'" class="'+(f===x[0]&&view==='inbox'?'on':'')+'" role="button" tabindex="0">'+(I[x[0]]||I.assigned||'')+'<span>'+x[1]+'</span>'+(x[0]==='unread'&&waiting>0?'<span class="cn">'+waiting+'</span>':'')+(x[0]==='orders'&&orq>0?'<span class="cn">'+orq+'</span>':'')+(x[0]==='human'&&hum>0?'<span class="cn">'+hum+'</span>':'')+(x[0]==='report'&&rep>0?'<span class="cn">'+rep+'</span>':'')+(x[0]==='assigned'&&mine>0?'<span class="cn">'+mine+'</span>':'')+(x[0]==='queue'&&queue>0?'<span class="cn">'+queue+'</span>':'')+(x[0]==='waitcust'&&wcN>0?'<span class="cn n">'+wcN+'</span>':'')+(x[0]==='ourpending'&&opN>0?'<span class="cn">'+opN+'</span>':'')+(x[0]==='overdue'&&odN>0?'<span class="cn">'+odN+'</span>':'')+(x[0]==='reopened'&&roN>0?'<span class="cn">'+roN+'</span>':'')+(x[0]==='followup'&&fuDue>0?'<span class="cn">'+fuDue+'</span>':'')+(x[0]==='missed'&&missedN>0?'<span class="cn">'+missedN+'</span>':'')+'</a>'}
/* v2: the filters staff use all day sit in one row; the rest open under "More" (nothing removed). "More" stays open while one of its filters is selected. */
/* one button per job: the six summary cards are the buttons for Unread, My Conversations, Queue, Human Answer, AI handling and Follow-up, so those are not repeated as pills */
var FP=['all','late','report','upset'],CF=['unread','assigned','queue','human','aih','followup'],moreOpen=false;try{moreOpen=localStorage.getItem('ib_more')==='1'}catch(e){}
function drawF(){var all=F1.concat(F2),by={};all.forEach(function(x){by[x[0]]=x});
  /* owner 29 Nov 2026: ONE filter bar. The daily filters are buttons with their numbers; the rest sit under More; the channel is a second choice that works together with the filter; the page links sit under the gear. Every number follows the chosen channel and opens exactly that many conversations. */
  by.ourpending=['ourpending','Needs Our Action'];by.queue=['queue','Unassigned'];by.followup=['followup','Follow-up'];by.assigned=['assigned','My conversations'];
  var UP=['all','unread','ourpending','overdue','orders','report','upset','waitcust','followup','queue','assigned','aih','reopened','missed','resolved','history'],MORE=[],CH=[['','All channels'],['facebook','Facebook'],['instagram','Instagram'],['whatsapp','WhatsApp'],['web','Website Chat'],['sms','SMS']];
  var N={unread:waiting,ourpending:opN,overdue:odN,waitcust:wcN,followup:fuDue,aih:aiNow,queue:queue,assigned:mine,reopened:roN,report:rep,orders:orq,missed:missedN};
  function cnt(k){var n=N[k];return n>0?'<span class="cn'+(k==='waitcust'?' n':'')+'">'+n+'</span>':''}
  function btn(k){return '<a data-f="'+k+'" class="'+(f===k&&view==='inbox'?'on':'')+'" role="button" tabindex="0"><span>'+by[k][1]+'</span>'+cnt(k)+'</a>'}
  var mAct=MORE.indexOf(f)>=0&&view==='inbox',cName='';CH.forEach(function(c){if(c[0]===ch)cName=c[1]});
  var mh='<div class="fm" data-m="more"><a class="fmb'+(mAct?' on':'')+'" role="button" tabindex="0"><span>'+(mAct?by[f][1]:'More')+'</span><i>▾</i></a><div class="fmenu" hidden>'+MORE.map(function(k){return '<a data-f="'+k+'" class="'+(f===k&&view==='inbox'?'on':'')+'" role="button" tabindex="0"><span>'+by[k][1]+'</span>'+cnt(k)+'</a>'}).join('')+'</div></div>';
  var chh='<div class="fm" data-m="ch"><a class="fmb'+(ch?' on':'')+'" role="button" tabindex="0"><span>'+(ch?cName:'Channel')+'</span><i>▾</i></a><div class="fmenu" hidden>'+CH.map(function(c){return '<a data-ch="'+c[0]+'" class="'+(ch===c[0]?'on':'')+'" role="button" tabindex="0"><span>'+c[1]+'</span></a>'}).join('')+'<a href="/admin/chat/comments" role="button"><span>Facebook Comment</span></a></div></div>';
  var gh='<div class="fm" data-m="gear"><a class="fmb" role="button" tabindex="0" title="Auto Messages, AI Memory, Chat settings"><span>⚙</span></a><div class="fmenu fmr" hidden><a href="/admin/chat/auto"><span>📤 Auto Messages</span></a><a href="/admin/chat/memory"><span>🧠 AI Memory</span></a><a href="/admin/chat-settings"><span>Chat settings</span></a></div></div>';
  document.getElementById('ibf1').innerHTML=UP.map(btn).join('')+chh+gh; /* owner 29 Nov 2026: no hidden More menu; every filter sits in the row, most urgent work first */
  var f2=document.getElementById('ibf2');f2.hidden=true;f2.innerHTML='';
  var bar=document.getElementById('ibfb');
  bar.querySelectorAll('a[data-f]').forEach(function(a){a.onclick=function(){if(a.dataset.f==='history'&&!EMB){location.href='/admin/chat-report';return}f=a.dataset.f;setView('inbox');drawF();load()};a.onkeydown=function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();a.click()}}});
  bar.querySelectorAll('a[data-ch]').forEach(function(a){a.onclick=function(){ch=a.dataset.ch;setView('inbox');drawF();load()}});
  bar.querySelectorAll('.fm .fmb').forEach(function(b){b.onclick=function(e){e.stopPropagation();var m=b.nextElementSibling,was=!m.hidden;closeMenus();m.hidden=was}});
  mm()}
function closeMenus(){document.querySelectorAll('#ibfb .fmenu').forEach(function(m){m.hidden=true})}
document.addEventListener('click',function(e){if(!e.target.closest||!e.target.closest('.fm'))closeMenus()});
/* Manual synchronisation only: refreshes the list and the open conversation. It never marks anything as seen or replied. */
var shD=null,shP='d1';try{if(localStorage.getItem('ib_share_p')==='d7')shP='d7'}catch(e){}
function shEsc(x){return String(x).replace(/[&<>"]/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]})}
function shDur(s){if(s==null)return '';if(s<60)return 'under 1 min';if(s<3600)return Math.round(s/60)+' min';var h=Math.floor(s/3600),m=Math.round((s%3600)/60);return h+' h'+(m?' '+m+' min':'')}
function drawShare(){var el=document.getElementById('ibsh');if(!el)return;if(!shD){el.hidden=true;return}el.hidden=false;var rows=shD[shP]||[],tot=0,msgs=0,wt=shD[shP==='d1'?'w1':'w7']||{by:{}},wa=wt.all;rows.forEach(function(r){tot+=r.c;msgs+=r.m});
  var bar=rows.length?'<div class="br">'+rows.map(function(r,i){var p=Math.round(r.c*100/tot);return '<div class="sg s'+Math.min(i,3)+'" style="flex:'+r.c+' 1 0" title="'+shEsc(r.n)+': answered '+r.c+' customer'+(r.c===1?'':'s')+' with '+r.m+' repl'+(r.m===1?'y':'ies')+' ('+p+'% of customers answered by staff)'+(wt.by&&wt.by[r.n]?'. Typical wait before a reply: '+shDur(wt.by[r.n].s):'')+'" data-s="'+shEsc(String(r.n).split(' ')[0])+' '+p+'%">'+shEsc(r.n)+' · '+r.c+' · '+p+'%</div>'}).join('')+'</div>':'<div class="no">No staff replies '+(shP==='d1'?'today yet':'in the last 7 days')+'.</div>';
  el.innerHTML='<span class="t" title="Customers answered by each staff member. AI replies are not counted. Staff who sent no reply are not listed."><i class="tl">Customers answered by staff </i><i class="ts">Staff </i>'+(shP==='d1'?'today':'· 7 days')+'</span>'+(wa&&wa.k>0?'<span class="rt" title="Typical wait before a staff reply (the middle value of '+wa.k+' replies): from the customer\'s first unanswered message to the staff reply. AI replies are not counted.">Reply time <b>'+shDur(wa.s)+'</b></span>':'')+bar+'<span class="pd"><button type="button" data-p="d1"'+(shP==='d1'?' class="on"':'')+'>Today</button><button type="button" data-p="d7"'+(shP==='d7'?' class="on"':'')+'>7 days</button></span>';
  el.querySelectorAll('.pd button').forEach(function(b){b.onclick=function(){shP=b.getAttribute('data-p');try{localStorage.setItem('ib_share_p',shP)}catch(e){}drawShare()}});
  var br=el.querySelector('.br');if(br&&br.scrollWidth>br.clientWidth+1){br.classList.add('cmp');br.querySelectorAll('.sg').forEach(function(g){g.textContent=g.getAttribute('data-s')});var sg=[].slice.call(br.querySelectorAll('.sg')),hid=0,more=null,names=[];
   while(br.scrollWidth>br.clientWidth+1&&sg.length>1){var last=sg.pop();names.unshift(last.getAttribute('title'));br.removeChild(last);hid++;if(!more){more=document.createElement('div');more.className='sg s3 mr';br.appendChild(more)}more.textContent='+'+hid+' more';more.setAttribute('title',names.join('\n'))}}}
var upBusy=false;function doUpdate(){if(upBusy)return;upBusy=true;var b=document.getElementById('ibup');b.disabled=true;b.textContent='↻ Updating…';
  Promise.all([load(),(window.MChat&&MChat.refresh)?MChat.refresh():null]).catch(function(){}).then(function(){b=document.getElementById('ibup');if(b){b.textContent='✓ Updated';b.classList.add('ok')}setTimeout(function(){upBusy=false;var c=document.getElementById('ibup');if(c){c.disabled=false;c.classList.remove('ok');c.textContent='↻ Update'}},1400)})}
var seen={},first=true;
/* ---- v2: follow-up text, summary cards, Kanban board. Display only: nothing here marks a conversation as seen or replied. ---- */
function durBn(m){m=Math.max(0,Math.round(m));return m<60?m+'m':(m<1440?Math.floor(m/60)+'h'+(m%60?' '+(m%60)+'m':''):Math.floor(m/1440)+'d')}
function fuTag(t,cd,cu){if(!t.follow_at||t.status==='resolved')return '';var m=(new Date(t.follow_at).getTime()-Date.now())/60000;return '<span class="'+(m<=0?cd:cu)+'" title="'+esc(t.follow_note||'')+'">'+(m<=0?'Follow-up overdue · '+durBn(-m):'Follow-up in '+durBn(m))+'</span>'}
function setView(v){if(EMB)v='inbox';view=v;bt=0;document.querySelectorAll('#ibvw button').forEach(function(b){b.classList.toggle('on',b.dataset.v===v)});var bd=v==='board';document.getElementById('ibk').hidden=!bd;document.getElementById('ibx').style.display=bd?'none':'';if(bd){document.getElementById('ibx').classList.remove('sel');document.body.classList.remove('ibsel')}if(document.getElementById('ibf1'))drawF()}
function openThread(id){sel=+id;setView('inbox');document.getElementById('ibx').classList.add('sel');document.body.classList.add('ibsel');MChat.mount(document.getElementById('ibc'),sel,{onchange:load,focus:true,next:goNext});document.getElementById('ibl').querySelectorAll('.th').forEach(function(x){x.classList.toggle('on',+x.dataset.id===sel)})}
function drawSum(j){var c=[['unread','Unread',j.unread||0,'w'],['assigned','My conversations',j.mine||0,''],['human','Human Answer',j.human||0,'w'],['aih','AI handling',j.ai_now||0,'b'],['followup','Follow-up overdue',j.follow_due||0,'r']];
  var el=document.getElementById('ibsum');el.innerHTML=c.map(function(x){return '<button type="button" class="'+x[3]+(f===x[0]?' on':'')+'" data-f="'+x[0]+'" aria-pressed="'+(f===x[0])+'"><small>'+x[1]+'</small><b>'+x[2]+'</b></button>'}).join('');
  el.querySelectorAll('button').forEach(function(b){b.onclick=function(){f=(f===b.dataset.f)?'all':b.dataset.f;setView('inbox');drawF();load()}})}
var KC=[['new','New','Unassigned · needs a person'],['ai','AI Answering','Unassigned · handled by AI'],['work','Agent Working','Has an owner'],['wait','Waiting for Customer','Reply sent'],['follow','Follow-up','Follow-up time set'],['done','Closed','Latest 40']];
function kcol(t){if(t.status==='resolved')return 'done';if(t.follow_at)return 'follow';
  if(t.team_due)return t.assigned_to?'work':'new'; /* hand-off nobody of the team answered yet: the customer waits for us */
  if(t.assigned_to)return (!t.awaiting&&(t.status==='waiting'||t.replied))?'wait':'work';
  if(t.awaiting&&t.person)return 'new';
  if(t.ai&&!t.needs_human&&!t.handoff_at&&/^(web|whatsapp|facebook|instagram)$/.test(t.channel))return 'ai';
  return (!t.awaiting&&(t.status==='waiting'||t.replied))?'wait':'new'}
function mcTag(t,cl){if(!t.missed_call)return '';return '<span class="'+cl+'" title="Missed WhatsApp call'+(t.missed_call_at?' · '+new Date(t.missed_call_at).toLocaleString():'')+'. Call the customer back, then mark it handled in the chat.">☎ Missed call'+(t.missed_call>1?' ×'+t.missed_call:'')+'</span>'}
/* owner 30 Nov 2026: the customer's mobile number is shown next to the name (board and list); display only, nothing is sent or changed */
function phTxt(t){var p=String(t.phone||'').trim();return p&&p.replace(/\D/g,'')!==String(t.name||'').replace(/\D/g,'')?p:''}
function kcard(t,c){var un=!!t.awaiting&&t.status!=='resolved',wm=un&&t.waiting_since?(Date.now()-new Date(t.waiting_since).getTime())/60000:0,late=un&&t.person&&wm>(t.sla_r||15),due=t.follow_at&&new Date(t.follow_at).getTime()<=Date.now();
  var tg=(un?'<span class="tg '+(late?'r':'a')+'">'+(late?'Late':'Awaiting')+(wm?' · '+durBn(wm):'')+'</span>':'')+fuTag(t,'tg r','tg y')+(t.reported?'<span class="tg r">Complaint</span>':'')+mcTag(t,'tg r')+(t.needs_human&&un?'<span class="tg a">Needs human</span>':'')+(t.team_due&&t.unread>0?'<span class="tg r" title="The customer wrote after the hand-off and nobody from the team has answered yet">'+t.unread+' unanswered</span>':'')+(c==='ai'?'<span class="tg b">AI</span>':'')+(t.mood&&/upset|angry|urgent/i.test(t.mood)&&un?'<span class="tg y">Upset</span>':'')+(c==='wait'&&t.replied?'<span class="tg g">✓ Replied</span>':'')+(c==='done'?'<span class="tg g">Closed</span>':'');
  return '<div class="kc '+(c==='done'?'g':(due||late||t.reported||t.missed_call?'l':(un?'w':(c==='ai'?'b':''))))+'" data-id="'+t.id+'" role="button" tabindex="0"><div class="kr"><span class="kn">'+esc(t.name)+'</span><span class="tg chi" title="'+esc(({facebook:'Facebook Messenger',whatsapp:'WhatsApp',instagram:'Instagram',web:'Website Chat',sms:'SMS'})[t.channel]||t.channel)+'">'+((window.MCHI||{})[t.channel]||'')+esc(({facebook:'Facebook',whatsapp:'WhatsApp',instagram:'Instagram',web:'Web',sms:'SMS'})[t.channel]||t.channel)+'</span></div>'+(phTxt(t)?'<div class="mph">'+esc(phTxt(t))+'</div>':'')+'<div class="ks">'+esc(t.last||'')+'</div>'+callLine(t)+glance(t)+'<div class="kt">'+tg+'</div><div class="kr"><span class="km">'+(t.assigned_name?'👤 '+esc(t.assigned_name):'Unassigned')+'</span>'+rcvBtn(t)+'<span class="km">'+(un&&wm?'Waiting '+durBn(wm):fmtDT(t.last_at))+'</span></div></div>'}
function drawBoard(open,done){var el=document.getElementById('ibk'),tops={};el.querySelectorAll('.kcol').forEach(function(n){tops[n.dataset.c]=n.querySelector('.kcb').scrollTop});
  var by={};KC.forEach(function(c){by[c[0]]=[]});open.forEach(function(t){by[kcol(t)].push(t)});by.done=done.slice(0,40);
  function wt(t){return t.awaiting&&t.waiting_since?new Date(t.waiting_since).getTime():Infinity}
  ['new','work','ai'].forEach(function(k){by[k].sort(function(a,b){return wt(a)-wt(b)})});by.follow.sort(function(a,b){return new Date(a.follow_at)-new Date(b.follow_at)});
  el.innerHTML=KC.map(function(c){var it=by[c[0]];return '<div class="kcol" data-c="'+c[0]+'"><div class="kch"><div>'+c[1]+'<small>'+c[2]+'</small></div><em>'+it.length+'</em></div><div class="kcb">'+(it.length?it.map(function(t){return kcard(t,c[0])}).join(''):'<div class="kno">Empty</div>')+'</div></div>'}).join('');
  el.querySelectorAll('.kcol').forEach(function(n){if(tops[n.dataset.c])n.querySelector('.kcb').scrollTop=tops[n.dataset.c]});
  el.querySelectorAll('.kc').forEach(function(n){n.onclick=function(){openThread(n.dataset.id);load()};n.onkeydown=function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();n.click()}}})}
function loadBoard(){function g(ff){return fetch('/admin/chat/threads?f='+ff+'&q='+encodeURIComponent(ff==='all'?q:''),{headers:{Accept:'application/json'},credentials:'same-origin'}).then(function(r){return r.json()})}
  return Promise.all([g('all'),g('resolved')]).then(function(a){var o=(a[0].threads||[]).filter(function(t){return t.status!=='resolved'});drawBoard(o,a[1].threads||[]);var k=document.getElementById('ibk');k.title=(a[0].threads||[]).length>=120?'Showing the 120 most urgent open conversations. Use the filters in Inbox for the full list.':''}).catch(function(){})}
/* owner 28 Nov 2026: one line that answers four questions at a glance: who owns it, what is still open, and when the next follow-up is. Display only. */
function glance(t){if(t.status==='resolved')return '';var o=t.assigned_name?'<span class="gl o">👤 '+esc(t.assigned_name)+'</span>':(t.queue?'<span class="gl q">In queue</span>':'<span class="gl u">Unassigned</span>'),k='';
  if(t.awaiting)k='<span class="gl k" title="The customer\'s last message is still unanswered">Question open</span>';else if(t.status==='waiting')k='<span class="gl w">Waiting for customer</span>';
  var task=t.follow_note?'<span class="gl t" title="'+esc(t.follow_note)+'">Task: '+esc(String(t.follow_note).slice(0,40))+'</span>':'',nx=t.follow_at?(function(){var m=(new Date(t.follow_at).getTime()-Date.now())/60000;return '<span class="gl n'+(m<=0?' r':'')+'">'+(m<=0?'Follow-up overdue '+durBn(-m):'Next follow-up '+fmtDT(t.follow_at))+'</span>'})():'',ro=t.reopened?'<span class="gl r">Reopened</span>':'';
  return '<div class="lg">'+o+k+ro+task+nx+(t.follow_at||t.follow_note?'<button type="button" class="fhb" data-id="'+t.id+'" title="Follow-up history">History</button>':'')+'</div>'}
/* follow-up history: planned time, what happened, and why it was cancelled or failed */
function openFollowHist(id,nm){var o=document.getElementById('chFh');if(o)o.remove();o=document.createElement('div');o.id='chFh';o.innerHTML='<div class="bx"><div class="hd"><span>Follow-up history'+(nm?' · '+esc(nm):'')+'</span><button type="button" aria-label="Close">×</button></div><div class="bd"><div class="nt">Loading…</div></div></div>';document.body.appendChild(o);function cl(){o.remove()}o.onclick=function(e){if(e.target===o)cl()};o.querySelector('.hd button').onclick=cl;
  var L={set:['Scheduled','m'],sent:['Sent','ok'],failed:['Failed','bad'],ended:['Done','ok'],cancelled:['Cancelled','bad']};
  fetch('/admin/chat/thread/'+id+'/follow-history',{headers:{Accept:'application/json'},credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){var b=o.querySelector('.bd'),ev=j.events||[];if(!ev.length){b.innerHTML='<div class="nt">No follow-up has been recorded for this conversation.</div>';return}
    b.innerHTML=ev.map(function(e){var l=L[e.event]||[e.event,'m'];return '<div class="ci"><div class="t"><b>'+l[0]+'</b><span class="fr2 '+l[1]+'">'+(e.event==='failed'||e.event==='cancelled'?'Reason':'Result')+'</span><span>'+fmtDT(e.at)+'</span></div><small>'+(e.due?'Planned for '+fmtDT(e.due)+' · ':'')+esc(e.reason||'')+(e.note?' · Task: '+esc(e.note):'')+(e.by?' · '+esc(e.by):'')+'</small></div>'}).join('')}).catch(function(){o.querySelector('.bd').innerHTML='<div class="nt">Could not load the history. Try again.</div>'})}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.fhb');if(!b)return;e.stopPropagation();e.preventDefault();var th=b.closest('[data-id]');openFollowHist(b.dataset.id,th&&th.querySelector('.nm,.kn')?th.querySelector('.nm,.kn').textContent:'')},true);
function rcvBtn(t){return (t.awaiting&&!t.assigned_to&&t.status!=='resolved')?'<button type="button" class="rcv" data-rcv="'+t.id+'" title="Take this conversation without opening it">Receive</button>':''}
document.addEventListener('click',function(e){var b=e.target.closest&&e.target.closest('.rcv');if(!b)return;e.preventDefault();e.stopPropagation();if(b.disabled)return;b.disabled=true;var tok=(document.querySelector('meta[name=csrf-token]')||{}).content||'';
  fetch('/admin/chat/thread/'+b.dataset.rcv+'/claim',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':tok,'Accept':'application/json'},credentials:'same-origin',body:'{}'}).then(function(r){return r.json().then(function(j){return [r.status,j]})}).then(function(a){var ok=a[0]===200&&a[1]&&a[1].ok;if(window.mcToast)mcToast(ok?'You now own this chat. Open it to reply.':((a[1]&&a[1].error)||'Could not take this chat'),!ok);load()}).catch(function(){b.disabled=false;if(window.mcToast)mcToast('Could not take this chat. Check the connection and try again.',true)})},true);
function row(t,cp){var st=(t.needs_human&&t.awaiting&&t.status!=='resolved')?'waiting':(t.status||'open');var stL={new:'New',open:'Open',waiting:'Waiting for customer',resolved:'Closed'}[st]||st;
  var h=(t.reported?'<span class="bg need" title="'+esc(t.report_reason||'')+'">⚑ Complaint</span>':(t.report_solved?'<span class="bg" style="background:#DCFCE7;color:#166534" title="'+esc(t.report_reason||'')+'">✓ Complaint Solved'+(t.report_solved_by?' · '+esc(t.report_solved_by):'')+'</span>':''))+(t.needs_human?'<span class="bg need" title="'+esc(t.handoff_reason||'')+'">Needs human</span>':'<span class="bg '+(t.ai?'ai':'human')+'">'+(t.ai?'AI':'Human')+'</span>');
  var un=!!t.awaiting&&t.status!=='resolved',ico=(window.MChat&&MChat.ico&&MChat.ico[t.channel])||CHL[t.channel];
  var late=un&&!cp&&t.waiting_since&&(Date.now()-new Date(t.waiting_since).getTime())>(t.sla_r||15)*60000;
  var nwc=(!cp&&t.cat==='New'&&!(t.orders>0))?'<span class="bg" style="background:#DCFCE7;color:#166534" title="No order yet">নতুন কাস্টমার</span>':'';
  var tpc=nwc+(!cp&&t.intent&&t.intent!=='other'&&t.intent!=='greeting'?'<span class="bg tp">'+esc(String(t.intent).replace(/_/g,' '))+'</span>':''),mdc=!cp&&t.mood&&!/^(neutral|calm|happy|normal)$/i.test(t.mood)?'<span class="bg md">'+esc(t.mood)+'</span>':'';
  return '<div class="th'+(un?' un':'')+(cp?' cp':'')+(sel===t.id?' on':'')+'" data-id="'+t.id+'"><div class="av"><span class="mcav">'+(t.avatar?'<img src="'+esc(t.avatar)+'" alt="" referrerpolicy="no-referrer" onerror="this.remove()">':'')+esc((t.name||'?').charAt(0).toUpperCase())+'</span><span class="mcb ico '+t.channel+'" title="'+esc(t.channel_name)+'">'+ico+'</span></div>'
  +'<div class="bd"><div class="l1"><span class="nm">'+esc(t.name)+(phTxt(t)?'<small class="mph"> · '+esc(phTxt(t))+'</small>':'')+'</span><span class="tm" title="Last message">'+fmtDT(t.last_at)+'</span></div>'
  +'<div class="l2"><span class="lm">'+(t.last_dir==='out'?(cp?'AI: ':'You: '):'')+esc(t.last||'')+'</span>'+(un?'<span class="ub">'+t.unread+'</span>':'')+'</div>'
  +callLine(t)
  +glance(t)
  +'<div class="l3">'+esc(t.channel_name)+(t.source?' <span class="srcb s-'+t.channel+'" title="Received on: '+esc(t.source)+'">'+esc(t.source)+'</span>':'')+' · Holding: '+(t.orders>0?t.orders+' order'+(t.orders===1?'':'s'):'--')+'</div>'
  +'<div class="l4">'+(un&&window.MSla?MSla.chip(t):'')+(un?'<span class="st2 aw">Awaiting</span>':(t.replied?'<span class="st2 rp">✓ Replied</span>':(t.stale?'<span class="st2 old" title="Customer message older than 7 days">Old</span>':'')))+'<span class="bg '+st+'">'+stL+'</span>'+h+tpc+mdc+mcTag(t,'bg need')+rcvBtn(t)+'</div>'+(late?'<div class="slb"><i></i><span>Reply target missed</span></div>':'')+'</div></div>'}
function money(n){return '৳'+Math.round(n).toLocaleString('en-US')}
function loadOrq(){return fetch('/admin/chat/order-requests?s=review',{headers:{Accept:'application/json'},credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){var l=document.getElementById('ibl');orq=j.requests.length;
  if(!j.requests.length){l.innerHTML='<div class="emp">No order requests waiting.</div>';return}
  l.innerHTML=j.requests.map(function(x){return '<div class="th" style="display:block;cursor:default" data-r="'+x.id+'"><div class="l1"><span class="nm">'+esc(x.name)+' · '+esc(x.phone)+'</span><span class="tm">'+ago(x.at)+'</span></div><div class="l3">'+esc(x.channel||'')+' · '+esc(x.address)+'</div><div style="margin:6px 0;font-size:13px">'+(x.items||[]).map(function(i){return esc(i.name)+' × '+i.qty}).join('<br>')+'<br><b>'+money(x.total)+'</b></div><div class="l3" style="color:#B45309">Why a request: '+esc(x.reason||'staff decision')+'</div><div style="display:flex;gap:6px;margin-top:8px"><button class="fa" data-a="create" type="button">Create order</button><button class="fa" data-a="chat" type="button">Open chat</button><button class="fa" data-a="dismiss" type="button">Dismiss</button></div></div>'}).join('');
  l.querySelectorAll('[data-r]').forEach(function(n){var id=n.dataset.r,x=j.requests.filter(function(q){return String(q.id)===id})[0];n.querySelectorAll('button').forEach(function(b){b.onclick=function(){var a=b.dataset.a;
    if(a==='chat'){f='all';sel=x.thread_id;drawF();document.getElementById('ibx').classList.add('sel');document.body.classList.add('ibsel');MChat.mount(document.getElementById('ibc'),sel,{onchange:load,focus:true});load();return}
    if(a==='create'&&!confirm('Create the real order for '+x.name+' ('+money(x.total)+')?'))return;if(a==='dismiss'&&!confirm('Dismiss this order request?'))return;
    b.disabled=true;var tok=(document.querySelector('meta[name=csrf-token]')||{}).content||'';
    fetch('/admin/chat/order-requests/'+id+'/'+a,{method:'POST',headers:{'X-CSRF-TOKEN':tok,'Accept':'application/json'},credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){if(j.ok){if(a==='create')alert('Order created: '+j.invoice);loadOrq();drawF()}else{alert(j.error||'Failed');b.disabled=false}}).catch(function(){alert('Failed');b.disabled=false})}})})})}
var bt=0;function load(){if(view==='board'&&(bt++%3===0))loadBoard();if(f==='orders')return loadOrq();return fetch('/admin/chat/threads?f='+f+'&ch='+ch+'&q='+encodeURIComponent(q),{headers:{Accept:'application/json'},credentials:'same-origin'}).then(function(r){return r.json()}).then(function(j){
  if((j.order_requests||0)!==orq||(j.human||0)!==hum||(j.reports||0)!==rep||(j.mine||0)!==mine||(j.queue||0)!==queue||(j.follow_due||0)!==fuDue||(j.wait_cust||0)!==wcN||(j.our_pending||0)!==opN||(j.overdue||0)!==odN||(j.reopened||0)!==roN||(j.missed_calls||0)!==missedN||(j.ai_now||0)!==aiNow){aiNow=j.ai_now||0;missedN=j.missed_calls||0;orq=j.order_requests||0;hum=j.human||0;rep=j.reports||0;mine=j.mine||0;queue=j.queue||0;fuDue=j.follow_due||0;wcN=j.wait_cust||0;opN=j.our_pending||0;odN=j.overdue||0;roN=j.reopened||0;drawF()}drawSum(j);var u=document.getElementById('ibu'),ah=j.ai_handled||0,old=null;(j.threads||[]).forEach(function(t){if(t.person&&t.awaiting&&t.waiting_since){var d=new Date(t.waiting_since).getTime();if(old===null||d<old)old=d}});
  var oh='';if(old!==null){var mn=Math.floor((Date.now()-old)/60000);oh='<span class="k o">Oldest waiting <b>'+durBn(mn)+'</b></span>'}
  var sv=j.svc,sh='';if(sv&&(sv.staff+sv.ai)>0){sh='<span class="k" title="Replies sent today. By staff = sent from this inbox under a staff name. Automatic order messages and replies typed in the WhatsApp phone app ('+(sv.other||0)+' today) are not counted as staff. Customer messages received today: '+sv.in+'">Today <b>'+sv.staff+'</b>by staff · <b>'+sv.ai+'</b>by AI ('+Math.round(sv.ai*100/(sv.staff+sv.ai))+'%)</span>'}
  if(f==='late'){var lim=Date.now()-30*60000;j.threads=(j.threads||[]).filter(function(t){return t.awaiting&&t.waiting_since&&new Date(t.waiting_since).getTime()<lim})}
  shD=j.share||null;drawShare();
  u.innerHTML=(j.unread?'<span class="k a"><b>'+ah+'</b>answered by AI</span>'+oh:'')+sh;if(window.MChat)MChat.badge(j.unread);
  if(waiting!==j.unread){waiting=j.unread;var uf=document.querySelector('#ibfb a[data-f=unread]');if(uf){var cn=uf.querySelector('.cn');if(waiting>0){if(!cn){cn=document.createElement('span');cn.className='cn';uf.appendChild(cn)}cn.textContent=waiting}else if(cn)cn.remove()}}
  var l=document.getElementById('ibl');if(!j.threads.length){l.innerHTML='<div class="emp">No conversations here yet.</div>';return}
  var ur=j.threads.filter(function(t){return t.awaiting&&t.status!=='resolved'}),rd=j.threads.filter(function(t){return !(t.awaiting&&t.status!=='resolved')});
  var top=l.scrollTop,html='';
  var pp=ur.filter(function(t){return t.person}),ai=ur.filter(function(t){return !t.person});
  ppIds=null;pp.sort(function(a,b){var x=a.waiting_since?new Date(a.waiting_since).getTime():Infinity,y=b.waiting_since?new Date(b.waiting_since).getTime():Infinity;return x-y});
  ppIds=pp.map(function(t){return t.id});if(pp.length)html+='<div class="sep p">Need a person<small>oldest first</small><b>'+pp.length+'</b></div>'+pp.map(function(t){return row(t)}).join('');
  if(ai.length)html+='<div class="sep a">Answered by AI, waiting on customer<b>'+ai.length+'</b></div>'+ai.map(function(t){return row(t,true)}).join('');
  if(ur.length&&rd.length)html+='<div class="sep">Others</div>';
  html+=rd.map(function(t){return row(t)}).join('');l.innerHTML=html;l.scrollTop=top;
  if(!first)l.querySelectorAll('.th.un').forEach(function(n){var id=n.dataset.id,t=j.threads.filter(function(x){return String(x.id)===id})[0];if(t&&(seen[id]===undefined||t.unread>seen[id]))n.classList.add('fl8')});
  first=false;j.threads.forEach(function(t){seen[t.id]=t.unread});
  l.querySelectorAll('.th').forEach(function(n){n.onclick=function(){sel=+n.dataset.id;l.querySelectorAll('.th').forEach(function(x){x.classList.toggle('on',x===n)});document.getElementById('ibx').classList.add('sel');document.body.classList.add('ibsel');MChat.mount(document.getElementById('ibc'),sel,{onchange:load,focus:true,next:goNext})}})})}
var ppIds=null;function goNext(cur){var a=(ppIds||[]).filter(function(i){return i!==cur});if(!a.length)return;sel=a[0];document.getElementById('ibl').querySelectorAll('.th').forEach(function(x){x.classList.toggle('on',+x.dataset.id===sel)});MChat.mount(document.getElementById('ibc'),sel,{onchange:load,focus:true,next:goNext});load()}
document.getElementById('ibq').oninput=function(){clearTimeout(tmr);q=this.value;tmr=setTimeout(load,300)};
function mm(){var bm=document.getElementById('ibm');if(bm&&window.MChat)bm.textContent=MChat.soundLabel?MChat.soundLabel():(MChat.mute?'🔕 Sound off':'🔔 Sound on')}
document.getElementById('ibback').onclick=function(){document.getElementById('ibx').classList.remove('sel');document.body.classList.remove('ibsel');sel=null;load()};
document.getElementById('iball').onclick=function(){f='all';q='';document.getElementById('ibq').value='';drawF();load()};
document.querySelectorAll('#ibvw button').forEach(function(b){b.onclick=function(){setView(b.dataset.v);load()}});setView(view);
document.getElementById('ibm').onclick=function(){if(window.MChat){MChat.cycleSound();mm()}};document.getElementById('ibup').onclick=doUpdate;
drawF();load();setInterval(function(){if(!document.hidden)load()},8000);
/* Ctrl K (or Cmd K): jump to the search box */
document.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&e.key.toLowerCase()==='k'){e.preventDefault();var s=document.getElementById('ibq');if(s){s.focus();s.select()}}});
var wait=setInterval(function(){if(window.MChat){clearInterval(wait);MChat.onNew=load;mm()}},300);
var oid=new URLSearchParams(location.search).get('open');if(oid){var w2=setInterval(function(){if(window.MChat){clearInterval(w2);sel=+oid;MChat.mount(document.getElementById('ibc'),sel,{onchange:load})}},300)}
})();
</script>
@endverbatim
@endsection
