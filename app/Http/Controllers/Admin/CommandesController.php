<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PrintJob;
use App\Models\Setting;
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
        return response(Documents::etiquettes($order->load('items'), $r->taille === 'A6' ? 'A6' : 'A7'), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"etiquettes-$order->number.pdf\""]);
    }

    public function etiquettesHtml(Order $order)
    {
        return view('pdf.etiquettes', ['o' => $order->load('items'), 'g' => Setting::lire('reglages'), 'nom' => Setting::lire('contenu')['entete']['nom'][0], 'k' => 1, 'pdf' => false]);
    }

    public function imprimer(Order $order)
    {
        $order->printJobs()->create(['created_at' => now()]);
        return back()->with('ok', 'Étiquettes envoyées à la station d’impression.');
    }

    public function station()
    {
        return view('admin.impression', ['l' => PrintJob::with('order')->latest('id')->limit(20)->get()]);
    }

    /** La station réserve la prochaine étiquette ; une réservation sans suite est reprise après 2 minutes */
    public function suivant()
    {
        $j = DB::transaction(function () {
            $j = PrintJob::whereNull('printed_at')->where(fn ($q) => $q->whereNull('taken_at')->orWhere('taken_at', '<', now()->subMinutes(2)))->orderBy('id')->lockForUpdate()->first();
            $j?->update(['taken_at' => now()]);
            return $j;
        });
        return response()->json($j ? ['id' => $j->id, 'numero' => $j->order->number, 'url' => route('admin.etiquettes.html', $j->order_id), 'fait' => route('admin.impression.fait', $j->id)] : null);
    }

    public function fait(PrintJob $job)
    {
        $job->update(['printed_at' => now()]);
        return response()->noContent();
    }
}
