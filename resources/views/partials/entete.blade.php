<header><div class="w bar">
<button id="burger" aria-expanded="false" aria-controls="nav" aria-label="Menu / القائمة"><svg class="i"><use href="#menu"/></svg></button>
<a class="logo" href="#accueil"><svg class="i"><use href="#leaf"/></svg><span data-ar="{{ $c['entete']['nom'][1] }}">{{ $c['entete']['nom'][0] }}</span></a>
<div class="search"><svg class="i"><use href="#find"/></svg><input id="q" type="search" autocomplete="off" aria-label="Rechercher / بحث" placeholder="Rechercher un produit"><div id="qi" aria-hidden="true"></div><div id="sr" hidden></div></div>
<button id="lg" data-l="ar" lang="ar">عربي</button>
<a class="uc" href="{{ route('compte') }}" aria-label="Mon compte / حسابي"><svg class="i"><use href="#user"/></svg></a>
<button class="cb" id="openCart" aria-label="Panier / السلة"><span><svg class="i"><use href="#cart"/></svg><i id="n">0</i></span><b id="hTot"></b></button>
</div><nav id="nav"><div class="w" id="cats"></div></nav></header>
