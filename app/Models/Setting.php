<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = 'key';
    protected $keyType = 'string';
    protected $guarded = [];
    protected $casts = ['value' => 'array'];

    /** Réglages ou contenu : valeurs enregistrées, complétées par config/boutique.php */
    public static function lire(string $key): array
    {
        $v = Cache::rememberForever("setting.$key", fn () => static::find($key)?->value ?? []);
        return array_replace(config("boutique.$key"), $v);
    }

    public static function ecrire(string $key, array $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("setting.$key");
    }
}
