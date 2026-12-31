<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Visit extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime', 'last_seen' => 'datetime'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeEnLigne($q)
    {
        return $q->where('last_seen', '>=', now()->subSeconds(60));
    }
}
