<?php

namespace App\Livewire\Admin;

use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Livewire\DataGrid\Filter;
use App\Models\Restaurant;
use App\Support\Constants;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * The admin list of every restaurant, pending ones first.
 */
class RestaurantsGrid extends DataGrid
{
    protected function authorizeAccess(): void
    {
        abort_unless((bool) auth()->user()?->system_admin, 403);
    }

    protected function query(): EloquentBuilder
    {
        return Restaurant::query()->with('createdBy');
    }

    protected function columns(): array
    {
        return [
            Column::make('actions', 'Actions')->view('admin.restaurants.cells.actions'),
            Column::make('name', 'Restaurant')->sortable()->view('admin.restaurants.cells.name'),
            Column::make('location', 'Location')
                ->sortable('city')
                ->text(fn (Restaurant $restaurant): string => $restaurant->city.', '.$restaurant->state),
            Column::make('status', 'Status')->sortable()->view('admin.restaurants.cells.status'),
            Column::make('created_by', 'Created by')
                ->text(fn (Restaurant $restaurant): string => $restaurant->createdBy->full_name),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::text('name', 'Name'),
            Filter::text('city', 'City'),
            Filter::select('state', 'State', Constants::US_STATES),
            Filter::select('status', 'Status', Constants::RESTAURANT_STATUS),
        ];
    }

    protected function notices(): array
    {
        $pendingCount = Restaurant::query()->where('status', array_key_first(Constants::RESTAURANT_STATUS))->count();

        if ($pendingCount === 0) {
            return [];
        }

        return [[
            'tone' => 'warning',
            'text' => trans_choice(':count restaurant is waiting for approval.|:count restaurants are waiting for approval.', $pendingCount),
        ]];
    }

    protected function emptyText(): string
    {
        return 'No restaurants match your search.';
    }

    protected function applyDefaultSort(EloquentBuilder|QueryBuilder $query): void
    {
        $query->orderByRaw('case when status = ? then 0 else 1 end', [array_key_first(Constants::RESTAURANT_STATUS)])
            ->orderBy('name');
    }
}
