<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lead extends Model
{
    public const TYPE_IT = 'it';

    public const TYPE_TUTORING = 'tutoring';

    protected $fillable = [
        'lead_type',
        'name',
        'contact',
        'service',
        'audience',
        'format',
        'message',
        'source',
        'user_agent',
        'ip_hash',
    ];

    protected $hidden = [
        'ip_hash',
        'user_agent',
    ];
}
