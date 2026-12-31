<?php
namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Boutique;
use App\Services\MotDePasse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Espace client. Les messages contiennent les deux langues : « français|arabe ». */
class CompteController extends Controller
{
    private const MSG = [
        'name.*' => 'Entrez votre nom complet.|أدخل اسمك الكامل.', 'phone.required' => 'Entrez un numéro marocain à 10 chiffres.|أدخل رقماً مغربياً من 10 أرقام.', 'phone.unique' => 'Un compte existe déjà avec ce téléphone. Connectez-vous.|يوجد حساب بهذا الرقم. سجّل الدخول.',
        'email.email' => 'Adresse e-mail non valide.|بريد إلكتروني غير صالح.', 'email.unique' => 'Un compte existe déjà avec cet e-mail. Connectez-vous.|يوجد حساب بهذا البريد. سجّل الدخول.',
        'password.required' => 'Entrez un mot de passe.|أدخل كلمة المرور.', 'password.min' => 'Le mot de passe doit avoir au moins 8 caractères.|كلمة المرور 8 أحرف على الأقل.', 'password.confirmed' => 'Les deux mots de passe sont différents.|كلمتا المرور غير متطابقتين.',
        'actuel.*' => 'Le mot de passe actuel est incorrect.|كلمة المرور الحالية غير صحيحة.', 'address.*' => 'Adresse trop longue.|العنوان طويل جداً.', 'city.*' => 'Choisissez une ville de la liste.|اختر مدينة من القائمة.',
    ];

    private function page(string $v, array $d = [])
    {
        return view("compte.$v", $d + ['c' => Setting::lire('contenu'), 'g' => Setting::lire('reglages')]);
    }

    private function client(): Customer
    {
        return Auth::guard('client')->user();
    }

    /** Ajoute au compte la commande dont le client possède le lien secret */
    private function rattacher(?string $jeton): void
    {
        if ($jeton && $o = Order::where('token', $jeton)->whereNull('customer_id')->first()) {
            $o->timestamps = false;
            $o->update(['customer_id' => $this->client()->id]);
        }
    }

    private function ouvrir(Request $r, Customer $c, bool $rester)
    {
        Auth::guard('client')->login($c, $rester);
        $r->session()->regenerate();
        $r->session()->put('empreinte.client', MotDePasse::empreinte($c));
        $this->rattacher($r->input('commande'));
        return $r->input('suite') === 'commande' ? redirect('/#commande') : redirect()->route('compte');
    }

    public function connexion(Request $r)
    {
        return $this->page('connexion', ['commande' => $r->query('commande'), 'suite' => $r->query('suite')]);
    }

    public function entrer(Request $r)
    {
        $r->validate(['identifiant' => 'required|string|max:160', 'password' => 'required|string|max:200'], ['*' => 'Entrez votre téléphone ou e-mail et votre mot de passe.|أدخل الهاتف أو البريد وكلمة المرور.']);
        $i = trim($r->identifiant);
        $cle = 'client:'.strtolower($i).'|'.$r->ip();
        if (RateLimiter::tooManyAttempts($cle, 6)) {
            throw ValidationException::withMessages(['identifiant' => 'Trop d’essais. Réessayez dans 10 minutes.|محاولات كثيرة. أعد المحاولة بعد 10 دقائق.']);
        }
        $c = str_contains($i, '@') ? Customer::where('email', strtolower($i))->first() : (($t = Customer::tel($i)) ? Customer::where('phone', $t)->first() : null);
        if (! Hash::check($r->password, $c->password ?? '$2y$12$V9TSPRBMzwtP9rECeTeQ8.ms1g//NeravFsdKUz8xz1EBiQS8BgBy') || ! $c) {
            RateLimiter::hit($cle, 600);
            throw ValidationException::withMessages(['identifiant' => 'Téléphone, e-mail ou mot de passe incorrect.|الهاتف أو البريد أو كلمة المرور غير صحيحة.']);
        }
        RateLimiter::clear($cle);
        return $this->ouvrir($r, $c, $r->boolean('rester'));
    }

    public function inscription(Request $r)
    {
        $o = $r->query('commande') ? Order::where('token', $r->query('commande'))->whereNull('customer_id')->first() : null;
        return $this->page('inscription', ['o' => $o, 'suite' => $r->query('suite')]);
    }

    public function creer(Request $r)
    {
        $r->merge(['phone' => Customer::tel($r->phone), 'email' => strtolower(trim((string) $r->email)) ?: null]);
        $d = $r->validate(['name' => 'required|string|min:3|max:120', 'phone' => 'required|unique:customers', 'email' => 'nullable|email|max:160|unique:customers', 'password' => 'required|string|min:8|max:200|confirmed', 'langue' => 'nullable|in:fr,ar'], self::MSG);
        $o = $r->commande ? Order::where('token', $r->commande)->first() : null;
        return $this->ouvrir($r, Customer::create(['name' => $d['name'], 'phone' => $d['phone'], 'email' => $d['email'] ?? null, 'password' => $d['password'], 'lang' => $d['langue'] ?? 'fr', 'address' => $o?->address, 'city' => $o?->city]), true);
    }

