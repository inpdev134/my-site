<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteSetting extends Model
{
    protected $table = 'site_settings';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'video_poster_width' => 'integer',
        'video_poster_height' => 'integer',
        'portrait_width' => 'integer',
        'portrait_height' => 'integer',
    ];

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1]);
    }
}
