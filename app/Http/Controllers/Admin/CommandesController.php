<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\PrintJob;
use App\Models\Setting;
use App\Services\Boutique;
use App\Services\Documents;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CommandesController extends Controller
{
    public function index(Request $r)
    {
        $q = trim((string) $r->q);
        $s = $r->statut;
        $l = Order::withCount('items')
            ->when($s && config("boutique.statuts.$s"), fn ($x) => $x->where('status', $s))
            ->when($q !== '', fn ($x) => $x->where(fn ($y) => $y->where('number', 'like', "%$q%")->orWhere('name', 'like', "%$q%")->orWhere('phone', 'like', "%$q%")->orWhere('city', 'like', "%$q%")->orWhere('invoice_number', 'like', "%$q%")))
            ->latest('id')->paginate(25)->withQueryString();
        return view('admin.commandes', ['l' => $l, 'q' => $q, 's' => $s, 'n' => Order::selectRaw('status, count(*) n')->groupBy('status')->pluck('n', 'status')]);
    }

    public function voir(Order $order)
    {
        return view('admin.commande', ['o' => $order->load('items', 'events.user', 'printJobs')]);
    }

    public function statut(Request $r, Order $order)
    {
        $d = $r->validate(['statut' => ['required', Rule::in($order->suivants($r->user()))], 'transporteur' => 'nullable|string|max:60', 'suivi' => 'nullable|string|max:60']);
        if ($d['statut'] === 'expediee') {
            $order->update(['carrier' => $d['transporteur'] ?? null, 'tracking_number' => $d['suivi'] ?? null]);
        }
        $order->passer($d['statut'], $r->user());
        return back()->with('ok', "Commande $order->number : ".mb_strtolower($order->statut(true)).'.');
    }

    public function paiement(Request $r, Order $order)
    {
        abort_if($r->user()->role === 'magasin', 403);
        $order->update(['paid' => ! $order->paid]);
        return back()->with('ok', $order->paid ? 'Paiement enregistré.' : 'Commande marquée non payée.');
    }

    public function facture(Order $order)
    {
        return response(Documents::facture($order->load('items')), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.($order->invoice_number ?? $order->number).'.pdf"']);
    }

    public function etiquettes(Request $r, Order $order)
    {
        return response(Documents::etiquettes($order->load('items'), in_array($r->taille, ['A4', 'A6', 'A7'], true) ? $r->taille : Setting::lire('reglages')['etiquette']), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"etiquettes-$order->number.pdf\""]);
    }

    public function etiquettesHtml(Order $order)
    {
        return Documents::etiquettesHtml($order->load('items'), Setting::lire('reglages')['etiquette']);
    }

    public function factureHtml(Order $order)
    {
        return view('pdf.facture-page', ['o' => $order->load('items'), 'g' => Setting::lire('reglages'), 'nom' => Setting::lire('contenu')['entete']['nom'][$order->lang === 'ar' ? 1 : 0]]);
    }

    /** Étape du colis, visible par le client : ville, texte, date */
    public function etape(Request $r, Order $order)
    {
        abort_unless(in_array($order->status, ['preparee', 'expediee'], true), 422);
        $d = $r->validate(['place' => 'required|string|max:80', 'note' => ['required', Rule::in(array_keys(config('boutique.etapes')))]]);
        $order->events()->create(Boutique::propre($d) + ['status' => 'etape', 'user_id' => $r->user()->id, 'created_at' => now()]);
        $order->touch();
        return back()->with('ok', 'Étape ajoutée au suivi du client.');
    }

    public function etapeRetirer(Order $order, OrderEvent $event)
    {
        abort_unless($event->order_id === $order->id && $event->status === 'etape', 404);
        $event->delete();
        $order->touch();
        return back()->with('ok', 'Étape retirée.');
    }

    public function imprimer(Request $r, Order $order)
    {
        $t = $r->validate(['type' => 'required|in:etiquettes,facture'])['type'];
        $order->printJobs()->create(['type' => $t, 'created_at' => now()]);
        return back()->with('ok', ($t === 'facture' ? 'Facture A4 envoyée' : 'Étiquettes envoyées').' à la station d’impression.');
    }

    public function station()
    {
        return view('admin.impression', ['l' => PrintJob::with('order')->latest('id')->limit(20)->get()]);
    }

    /** La station réserve la prochaine étiquette ; une réservation sans suite est reprise après 2 minutes */
    public function suivant(Request $r)
    {
        $types = array_intersect(['etiquettes', 'facture'], explode(',', (string) $r->input('types', 'etiquettes,facture')));
        $j = DB::transaction(function () use ($types) {
            $j = PrintJob::whereIn('type', $types)->whereNull('printed_at')->where(fn ($q) => $q->whereNull('taken_at')->orWhere('taken_at', '<', now()->subMinutes(2)))->orderBy('id')->lockForUpdate()->first();
            $j?->update(['taken_at' => now()]);
            return $j;
        });
        return response()->json($j ? ['id' => $j->id, 'type' => $j->type, 'numero' => $j->order->number, 'url' => route($j->type === 'facture' ? 'admin.facture.html' : 'admin.etiquettes.html', $j->order_id), 'fait' => route('admin.impression.fait', $j->id)] : null);
    }

    public function fait(PrintJob $job)
    {
        $job->update(['printed_at' => now()]);
        return response()->noContent();
    }
}
