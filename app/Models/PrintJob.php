<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrintJob extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['taken_at' => 'datetime', 'printed_at' => 'datetime', 'created_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
