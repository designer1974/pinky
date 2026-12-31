@extends('admin.cadre') @section('t', 'Équipe')
@section('c')
<div class="hd"><h1>Équipe et rôles</h1></div>
<div class="g2"><div>@foreach ([...$l, null] as $u)<details class="se" @if (! $u) id="nouveau" @endif><summary>{{ $u ? $u->name : 'Ajouter une personne' }}@if ($u)<span class="mut sm" style="font-weight:400;margin-inline-start:10px">{{ $roles[$u->role]['nom'] }}{{ $u->active ? '' : ' · accès coupé' }}</span>@endif</summary><form method="post" action="{{ route('admin.equipe.enregistrer', $u) }}">@csrf
<div class="fr2"><div class="f"><label>Nom<input name="name" value="{{ $u?->name }}" required></label></div><div class="f"><label>E-mail<input name="email" type="email" value="{{ $u?->email }}" autocomplete="off" required></label></div></div>
<div class="fr2"><div class="f"><label>Rôle<select name="role">@foreach ($roles as $k => $r)<option value="{{ $k }}" @selected(($u?->role ?? 'commandes') === $k)>{{ $r['nom'] }}</option>@endforeach</select></label></div><div class="f"><label>{{ $u ? 'Nouveau mot de passe (vide : inchangé)' : 'Mot de passe (12 caractères minimum)' }}<input name="password" type="password" minlength="12" autocomplete="new-password" @required(! $u)></label></div></div>
@if ($u)<label class="ck"><input type="checkbox" name="active" value="1" @checked($u->active)>Accès actif</label>@endif<button class="b" style="margin-top:8px">Enregistrer</button></form></details>@endforeach</div>
<section class="bx"><h2>Ce que chaque rôle peut faire</h2><ul class="vi">@foreach ($roles as $r)<li><div><b>{{ $r['nom'] }}</b><div class="sm mut">{{ $r['texte'] }}</div></div></li>@endforeach</ul></section></div>
@endsection
