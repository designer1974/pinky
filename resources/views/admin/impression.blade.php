@extends('admin.cadre') @section('t', 'Impression')
@section('c')
<div class="hd"><h1>Station d’impression</h1></div>
<section class="im"><h2 id="et">Station arrêtée</h2><p id="ex">Ouvrez cette page sur l’ordinateur relié à l’imprimante d’étiquettes, puis démarrez. Chaque commande confirmée imprime deux étiquettes A7 : une pour le colis, une pour le magasin.</p><button class="b l" id="go" type="button" style="margin-top:16px">Démarrer</button></section>
<div class="g2"><section class="bx"><h2>Dernières étiquettes</h2>@forelse ($l as $j)<div class="vi"><li><a href="{{ route('admin.commande', $j->order_id) }}">{{ $j->order->number }}</a><span class="sm mut">{{ $j->printed_at ? 'Imprimée, '.$j->printed_at->format('d/m à H:i') : 'En attente' }}</span></li></div>@empty<p class="mut">Rien à imprimer.</p>@endforelse</section>
<section class="bx"><h2>Réglage unique du poste</h2><ol style="margin:0;padding-inline-start:20px;display:grid;gap:8px"><li>Choisissez l’imprimante d’étiquettes comme imprimante par défaut, papier 74 × 105 mm.</li><li>Lancez Chrome avec l’option <code>--kiosk-printing</code> : les étiquettes sortent alors sans fenêtre de confirmation.</li><li>Laissez cet onglet ouvert pendant la journée.</li></ol></section></div>
@endsection
@section('js')<script>
{let on=false,occupe=false;const h={'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,Accept:'application/json'};
const pas=async()=>{if(!on||occupe)return;occupe=true;try{const r=await fetch({{ Js::from(route('admin.impression.suivant')) }},{method:'POST',headers:h});if(!r.ok)throw 0;const j=await r.json();
 if(j&&j.id){$('et').textContent='Impression de '+j.numero;const f=document.createElement('iframe');f.style.cssText='position:fixed;left:-999px;width:74mm;height:105mm;border:0';f.src=j.url;document.body.append(f);await new Promise(o=>f.onload=o);f.contentWindow.focus();f.contentWindow.print();await fetch(j.fait,{method:'POST',headers:h});setTimeout(()=>f.remove(),60000);occupe=false;return setTimeout(pas,1500)}
 $('et').textContent='En attente de commandes'}catch(e){$('et').textContent='Connexion perdue, nouvel essai…'}occupe=false};
$('go').onclick=()=>{on=!on;$('go').textContent=on?'Arrêter':'Démarrer';$('et').textContent=on?'En attente de commandes':'Station arrêtée';pas()};setInterval(pas,5000)}
</script>@endsection
