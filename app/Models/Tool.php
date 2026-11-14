<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An app in the Tools area (ATHEER, the Simulation, and future apps).
 *
 * @property int $id
 * @property string $code
 * @property string $name_en
 * @property string $name_ar
 * @property string|null $description_en
 * @property string|null $description_ar
 * @property string|null $url
 * @property string|null $icon
 * @property bool $is_for_sale
 * @property bool $is_active
 * @property int $sort
 */
class Tool extends Model
{
    public const ATHEER = 'atheer';

    public const FILMSIM = 'filmsim';

    protected $fillable = [
        'code', 'name_en', 'name_ar', 'description_en', 'description_ar',
        'url', 'icon', 'is_for_sale', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_for_sale' => 'boolean',
            'is_active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** @param  Builder<Tool>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)->orderBy('sort');
    }

    public static function findByCode(string $code): ?self
    {
        return self::query()->where('code', $code)->first();
    }

    public function name(): string
    {
        return app()->getLocale() === 'ar' ? $this->name_ar : $this->name_en;
    }

    public function description(): ?string
    {
        return app()->getLocale() === 'ar' ? $this->description_ar : $this->description_en;
    }

    /**
     * Where "Open" goes. The Simulation's web build is served separately
     * (it needs its own headers), so its address comes from config.
     */
    public function launchUrl(): string
    {
        return match ($this->code) {
            self::FILMSIM => (string) config('hub.tools.filmsim_url'),
            default => url($this->url ?? '/tools'),
        };
    }

    /** @return HasMany<ToolGrant, $this> */
    public function grants(): HasMany
    {
        return $this->hasMany(ToolGrant::class);
    }
}
