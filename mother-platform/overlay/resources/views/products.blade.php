@extends('layout')@section('title','Catalog')
@section('body')
@php $q = http_build_query(request()->only('q','published')); @endphp
<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:14px"><div style="flex:1;min-width:240px"><h1 style="margin:0">Catalog: Products, Categories, Brands</h1><span style="font-size:13px;color:#6B7280">Product table with price block, variants, categories (3 levels), brands and reviews.</span></div>
<span style="display:inline-flex;gap:6px;font-size:12px;font-weight:600;color:#F95505;background:#FFF1E8;border-radius:8px;padding:6px 10px">⬇ Download: <a target="_blank" href="/admin/m/r-products/export/pdf?{{ $q }}">PDF</a> · <a href="/admin/m/r-products/export/xls?{{ $q }}">Excel</a> · <a href="/admin/m/r-products/export/doc?{{ $q }}">Word</a> · <a href="/admin/m/r-products/export/csv?{{ $q }}">CSV</a></span>
<form method="post" action="/admin/products/seo-autofill" style="display:inline" onsubmit="return confirm('Fill all empty SEO fields (title, description, keywords, URL) for every product? Fields you already wrote stay unchanged.')">@csrf<input type="hidden" name="mode" value="empty"><button class="btn g" type="submit">Auto-fill SEO (all products)</button></form><a class="btn g" href="#import" onclick="document.getElementById('import').style.display='block'">Import products</a><a class="btn" href="/admin/products/new">Add product</a> <a class="btn" href="/admin/products/from-image" style="background:#0C161F">+ Create from Image</a></div>
@if(session('err'))<div class="card" style="color:#b91c1c;border:1px solid #b91c1c">{{ session('err') }}</div>@endif
@if(session('ok'))<div class="card" style="color:#166534">{{ session('ok') }}</div>@endif
@if($errors->any())<div class="card err">{{ $errors->first() }}</div>@endif
<div id="import" class="card" style="display:none"><b>Import / export products (Excel CSV)</b><form method="post" action="/admin/products/import" enctype="multipart/form-data" style="display:flex;gap:8px;align-items:center;margin-top:8px;flex-wrap:wrap">@csrf<input type="file" name="file" accept=".csv,text/csv" required style="width:auto"><button>Import</button><a href="/admin/products-template.csv">Download template</a><span style="font-size:12px;color:#6B7280">Same SKU updates the product; new rows stay unpublished.</span></form></div>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(160px,1fr));margin-bottom:16px">@foreach($stats as [$l,$v,$n])<div class="card k" style="margin:0"><span style="font-size:13px">{{ $l }}</span><b style="font-size:26px">{{ $v }}</b><span style="color:#F95505;font-weight:600">{{ $n }}</span></div>@endforeach</div>
<form class="card" style="display:flex;gap:8px;flex-wrap:wrap"><input name="q" value="{{ request('q') }}" placeholder="name or SKU" style="flex:1;min-width:180px">
<select name="category_id" style="max-width:180px"><option value="">Category: all</option>@foreach($cats as $c)<option value="{{ $c->id }}" {{ request('category_id')==$c->id?'selected':'' }}>{{ $c->name }}</option>@endforeach</select>
<select name="sub" id="fSub" data-v="{{ request('sub') }}" style="max-width:180px"><option value="">Sub category: all</option></select>
<select name="sub_sub" id="fChild" data-v="{{ request('sub_sub') }}" style="max-width:180px"><option value="">Child category: all</option></select>
<select name="brand_id" style="max-width:160px"><option value="">Brand: all</option>@foreach($brands as $b)<option value="{{ $b->id }}" {{ request('brand_id')==$b->id?'selected':'' }}>{{ $b->name }}</option>@endforeach</select>
<select name="published" style="max-width:150px"><option value="">Status: all</option><option value="1" {{ request('published')==='1'?'selected':'' }}>Published</option><option value="0" {{ request('published')==='0'?'selected':'' }}>Unpublished</option></select>
<select name="stock" style="max-width:150px"><option value="">Stock: all</option><option value="low" {{ request('stock')==='low'?'selected':'' }}>Low (1-5)</option><option value="out" {{ request('stock')==='out'?'selected':'' }}>Out of stock</option></select><button>Filter</button></form>
<script type="application/json" id="subTree">{!! json_encode($subTree, JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP) !!}</script>
@verbatim<script>(function(){var T=JSON.parse(document.getElementById('subTree').textContent||'{}'),cat=document.querySelector('select[name=category_id]'),sub=document.getElementById('fSub'),ch=document.getElementById('fChild'),cs=sub.dataset.v,cc=ch.dataset.v;
function fill(sel,items,v,lbl){sel.innerHTML='<option value="">'+lbl+'</option>';items.forEach(function(n){var o=document.createElement('option');o.value=n;o.textContent=n;if(n===v)o.selected=true;sel.appendChild(o)})}
function subs(){var m={};Object.keys(T).forEach(function(k){if(!cat.value||k===cat.value)Object.keys(T[k]).forEach(function(s){m[s]=(m[s]||[]).concat(T[k][s])})});return m}
function draw(keepSub,keepCh){var m=subs(),names=Object.keys(m).sort(function(a,b){return a.localeCompare(b)});fill(sub,names,keepSub,'Sub category: all');if(keepSub&&names.indexOf(keepSub)<0){var o=document.createElement('option');o.value=keepSub;o.textContent=keepSub;o.selected=true;sub.appendChild(o);m[keepSub]=[]}
var kids=[];if(sub.value){kids=(m[sub.value]||[])}else{Object.keys(m).forEach(function(s){kids=kids.concat(m[s])})}kids=kids.filter(function(x,i){return kids.indexOf(x)===i}).sort();fill(ch,kids,keepCh,'Child category: all');if(keepCh&&kids.indexOf(keepCh)<0){var p=document.createElement('option');p.value=keepCh;p.textContent=keepCh;p.selected=true;ch.appendChild(p)}}
draw(cs,cc);cat.addEventListener('change',function(){draw('','')});sub.addEventListener('change',function(){draw(sub.value,'')});})();</script>@endverbatim
<form method="post" action="/admin/products/bulk" id="pbulk" class="card">@csrf
<div style="display:flex;gap:8px;align-items:center;margin-bottom:10px;flex-wrap:wrap"><b>Product list</b><span style="flex:1"></span><select name="action" style="width:auto"><option value="publish">Publish selected</option><option value="unpublish">Unpublish selected</option></select><button class="g">Apply</button></div>
@unless($smsOn)<p style="font-size:12px;color:#C2410C;margin:0 0 8px">SMS on publish / unpublish: add <b>owner_phone</b> (and optional <b>manager_phones</b>) in <a href="/admin/m/settings">Site settings</a>. SMS are queued and go out once the SMS provider is connected.</p>@endunless
<style>
.catalog-table{min-width:880px}.catalog-table thead th{padding:10px 12px;font-size:12px;font-weight:600;background:#FAFBFC;vertical-align:middle}
.catalog-table th,.catalog-table td{padding-left:12px;padding-right:12px}.catalog-table tbody td{padding-top:9px;padding-bottom:9px;vertical-align:middle;border-top:1px solid #EEF1F5}
.catalog-table tbody tr:hover{background:#F8FAFC}.catalog-table .pc{min-width:300px}
.catalog-product-cell{display:flex;align-items:center;gap:10px;min-width:0}.catalog-product-info{min-width:0}
.catalog-product-thumb{width:44px;height:44px;object-fit:contain;background:#fff;border:1px solid #EEF1F5;border-radius:6px;padding:2px;flex-shrink:0}
.catalog-table .product-name{font-weight:600;line-height:1.25}.catalog-table .product-sku{margin-top:2px;font-size:11px;color:#8B93A1}
.catalog-table .pcat{font-size:12px;line-height:1.35}.catalog-table .pcat span{color:#8B93A1}
.catalog-table .pill{font-size:11px;padding:2px 8px}.catalog-table .act .btn,.catalog-table .act button{height:32px;padding:0 10px;font-size:12px}.catalog-table td.act{display:flex;gap:6px;align-items:center;flex-wrap:nowrap}.catalog-table .act .btn,.catalog-table .act button{margin:0;display:inline-flex;align-items:center;justify-content:center;box-sizing:border-box;line-height:1}
</style>
<style id="prod-mobile">
@media(max-width:900px){
table.catalog-table,table.catalog-table tbody{display:block;width:100%}
table.catalog-table thead{display:none}
table.catalog-table tbody tr{display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:6px 10px;align-items:start;padding:10px;margin:0 0 10px;border:1px solid #E5E7EB;border-radius:12px;background:#fff}
table.catalog-table tbody td{display:block;border:0!important;padding:0!important;min-width:0!important;width:auto!important;white-space:normal;background:transparent!important}
table.catalog-table tbody td>*{max-width:100%}
table.catalog-table tbody td:nth-child(1){grid-column:1;grid-row:1/span 5}
table.catalog-table tbody td:nth-child(n+2){grid-column:2/-1}
table.catalog-table tbody td[colspan]{grid-column:1/-1}
table.catalog-table{min-width:0!important;width:100%!important}
table.catalog-table tbody tr{box-sizing:border-box;width:100%!important;grid-auto-rows:auto}
table.catalog-table tbody tr,table.catalog-table tbody td{height:auto!important;max-height:none!important;overflow:visible!important}
table.catalog-table tbody td{position:static!important}
table.catalog-table tbody td.mc-h{display:none!important}
table.catalog-table tbody td *{white-space:normal!important}
table.catalog-table tbody td:nth-child(6){grid-column:2/-1}
table.catalog-table tbody td:last-child{display:flex;flex-wrap:wrap;gap:6px;border-top:1px solid #F1F5F9!important;padding-top:8px!important}
}
</style>
<div style="overflow-x:auto"><table class="catalog-table"><thead><tr><th><input type="checkbox" style="width:auto" onclick="document.querySelectorAll('#pbulk input[name=\'ids[]\']').forEach(c=>c.checked=this.checked)"></th><th class="pc">Product</th><th>Category · Brand</th><th>Price block</th><th>Stock</th><th>Status</th><th>Action</th></tr></thead><tbody>
@forelse($products as $p)@php $sale = (float)$p->price; $offer = $p->offer_price !== null ? (float)$p->offer_price : null; $sell = $offer ?? $sale; $__adm = \App\Support\ProfitFloor::admin(); $__avg = \App\Support\ProfitFloor::base($p); $m = $__avg > 0 ? round(($sell - $__avg) / $__avg * 100, 1) : 0; $__stt = !empty($p->parent_product_id) ? ['Single Packet', '#6B7280'] : \App\Support\ProfitFloor::state($__avg, $sell); $st = !$p->published ? ['Unpublished',''] : ($p->stock <= 0 ? [(\App\Support\StockGuard::stockLabel($p) === 'Out of Stock' ? 'Hidden · Out of Stock' : 'Sourcing Stock'),'red'] : ($p->stock <= 5 ? [(\App\Support\StockGuard::mode($p->category_id ?? null) === 'STOCK_CONTROLLED' ? 'Low' : 'Sourcing Stock'),''] : ['Active','ok'])); @endphp
<tr><td><input type="checkbox" name="ids[]" value="{{ $p->id }}" style="width:auto"></td><td class="pc"><div class="catalog-product-cell"><img class="catalog-product-thumb" src="{{ $p->image ?: '/product-placeholder' }}" alt="{{ $p->name }}" loading="lazy" width="44" height="44" referrerpolicy="no-referrer" onerror="this.onerror=null;this.src='/product-placeholder'"><div class="catalog-product-info"><div class="product-name">{{ $p->name }}</div><div class="product-sku">SKU: {{ $p->sku ?: $p->id }}{{ $p->size ? ' · '.$p->size : '' }}</div></div></div></td><td class="pcat">{{ $p->category ?: '—' }}<br><span>Brand: {{ $p->brand ?: '—' }}</span></td>
<td style="font-size:12px">@if($__adm)<b>FIFO Batch Cost {{ number_format($__avg, 2) }}</b> · @endif Sale {{ number_format($sale) }}@if($offer !== null) · Offer {{ number_format($offer) }}@endif @if($__adm)· Profit {{ $m }}% · <b style="color:{{ $__stt[1] }}">{{ $__stt[0] }}</b>@endif</td>
<td>{{ $p->stock }}</td><td><span class="pill {{ $st[1] }}">{{ $st[0] }}</span></td>
<td class="act" style="white-space:nowrap"><a class="btn g" href="/admin/products/{{ $p->id }}/edit">Edit</a> <button class="g" formaction="/admin/products/{{ $p->id }}/toggle">{{ $p->published?'Unpublish':'Publish' }}</button> <button class="g" style="color:#b91c1c;border-color:#b91c1c" formaction="/admin/products/{{ $p->id }}/delete" onclick="return confirm('Delete this product permanently? This cannot be undone.')">Delete</button></td></tr>
@empty<tr><td colspan="7">No products yet. Add one or import a CSV.</td></tr>@endforelse</tbody></table></div>{{ $products->links('pagination.global', ['perSel'=>true]) }}</form>
<div class="grid" style="grid-template-columns:repeat(auto-fit,minmax(240px,1fr))"><a class="card" href="/admin/m/reviews" style="margin:0;text-decoration:none;color:inherit"><b>Reviews: approve, hide, reply</b><br><span style="color:#F95505;font-size:13px">Open</span></a><a class="card" href="/admin/taxonomy" style="margin:0;text-decoration:none;color:inherit"><b>Category tree and brands</b><br><span style="color:#F95505;font-size:13px">Open</span></a><a class="card" href="/admin/m/variants" style="margin:0;text-decoration:none;color:inherit"><b>Variants and attributes</b><br><span style="color:#F95505;font-size:13px">Open</span></a><a class="card" href="/admin/m/stock-log" style="margin:0;text-decoration:none;color:inherit"><b>Stock log</b><br><span style="color:#F95505;font-size:13px">Open</span></a></div>
@endsection
