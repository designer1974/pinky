<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class ConnexionController extends Controller
{
    public function formulaire()
    {
        return view('admin.connexion');
    }

    public function entrer(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $cle = 'connexion:'.strtolower($d['email']).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            throw ValidationException::withMessages(['email' => 'Trop d’essais. Réessayez dans '.ceil(RateLimiter::availableIn($cle) / 60).' min.']);
        }
        if (! Auth::attempt($d + ['active' => true], $r->boolean('rester'))) {
            RateLimiter::hit($cle, 600);
            throw ValidationException::withMessages(['email' => 'E-mail ou mot de passe incorrect.']);
        }
        RateLimiter::clear($cle);
        $r->session()->regenerate();
        $r->session()->put('empreinte.web', \App\Services\MotDePasse::empreinte(Auth::user()));
        return redirect()->intended(route('admin.tableau'));
    }

    public function sortir(Request $r)
    {
        Auth::logout();
        $r->session()->forget('empreinte.web');
        $r->session()->regenerate();
        return redirect()->route('login');
    }

    private function verifier(string $jeton): void
    {
        abort_unless(is_string($h = Cache::get('activation-admin')) && hash_equals($h, hash('sha256', $jeton)) && ! User::where('role', 'admin')->exists(), 404);
    }

    public function activation(string $jeton)
    {
        $this->verifier($jeton);
        return response()->view('admin.activation', ['jeton' => $jeton])->header('Referrer-Policy', 'no-referrer');
    }

    public function activer(Request $r, string $jeton)
    {
        $this->verifier($jeton);
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:160|unique:users', 'password' => 'required|string|min:12|max:200|confirmed']);
        abort_unless(Cache::pull('activation-admin'), 404);
        Auth::login(User::create(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'role' => 'admin', 'active' => true]));
        $r->session()->regenerate();
        return redirect()->route('admin.tableau')->with('ok', 'Votre compte administrateur est créé.');
    }
}
