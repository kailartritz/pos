<?php

namespace App\Models;

use Database\Factories\ListItemFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One choice in a small fixed list, such as the location type "Barstool".
 *
 * The lists are kept in code: every change to an item is a migration, so every database has the same
 * items. Items are never deleted, only switched off: a switched-off item leaves the dropdowns, and
 * whatever already uses it keeps it. Code names a list only through the constants below.
 */
class ListItem extends Model
{
    /** @use HasFactory<ListItemFactory> */
    use HasFactory, HasUuids;

    /**
     * The kinds of place a location can be: Table, Booth, Barstool, ...
     */
    public const LocationTypes = 'location_types';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'list',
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
     * A new item without a display order goes after the other items of its list.
     */
    protected static function booted(): void
    {
        static::creating(function (ListItem $item): void {
            if ($item->display_order === null) {
                $item->display_order = (int) static::query()->where('list', $item->list)->max('display_order') + 1;
            }
        });
    }

    /**
     * The choices for a dropdown, id => name, in order: the list's switched-on items, plus the item
     * already picked even if it has been switched off since.
     *
     * @return array<string, string>
     */
    public static function choices(string $list, ?string $currentId = null): array
    {
        return static::query()
            ->forList($list)
            ->where(fn (Builder $query) => $query->where('is_active', true)->when($currentId, fn (Builder $query) => $query->orWhere('id', $currentId)))
            ->pluck('name', 'id')
            ->all();
    }

    /**
     * One list's items, in display order.
     */
    #[Scope]
    protected function forList(Builder $query, string $list): void
    {
        $query->where('list', $list)->orderBy('display_order');
    }

    /**
     * Only items that are switched on.
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
