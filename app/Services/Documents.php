<?php
namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Mpdf\Barcode;
use Mpdf\Mpdf;

class Documents
{
    /** Code-barres Code 128 en SVG, net à l'écran comme à l'impression */
    public static function codeBarres(string $code, int $h = 40): string
    {
        $b = (new Barcode())->getBarcodeArray($code, 'C128B');
        $x = 10;
        $r = '';
        foreach ($b['bcode'] as $k) {
            if ($k['t']) {
                $r .= "<rect x=\"$x\" y=\"0\" width=\"{$k['w']}\" height=\"$h\"/>";
            }
            $x += $k['w'];
        }
        $w = $x + 10;
        return "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$w}\" height=\"$h\" viewBox=\"0 0 $w $h\" preserveAspectRatio=\"none\">$r</svg>";
    }

    private static function pdf(array $o): Mpdf
    {
        $dir = storage_path('app/mpdf');
        is_dir($dir) || mkdir($dir, 0775, true);
        return new Mpdf($o + ['tempDir' => $dir, 'default_font' => 'dejavusans', 'autoScriptToLang' => true, 'autoLangToFont' => false, 'autoArabic' => true]);
    }

    /** Facture A4 (bon de commande tant que la commande n'est pas confirmée) */
    public static function facture(Order $o): string
    {
        $m = self::pdf(['format' => 'A4', 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 24, 'margin_footer' => 8]);
        $ar = $o->lang === 'ar';
        if ($ar) {
            $m->SetDirectionality('rtl');
        }
        $m->SetTitle(($o->invoice_number ?? $o->number));
        $s = ['o' => $o, 'g' => Setting::lire('reglages'), 'nom' => Setting::lire('contenu')['entete']['nom'][$ar ? 1 : 0]];
        $m->SetHTMLFooter(view('pdf.facture-pied', $s)->render());
        $m->WriteHTML(view('pdf.facture', $s)->render());
        return $m->Output('', 'S');
    }

    /** Deux étiquettes, colis et magasin : A4 adhésif (deux sur la feuille), A6 ou A7 (une par page) */
    public static function etiquettes(Order $o, string $taille = 'A4'): string
    {
        $m = self::pdf(['format' => ['A4' => 'A4', 'A6' => [105, 148]][$taille] ?? [74, 105], 'margin_left' => 0, 'margin_right' => 0, 'margin_top' => 0, 'margin_bottom' => 0]);
        $m->SetTitle("Etiquettes $o->number");
        $m->WriteHTML(self::etiquettesHtml($o, $taille, true));
        return $m->Output('', 'S');
    }

    public static function etiquettesHtml(Order $o, string $taille, bool $pdf = false): string
    {
        return view($taille === 'A4' ? 'pdf.etiquettes-a4' : 'pdf.etiquettes', ['o' => $o, 'g' => Setting::lire('reglages'), 'nom' => Setting::lire('contenu')['entete']['nom'][0], 'k' => $taille === 'A6' ? 1.41 : 1, 'pdf' => $pdf])->render();
    }
}
