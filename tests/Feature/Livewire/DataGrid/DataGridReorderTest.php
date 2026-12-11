<?php

use App\Livewire\DataGrid\Column;
use App\Livewire\DataGrid\DataGrid;
use App\Livewire\DataGrid\Filter;
use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/**
 * A grid whose rows keep a saved order in "position". Only system admins may reorder it.
 */
class ReorderItemsGrid extends DataGrid
{
    protected function authorizeAccess(): void {}

    protected function query(): QueryBuilder
    {
        return DB::table('reorder_items');
    }

    protected function columns(): array
    {
        return [Column::make('name', 'Name')->sortable()];
    }

    protected function filters(): array
    {
        return [Filter::text('name', 'Name')];
    }

    protected function defaultSort(): string
    {
        return 'name';
    }

    protected function reorderColumn(): string
    {
        return 'position';
    }

    protected function canReorder(): bool
    {
        return (bool) auth()->user()?->system_admin;
    }
}

beforeEach(function () {
    Schema::create('reorder_items', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->integer('position')->nullable();
    });
});

/**
 * @param  array<string, int|null>  $positions  name => position
 */
function makeReorderItems(array $positions): void
{
    foreach ($positions as $name => $position) {
        DB::table('reorder_items')->insert(['name' => $name, 'position' => $position]);
    }
}

function reorderItemId(string $name): string
{
    return (string) DB::table('reorder_items')->where('name', $name)->value('id');
}

/**
 * @return array<string, int|null> name => position, in saved order
 */
function savedPositions(): array
{
    return DB::table('reorder_items')->orderBy('position')->orderBy('id')->pluck('position', 'name')->all();
}

function admin(): User
{
    return User::factory()->create(['system_admin' => true]);
}

test('only users allowed to reorder get the reorder button', function () {
    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->assertSeeHtml('wire:click="startReorder"');

    Livewire::actingAs(User::factory()->create())
        ->test(ReorderItemsGrid::class)
        ->assertDontSeeHtml('wire:click="startReorder"')
        ->call('startReorder')
        ->assertForbidden();
});

test('reorder mode lists every row on one page in saved order, with drag handles', function () {
    makeReorderItems(['Apple' => 3, 'Banana' => 1, 'Cherry' => 2]);

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->set('perPage', '2')
        ->assertSeeInOrder(['Apple', 'Banana'])
        ->assertDontSee('Cherry')
        ->assertSeeHtml('data-grid-columns')
        ->call('startReorder')
        ->assertSet('reordering', true)
        ->assertDontSeeHtml('data-grid-columns')
        ->assertSeeInOrder(['Banana', 'Cherry', 'Apple'])
        ->assertSeeHtml('wire:sort="moveRow"')
        ->assertSeeHtml('wire:sort:item="'.reorderItemId('Cherry').'"')
        ->call('sortBy', 'name')
        ->assertSeeInOrder(['Banana', 'Cherry', 'Apple'])
        ->call('cancelReorder')
        ->assertSet('reordering', false)
        ->assertDontSeeHtml('wire:sort="moveRow"')
        ->assertSeeInOrder(['Apple', 'Banana']);
});

test('dragged rows stay unsaved until Save order saves them using the rows\' existing order values', function () {
    makeReorderItems(['Apple' => 10, 'Banana' => 20, 'Cherry' => 30]);

    $grid = Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->call('startReorder')
        ->call('moveRow', reorderItemId('Cherry'), 0)
        ->call('moveRow', reorderItemId('Banana'), 0)
        ->assertSeeInOrder(['Banana', 'Cherry', 'Apple']);

    expect(savedPositions())->toBe(['Apple' => 10, 'Banana' => 20, 'Cherry' => 30]);

    $grid->call('saveOrder')
        ->assertSet('reordering', false)
        ->assertSee('Order saved.')
        ->call('dismissSuccess')
        ->assertDontSee('Order saved.');

    expect(savedPositions())->toBe(['Banana' => 10, 'Cherry' => 20, 'Apple' => 30]);
});

test('cancel throws the dragged order away', function () {
    makeReorderItems(['Apple' => 1, 'Banana' => 2]);

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->call('startReorder')
        ->call('moveRow', reorderItemId('Banana'), 0)
        ->call('cancelReorder')
        ->assertSet('reordering', false)
        ->call('startReorder')
        ->assertSeeInOrder(['Apple', 'Banana']);

    expect(savedPositions())->toBe(['Apple' => 1, 'Banana' => 2]);
});

test('blank or repeated order values are renumbered from 1', function () {
    makeReorderItems(['Apple' => null, 'Banana' => 5, 'Cherry' => 5]);

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->call('startReorder')
        ->call('moveRow', reorderItemId('Apple'), 2)
        ->call('saveOrder');

    expect(savedPositions())->toBe(['Banana' => 1, 'Cherry' => 2, 'Apple' => 3]);
});

test('reordering filtered rows leaves the other rows in place', function () {
    makeReorderItems(['Apple' => 1, 'Banana' => 2, 'Apricot' => 3, 'Peach' => 4]);

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->set('filterInputs', ['name' => 'p'])
        ->call('applyFilters')
        ->call('startReorder')
        ->assertDontSee('Banana')
        ->call('moveRow', reorderItemId('Peach'), 0)
        ->call('saveOrder');

    expect(savedPositions())->toBe(['Peach' => 1, 'Banana' => 2, 'Apple' => 3, 'Apricot' => 4]);
});

test('moving and saving are refused outside reorder mode, and a row outside the list is ignored', function () {
    makeReorderItems(['Apple' => 1, 'Banana' => 2, 'Peach' => 3]);

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->call('moveRow', reorderItemId('Peach'), 0)
        ->assertNotFound();

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->call('saveOrder')
        ->assertNotFound();

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->set('filterInputs', ['name' => 'p'])
        ->call('applyFilters')
        ->call('startReorder')
        ->call('moveRow', reorderItemId('Banana'), 0)
        ->assertSet('pendingOrder', [reorderItemId('Apple'), reorderItemId('Peach')]);
});

test('saving is refused when the rows changed since reordering started', function () {
    makeReorderItems(['Apple' => 1, 'Banana' => 2]);

    $grid = Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->call('startReorder')
        ->call('moveRow', reorderItemId('Banana'), 0);

    makeReorderItems(['Cherry' => 3]);

    $grid->call('saveOrder')
        ->assertSet('reordering', true)
        ->assertSee('The order could not be saved because the list changed.')
        ->assertSeeInOrder(['Apple', 'Banana', 'Cherry']);

    expect(savedPositions())->toBe(['Apple' => 1, 'Banana' => 2, 'Cherry' => 3]);
});

test('reorder mode is refused when too many rows match', function () {
    DB::table('reorder_items')->insert(collect(range(1, DataGrid::MaxReorderRows + 1))->map(fn (int $number): array => ['name' => 'Item '.$number, 'position' => $number])->all());

    Livewire::actingAs(admin())
        ->test(ReorderItemsGrid::class)
        ->call('startReorder')
        ->assertSet('reordering', false)
        ->assertSee('There are too many rows to reorder at once');
});
