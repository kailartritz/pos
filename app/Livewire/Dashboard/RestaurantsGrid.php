<?php

namespace App\Livewire\Dashboard;

use App\Livewire\DataGrid\Action;
use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Livewire\DataGrid\Filter;
use App\Models\Restaurant;
use App\Support\Constants;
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
        return Restaurant::query()->whereBelongsTo(auth()->user(), 'createdBy');
    }

    protected function columns(): array
    {
        return [
            Column::make('name', 'Restaurant')->sortable()->hideable(false)->view('restaurants.cells.name'),
            Column::make('location', 'Location')
                ->sortable(['city', 'state'])
                ->text(fn (Restaurant $restaurant): string => $restaurant->city.', '.$restaurant->state),
            Column::make('status', 'Status')->sortable()->view('restaurants.cells.status'),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::text('name', 'Name'),
            Filter::text('city', 'City'),
            Filter::select('status', 'Status', Constants::RESTAURANT_STATUS),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::toolbarLink('create', 'Create a restaurant', route('restaurants.create')),

            Action::link('edit', 'Edit', fn (Restaurant $restaurant): string => route('restaurants.edit', $restaurant))
                ->icon('pencil'),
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

    protected function defaultSort(): string
    {
        return 'name';
    }
}
