<?php
namespace App\Models;

use App\Mail\SuiviCommande;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class Order extends Model
{
    protected $guarded = [];
    protected $casts = ['paid' => 'boolean', 'payment_test' => 'boolean', 'eta_from' => 'date', 'eta_to' => 'date', 'invoiced_at' => 'datetime'];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events()
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function printJobs()
    {
        return $this->hasMany(PrintJob::class);
    }

    public function l(string $fr, string $ar): string
    {
        return $this->lang === 'ar' ? $ar : $fr;
    }

    public function statut(bool $fr = false): string
    {
        return config("boutique.statuts.$this->status")[$fr ? 0 : ($this->lang === 'ar' ? 1 : 0)];
    }

    public function suivants(?User $u = null): array
    {
        $s = config("boutique.statuts.$this->status")[2];
        return $u?->role === 'magasin' ? array_values(array_intersect($s, config('boutique.magasin_statuts'))) : $s;
    }

    public function aEncaisser(): int
    {
        return $this->paid ? 0 : $this->total;
    }

    /** Change le statut : facture à la confirmation, stock rendu en cas d'annulation ou de retour */
    public function passer(string $statut, ?User $par = null): void
    {
        DB::transaction(function () use ($statut, $par) {
            $o = static::lockForUpdate()->findOrFail($this->id);
            abort_unless(in_array($statut, $o->suivants(), true), 422, 'Changement de statut impossible.');
            $o->status = $statut;
            if ($statut === 'confirmee' && ! $o->invoice_number) {
                $an = now()->year;
                $dernier = static::where('invoice_number', 'like', "F$an-%")->lockForUpdate()->max('invoice_number');
                $o->invoice_number = sprintf('F%d-%05d', $an, $dernier ? (int) substr($dernier, 6) + 1 : 1);
                $o->invoiced_at = now();
            }
            if ($statut === 'livree' && $o->pay_method === 'cod') {
                $o->paid = true;
            }
            if (in_array($statut, ['annulee', 'retournee'], true)) {
                foreach ($o->items as $i) {
                    Format::where('product_id', $i->product_id)->where('size', $i->size)->whereNotNull('stock')->increment('stock', $i->qty);
                }
                $o->printJobs()->whereNull('printed_at')->delete();
            }
            $o->save();
            $o->events()->create(['status' => $statut, 'user_id' => $par?->id, 'created_at' => now()]);
            if ($statut === 'confirmee') {
                $g = Setting::lire('reglages');
                foreach (['etiquettes' => 'impression_auto', 'facture' => 'facture_auto'] as $type => $k) {
                    if ($g[$k]) {
                        $o->printJobs()->create(['type' => $type, 'created_at' => now()]);
                    }
                }
            }
        });
        $this->refresh();
        $this->prevenir();
    }

    /** E-mail au client, s'il en a donné un. Un échec d'envoi ne bloque jamais la commande. */
    public function prevenir(): void
    {
        if ($this->email) {
            rescue(fn () => Mail::to($this->email)->queue(new SuiviCommande($this)));
        }
    }

    /** Paiement par carte vérifié. Un vrai paiement confirme la commande : facture et étiquettes partent aussitôt. */
    public function encaisser(string $ref, bool $essai, ?string $pays = null): void
    {
        $nouveau = DB::transaction(function () use ($ref, $essai, $pays) {
            $o = static::lockForUpdate()->findOrFail($this->id);
            if ($o->paid && ! ($o->payment_test && ! $essai)) {
                return false;
            }
            $o->update(['paid' => true, 'pay_method' => 'cmi', 'payment_ref' => substr($ref, 0, 60), 'payment_test' => $essai, 'payment_country' => preg_match('/^[A-Z]{2}$/', strtoupper((string) $pays)) ? strtoupper($pays) : null]);
            return true;
        });
        $this->refresh();
        if ($nouveau && ! $essai && $this->status === 'nouvelle') {
            $this->passer('confirmee');
        }
    }

    /** Page de suivi du transporteur, si son adresse est réglée */
    public function lienTransporteur(): ?string
    {
        $t = collect(Setting::lire('reglages')['transporteurs'])->firstWhere('nom', $this->carrier);
        return $this->tracking_number && ($t['lien'] ?? '') !== '' ? str_replace('{numero}', rawurlencode($this->tracking_number), $t['lien']) : null;
    }

    public function telInternational(): string
    {
        $t = preg_replace('/\D/', '', $this->phone);
        return str_starts_with($t, '00') ? substr($t, 2) : (str_starts_with($t, '0') ? '212'.substr($t, 1) : $t);
    }

    public function lienWhatsapp(): string
    {
        $m = $this->l(
            "Bonjour $this->name, votre commande $this->number : ".mb_strtolower($this->statut()).'. Suivi : ',
            "السلام عليكم {$this->name}، طلبك $this->number: ".$this->statut().'. التتبع: '
        ).route('commande', $this->token);
        return 'https://wa.me/'.$this->telInternational().'?text='.rawurlencode($m);
    }
}
