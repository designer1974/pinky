<?php
namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Photos
{
    /** Réencode l'image en WebP (1000 px maximum) et retourne son adresse */
    public static function enregistrer(UploadedFile $f, string $nom): string
    {
        $t = @getimagesize($f->getRealPath());
        if (! $t || $t[0] * $t[1] > 40_000_000) {
            throw ValidationException::withMessages(['photos' => 'Image illisible ou trop grande.']);
        }
        $im = @imagecreatefromstring(file_get_contents($f->getRealPath()));
        if (! $im) {
            throw ValidationException::withMessages(['photos' => 'Format accepté : JPG, PNG ou WebP.']);
        }
        $k = min(1, 1000 / max($t[0], $t[1]));
        [$w, $h] = [max(1, (int) ($t[0] * $k)), max(1, (int) ($t[1] * $k))];
        $o = imagecreatetruecolor($w, $h);
        imagealphablending($o, false);
        imagesavealpha($o, true);
        imagecopyresampled($o, $im, 0, 0, 0, 0, $w, $h, $t[0], $t[1]);
        $dir = public_path('photos');
        is_dir($dir) || mkdir($dir, 0775, true);
        $n = Str::slug($nom).'-'.Str::lower(Str::random(8)).'.webp';
        imagewebp($o, "$dir/$n", 86);
        return "/photos/$n";
    }
}
