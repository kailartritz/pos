<?php

namespace App\Livewire\Restaurants;

use App\Livewire\DataGrid\Action;
use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Livewire\DataGrid\Filter;
use App\Models\Area;
use App\Models\ListItem;
use App\Models\Location;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * Every location of one restaurant, across its areas, in the restaurant's display order. Its owner adds,
 * edits, deletes and reorders them here. A location is switched on or off on its own edit page.
 */
class LocationsGrid extends DataGrid
{
    #[Locked]
    public string $restaurantId = '';

    public function mount(string $restaurantId = ''): void
    {
        $this->restaurantId = $restaurantId;
        Gate::authorize('update', $this->restaurant());

        parent::mount();
    }

    /**
     * On the first request this runs before mount() has the restaurant, so mount() checks it then.
     * Every later request checks it here.
     */
    protected function authorizeAccess(): void
    {
        if ($this->restaurantId !== '') {
            Gate::authorize('update', $this->restaurant());
        }
    }

    /**
     * Locations of the restaurant's areas. Deleted areas' locations are deleted with them.
     */
    protected function query(): EloquentBuilder
    {
        return Location::query()
            ->with(['area', 'type'])
            ->whereIn('area_id', Area::query()->select('id')->where('restaurant_id', $this->restaurantId));
    }

    /**
     * The list starts in display order (the grid's reorder column). Clicking a header sorts by it instead.
     */
    protected function columns(): array
    {
        return [
            Column::make('name', 'Location')->sortable()->hideable(false)->text(fn (Location $location): string => $location->name),
            // Areas sort in the order the owner gave them on the Areas tab.
            Column::make('area', 'Area')
                ->sortable(fn (EloquentBuilder $query, string $direction) => $query->orderBy(
                    Area::query()->withTrashed()->select('display_order')->whereColumn('areas.id', 'locations.area_id'),
                    $direction,
                ))
                ->text(fn (Location $location): string => $location->area?->name ?? ''),
            // Types sort in their list's order (Table, Booth, Barstool, ...).
            Column::make('type', 'Type')
                ->sortable(fn (EloquentBuilder $query, string $direction) => $query->orderBy(
                    ListItem::query()->select('display_order')->whereColumn('list_items.id', 'locations.location_type_id'),
                    $direction,
                ))
                ->text(fn (Location $location): string => $location->type?->name ?? ''),
            Column::make('seats', 'Seats')->sortable()->text(fn (Location $location): string => (string) $location->seats),
            // Ascending puts active locations first.
            Column::make('is_active', 'Status')
                ->sortable(fn (EloquentBuilder $query, string $direction) => $query->orderBy('is_active', $direction === 'asc' ? 'desc' : 'asc'))
                ->view('livewire.data-grid.cells.active-status'),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::text('name', 'Location'),
            Filter::selectSearch('area_id', 'Area', $this->restaurantId !== '' ? $this->restaurant()->areas()->pluck('name', 'id')->all() : [])->multiple(),
            Filter::selectSearch('location_type_id', 'Type', ListItem::query()->forList(ListItem::LocationTypes)->pluck('name', 'id')->all())->multiple(),
            Filter::select('is_active', 'Status', ['1' => 'Active', '0' => 'Inactive']),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::toolbarLink('create', 'Add a location', route('restaurants.locations.create', $this->restaurantId)),

            Action::link('edit', 'Edit', fn (Location $location): string => route('restaurants.locations.show', [$this->restaurantId, $location]))
                ->icon('pencil'),

            Action::bulk('delete', 'Delete')
                ->confirm(fn (int $count): string => trans_choice(
                    'Delete :count location? It will no longer show anywhere.|Delete :count locations? They will no longer show anywhere.',
                    $count,
                ))
                ->handle(fn (Collection $locations): string => $this->deleteLocations($locations)),
        ];
    }

    protected function reorderColumn(): ?string
    {
        return 'display_order';
    }

    protected function emptyText(): string
    {
        return 'This restaurant has no locations yet.';
    }

    protected function rowLabel(mixed $row): string
    {
        return $row->name;
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::query()->findOrFail($this->restaurantId);
    }

    /**
     * Soft-deletes the locations: they leave the list, and their names can be used again.
     *
     * @param  Collection<int, Location>  $locations
     */
    private function deleteLocations(Collection $locations): string
    {
        Location::query()->whereKey($locations->modelKeys())->delete();

        return trans_choice(':count location deleted.|:count locations deleted.', $locations->count());
    }
}
