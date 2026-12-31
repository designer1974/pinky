<?php
namespace App\Http\Controllers;

use App\Models\Alert;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\Boutique;
use App\Services\Documents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BoutiqueController extends Controller
{
    private const TEL = '/^(\+212|00212|0)[5-7]\d{8}$/';

    public function index()
    {
        $tous = Product::with('formats')->where('visible', true)->whereJsonLength('photos', '>', 0)->orderByDesc('available')->orderBy('position')->limit(4)->get();
        return view('boutique', ['c' => Setting::lire('contenu'), 'g' => Setting::lire('reglages'), 'data' => Boutique::donnees(), 'paiements' => Boutique::paiements(), 'vitrine' => $tous]);
    }

    public function commander(Request $r)
    {
        $r->merge(['tel' => preg_replace('/[\s.()-]/', '', (string) $r->tel)]);
        $d = $r->validate([
            'nom' => 'required|string|min:3|max:120', 'tel' => ['required', 'regex:'.self::TEL], 'email' => 'nullable|email|max:160',
            'ville' => ['required', 'string', fn ($a, $v, $f) => Boutique::ville($v) ?: $f('Ville inconnue.')], 'cp' => 'required|digits:5',
            'adresse' => 'required|string|min:5|max:255', 'note' => 'nullable|string|max:255', 'paiement' => ['required', Rule::in(Boutique::paiements())],
            'promo' => 'nullable|string|max:40', 'langue' => 'required|in:fr,ar',
            'articles' => 'required|array|min:1|max:40', 'articles.*.id' => 'required|string|max:80', 'articles.*.c' => 'required|integer|min:1', 'articles.*.q' => 'required|integer|min:1|max:50',
        ]);
        $o = Boutique::commander($d);
        $o->prevenir();
        $o->customer?->update(['address' => $o->address, 'city' => $o->city, 'lang' => $o->lang]);
        return response()->json(['url' => route($o->pay_method === 'cmi' ? 'payer' : 'commande', $o->token)]);
    }

    /** Langue choisie dans l'en-tête, sans changer celle de la commande */
    private function langue(Order $o): Order
    {
        if (in_array(request('l'), ['fr', 'ar'], true)) {
            $o->lang = request('l');
        }
        return $o;
    }

    public function commande(string $token)
    {
        $o = $this->langue(Order::with('items', 'events')->where('token', $token)->firstOrFail());
        $connu = ! $o->customer_id && Customer::where('phone', Customer::tel($o->phone))->when($o->email, fn ($q) => $q->orWhere('email', strtolower($o->email)))->exists();
        return response()->view('commande', ['o' => $o, 'connu' => $connu, 'c' => Setting::lire('contenu'), 'g' => Setting::lire('reglages')])->header('X-Robots-Tag', 'noindex')->header('Referrer-Policy', 'no-referrer');
    }

    public function etat(string $token)
    {
        $o = $this->langue(Order::where('token', $token)->firstOrFail());
        return response()->json(['statut' => $o->status, 'texte' => $o->statut(), 'maj' => $o->updated_at->timestamp]);
    }

    public function facture(string $token)
    {
        $o = $this->langue(Order::with('items')->where('token', $token)->firstOrFail());
        $n = ($o->invoice_number ? 'facture-'.$o->invoice_number : 'commande-'.$o->number).'.pdf';
        return response(Documents::facture($o), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename=\"$n\"", 'X-Robots-Tag' => 'noindex']);
    }

    public function suivi()
    {
        return view('suivi', ['c' => Setting::lire('contenu')]);
    }

    public function chercher(Request $r)
    {
        $d = $r->validate(['numero' => 'required|string|max:20', 'tel' => 'required|string|max:25']);
        $o = Order::where('number', strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $d['numero'])))->first();
        $fin = fn ($t) => substr(preg_replace('/\D/', '', $t), -9);
        if (! $o || strlen($fin($d['tel'])) < 9 || $fin($o->phone) !== $fin($d['tel'])) {
            return back()->withInput()->withErrors(['numero' => 'introuvable']);
        }
        return redirect()->route('commande', $o->token);
    }

    public function alerte(Request $r)
    {
        $r->merge(['whatsapp' => preg_replace('/[\s.()-]/', '', (string) $r->whatsapp) ?: null]);
        $d = $r->validate(['produit' => 'required|string', 'format' => 'required|integer', 'whatsapp' => ['nullable', 'required_without:email', 'regex:/^(0[5-7]\d{8}|(\+|00)[1-9]\d{7,14})$/'], 'email' => 'nullable|required_without:whatsapp|email|max:160', 'langue' => 'required|in:fr,ar']);
        $p = Product::where('slug', $d['produit'])->firstOrFail();
        $p->alerts()->firstOrCreate(['size' => $d['format'], 'whatsapp' => $d['whatsapp'] ?? null, 'email' => $d['email'] ?? null, 'notified_at' => null], ['lang' => $d['langue']]);
        return response()->json(['ok' => true]);
    }

    /** Présence anonyme : appelée toutes les 20 secondes et à chaque changement de page */
    public function visite(Request $r)
    {
        $d = $r->validate(['vid' => 'required|uuid', 'page' => 'required|string|max:60|regex:/^[a-z0-9-]+$/', 'langue' => 'required|in:fr,ar', 'panier' => 'required|integer|min:0|max:999', 'vue' => 'boolean']);
        $pid = str_starts_with($d['page'], 'produit-') ? Product::where('slug', substr($d['page'], 8))->value('id') : null;
        $ua = (string) $r->userAgent();
        $app = preg_match('/iPad|Tablet/i', $ua) ? 'Tablette' : (preg_match('/Mobi|Android|iPhone/i', $ua) ? 'Téléphone' : 'Ordinateur');
        DB::transaction(function () use ($d, $pid, $app) {
            $v = Visit::updateOrCreate(['vid' => $d['vid']], ['page' => $d['page'], 'product_id' => $pid, 'lang' => $d['langue'], 'device' => $app, 'cart' => $d['panier'], 'last_seen' => now()]);
            if ($d['vue'] ?? false) {
                DB::table('page_views')->insert(['visit_id' => $v->id, 'page' => $d['page'], 'product_id' => $pid, 'created_at' => now()]);
            }
        });
        return response()->noContent();
    }
}
