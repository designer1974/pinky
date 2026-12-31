@php [$t, $ty] = $def; @endphp
@switch($ty)
@case('texte') @case('long')
<div class="fr2">@foreach ([0 => 'français', 1 => 'arabe'] as $j => $la)<div class="f"><label>{{ $t }}, {{ $la }}@if ($ty === 'long')<textarea name="{{ $k }}[{{ $j }}]" @if ($j) dir="rtl" lang="ar" @endif required>{{ $v[$j] ?? '' }}</textarea>@else<input name="{{ $k }}[{{ $j }}]" value="{{ $v[$j] ?? '' }}" @if ($j) dir="rtl" lang="ar" @endif required>@endif</label></div>@endforeach</div>
@break
@case('case')<label class="ck"><input type="checkbox" name="{{ $k }}" value="1" @checked($v ?? true)>{{ $t }}</label>@break
@case('icone')<div class="f"><label>{{ $t }}<select name="{{ $k }}">@foreach (['cash' => 'Billet', 'truck' => 'Camion', 'ok' => 'Coche', 'leaf' => 'Feuille', 'card' => 'Carte', 'bank' => 'Banque', 'bell' => 'Cloche'] as $o => $n)<option value="{{ $o }}" @selected($v === $o)>{{ $n }}</option>@endforeach</select></label></div>@break
@case('image')<div class="f"><label>{{ $t }}@if ($v)<img src="{{ $v }}" alt="" style="height:90px;margin:4px 0">@endif<input type="file" name="{{ $fichier }}" accept="image/jpeg,image/png,image/webp"></label>@if ($v)<label class="ck"><input type="checkbox" name="{{ $k }}" value="{{ $v }}" checked>Garder l’image actuelle</label>@endif</div>@break
@default<div class="f"><label>{{ $t }}<input name="{{ $k }}" value="{{ $v }}" dir="ltr" required></label></div>
@endswitch
