<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\RetourEnStock;
use App\Models\Product;
use App\Models\Setting;
use App\Services\Boutique;
use App\Services\Photos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProduitsController extends Controller
{
    private function categories(): array
    {
        return array_column(Setting::lire('contenu')['menu']['categories'], 'nom', 'cle');
    }

    public function index(Request $r)
    {
        $q = trim((string) $r->q);
        $l = Product::with('formats')->withCount(['alerts' => fn ($x) => $x->whereNull('notified_at')])
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('slug', 'like', '%'.Str::slug($q).'%')->orWhere('brand', 'like', "%$q%")))
            ->when($r->cat, fn ($x) => $x->where('category', $r->cat))
            ->when($r->filtre === 'sans-photo', fn ($x) => $x->whereJsonLength('photos', 0))
            ->when($r->filtre === 'disponible', fn ($x) => $x->where('available', true))
            ->when($r->filtre === 'indisponible', fn ($x) => $x->where('available', false))
            ->orderByDesc('available')->orderBy('position')->paginate(30)->withQueryString();
        return view('admin.produits', ['l' => $l, 'q' => $q, 'cats' => $this->categories()]);
    }

    public function nouveau()
    {
        return view('admin.produit', ['p' => new Product(['name' => ['', ''], 'desc' => ['', ''], 'photos' => [], 'data' => ['c' => []], 'unit' => 'caps', 'visible' => true]), 'cats' => $this->categories()]);
    }

    public function voir(Product $product)
    {
        return view('admin.produit', ['p' => $product->load('formats'), 'cats' => $this->categories()]);
    }

    public function enregistrer(Request $r, ?Product $product = null)
    {
        $p = $product?->exists ? $product : new Product;
        $paire = fn ($n, $req, $max) => ["$n" => 'array:0,1', "$n.0" => ($req ? 'required' : 'nullable')."|string|max:$max", "$n.1" => ($req ? 'required' : 'nullable')."|string|max:$max"];
        $d = $r->validate($paire('name', true, 120) + $paire('desc', true, 300) + $paire('x', false, 1500) + $paire('use', false, 600) + $paire('w', false, 800) + [
            'brand' => 'required|string|max:80', 'category' => ['required', Rule::in(array_keys($this->categories()))], 'unit' => ['required', Rule::in(array_keys(config('boutique.unites')))],
            'serving' => 'nullable|numeric|min:0|max:1000', 'k' => 'boolean',
            'c' => 'nullable|array|max:12', 'c.*' => 'array:0,1,2', 'c.*.*' => 'nullable|string|max:120',
            'formats' => 'required|array|min:1|max:10', 'formats.*.size' => 'required|integer|min:1|max:10000|distinct', 'formats.*.price' => 'required|integer|min:1|max:100000', 'formats.*.stock' => 'nullable|integer|min:0|max:100000', 'formats.*.barcode' => 'nullable|digits_between:8,14',
            'garder' => 'nullable|array', 'garder.*' => 'string', 'photos' => 'nullable|array|max:5', 'photos.*' => 'file|max:12288|mimes:jpg,jpeg,png,webp',
        ]);
        $avant = $p->exists && $p->load('formats')->vendable();
        $photos = array_values(array_intersect($d['garder'] ?? [], $p->photos ?? []));
        foreach ($r->file('photos', []) as $f) {
            $photos[] = Photos::enregistrer($f, $d['name'][0]);
        }
        $d = Boutique::propre($d);
        DB::transaction(function () use ($p, $d, $r, $photos) {
            if (! $p->exists) {
                $base = Str::slug($d['name'][0]) ?: 'produit';
                $p->slug = Product::where('slug', $base)->exists() ? $base.'-'.Str::lower(Str::random(4)) : $base;
                $p->position = (int) Product::max('position') + 1;
            }
            $vide = fn ($v) => ($v[0] ?? '') !== '' ? [$v[0], ($v[1] ?? '') ?: $v[0]] : null;
            $p->fill([
                'name' => array_values($d['name']), 'desc' => array_values($d['desc']), 'brand' => $d['brand'], 'category' => $d['category'], 'unit' => $d['unit'], 'serving' => $d['serving'] ?? 0,
                'photos' => array_slice($photos, 0, 5), 'available' => $r->boolean('available'), 'is_new' => $r->boolean('is_new'), 'visible' => $r->boolean('visible'),
                'data' => array_replace($p->data ?? [], [
                    'c' => array_values(array_map(fn ($x) => [$x[0], ($x[1] ?? '') ?: $x[0], $x[2] ?? ''], array_filter($d['c'] ?? [], fn ($x) => ($x[0] ?? '') !== ''))),
                    'x' => $vide($d['x'] ?? []) ?? ['', ''], 'use' => $vide($d['use'] ?? []), 'w' => $vide($d['w'] ?? []) ?? ['', ''], 'k' => $r->boolean('k') ? 1 : 0,
                ]),
            ])->save();
            $p->formats()->whereNotIn('size', array_column($d['formats'], 'size'))->delete();
            foreach ($d['formats'] as $f) {
                $p->formats()->updateOrCreate(['size' => $f['size']], ['price' => $f['price'], 'stock' => $f['stock'] ?? null, 'barcode' => $f['barcode'] ?? null]);
            }
        });
        return redirect()->route('admin.produit', $p)->with('ok', 'Produit enregistré.'.$this->prevenir($p, $avant));
    }

    /** Interrupteurs rapides de la liste : disponible, nouveauté, visible */
    public function bascule(Request $r, Product $product)
    {
        $c = $r->validate(['champ' => 'required|in:available,is_new,visible'])['champ'];
        $avant = $product->load('formats')->vendable();
        $product->update([$c => ! $product->$c]);
        return back()->with('ok', $product->name[0].' : modification enregistrée.'.$this->prevenir($product, $avant));
    }

    /** Le produit redevient disponible : e-mail automatique aux clients inscrits */
    private function prevenir(Product $p, bool $avant): string
    {
        $p->unsetRelation('formats');
        if ($avant || ! $p->vendable()) {
            return '';
        }
        $l = $p->alerts()->whereNull('notified_at')->get();
        foreach ($l->whereNotNull('email') as $a) {
            rescue(fn () => Mail::to($a->email)->queue(new RetourEnStock($a)));
            if (! $a->whatsapp) {
                $a->update(['notified_at' => now()]);
            }
        }
        return $l->isEmpty() ? '' : ' '.$l->count().' client(s) attendent ce produit : voir Alertes.';
    }
}
