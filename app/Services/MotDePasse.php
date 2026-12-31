<?php
namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Auth\User as Compte;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Liens de nouveau mot de passe : à usage unique, seule l'empreinte du lien est conservée */
class MotDePasse
{
    private static function cle(string $jeton): string
    {
        return 'mdp:'.hash('sha256', $jeton);
    }

    public static function lien(Compte $c, int $minutes = 60): string
    {
        $qui = ($c instanceof Customer ? 'client' : 'admin').':'.$c->id;
        if ($ancien = Cache::get("mdp-de:$qui")) {
            Cache::forget($ancien);
        }
        $j = Str::random(48);
        Cache::put(self::cle($j), $qui.':'.substr(hash('sha256', $c->password), 0, 16), now()->addMinutes($minutes));
        Cache::put("mdp-de:$qui", self::cle($j), now()->addMinutes($minutes));
        return route('mdp', $j);
    }

    public static function compte(string $jeton): ?Compte
    {
        $v = explode(':', (string) Cache::get(self::cle($jeton)));
        if (count($v) !== 3) {
            return null;
        }
        $c = $v[0] === 'client' ? Customer::find($v[1]) : User::where('active', true)->find($v[1]);
        return $c && hash_equals($v[2], substr(hash('sha256', $c->password), 0, 16)) ? $c : null;
    }

    public static function changer(Compte $c, string $mdp, ?string $jeton = null): void
    {
        $c->password = $mdp;
        $c->setRememberToken(Str::random(60)); // déconnecte les autres appareils
        $c->save();
        $jeton && Cache::forget(self::cle($jeton));
    }

    public static function courrierActif(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    public static function envoyer(Compte $c): void
    {
        $ar = $c instanceof Customer && $c->lang === 'ar';
        rescue(fn () => Mail::to($c->email)->send(new \App\Mail\NouveauMotDePasse(self::lien($c), $ar)));
    }

    /** Empreinte gardée en session : si le mot de passe change ailleurs, la session s'arrête */
    public static function empreinte(Compte $c): string
    {
        return substr(hash('sha256', $c->password), 0, 24);
    }
}
