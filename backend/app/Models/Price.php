<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Price extends Model
{
    protected $table = 'prices';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'is_from' => 'boolean',
        'is_published' => 'boolean',
        'amount_rub' => 'integer',
    ];
}
