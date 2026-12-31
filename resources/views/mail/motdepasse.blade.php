@extends('mail.cadre')
@section('m')
<p style="margin:0 0 16px;font-size:20px;font-weight:bold;color:#07472a">{{ $ar ? 'اختر كلمة مرور جديدة' : 'Choisissez un nouveau mot de passe' }}</p>
<p style="margin:0 0 20px">{{ $ar ? 'هذا الرابط صالح لمدة ساعة ولمرة واحدة. إذا لم تطلبه، تجاهل هذه الرسالة: كلمة مرورك لم تتغير.' : 'Ce lien est valable une heure et une seule fois. Si vous n’avez rien demandé, ignorez ce message : votre mot de passe reste le même.' }}</p>
<a href="{{ $lien }}" style="display:inline-block;background:#0b7d3c;color:#fff;text-decoration:none;font-weight:bold;padding:13px 22px;border-radius:8px">{{ $ar ? 'اختيار كلمة المرور' : 'Choisir mon mot de passe' }}</a>
@endsection
