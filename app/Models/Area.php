<?php

namespace App\Models;

use Database\Factories\AreaFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A part of a restaurant, such as the dining room, bar or patio.
 *
 * is_active switches an area off for now (a patio closed for winter); deleting it removes it for good
 * but keeps the row, and deletes its locations the same way. Names are unique within a restaurant, checked by the form rather than the database
 * so a deleted area's name can be used again.
 */
class Area extends Model
{
    /** @use HasFactory<AreaFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'display_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * A new area without a display order goes after the restaurant's other areas. Deleting an area deletes
     * its locations too, so they leave the restaurant's list and free their names.
     */
    protected static function booted(): void
    {
        static::creating(function (Area $area): void {
            if ($area->display_order === null) {
                $area->display_order = (int) static::query()
                    ->where('restaurant_id', $area->restaurant_id)
                    ->max('display_order') + 1;
            }
        });

        static::deleted(function (Area $area): void {
            $area->locations()->delete();
        });
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    /**
     * The area's locations in display order.
     */
    public function locations(): HasMany
    {
        return $this->hasMany(Location::class)->orderBy('display_order');
    }

    /**
     * Only areas that are switched on.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
