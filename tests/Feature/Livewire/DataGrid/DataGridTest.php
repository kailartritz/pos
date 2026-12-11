<?php

use App\Livewire\DataGrid\Action;
use App\Livewire\DataGrid\ActionField;
use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Livewire\DataGrid\Filter;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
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

/**
 * A grid with two columns and no card format of its own, so it uses the built-in card.
 */
class UsersWithEmailGrid extends DataGrid
{
    protected function authorizeAccess(): void {}

    protected function query(): EloquentBuilder
    {
        return User::query();
    }

    protected function columns(): array
    {
        return [
            Column::make('first_name', 'First name')->hideable(false),
            Column::make('email', 'Email'),
        ];
    }
}

/**
 * A grid with a row action, a bulk action that asks for a value, and an action nobody may use.
 */
class UsersWithActionsGrid extends DataGrid
{
    protected function authorizeAccess(): void {}

    protected function query(): EloquentBuilder
    {
        return User::query();
    }

    protected function columns(): array
    {
        return [Column::make('first_name', 'First name')];
    }

    protected function actions(): array
    {
        return [
            Action::row('promote', 'Promote')
                ->visible(fn (User $user): bool => ! $user->system_admin)
                ->handle(function (Collection $users): string {
                    User::query()->whereKey($users->modelKeys())->update(['system_admin' => true]);

                    return 'Promoted.';
                }),

            Action::bulk('rename', 'Rename')
                ->fields([ActionField::text('first_name', 'New first name')->rules(['required', 'max:20'])])
                ->handle(function (Collection $users, array $input): string {
                    User::query()->whereKey($users->modelKeys())->update(['first_name' => $input['first_name']]);

                    return 'Renamed '.$users->count().'.';
                }),

            Action::bulk('assign', 'Assign')
                ->fields([
                    ActionField::selectSearch('mentor', 'Mentor', 'users')->rules(['required', 'string']),
                    ActionField::selectSearch('colors', 'Colors', ['red' => 'Red', 'blue' => 'Blue'])->multiple(),
                ])
                ->handle(fn (Collection $users, array $input): string => 'Assigned '.User::find($input['mentor'])->first_name.' with '.implode(', ', $input['colors'] ?? []).'.'),

            Action::bulk('forbidden', 'Forbidden thing')
                ->authorize(fn (): bool => false)
                ->handle(fn (): string => 'Should never run.'),
        ];
    }
}

/**
 * A grid with a page size of its own: 0 shows every row, anything else is where paging starts.
 */
class UsersPagedGrid extends DataGrid
{
    public static int $pageSize = 0;

    protected function authorizeAccess(): void {}

    protected function query(): EloquentBuilder
    {
        return User::query();
    }

    protected function columns(): array
    {
        return [Column::make('first_name', 'First name')->sortable()];
    }

    protected function defaultSort(): string
    {
        return 'first_name';
    }

    protected function defaultPerPage(): int
    {
        return self::$pageSize;
    }
}

test('a row action runs on its own row only', function () {
    $first = User::factory()->create();
    $second = User::factory()->create();

    Livewire::test(UsersWithActionsGrid::class)
        ->call('runAction', 'promote', $first->id)
        ->assertSee('Promoted.');

    expect($first->refresh()->system_admin)->toBeTrue()
        ->and($second->refresh()->system_admin)->toBeFalse();
});

test('a row action is refused on a row it is not offered on', function () {
    $admin = User::factory()->create(['system_admin' => true, 'first_name' => 'Ada']);

    Livewire::test(UsersWithActionsGrid::class)
        ->assertSee('Ada')
        ->call('runAction', 'promote', $admin->id)
        ->assertSee('That row is no longer available.')
        ->assertDontSee('Promoted.');
});

test('an action with fields validates them in its popup before running', function () {
    $user = User::factory()->create(['first_name' => 'Old']);

    $grid = Livewire::test(UsersWithActionsGrid::class)
        ->set('selected', [$user->id])
        ->call('runAction', 'rename')
        ->assertSet('openAction', 'rename')
        ->assertSee('New first name')
        ->call('confirmAction')
        ->assertHasErrors(['actionInputs.first_name' => 'required'])
        ->assertSet('openAction', 'rename');

    expect($user->refresh()->first_name)->toBe('Old');

    $grid->set('actionInputs.first_name', 'New')
        ->call('confirmAction')
        ->assertHasNoErrors()
        ->assertSee('Renamed 1.')
        ->assertSet('openAction', null);

    expect($user->refresh()->first_name)->toBe('New');
});

test('select search fields only accept values their list offers', function () {
    $admin = User::factory()->create(['system_admin' => true]);
    $mentor = User::factory()->create(['first_name' => 'Mentor']);

    $grid = Livewire::actingAs($admin)
        ->test(UsersWithActionsGrid::class)
        ->set('selected', [$admin->id])
        ->call('runAction', 'assign')
        ->assertSet('actionInputs', ['mentor' => null, 'colors' => []])
        ->set('actionInputs.mentor', 'not-a-user')
        ->set('actionInputs.colors', ['red', 'green'])
        ->call('confirmAction')
        ->assertHasErrors(['actionInputs.mentor', 'actionInputs.colors'])
        ->assertDontSee('Assigned');

    $grid->set('actionInputs.mentor', $mentor->id)
        ->set('actionInputs.colors', ['red', 'blue'])
        ->call('confirmAction')
        ->assertHasNoErrors()
        ->assertSee('Assigned Mentor with red, blue.');
});

