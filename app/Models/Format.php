<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Format extends Model
{
    public $timestamps = false;
    protected $guarded = [];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