    /** Compte créé depuis la commande : le client ne choisit que son mot de passe */
    public function activer(Request $r, string $token)
    {
        $o = Order::where('token', $token)->whereNull('customer_id')->firstOrFail();
        $retour = redirect()->to(route('commande', array_filter([$token, 'l' => in_array($r->query('l'), ['fr', 'ar'], true) ? $r->query('l') : null])).'#compte');
        $v = validator($r->only('password'), ['password' => 'required|string|min:8|max:200'], self::MSG);
        if ($v->fails()) {
            return $retour->withErrors($v);
        }
        $tel = Customer::tel($o->phone);
        $mail = strtolower((string) $o->email) ?: null;
        if (Customer::where('phone', $tel)->when($mail, fn ($q) => $q->orWhere('email', $mail))->exists()) {
            return $retour;
        }
        $r->merge(['commande' => $token]);
        $this->ouvrir($r, Customer::create(['name' => $o->name, 'phone' => $tel, 'email' => $mail, 'password' => $r->password, 'lang' => $o->lang, 'address' => $o->address, 'city' => $o->city]), true);
        return $retour->with('ok', 'Votre compte est activé. Cette commande y est déjà.|تم تفعيل حسابك وأضيف إليه هذا الطلب.');
    }

    public function sortir(Request $r)
    {
        Auth::guard('client')->logout();
        $r->session()->forget('empreinte.client');
        $r->session()->regenerate();
        return redirect('/');
    }

    public function compte()
    {
        return $this->page('compte', ['u' => $this->client(), 'l' => $this->client()->orders()->with('items')->latest('id')->paginate(10), 'regions' => Boutique::regions()]);
    }

    public function enregistrer(Request $r)
    {
        $u = $this->client();
        $r->merge(['phone' => Customer::tel($r->phone), 'email' => strtolower(trim((string) $r->email)) ?: null]);
        $u->update($r->validate(['name' => 'required|string|min:3|max:120', 'phone' => ['required', Rule::unique('customers')->ignore($u->id)], 'email' => ['nullable', 'email', 'max:160', Rule::unique('customers')->ignore($u->id)], 'address' => 'nullable|string|max:255', 'city' => ['nullable', 'string', fn ($a, $v, $f) => Boutique::ville($v) ?: $f(self::MSG['city.*'])]], self::MSG));
        return back()->with('ok', 'Vos informations sont enregistrées.|تم حفظ معلوماتك.');
    }

    public function motDePasse(Request $r)
    {
        $d = $r->validate(['actuel' => 'required|current_password:client', 'password' => 'required|string|min:8|max:200|confirmed'], self::MSG);
        MotDePasse::changer($this->client(), $d['password']);
        $r->session()->put('empreinte.client', MotDePasse::empreinte($this->client()));
        return back()->with('ok', 'Votre mot de passe est changé.|تم تغيير كلمة المرور.');
    }

    public function supprimer(Request $r)
    {
        $r->validate(['actuel' => 'required|current_password:client'], self::MSG);
        $u = $this->client();
        $this->sortir($r);
        $u->delete(); // les commandes restent, sans lien avec le compte
        return redirect('/');
    }

    /* Mot de passe oublié : clients et équipe */
    public function oubli(Request $r)
    {
        return $this->page('oubli', ['admin' => $r->routeIs('admin.oubli'), 'courrier' => MotDePasse::courrierActif()]);
    }

    public function demander(Request $r)
    {
        $admin = $r->routeIs('admin.oubli*');
        $r->validate(['email' => 'required|email|max:160'], ['email.*' => self::MSG['email.email']]);
        if (MotDePasse::courrierActif() && ! RateLimiter::tooManyAttempts($k = 'oubli:'.strtolower($r->email), 3)) {
            RateLimiter::hit($k, 3600);
            $c = $admin ? \App\Models\User::where('active', true)->where('email', $r->email)->first() : Customer::where('email', strtolower($r->email))->first();
            $c && MotDePasse::envoyer($c);
        }
        return back()->with('ok', 'Si un compte existe avec cet e-mail, un lien vient de partir. Vérifiez aussi les indésirables.|إذا كان هناك حساب بهذا البريد فقد أرسلنا رابطاً. تحقق أيضاً من البريد غير المرغوب.');
    }

    public function nouveau(string $jeton)
    {
        $x = MotDePasse::compte($jeton);
        return response($this->page('nouveau', ['jeton' => $jeton, 'x' => $x, 'admin' => $x instanceof \App\Models\User]), $x ? 200 : 410)->header('Referrer-Policy', 'no-referrer');
    }

    public function changer(Request $r, string $jeton)
    {
        $x = MotDePasse::compte($jeton);
        if (! $x) {
            return redirect()->route('mdp', $jeton);
        }
        $admin = ! $x instanceof Customer;
        $min = $admin ? 12 : 8;
        $d = $r->validate(['password' => "required|string|min:$min|max:200|confirmed"], ['password.min' => "Le mot de passe doit avoir au moins $min caractères.|كلمة المرور $min حرفاً على الأقل."] + self::MSG);
        MotDePasse::changer($x, $d['password'], $jeton);
        return redirect()->route($admin ? 'login' : 'client.connexion')->with('ok', 'Votre mot de passe est changé. Connectez-vous.|تم تغيير كلمة المرور. سجّل الدخول.');
    }
}
