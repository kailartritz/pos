<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A place guests are seated in an area: a table, a bar seat, a counter spot.
 *
 * A location reaches its restaurant through its area, so the restaurant is never stored twice.
 * display_order is one order across the whole restaurant, not per area. Names are unique within a
 * restaurant, checked by the form rather than the database so a deleted location's name can be used again.
 */
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory, HasUuids, SoftDeletes;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'area_id',
        'location_type_id',
        'name',
        'seats',
        'display_order',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'display_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * A new location without a display order goes after every other location of its restaurant.
     */
    protected static function booted(): void
    {
        static::creating(function (Location $location): void {
            if ($location->display_order === null) {
                $restaurantAreaIds = Area::withTrashed()
                    ->select('id')
                    ->where('restaurant_id', Area::withTrashed()->whereKey($location->area_id)->value('restaurant_id'));

                $location->display_order = (int) static::query()
                    ->whereIn('area_id', $restaurantAreaIds)
                    ->max('display_order') + 1;
            }
        });
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    /**
     * What kind of place it is (Table, Booth, Barstool, ...), from the location_types list.
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'location_type_id');
    }

    /**
     * Only locations that are switched on.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
