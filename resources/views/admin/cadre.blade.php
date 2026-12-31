@php $u = auth()->user(); $nom = App\Models\Setting::lire('contenu')['entete']['nom'][0]; $r = request()->route()->getName();
$nav = [['admin.tableau', 'Tableau de bord', null, ['admin.tableau']], ['admin.commandes', 'Commandes', 'commandes', ['admin.commandes', 'admin.commande']], ['admin.impression', 'Impression', 'etiquettes', ['admin.impression']], ['admin.produits', 'Produits', 'produits', ['admin.produits', 'admin.produit', 'admin.produit.nouveau']], ['admin.clients', 'Clients', 'clients', ['admin.clients']], ['admin.alertes', 'Alertes', 'alertes', ['admin.alertes']], ['admin.visiteurs', 'Visiteurs', 'visiteurs', ['admin.visiteurs']], ['admin.site', 'Site', 'site', ['admin.site']], ['admin.equipe', 'Équipe', 'equipe', ['admin.equipe']], ['admin.reglages', 'Réglages', 'reglages', ['admin.reglages']]]; @endphp
@extends('partials.page', ['titre' => trim($__env->yieldContent('t')).' · '.$nom])
@section('tete')<meta name="robots" content="noindex"><link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">@endsection
@section('corps')
<header><div class="w bar"><button id="burger" type="button" aria-label="Menu" aria-expanded="false" aria-controls="nav"><svg class="i"><use href="#menu"/></svg></button><a class="logo" href="{{ route('admin.tableau') }}"><svg class="i"><use href="#leaf"/></svg>{{ $nom }}</a><span class="sp"></span><a class="lk sm" style="display:inline-flex;align-items:center" href="/" target="_blank">Voir le site</a><form method="post" action="{{ route('admin.sortie') }}">@csrf<button class="lk sm">Sortir</button></form></div>
<nav id="nav"><div class="w">@foreach ($nav as [$ro, $t, $s, $in]) @if (! $s || $u->peut($s))<a href="{{ route($ro) }}" @if (in_array($r, $in)) aria-current="page" @endif>{{ $t }}@if ($s === 'commandes')<span class="nb" id="nb" hidden></span>@endif</a>@endif @endforeach</div></nav></header>
<main class="w">
@if (session('ok'))<p class="msg" role="status">{{ session('ok') }}</p>@endif
@if ($errors->any())<div class="msg no" role="alert">@foreach (array_unique($errors->all()) as $e)<div>{{ $e }}</div>@endforeach</div>@endif
@yield('c')
</main>
<script>
const $=i=>document.getElementById(i),direct=[];
$('burger').onclick=e=>{const o=$('nav').classList.toggle('open');e.currentTarget.setAttribute('aria-expanded',o)};
document.addEventListener('submit',e=>{const q=e.target.dataset.sur;if(q&&!confirm(q)){e.preventDefault();return}setTimeout(()=>e.target.querySelectorAll('button:not([type=button])').forEach(b=>b.disabled=true))});
direct.push(d=>{const n=$('nb');if(n){n.textContent=d.nouvelles;n.hidden=!d.nouvelles;n.title=d.nouvelles+' à confirmer'}});
const el=(t,x,c)=>{const e=document.createElement(t);if(x!=null)e.textContent=x;if(c)e.className=c;return e};
direct.push(d=>{if(!('enligne' in d))return;if($('enl'))$('enl').textContent=d.enligne;const l=$('vis');if(!l)return;l.replaceChildren(...d.visiteurs.map(v=>{const i=el('li'),g=el('div');g.append(el('b',v.page),el('div',v.appareil+' · '+v.langue+' · depuis '+v.depuis+' min','sm mut'));i.append(g);if(v.panier)i.append(el('span',v.panier+' au panier','st'));return i}));if(!d.visiteurs.length)l.append(el('li','Personne sur le site en ce moment.','mut'))});
const tour=async()=>{if(!document.hidden)try{const r=await fetch(@json(route('admin.direct')),{headers:{Accept:'application/json'}});if(r.status===401)return location.reload();if(r.ok){const d=await r.json();direct.forEach(f=>f(d))}}catch(e){}};
addEventListener('DOMContentLoaded',()=>{tour();setInterval(tour,10000)});
</script>
@yield('js')
@endsection
