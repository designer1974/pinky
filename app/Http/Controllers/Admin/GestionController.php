<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Models\Visit;
use App\Services\Boutique;
use App\Services\MotDePasse;
use App\Services\Photos;
use App\Services\YouCanPay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class GestionController extends Controller
{
    public function tableau(Request $r)
    {
        $ok = Order::whereNotIn('status', ['annulee', 'retournee']);
        $jours = collect(range(13, 0))->map(fn ($i) => today()->subDays($i));
        $v = (clone $ok)->where('created_at', '>=', today()->subDays(13))->get(['created_at', 'total'])->groupBy(fn ($o) => $o->created_at->toDateString());
        return view('admin.tableau', [
            'jour' => (clone $ok)->whereDate('created_at', today())->selectRaw('count(*) n, coalesce(sum(total),0) t')->first(),
            'encaisser' => (int) Order::whereIn('status', ['confirmee', 'preparee', 'expediee'])->where('paid', false)->sum('total'),
            'n' => Order::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status'),
            'ventes' => $jours->map(fn ($d) => ['d' => $d, 't' => (int) ($v[$d->toDateString()] ?? collect())->sum('total'), 'n' => ($v[$d->toDateString()] ?? collect())->count()]),
            'l' => Order::latest('id')->limit(6)->get(),
        ]);
    }

    /** Interrogé toutes les 10 secondes : visiteurs en ligne et nouvelles commandes */
    public function direct(Request $r)
    {
        $u = $r->user();
        $d = ['nouvelles' => $u->peut('commandes') ? Order::where('status', 'nouvelle')->count() : 0];
        if ($u->peut('visiteurs')) {
            $l = Visit::enLigne()->with('product:id,name')->latest('last_seen')->limit(100)->get();
            $d += ['enligne' => Visit::enLigne()->count(), 'visiteurs' => $l->map(fn ($v) => ['page' => $v->product ? $v->product->name[0] : self::page($v->page), 'appareil' => $v->device, 'langue' => $v->lang === 'ar' ? 'Arabe' : 'Français', 'panier' => $v->cart, 'depuis' => max(1, (int) ceil($v->created_at->diffInMinutes(now())))])];
        }
        return response()->json($d);
    }

    public static function page(string $p): string
    {
        return ['accueil' => 'Accueil', 'catalogue' => 'Catalogue', 'commande' => 'Validation de commande', 'livraison' => 'Livraison', 'paiement' => 'Paiement'][$p] ?? ucfirst($p);
    }

    public function visiteurs()
    {
        $dep = today()->subDays(6);
        return view('admin.visiteurs', [
            'visites' => Visit::where('created_at', '>=', $dep)->count(),
            'vues' => DB::table('page_views')->where('created_at', '>=', $dep)->count(),
            'commandes' => Order::where('created_at', '>=', $dep)->count(),
            'produits' => DB::table('page_views')->join('products', 'products.id', '=', 'page_views.product_id')->where('page_views.created_at', '>=', $dep)->selectRaw('products.name, count(*) n')->groupBy('products.id', 'products.name')->orderByDesc('n')->limit(12)->get()->map(fn ($x) => [json_decode($x->name)[0], $x->n]),
            'pages' => DB::table('page_views')->whereNull('product_id')->where('created_at', '>=', $dep)->selectRaw('page, count(*) n')->groupBy('page')->orderByDesc('n')->limit(8)->get()->map(fn ($x) => [self::page($x->page), $x->n]),
            'appareils' => Visit::where('created_at', '>=', $dep)->selectRaw('device, count(*) n')->groupBy('device')->orderByDesc('n')->pluck('n', 'device'),
        ]);
    }

    public function alertes()
    {
        return view('admin.alertes', ['l' => Alert::with('product.formats')->orderByRaw('notified_at is not null')->latest('id')->paginate(40)]);
    }

    public function alerteFaite(Alert $alert)
    {
        $alert->update(['notified_at' => $alert->notified_at ? null : now()]);
        return back()->with('ok', 'Alerte mise à jour.');
    }

    public function site()
    {
        return view('admin.site', ['schema' => config('boutique.schema'), 'c' => Setting::lire('contenu')]);
    }

    public function siteEnregistrer(Request $r, string $section)
    {
        [$titre, $champs, $listes] = config("boutique.schema.$section") ?? abort(404);
        $regle = function (string $k, array $def) {
            return match ($def[1]) {
                'texte' => ["$k" => 'required|array:0,1', "$k.0" => 'required|string|max:160', "$k.1" => 'required|string|max:160'],
                'long' => ["$k" => 'required|array:0,1', "$k.0" => 'required|string|max:900', "$k.1" => 'required|string|max:900'],
                'case' => [$k => 'boolean'],
                'icone' => [$k => 'required|in:cash,truck,ok,leaf,card,bank,bell'],
                'cle' => [$k => ['required', 'regex:/^[a-z0-9-]{2,40}$/', 'not_in:new']],
                'lien' => [$k => ['required', 'max:300', 'regex:~^(#[a-z0-9-]+|/[^/].*|https://.+)$~']],
                'image' => [$k => ['nullable', 'regex:~^/(photos|img)/[a-z0-9.-]+$~']],
            };
        };
        $regles = [];
        foreach ($champs as $k => $def) {
            $regles += $regle($k, $def);
        }
        foreach ($listes as $lk => [$t, $item]) {
            $regles[$lk] = 'nullable|array|max:20';
            foreach ($item as $k => $def) {
                $regles += $regle("$lk.*.$k", $def);
                if ($def[1] === 'image') {
                    $regles["{$lk}_fichier.*"] = 'nullable|file|max:12288|mimes:jpg,jpeg,png,webp';
                }
            }
        }
        $d = Boutique::propre($r->validate($regles, [], ['0' => 'français', '1' => 'arabe']));
        $c = Setting::lire('contenu');
        foreach ($champs as $k => $def) {
            $c[$section][$k] = $def[1] === 'case' ? $r->boolean($k) : array_values($d[$k]);
        }
        foreach ($listes as $lk => [$t, $item]) {
            $c[$section][$lk] = [];
            foreach ($d[$lk] ?? [] as $i => $x) {
                $l = [];
                foreach ($item as $k => $def) {
                    $l[$k] = match ($def[1]) {
                        'case' => (bool) ($x[$k] ?? false), 'texte', 'long' => array_values($x[$k]), default => $x[$k] ?? ''
                    };
                    if ($def[1] === 'image' && ($f = $r->file("{$lk}_fichier.$i"))) {
                        $l[$k] = Photos::enregistrer($f, 'diapo');
                    }
                }
                $c[$section][$lk][] = $l;
            }
        }
        Setting::ecrire('contenu', $c);
        return redirect()->to(route('admin.site').'#s-'.$section)->with('ok', "$titre : enregistré.");
    }

    public function equipe()
    {
        return view('admin.equipe', ['l' => User::orderBy('name')->get(), 'roles' => config('boutique.roles')]);
    }

    public function equipeEnregistrer(Request $r, ?User $user = null)
    {
        $u = $user?->exists ? $user : new User;
        $d = $r->validate(['name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:160', Rule::unique('users')->ignore($u->id)], 'role' => ['required', Rule::in(array_keys(config('boutique.roles')))], 'password' => ($u->exists ? 'nullable' : 'required').'|string|min:12|max:200']);
        $actif = $u->exists ? $r->boolean('active') : true;
        if ($u->is(Auth::user()) && ($d['role'] !== 'admin' || ! $actif)) {
            return back()->withErrors(['role' => 'Vous ne pouvez pas retirer votre propre accès.']);
        }
        $u->fill(['name' => $d['name'], 'email' => $d['email'], 'role' => $d['role'], 'active' => $actif]);
        if ($d['password'] ?? null) {
            $u->password = $d['password'];
        }
        $u->save();
        if ($u->is(Auth::user())) {
            $r->session()->put('empreinte.web', MotDePasse::empreinte($u));
        }
        return redirect()->route('admin.equipe')->with('ok', "Compte de $u->name enregistré.");
    }

    public function reglages()
    {
        return view('admin.reglages', ['g' => Setting::lire('reglages'), 'm' => array_diff_key($m = Setting::lire('courrier'), ['mdp' => 1]) + ['present' => $m['mdp'] !== ''], 'yc' => ['actif' => ($y = Setting::lire('youcan'))['actif'], 'present' => $y['cle'] !== '', 'essai' => $y['cle'] !== '' && YouCanPay::essai()], 'cmi' => array_diff_key($k = Setting::lire('cmi'), ['cle' => 1]) + ['present' => $k['cle'] !== '']]);
    }

    public function reglagesEnregistrer(Request $r)
    {
        $r->merge(['whatsapp' => preg_replace('/\D/', '', (string) $r->whatsapp)]);
        $d = $r->validate([
            'societe' => 'nullable|string|max:160', 'adresse' => 'nullable|string|max:255', 'telephone' => 'nullable|string|max:30', 'email' => 'nullable|email|max:160', 'whatsapp' => 'nullable|digits_between:9,15',
            'ice' => 'nullable|string|max:20', 'if' => 'nullable|string|max:20', 'rc' => 'nullable|string|max:40', 'tva' => 'nullable|numeric|min:0|max:50', 'banque' => 'nullable|string|max:80', 'rib' => 'nullable|string|max:40',
            'transporteurs' => 'nullable|array|max:12', 'transporteurs.*.nom' => 'required|string|max:60', 'transporteurs.*.lien' => ['nullable', 'string', 'max:250', 'regex:~^https://[^\s"<>]+$~'],
            'etiquette' => 'required|in:A4,A6,A7', 'gratuit' => 'required|integer|min:0|max:100000', 'promo_code' => 'nullable|required_if_accepted:promo_active|string|max:40', 'promo_taux' => 'required|integer|min:0|max:90', 'creneau' => 'required|string|max:40',
            'zones' => 'required|array:a,b,c,d', 'zones.*' => 'array:0,1,2', 'zones.*.0' => 'required|integer|min:0|max:1000', 'zones.*.1' => 'required|integer|min:1|max:30', 'zones.*.2' => 'required|integer|min:1|max:30|gte:zones.*.1',
        ]);
        $d['transporteurs'] = array_values(array_map(fn ($t) => ['nom' => $t['nom'], 'lien' => $t['lien'] ?? ''], $d['transporteurs'] ?? []));
        $d = array_map(fn ($v) => $v ?? '', $d);
        foreach ($d['zones'] as $k => $z) {
            $d['zones'][$k] = array_map('intval', array_values($z));
        }
        foreach (['promo_active', 'virement', 'impression_auto', 'facture_auto'] as $k) {
            $d[$k] = $r->boolean($k);
        }
        Setting::ecrire('reglages', array_replace(Setting::lire('reglages'), Boutique::propre($d)));
        return back()->with('ok', 'Réglages enregistrés.');
    }

    public function youcan(Request $r)
    {
        $c = Setting::lire('youcan');
        $d = $r->validate(['cle' => [$c['cle'] ? 'nullable' : 'required', 'string', 'max:200', 'regex:/^pri_[A-Za-z0-9_-]{8,}$/']], ['cle.required' => 'Collez la clé privée YouCan Pay.', 'cle.*' => 'La clé privée commence par « pri_ ».']);
        $cle = $d['cle'] ?? '';
        if ($cle !== '') {
            $ok = rescue(fn () => YouCanPay::cleValide($cle), null);
            if (! $ok) {
                return back()->withErrors(['cle' => $ok === null ? 'YouCan Pay ne répond pas. Réessayez dans un instant.' : 'YouCan Pay refuse cette clé. Copiez de nouveau la clé privée.']);
            }
        }
        Setting::ecrire('youcan', ['actif' => $r->boolean('actif'), 'cle' => $cle !== '' ? \Illuminate\Support\Facades\Crypt::encryptString($cle) : $c['cle']]);
        return redirect()->to(route('admin.reglages').'#youcan')->with('ok', ! $r->boolean('actif') ? 'Carte bancaire désactivée.' : (YouCanPay::essai() ? 'YouCan Pay connecté en mode test : seule l’équipe connectée voit la carte bancaire.' : 'Carte bancaire activée. Les paiements sont réels.'));
    }

    /** Petite commande d'essai, sans frais de livraison, à payer par carte */
    public function essai(Request $r)
    {
        $d = $r->validate(['montant' => 'required|integer|min:15|max:500'], ['montant.*' => 'Montant entre 15 et 500 DH.']);
        abort_unless(YouCanPay::actif() || \App\Services\Cmi::actif(), 422);
        do {
            $no = 'WN'.random_int(100000, 999999);
        } while (Order::where('number', $no)->exists());
        $o = Order::create(['number' => $no, 'token' => \Illuminate\Support\Str::random(40), 'pay_method' => 'cmi', 'name' => 'Test de paiement', 'phone' => '0600000000', 'address' => 'Commande de test', 'city' => 'Casablanca', 'city_ar' => 'الدار البيضاء', 'postal_code' => '20000', 'note' => 'Commande de test, ne pas expédier', 'lang' => 'fr', 'subtotal' => $d['montant'], 'shipping' => 0, 'total' => $d['montant'], 'eta_from' => Boutique::date(1), 'eta_to' => Boutique::date(1)]);
        $o->items()->create(['name' => ['Produit de test', 'منتج تجريبي'], 'format' => ['1 unité', 'وحدة واحدة'], 'size' => 1, 'price' => $d['montant'], 'qty' => 1]);
        $o->events()->create(['status' => 'nouvelle', 'created_at' => now()]);
        return redirect()->route('admin.commande', $o)->with('ok', 'Commande de test créée. Ouvrez ou envoyez le lien de paiement.');
    }

    public function cmi(Request $r)
    {
        $c = Setting::lire('cmi');
        $d = $r->validate(['client' => 'required|string|max:40', 'cle' => ($c['cle'] ? 'nullable' : 'required').'|string|max:200'], ['client.*' => 'Entrez l’identifiant marchand du CMI.', 'cle.*' => 'Entrez la clé du magasin CMI.']);
        Setting::ecrire('cmi', ['actif' => $r->boolean('actif'), 'test' => $r->boolean('test'), 'client' => trim($d['client']), 'cle' => ($d['cle'] ?? '') !== '' ? \Illuminate\Support\Facades\Crypt::encryptString($d['cle']) : $c['cle']]);
        return back()->with('ok', $r->boolean('actif') ? 'Paiement par carte activé'.($r->boolean('test') ? ' en mode test.' : '.') : 'Paiement par carte désactivé.');
    }

    /** Boîte d'envoi : un essai réel est fait avant l'activation */
    public function courrier(Request $r)
    {
        $c = Setting::lire('courrier');
        $d = $r->validate(['adresse' => 'required|email|max:160', 'nom' => 'required|string|max:80', 'hote' => ['required', 'max:120', 'regex:/^[a-z0-9][a-z0-9.-]+\.[a-z]{2,}$/i'], 'port' => 'required|in:465,587', 'mdp' => ($c['mdp'] ? 'nullable' : 'required').'|string|max:200'], ['mdp.required' => 'Entrez le mot de passe de la boîte e-mail.']);
        $n = ['adresse' => $d['adresse'], 'nom' => Boutique::propre($d['nom']), 'hote' => $d['hote'], 'port' => (int) $d['port'], 'mdp' => ($d['mdp'] ?? '') !== '' ? \Illuminate\Support\Facades\Crypt::encryptString($d['mdp']) : $c['mdp'], 'actif' => true];
        if (! $r->boolean('actif')) {
            Setting::ecrire('courrier', ['actif' => false] + $n);
            return back()->with('ok', 'Envoi des e-mails désactivé.');
        }
        Setting::ecrire('courrier', $n);
        (new \App\Providers\AppServiceProvider(app()))->boot();
        \Illuminate\Support\Facades\Mail::purge('smtp');
        try {
            \Illuminate\Support\Facades\Mail::raw('La boîte d’envoi de votre boutique fonctionne.', fn ($m) => $m->to($r->user()->email)->subject('Essai : e-mails de la boutique'));
        } catch (\Throwable $e) {
            Setting::ecrire('courrier', ['actif' => false] + $n);
            report($e);
            return back()->withErrors(['adresse' => 'Connexion refusée par le serveur e-mail. Vérifiez l’adresse, le mot de passe, le serveur et le port. L’envoi reste désactivé.']);
        }
        return back()->with('ok', 'E-mails activés. Un message d’essai est parti vers '.$r->user()->email.'.');
    }

    public function clients(Request $r)
    {
        $q = trim((string) $r->q);
        $l = Customer::withCount('orders')->withSum(['orders as achats' => fn ($x) => $x->whereNotIn('status', ['annulee', 'retournee'])], 'total')
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', "%$q%")->orWhere('phone', 'like', '%'.(Customer::tel($q) ?: $q).'%')->orWhere('email', 'like', "%$q%")))
            ->latest('id')->paginate(30)->withQueryString();
        return view('admin.clients', ['l' => $l, 'q' => $q]);
    }

    /** Lien à envoyer par WhatsApp au client qui a perdu son mot de passe */
    public function clientLien(Customer $customer)
    {
        return back()->with('lien', ['id' => $customer->id, 'url' => MotDePasse::lien($customer, 1440)]);
    }
}
