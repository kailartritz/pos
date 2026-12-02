<?php

use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Livewire\DataGrid\Filter;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * A grid over a plain query builder (not a model), with a date range filter.
 */
class UsersByJoinDateGrid extends DataGrid
{
    protected function authorizeAccess(): void {}

    protected function query(): QueryBuilder
    {
        return DB::table('users')->select(['id', 'first_name', 'created_at']);
    }

    protected function columns(): array
    {
        return [Column::make('first_name', 'First name')->sortable()];
    }

    protected function filters(): array
    {
        return [Filter::dateRange('joined', 'Joined')->column('created_at')];
    }
}

test('a grid can list rows from a plain query builder', function () {
    User::factory()->create(['first_name' => 'Bea']);
    User::factory()->create(['first_name' => 'Abe']);

    Livewire::test(UsersByJoinDateGrid::class)
        ->call('sortBy', 'first_name')
        ->assertSeeInOrder(['Abe', 'Bea']);
});

test('a date range filter keeps rows between its dates, including both ends', function () {
    User::factory()->create(['first_name' => 'Early', 'created_at' => '2026-01-01 12:00:00']);
    User::factory()->create(['first_name' => 'Start', 'created_at' => '2026-02-01 08:00:00']);
    User::factory()->create(['first_name' => 'Finish', 'created_at' => '2026-02-28 23:00:00']);
    User::factory()->create(['first_name' => 'Late', 'created_at' => '2026-03-01 00:00:00']);

    Livewire::test(UsersByJoinDateGrid::class)
        ->set('filterInputs', ['joined' => ['from' => '2026-02-01', 'to' => '2026-02-28']])
        ->call('applyFilters')
        ->assertSee(['Start', 'Finish'])
        ->assertDontSee(['Early', 'Late']);
});

test('a date range filter works with only one end set', function () {
    User::factory()->create(['first_name' => 'Early', 'created_at' => '2026-01-01 12:00:00']);
    User::factory()->create(['first_name' => 'Late', 'created_at' => '2026-03-01 00:00:00']);

    Livewire::test(UsersByJoinDateGrid::class)
        ->set('filterInputs', ['joined' => ['from' => '2026-02-01', 'to' => '']])
        ->call('applyFilters')
        ->assertSet('filterValues', ['joined' => ['from' => '2026-02-01', 'to' => null]])
        ->assertSee('Late')
        ->assertDontSee('Early');
});

test('a date range with no valid dates is ignored', function (mixed $range) {
    Livewire::test(UsersByJoinDateGrid::class)
        ->set('filterInputs', ['joined' => $range])
        ->call('applyFilters')
        ->assertSet('filterValues', []);
})->with([
    'impossible date' => [['from' => '2026-02-31', 'to' => '']],
    'not a date' => [['from' => 'yesterday', 'to' => "2026-01-01' or 1=1"]],
    'not a range' => ['2026-02-01'],
]);
