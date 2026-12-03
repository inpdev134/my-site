<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Page extends Model
{
    protected $table = 'pages';

    protected $primaryKey = 'slug';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $guarded = [];

    /**
     * Приводим slug к формату БД: /, /it/, /tutoring/, /privacy/.
     */
    protected function slug(): Attribute
    {
        return Attribute::make(
            set: function (?string $value): string {
                $value = trim((string) $value);

                return $value === '' || $value === '/' ? '/' : '/' . trim($value, '/') . '/';
            },
        );
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(PageBlock::class, 'page_slug', 'slug')->orderBy('sort_order');
    }

    public function leadForm(): HasOne
    {
        return $this->hasOne(LeadForm::class, 'page_slug', 'slug');
    }

    public function leadFormOptions(): HasMany
    {
        return $this->hasMany(LeadFormOption::class, 'page_slug', 'slug')->orderBy('sort_order');
    }

    /**
     * Filament строит URL с ключом записи, а slug содержит слэши.
     * Для маршрутов используем безопасный ключ: home, it, tutoring, privacy.
     */
    public function getRouteKey(): string
    {
        return trim($this->slug, '/') ?: 'home';
    }

    public function resolveRouteBinding($value, $field = null): ?self
    {
        return $this->resolveRouteBindingQuery($this->newQuery(), $value, $field)->first();
    }

    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        $slug = $value === 'home' ? '/' : '/' . trim((string) $value, '/') . '/';

        return $query->where($field ?? $this->getRouteKeyName(), $slug);
    }
}
