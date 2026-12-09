<?php

namespace App\Livewire\Restaurants;

use App\Livewire\DataGrid\Action;
use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Models\Area;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

/**
 * One restaurant's areas, in display order, where its owner adds, edits, deletes and reorders them.
 * An area is switched on or off on its own edit page.
 */
class AreasGrid extends DataGrid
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

    protected function query(): EloquentBuilder
    {
        return Area::query()->where('restaurant_id', $this->restaurantId);
    }

    /**
     * The list starts in display order (the grid's reorder column). Clicking a header sorts by it instead.
     */
    protected function columns(): array
    {
        return [
            Column::make('name', 'Area')->sortable()->hideable(false)->text(fn (Area $area): string => $area->name),
            // Ascending puts active areas first.
            Column::make('is_active', 'Status')
                ->sortable(fn (EloquentBuilder $query, string $direction) => $query->orderBy('is_active', $direction === 'asc' ? 'desc' : 'asc'))
                ->hideable(false)
                ->view('livewire.data-grid.cells.active-status'),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::toolbarLink('create', 'Add an area', route('restaurants.areas.create', $this->restaurantId)),

            Action::link('edit', 'Edit', fn (Area $area): string => route('restaurants.areas.show', [$this->restaurantId, $area]))
                ->icon('pencil'),

            Action::bulk('delete', 'Delete')
                ->confirm(fn (int $count): string => trans_choice(
                    'Delete :count area? It will no longer show anywhere.|Delete :count areas? They will no longer show anywhere.',
                    $count,
                ))
                ->handle(fn (Collection $areas): string => $this->deleteAreas($areas)),
        ];
    }

    protected function reorderColumn(): ?string
    {
        return 'display_order';
    }

    protected function emptyText(): string
    {
        return 'This restaurant has no areas yet.';
    }

    protected function rowLabel(mixed $row): string
    {
        return $row->name;
    }

    /**
     * A restaurant has only a few areas, so they all show on one page.
     */
    protected function defaultPerPage(): int
    {
        return 0;
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::query()->findOrFail($this->restaurantId);
    }

    /**
     * Soft-deletes the areas and their locations: they leave the lists, and their names can be used again.
     * Each area is deleted on its own so its locations go with it.
     *
     * @param  Collection<int, Area>  $areas
     */
    private function deleteAreas(Collection $areas): string
    {
        DB::transaction(fn () => $areas->each->delete());

        return trans_choice(':count area deleted.|:count areas deleted.', $areas->count());
    }
}
