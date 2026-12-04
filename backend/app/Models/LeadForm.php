<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LeadForm extends Model
{
    protected $table = 'lead_forms';

    protected $primaryKey = 'page_slug';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'services' => 'array',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_slug', 'slug');
    }

    public function options(): HasMany
    {
        return $this->hasMany(LeadFormOption::class, 'page_slug', 'page_slug')->orderBy('sort_order');
    }
}
