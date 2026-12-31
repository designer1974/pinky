<?php
namespace App\Providers;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /** Boîte d'envoi réglée dans l'administration. Le mot de passe est chiffré en base. */
    public function boot(): void
    {
        if (app()->runningInConsole() && in_array($_SERVER['argv'][1] ?? '', ['optimize', 'config:cache'], true)) {
            return; // le mot de passe ne doit pas entrer dans la configuration en cache
        }
        $c = rescue(fn () => Setting::lire('courrier'), [], false);
        if (! empty($c['actif']) && ($mdp = rescue(fn () => Crypt::decryptString($c['mdp']), null, false))) {
            config([
                'mail.default' => 'smtp', 'mail.mailers.smtp.host' => $c['hote'], 'mail.mailers.smtp.port' => (int) $c['port'], 'mail.mailers.smtp.scheme' => (int) $c['port'] === 465 ? 'smtps' : 'smtp',
                'mail.mailers.smtp.username' => $c['adresse'], 'mail.mailers.smtp.password' => $mdp, 'mail.mailers.smtp.timeout' => 12,
                'mail.from.address' => $c['adresse'], 'mail.from.name' => $c['nom'],
            ]);
        }
    }
}
