<?php

namespace App\Livewire\Admin;

use App\Livewire\DataGrid\Action;
use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Livewire\DataGrid\Filter;
use App\Models\Restaurant;
use App\Models\User;
use App\Support\Constants;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The admin list of every restaurant, pending ones first, where admins approve or delete them.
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
            Column::make('name', 'Restaurant')->sortable()->hideable(false)->view('admin.restaurants.cells.name'),
            Column::make('location', 'Location')
                ->sortable('city')
                ->text(fn (Restaurant $restaurant): string => $restaurant->city.', '.$restaurant->state),
            // Ascending puts pending restaurants first.
            Column::make('status', 'Status')
                ->sortable(fn (EloquentBuilder $query, string $direction) => $query->orderByRaw(
                    'case when status = ? then 0 else 1 end '.$direction,
                    [array_key_first(Constants::RESTAURANT_STATUS)],
                ))
                ->view('admin.restaurants.cells.status'),
            // Shows the full name, but sorts by last name, then first name.
            Column::make('created_by', 'Created by')
                ->sortable(fn (EloquentBuilder $query, string $direction) => $query
                    ->orderBy(User::query()->select('last_name')->whereColumn('users.id', 'restaurants.created_by_id'), $direction)
                    ->orderBy(User::query()->select('first_name')->whereColumn('users.id', 'restaurants.created_by_id'), $direction))
                ->text(fn (Restaurant $restaurant): string => $restaurant->createdBy->full_name),
        ];
    }

    protected function filters(): array
    {
        return [
            Filter::text('name', 'Name'),
            Filter::text('city', 'City'),
            Filter::selectSearch('state', 'State', Constants::US_STATES)->multiple(),
            Filter::select('status', 'Status', Constants::RESTAURANT_STATUS),
            Filter::selectSearch('created_by', 'Created by', 'users')->column('created_by_id')->multiple()->minSearchLength(3),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::link('edit', 'Edit', fn (Restaurant $restaurant): string => route('admin.restaurants.edit', $restaurant))
                ->icon('pencil'),

            Action::bulk('approve', 'Approve')
                ->handle(fn (Collection $restaurants): string => $this->approve($restaurants)),

            Action::bulk('delete', 'Delete')
                ->confirm(fn (int $count): string => trans_choice(
                    'Deleting permanently erases :count restaurant and its logo. It can\'t be undone.|Deleting permanently erases :count restaurants and their logos. It can\'t be undone.',
                    $count,
                ))
                ->handle(fn (Collection $restaurants): string => $this->deleteRestaurants($restaurants)),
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

    protected function cardFormat(): string
    {
        return 'admin.restaurants.card';
    }

    protected function rowLabel(mixed $row): string
    {
        return $row->name;
    }

    protected function defaultSort(): string
    {
        return 'status,name';
    }

    /**
     * Approves the pending restaurants among these; approved ones keep their approval date.
     *
     * @param  Collection<int, Restaurant>  $restaurants
     */
    private function approve(Collection $restaurants): string
    {
        $approvedCount = Restaurant::query()
            ->whereKey($restaurants->modelKeys())
            ->where('status', array_key_first(Constants::RESTAURANT_STATUS))
            ->update([
                'status' => array_key_last(Constants::RESTAURANT_STATUS),
                'approved_at' => now(),
            ]);

        return trans_choice(':count restaurant approved.|:count restaurants approved.', $approvedCount);
    }

    /**
     * Permanently erases these restaurants and their logo files.
     *
     * @param  Collection<int, Restaurant>  $restaurants
     */
    private function deleteRestaurants(Collection $restaurants): string
    {
        Restaurant::query()->whereKey($restaurants->modelKeys())->delete();
        Storage::disk('public')->delete($restaurants->pluck('logo_path')->filter()->all());

        return trans_choice(':count restaurant deleted.|:count restaurants deleted.', $restaurants->count());
    }
}