test('a lookup field refuses users who may not use the lookup', function () {
    $user = User::factory()->create();
    $mentor = User::factory()->create();

    Livewire::actingAs($user)
        ->test(UsersWithActionsGrid::class)
        ->set('selected', [$user->id])
        ->call('runAction', 'assign')
        ->set('actionInputs.mentor', $mentor->id)
        ->call('confirmAction')
        ->assertHasErrors(['actionInputs.mentor'])
        ->assertDontSee('Assigned');
});

test('an action the user may not use is hidden and refused', function () {
    $user = User::factory()->create();

    Livewire::test(UsersWithActionsGrid::class)
        ->assertDontSee('Forbidden thing')
        ->set('selected', [$user->id])
        ->call('runAction', 'forbidden')
        ->assertForbidden();
});

test('unknown actions and confirming with no popup open are refused', function () {
    Livewire::test(UsersWithActionsGrid::class)
        ->call('runAction', 'delete-everything')
        ->assertNotFound();

    Livewire::test(UsersWithActionsGrid::class)
        ->call('confirmAction')
        ->assertNotFound();
});

test('the More menu holds a hidden copy of every toolbar button, running the same action', function () {
    $html = Livewire::test(UsersWithActionsGrid::class)->html();
    $menu = str($html)->after('data-overflow-menu')->before('</details>')->toString();

    expect($html)->toContain('data-overflow-more')
        ->and($menu)->toContain('wire:click="runAction(&#039;rename&#039;)"')
        ->and($menu)->toContain('wire:click="runAction(&#039;assign&#039;)"')
        ->and($menu)->not->toContain('Forbidden thing')
        ->and(substr_count($menu, 'class="more-menu-item"'))->toBe(substr_count($menu, ' hidden>'))
        ->and(substr_count($html, 'runAction(&#039;rename&#039;)'))->toBe(2);
});

test('the Columns menu offers Show all only while a column is hidden', function () {
    Livewire::test(UsersWithEmailGrid::class)
        ->assertSeeHtml('data-grid-columns')
        ->assertDontSeeHtml('wire:click="showAllColumns"')
        ->call('toggleColumn', 'email')
        ->assertSeeHtml('wire:click="showAllColumns"')
        ->call('showAllColumns')
        ->assertDontSeeHtml('wire:click="showAllColumns"');
});

test('the Columns menu stays when no rows match', function () {
    Livewire::test(UsersWithEmailGrid::class)
        ->assertSeeHtml('data-grid-empty')
        ->assertSeeHtml('data-grid-columns');
});

test('the last visible column cannot be hidden', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(UsersByJoinDateGrid::class)
        ->call('toggleColumn', 'first_name')
        ->assertSet('hiddenColumns', []);
});

test('a grid without its own card format opens in the grid view with built-in cards', function () {
    User::factory()->create(['first_name' => 'Ada']);

    Livewire::test(UsersWithEmailGrid::class)
        ->assertViewHas('layouts', ['grid', 'list'])
        ->assertViewHas('currentLayout', 'grid')
        ->assertSeeHtml('data-grid-layout-toggle')
        ->assertSeeHtml('<span class="data-grid-cell-title">')
        ->assertSeeInOrder(['Ada', '<dt>Email</dt>'], false);
});

test('the built-in card leaves out hidden columns', function () {
    User::factory()->create(['first_name' => 'Ada']);

    Livewire::test(UsersWithEmailGrid::class)
        ->call('toggleColumn', 'email')
        ->assertSee('Ada')
        ->assertDontSeeHtml('<dt>Email</dt>');
});

test('a grid without an order column offers no reorder mode', function () {
    Livewire::test(UsersByJoinDateGrid::class)
        ->assertDontSeeHtml('wire:click="startReorder"')
        ->call('startReorder')
        ->assertNotFound();
});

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

test('a grid with a page size of 0 shows every row with no paging controls', function () {
    UsersPagedGrid::$pageSize = 0;
    User::factory()->count(120)->sequence(fn ($sequence) => ['first_name' => sprintf('User%03d', $sequence->index)])->create();

    Livewire::withQueryParams(['per_page' => '5'])
        ->test(UsersPagedGrid::class)
        ->assertSee(['User000', 'User119'])
        ->assertSee('120 rows')
        ->assertDontSeeHtml('data-grid-show')
        ->assertDontSeeHtml('gotoPage');
});

test('All rows in the Show menu puts every row on one page', function () {
    UsersPagedGrid::$pageSize = 25;
    User::factory()->count(120)->sequence(fn ($sequence) => ['first_name' => sprintf('User%03d', $sequence->index)])->create();

    Livewire::test(UsersPagedGrid::class)
        ->assertSee(['Show 25', '1–25 of 120'])
        ->call('gotoPage', '2')
        ->set('perPage', 'all')
        ->assertSet('perPage', 'all')
        ->assertSee(['Show all rows', '120 rows', 'User000', 'User119'])
        ->assertDontSeeHtml('gotoPage');
});

test('a grid starts at its own page size until the user picks another', function () {
    UsersPagedGrid::$pageSize = 3;
    User::factory()->count(5)->sequence(fn ($sequence) => ['first_name' => 'User'.$sequence->index])->create();

    Livewire::test(UsersPagedGrid::class)
        ->assertSet('perPage', '3')
        ->assertSee('User2')
        ->assertDontSee('User3');

    Livewire::withQueryParams(['per_page' => '4'])
        ->test(UsersPagedGrid::class)
        ->assertSet('perPage', '4')
        ->assertSee('User3')
        ->assertDontSee('User4');
});
