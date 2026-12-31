<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Réserve une section de l'administration aux rôles qui y ont droit : middleware('acces:produits') */
class Acces
{
    public function handle(Request $request, Closure $next, ?string $section = null)
    {
        $u = $request->user();
        if (! $u->active) {
            auth()->logout();
            $request->session()->invalidate();
            return redirect()->route('login');
        }
        abort_if($section && ! $u->peut($section), 403);
        return $next($request);
    }
}
