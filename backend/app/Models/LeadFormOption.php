<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadFormOption extends Model
{
    protected $table = 'lead_form_options';

    public $timestamps = false;

    protected $guarded = [];

    public function form(): BelongsTo
    {
        return $this->belongsTo(LeadForm::class, 'page_slug', 'page_slug');
    }
}
