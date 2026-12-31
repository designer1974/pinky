<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'phone', 'email', 'password', 'address', 'city', 'lang'])]
#[Hidden(['password', 'remember_token'])]
class Customer extends Authenticatable
{
    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    /** +212 6…, 00212 6… et 06… désignent le même numéro : 06XXXXXXXX. Vide si le numéro n'est pas marocain. */
    public static function tel(?string $t): string
    {
        return preg_match('/^(?:\+212|00212|212|0)([5-7]\d{8})$/', preg_replace('/[\s.()-]/', '', (string) $t), $m) ? '0'.$m[1] : '';
    }
}
