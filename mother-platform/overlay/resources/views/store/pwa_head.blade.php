<script>/* phone stuck on a wide "desktop site" viewport: re-open the page inside a phone-width frame, scaled to fill the screen, so the real mobile layout shows */
(function(){try{if(window.top!==window.self)return;var sw=Math.min(screen.width||9999,screen.height||9999),iw=window.innerWidth||document.documentElement.clientWidth;
if(!(sw<=600&&iw>=700&&iw>=sw*1.5&&navigator.maxTouchPoints>0)||location.pathname.indexOf('/admin')===0)return;
var k=iw/sw,u=String(location.href).replace(/"/g,'%22');document.open();
document.write('<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>DutyFree BD</title><style>html,body{margin:0;height:100%;background:#fff;overflow:hidden}iframe{position:fixed;left:0;top:0;border:0;width:'+sw+'px;height:'+Math.ceil(innerHeight/k)+'px;transform:scale('+k+');transform-origin:0 0}</style></head><body><iframe name="dfwrap" src="'+u+'" allow="clipboard-write"></iframe></body></html>');document.close()}catch(e){}})();</script>
<script>/* inside the phone-width frame above: other sites (WhatsApp, payment pages, social) refuse to open in a frame and left a dead blank page, so anything that leaves our site opens in the whole window instead; the address bar and title follow the page */
(function(){try{if(window.top===window.self||window.name!=='dfwrap')return;var T=window.top;
function ext(u){try{var x=new URL(u,location.href);return x.origin!==location.origin&&/^https?:$/.test(x.protocol)}catch(e){return false}}
function go(u){try{T.location.href=u}catch(e){window.open(u,'_blank')}}
document.addEventListener('click',function(e){if(e.defaultPrevented||e.button||e.metaKey||e.ctrlKey||e.shiftKey)return;var a=e.target&&e.target.closest?e.target.closest('a[href]'):null;if(!a||a.target==='_blank'||a.hasAttribute('download'))return;if(ext(a.href)){e.preventDefault();go(a.href)}},true);
document.addEventListener('submit',function(e){var f=e.target;if(f&&f.tagName==='FORM'&&ext(f.action||location.href))f.target='_top'},true);
if(window.navigation&&navigation.addEventListener)navigation.addEventListener('navigate',function(e){try{if(e.navigationType!=='traverse'&&e.cancelable&&ext(e.destination.url)){e.preventDefault();go(e.destination.url)}}catch(x){}});
function sync(){try{var p=location.pathname+location.search+location.hash;if(T.location.pathname+T.location.search+T.location.hash!==p)T.history.replaceState(null,'',p);if(document.title)T.document.title=document.title}catch(e){}}
sync();window.addEventListener('load',sync);window.addEventListener('hashchange',sync)}catch(e){}})();</script>
<link rel="manifest" href="/manifest.webmanifest"><link rel="apple-touch-icon" sizes="180x180" href="/pwa/apple-touch-180-v4.png"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="DutyFreeBD"><meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<style>#dfsp{display:none;position:fixed;inset:0;z-index:2147483000;background:#fff;align-items:center;justify-content:center;flex-direction:column;gap:14px;transition:opacity .25s}#dfsp img{width:104px;height:auto}#dfsp i{width:34px;height:3px;border-radius:3px;background:#FFE1CF;position:relative;overflow:hidden}#dfsp i:after{content:"";position:absolute;left:-40%;top:0;width:40%;height:100%;background:#F95505;animation:dfsl 1s linear infinite}@keyframes dfsl{to{left:100%}}@media (display-mode:standalone){#dfsp.on{display:flex}}</style>

<script>/* installed-app mode (Android + iOS): phone layout only, safe areas, no web-only promos */
(function(){try{var d=document.documentElement,sa=(window.matchMedia&&matchMedia('(display-mode: standalone)').matches)||(window.matchMedia&&matchMedia('(display-mode: fullscreen)').matches)||navigator.standalone===true;if(!sa)return;
var ua=navigator.userAgent||'',ios=/iPhone|iPad|iPod/.test(ua)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
d.classList.add('df-app',ios?'df-ios':'df-android');
var v=document.querySelector('meta[name=viewport]');if(v){var w=Math.min(screen.width||9999,screen.height||9999);v.setAttribute('content',(w>600?'width=430,':'width=device-width,')+'initial-scale=1,viewport-fit=cover')}
}catch(e){}})();</script>
<style>
.df-app{-webkit-text-size-adjust:100%;overscroll-behavior-y:none}
.df-app,.df-app *{-webkit-tap-highlight-color:transparent}
.df-app body{padding-top:env(safe-area-inset-top);-webkit-touch-callout:none}
.df-app a,.df-app button,.df-app label,.df-app summary{touch-action:manipulation}
.df-app button,.df-app .btn,.df-app nav a{-webkit-user-select:none;user-select:none}
.df-app input,.df-app select,.df-app textarea{font-size:16px!important}
.df-app .bn{padding-bottom:env(safe-area-inset-bottom);height:calc(72px + env(safe-area-inset-bottom))}
.df-app body{padding-bottom:calc(76px + env(safe-area-inset-bottom))}
.df-app #dfapp,.df-app .dfs,.df-app #dfi{display:none!important}
.df-app .call,.df-app .ts{display:none!important}
.df-app .au{padding-top:14px}
</style>
