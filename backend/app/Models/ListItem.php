<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListItem extends Model
{
    protected $table = 'list_items';

    public $timestamps = false;

    protected $guarded = [];

    public function list(): BelongsTo
    {
        return $this->belongsTo(ContentList::class, 'list_code', 'code');
    }
}
