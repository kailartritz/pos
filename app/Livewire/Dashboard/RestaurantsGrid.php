<?php

namespace App\Livewire\Dashboard;

use App\Livewire\DataGrid\Action;
use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Models\Restaurant;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;

/**
 * The dashboard list of the signed-in user's own restaurants.
 */
class RestaurantsGrid extends DataGrid
{
    protected function authorizeAccess(): void
    {
        abort_unless(auth()->check(), 403);
    }

    protected function query(): EloquentBuilder
    {
        return Restaurant::query()->whereBelongsTo(auth()->user(), 'createdBy')->orderBy('name');
    }

    /**
     * A short, fixed list in name order: no column can be hidden or sorted, so there is no Columns button.
     */
    protected function columns(): array
    {
        return [
            Column::make('name', 'Restaurant')->hideable(false)->view('restaurants.cells.name'),
            Column::make('location', 'Location')
                ->hideable(false)
                ->text(fn (Restaurant $restaurant): string => $restaurant->city.', '.$restaurant->state),
            Column::make('status', 'Status')->hideable(false)->view('restaurants.cells.status'),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::toolbarLink('create', 'Create a restaurant', route('restaurants.create')),
        ];
    }

    protected function emptyText(): string
    {
        return 'No restaurants match your search.';
    }

    protected function cardFormat(): string
    {
        return 'restaurants.card';
    }

    protected function rowLabel(mixed $row): string
    {
        return $row->name;
    }

    /**
     * A user has only a few restaurants, so they all show on one page.
     */
    protected function defaultPerPage(): int
    {
        return 0;
    }
}
