<?php
namespace App\Http\Middleware;

use App\Services\MotDePasse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Ferme la session d'un compte dont le mot de passe a changé depuis la connexion */
class SessionValide
{
    public function handle(Request $request, Closure $next)
    {
        foreach (['web', 'client'] as $g) {
            if ($c = Auth::guard($g)->user()) {
                $e = MotDePasse::empreinte($c);
                if ($request->session()->get("empreinte.$g", $e) !== $e) {
                    Auth::guard($g)->logout();
                    $request->session()->forget("empreinte.$g");
                    if ($request->is($g === 'web' ? 'admin*' : 'compte*')) {
                        return redirect()->route($g === 'web' ? 'login' : 'client.connexion');
                    }
                } else {
                    $request->session()->put("empreinte.$g", $e);
                }
            }
        }
        return $next($request);
    }
}
