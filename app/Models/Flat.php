<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Flat extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $table = 'flats';

    public function bina()
    {
        return $this->belongsTo(Bina::class);
    }
}
