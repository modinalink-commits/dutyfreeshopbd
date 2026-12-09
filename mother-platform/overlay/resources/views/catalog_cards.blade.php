@extends('layout')@section('title','Catalogue Cards')
@section('body')
<h1 style="margin:0 0 4px">Catalogue Cards</h1>
<span style="font-size:13px;color:#6B7280">Cigarette &amp; Vape: 600 × 600 px, 1:1. Logo on the left, the real pack (unchanged ratio) in the middle, product name from the system, "Product Information / Catalog Collection" label and the 18+ warning at the bottom. Each card is drawn from the product's own image and name.</span>
<form method="get" style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap"><select name="cat"><option value="sample">5 categories sample</option><option value="smoke" {{ request("cat")==="smoke" ? "selected" : "" }}>Cigarette &amp; Vape (all)</option></select><input name="q" value="{{ $q }}" placeholder="Search name, brand or SKU" style="min-width:220px"><button>Search</button><button type="button" class="g" id="ccAll">Download this page (all)</button></form>
<style>.ccG{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:12px;margin-top:12px}.ccG>div{border:1px solid #CED4DA;border-radius:10px;padding:8px;background:#fff}.ccG canvas{width:100%;height:auto;aspect-ratio:1/1;display:block;border:1px solid #E5E7EB}.ccG small{display:block;color:#6B7280;font-size:11px;margin:4px 0}</style>
<div class="ccG">
@foreach($prods as $p)
<div data-n="{{ $p->name }}" data-s="{{ $p->sub }}" data-img="{{ $p->image }}" data-f="{{ $p->sku ?: $p->id }}" data-k="{{ in_array($p->category_id, $smokeIds) ? 1 : 0 }}"><canvas width="600" height="600"></canvas><small>{{ $p->name }}</small><button type="button" class="g ccDl" style="padding:4px 10px;font-size:12px">Download PNG</button></div>
@endforeach
</div>
@if($prods->isEmpty())<div class="card" style="margin-top:12px">No Cigarette &amp; Vape product with an image found.</div>@endif
<div style="margin-top:12px">{{ $prods->links() }}</div>
<script>
(function(){
var NAVY='#0C161F',ORG='#F58220';
function load(src){return new Promise(function(ok,no){var i=new Image();i.onload=function(){ok(i)};i.onerror=function(){no(new Error('image'))};i.src=src})}
function fit(c,t,w,s,min,wt){var z=s;for(;z>min;z--){c.font=wt+' '+z+'px Inter, Arial, sans-serif';if(c.measureText(t).width<=w)break}return z}
function wrap(c,t,w){var ws=t.split(/\s+/),ls=[],cur='';ws.forEach(function(x){var n=cur?cur+' '+x:x;if(c.measureText(n).width>w&&cur){ls.push(cur);cur=x}else cur=n});if(cur)ls.push(cur);return ls}
var logoP=load('/brand/logo-navy.png').catch(function(){return null});
var fontP=Promise.all([['400','inter-latin-400-normal'],['600','inter-latin-600-normal'],['700','inter-latin-700-normal']].map(function(f){var ff=new FontFace('Inter','url(/fonts/'+f[1]+'.woff2)',{weight:f[0]});return ff.load().then(function(x){document.fonts.add(x)}).catch(function(){})}));
function draw(box){
  var cv=box.querySelector('canvas'),c=cv.getContext('2d'),name=box.dataset.n||'',sub=box.dataset.s||'';
  return Promise.all([load(box.dataset.img),logoP,fontP]).then(function(r){
    var im=r[0],lg=r[1];
    c.fillStyle='#fff';c.fillRect(0,0,600,600);
    c.strokeStyle='#E5E7EB';c.lineWidth=1;c.strokeRect(.5,.5,599,599);
    if(lg){var lw=104,lh=lg.height*lw/lg.width;c.drawImage(lg,26,22,lw,lh)}
    c.textAlign='right';c.fillStyle=ORG;c.font='700 11px Inter, Arial, sans-serif';c.fillText('PRODUCT INFORMATION',574,34);
    c.fillStyle='#6B7280';c.font='400 11px Inter, Arial, sans-serif';c.fillText('Catalog Collection',574,50);
    c.strokeStyle='#E5E7EB';c.beginPath();c.moveTo(26,70);c.lineTo(574,70);c.stroke();
    var aw=400,ah=370,sc=Math.min(aw/im.width,ah/im.height),w=im.width*sc,h=im.height*sc,x=(600-w)/2,y=80+(ah-h)/2;
    c.drawImage(im,x,y,w,h);
    c.textAlign='center';c.fillStyle=NAVY;
    c.font='700 22px Inter, Arial, sans-serif';var ls=wrap(c,name,520);if(ls.length>2){ls=ls.slice(0,2);ls[1]=ls[1].replace(/\s*\S*$/,'')+'\u2026'}
    var ty=ls.length>1?486:500;ls.forEach(function(l,i){var z=fit(c,l,520,22,14,'700');c.font='700 '+z+'px Inter, Arial, sans-serif';c.fillText(l,300,ty+i*26)});
    if(sub){c.fillStyle='#6B7280';c.font='400 13px Inter, Arial, sans-serif';c.fillText(sub,300,ty+ls.length*26+2)}
    c.fillStyle='#F3F4F6';c.fillRect(0,560,600,40);c.fillStyle=NAVY;c.font='600 11px Inter, Arial, sans-serif';
    c.fillText(box.dataset.k==='1'?'18+ Only \u2022 Tobacco seriously damages health \u2022 Not for sale to minors':'dutyfreebd.com',300,584);
    box.dataset.ok='1';
  }).catch(function(){box.querySelector('small').textContent=name+' - image could not be loaded'})
}
function save(box){draw(box).then(function(){try{box.querySelector('canvas').toBlob(function(b){if(!b)return;var a=document.createElement('a');a.href=URL.createObjectURL(b);a.download='catalog-'+String(box.dataset.f).replace(/[^\w.-]+/g,'_')+'.png';document.body.appendChild(a);a.click();setTimeout(function(){URL.revokeObjectURL(a.href);a.remove()},500)},'image/png')}catch(e){alert('This image blocks export (different host).')}})}
var boxes=[].slice.call(document.querySelectorAll('.ccG>div'));
boxes.forEach(function(b){draw(b);b.querySelector('.ccDl').onclick=function(){save(b)}});
document.getElementById('ccAll').onclick=function(){boxes.forEach(function(b,i){setTimeout(function(){save(b)},i*350)})};
})();
</script>
@endsection
