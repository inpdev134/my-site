<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PageBlock extends Model
{
    protected $table = 'page_blocks';

    public $timestamps = false;

    protected $guarded = [];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_slug', 'slug');
    }
}
