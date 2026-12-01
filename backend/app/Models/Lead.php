<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    protected $fillable = [
        'name',
        'contact',
        'message',
        'service',
        'source',
        'user_agent',
        'ip_hash',
    ];

    protected $hidden = [
        'ip_hash',
        'user_agent',
    ];
}
