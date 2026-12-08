<?php

use App\Livewire\Admin\RestaurantsGrid;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a normal user cannot use the restaurants grid', function () {
    Livewire::actingAs(User::factory()->create())
        ->test(RestaurantsGrid::class)
        ->assertForbidden();
});

test('the grid lists pending restaurants first, then by name', function () {
    Restaurant::factory()->approved()->create(['name' => 'Alpha Approved']);
    Restaurant::factory()->create(['name' => 'Zulu Pending']);
    Restaurant::factory()->create(['name' => 'Bravo Pending']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSeeInOrder(['Bravo Pending', 'Zulu Pending', 'Alpha Approved']);
});

test('searching applies every filter typed into the search popup', function () {
    Restaurant::factory()->create(['name' => 'Pending Place', 'city' => 'Austin', 'state' => 'TX']);
    Restaurant::factory()->approved()->create(['name' => 'Approved Place', 'city' => 'Dallas', 'state' => 'TX']);
    Restaurant::factory()->create(['name' => 'Ohio Place', 'city' => 'Austin', 'state' => 'OH']);

    $grid = Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class);

    $grid->set('filterInputs', ['name' => 'place', 'city' => 'aus', 'state' => 'TX', 'status' => 'P'])
        ->call('applyFilters')
        ->assertSet('filterValues', ['name' => 'place', 'city' => 'aus', 'state' => ['TX'], 'status' => 'P'])
        ->assertSee('Pending Place')
        ->assertDontSee('Approved Place')
        ->assertDontSee('Ohio Place');

    $grid->call('clearFilters')
        ->assertSet('filterValues', [])
        ->assertSee(['Pending Place', 'Approved Place', 'Ohio Place']);
});

test('filters in the url are applied when the page opens', function () {
    Restaurant::factory()->create(['name' => 'Pending Place']);
    Restaurant::factory()->approved()->create(['name' => 'Approved Place']);

    Livewire::withQueryParams(['filter' => ['status' => 'A']])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('Approved Place')
        ->assertDontSee('Pending Place')
        ->assertViewHas('hasActiveFilters', true);
});

test('the created by filter keeps restaurants from any of the chosen users and shows their names', function () {
    $ada = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $grace = User::factory()->create(['first_name' => 'Grace', 'last_name' => 'Hopper']);
    Restaurant::factory()->for($ada, 'createdBy')->create(['name' => 'Ada Diner']);
    Restaurant::factory()->for($grace, 'createdBy')->create(['name' => 'Grace Grill']);
    Restaurant::factory()->create(['name' => 'Other Cafe']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('filterInputs', ['created_by' => [$ada->id, $grace->id, '', ['nested']]])
        ->call('applyFilters')
        ->assertSet('filterValues', ['created_by' => [$ada->id, $grace->id]])
        ->assertSee(['Ada Diner', 'Grace Grill'])
        ->assertDontSee('Other Cafe')
        ->assertSee('Ada Lovelace ('.$ada->email.')')
        // Each box has its own minimum: State lists on click, Created by waits for 3 characters.
        ->assertSeeInOrder(['State', 'minLength\\\\u0022:0', 'Created by', 'minLength\\\\u0022:3'], false);
});

test('the state filter keeps restaurants in any of the chosen states and shows them by name', function () {
    Restaurant::factory()->create(['name' => 'Texas Place', 'state' => 'TX']);
    Restaurant::factory()->create(['name' => 'Ohio Place', 'state' => 'OH']);
    Restaurant::factory()->create(['name' => 'Iowa Place', 'state' => 'IA']);

    Livewire::withQueryParams(['filter' => ['state' => ['TX', 'OH']]])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSet('filterValues', ['state' => ['TX', 'OH']])
        ->assertSee(['Texas Place', 'Ohio Place'])
        ->assertDontSee('Iowa Place')
        ->assertSee('x-data="selectSearch(', false)
        ->assertSee(['Texas', 'Ohio']);
});

test('filter values the filter does not offer are ignored', function () {
    Restaurant::factory()->create(['name' => 'Pending Place']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('filterInputs', ['status' => 'X', 'state' => ['ZZ', ['TX']], 'created_by_id' => 'anything'])
        ->call('applyFilters')
        ->assertSet('filterValues', [])
        ->assertSee('Pending Place')
        ->assertViewHas('hasActiveFilters', false);
});

test('clicking a column moves it to the front of the sort order, flipping it only if already sorted', function () {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('sortBy', 'location')
        ->assertSet('sort', 'location,status,name')
        ->call('sortBy', 'name')
        ->assertSet('sort', '-name,location,status')
        ->call('sortBy', 'location')
        ->assertSet('sort', '-location,-name,status');
});

test('the starting sort has no red x, and clearing a clicked sort keeps the others', function () {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('showLayout', 'list')
        ->assertViewHas('clearableSorts', [])
        ->call('sortBy', 'location')
        ->assertViewHas('clearableSorts', ['location', 'status', 'name'])
        ->call('clearSort', 'location')
        ->assertSet('sort', 'status,name');
});

test('rows follow every column in the sort order', function () {
    Restaurant::factory()->create(['name' => 'Bravo', 'city' => 'Austin']);
    Restaurant::factory()->create(['name' => 'Alpha', 'city' => 'Boston']);
    Restaurant::factory()->create(['name' => 'Charlie', 'city' => 'Austin']);

    Livewire::withQueryParams(['sort' => 'location,-name'])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSeeInOrder(['Charlie', 'Bravo', 'Alpha']);
});

test('created by sorts by last name, then first name', function () {
    $zoe = User::factory()->create(['first_name' => 'Zoe', 'last_name' => 'Adams']);
    $amy = User::factory()->create(['first_name' => 'Amy', 'last_name' => 'Baker']);
    $bob = User::factory()->create(['first_name' => 'Bob', 'last_name' => 'Adams']);
    Restaurant::factory()->create(['created_by_id' => $amy->id, 'name' => 'Amy Place']);
    Restaurant::factory()->create(['created_by_id' => $zoe->id, 'name' => 'Zoe Place']);
    Restaurant::factory()->create(['created_by_id' => $bob->id, 'name' => 'Bob Place']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('sortBy', 'created_by')
        ->assertSeeInOrder(['Bob Place', 'Zoe Place', 'Amy Place'])
        ->call('sortBy', 'created_by')
        ->assertSeeInOrder(['Amy Place', 'Zoe Place', 'Bob Place']);
});

test('sort keys that are not sortable columns are ignored', function (string $sort) {
    Restaurant::factory()->approved()->create(['name' => 'Alpha Approved']);
    Restaurant::factory()->create(['name' => 'Zulu Pending']);

    Livewire::withQueryParams(['sort' => $sort])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertOk()
        ->assertSeeInOrder(['Zulu Pending', 'Alpha Approved']);
})->with([
    'not a column' => 'state',
    'an unknown column' => 'password',
    'sql' => 'name; drop table restaurants',
]);

test('the grid shows 25 restaurants per page, with a drop-down of every page', function () {
    Restaurant::factory()->count(26)->sequence(fn ($sequence) => ['name' => sprintf('Place %02d', $sequence->index + 1)])->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee(['Place 25', '1–25 of 26'])
        ->assertSeeHtml('<option value="2" >Page 2</option>')
        ->assertDontSee('Place 26')
        ->call('gotoPage', '2')
        ->assertSee(['Place 26', '26–26 of 26'])
        ->assertDontSee('Place 25');
});

test('a typed page size changes how many restaurants show and starts again at page 1', function () {
    Restaurant::factory()->count(10)->sequence(fn ($sequence) => ['name' => sprintf('Place %02d', $sequence->index + 1)])->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('perPage', '4')
        ->call('gotoPage', '2')
        ->assertSee(['Place 05', 'Place 08', '5–8 of 10'])
        ->assertDontSee('Place 09')
        ->set('perPage', '8')
        ->assertSet('perPage', '8')
        ->assertSee(['Place 01', 'Place 08', '1–8 of 10'])
        ->assertDontSee('Place 09');
});

test('a typed page size is kept between 1 and 100', function (string $typed, string $used) {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('perPage', $typed)
        ->assertSet('perPage', $used);
})->with([
    'too many' => ['500', '100'],
    'zero' => ['0', '1'],
    'negative' => ['-5', '1'],
    'blank' => ['', '25'],
    'not a number' => ['ten', '25'],
]);

test('a page size in the url is applied when the page opens', function () {
    Restaurant::factory()->count(3)->create();

    Livewire::withQueryParams(['per_page' => '2'])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('1–2 of 3');
});

test('the grid warns how many restaurants are waiting for approval', function () {
    Restaurant::factory()->count(2)->create();
    Restaurant::factory()->approved()->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('2 restaurants are waiting for approval.');
});

test('the grid says when no restaurants match', function () {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('No restaurants match your search.')
        ->assertDontSee('waiting for approval');
});

test('restaurant and owner names are escaped', function () {
    $owner = User::factory()->create(['first_name' => '<b>Owner</b>']);
    Restaurant::factory()->create(['created_by_id' => $owner->id, 'name' => "<script>alert('x')</script>"]);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSeeHtml('&lt;script&gt;')
        ->assertDontSeeHtml("<script>alert('x')</script>")
        ->assertSeeHtml('&lt;b&gt;Owner&lt;/b&gt;')
        ->assertDontSeeHtml('<b>Owner</b>');
});

test('each row has a checkbox and a link to edit the restaurant', function () {
    $restaurant = Restaurant::factory()->create(['name' => 'Harbor House']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSeeHtml('value="'.$restaurant->id.'"')
        ->assertSee('Select Harbor House')
        ->assertSee(route('admin.restaurants.edit', $restaurant));
});

test('approve approves only the selected pending restaurants', function () {
    $selected = Restaurant::factory()->create();
    $notSelected = Restaurant::factory()->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('selected', [$selected->id])
        ->call('runAction', 'approve')
        ->assertSee('1 restaurant approved.')
        ->assertSet('selected', []);

    expect($selected->refresh()->status)->toBe('A')
        ->and($selected->approved_at)->not->toBeNull()
        ->and($notSelected->refresh()->status)->toBe('P');
});

test('approving leaves already approved restaurants and their approval date alone', function () {
    $pending = Restaurant::factory()->create();
    $alreadyApproved = Restaurant::factory()->approved()->create(['approved_at' => now()->subYear()]);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('selected', [$pending->id, $alreadyApproved->id])
        ->call('runAction', 'approve')
        ->assertSee('1 restaurant approved.');

    expect($pending->refresh()->status)->toBe('A')
        ->and($alreadyApproved->refresh()->approved_at->isSameYear(now()->subYear()))->toBeTrue();
});

test('approve and delete need a selection', function (string $action) {
    $restaurant = Restaurant::factory()->create();

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('runAction', $action)
        ->assertSee('Select at least one row first.')
        ->assertSet('openAction', null);

    expect($restaurant->refresh()->status)->toBe('P');
})->with(['approve', 'delete']);

test('delete asks for confirmation, then erases the selected restaurants and their logos', function () {
    Storage::fake('public');
    Storage::disk('public')->put('restaurants/logos/erased.png', 'logo');
    $pending = Restaurant::factory()->create(['logo_path' => 'restaurants/logos/erased.png']);
    $approved = Restaurant::factory()->approved()->create();
    $kept = Restaurant::factory()->create();

    $grid = Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('selected', [$pending->id, $approved->id])
        ->call('runAction', 'delete')
        ->assertSet('openAction', 'delete')
        ->assertSee('Deleting permanently erases 2 restaurants and their logos.');

    $this->assertModelExists($pending);

    $grid->call('confirmAction')
        ->assertSee('2 restaurants deleted.')
        ->assertSet('openAction', null);

    $this->assertModelMissing($pending);
    $this->assertModelMissing($approved);
    $this->assertModelExists($kept);
    Storage::disk('public')->assertMissing('restaurants/logos/erased.png');
});

test('checked keys outside the filtered grid are ignored', function () {
    $pending = Restaurant::factory()->create();
    $approved = Restaurant::factory()->approved()->create();

    Livewire::withQueryParams(['filter' => ['status' => 'P']])
        ->actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->set('selected', [$pending->id, $approved->id, 'not-a-key'])
        ->call('runAction', 'delete')
        ->assertSee('Deleting permanently erases 1 restaurant and its logo.')
        ->call('confirmAction');

    $this->assertModelMissing($pending);
    $this->assertModelExists($approved);
});

test('hiding a column removes it only while the page is open', function () {
    $admin = User::factory()->create(['system_admin' => true]);
    Restaurant::factory()->create(['name' => 'Harbor House', 'city' => 'Austin', 'state' => 'TX']);
    $shownKeys = fn (array $columns): array => array_map(fn ($column) => $column->key, $columns);

    Livewire::actingAs($admin)
        ->test(RestaurantsGrid::class)
        ->assertSee('Austin, TX')
        ->call('toggleColumn', 'location')
        ->assertDontSee('Austin, TX')
        ->assertViewHas('columns', fn (array $columns): bool => $shownKeys($columns) === ['name', 'status', 'created_by'])
        ->call('toggleColumn', 'location')
        ->assertSee('Austin, TX');

    Livewire::actingAs($admin)
        ->test(RestaurantsGrid::class)
        ->assertSet('hiddenColumns', [])
        ->assertSee('Austin, TX');
});

test('show all brings every hidden column back', function () {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('toggleColumn', 'location')
        ->call('toggleColumn', 'status')
        ->assertSet('hiddenColumns', ['location', 'status'])
        ->call('showAllColumns')
        ->assertSet('hiddenColumns', []);
});

test('the restaurant name column and unknown columns cannot be hidden', function (string $key) {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('toggleColumn', $key)
        ->assertNotFound();
})->with(['name', 'nope']);

test('the grid opens as cards and switches to a table and back', function () {
    Restaurant::factory()->create(['name' => 'Harbor House']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertViewHas('layouts', ['grid', 'list'])
        ->assertViewHas('currentLayout', 'grid')
        ->assertSeeHtml('class="data-grid-card"')
        ->assertDontSeeHtml('<table')
        ->assertSee('Harbor House')
        ->call('showLayout', 'list')
        ->assertViewHas('currentLayout', 'list')
        ->assertSeeHtml('<table')
        ->assertDontSeeHtml('class="data-grid-card"')
        ->assertSee('Harbor House')
        ->call('showLayout', 'grid')
        ->assertViewHas('currentLayout', 'grid');
});

test('cards leave out hidden columns', function () {
    Restaurant::factory()->create(['name' => 'Harbor House', 'city' => 'Austin', 'state' => 'TX']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('Austin, TX')
        ->call('toggleColumn', 'location')
        ->assertDontSee('Austin, TX')
        ->assertSee('Harbor House');
});

test('an unknown view is refused', function () {
    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->call('showLayout', 'cards')
        ->assertNotFound();
});

test('in the grid view the sort buttons are in the columns popup, not above the cards', function () {
    Restaurant::factory()->create(['name' => 'Harbor House']);

    Livewire::actingAs(User::factory()->create(['system_admin' => true]))
        ->test(RestaurantsGrid::class)
        ->assertSee('to sort the cards by it')
        ->assertSee('Sort by Location')
        ->assertDontSeeHtml('data-grid-card-sorts')
        ->call('sortBy', 'location')
        ->assertSet('sort', 'location,status,name')
        ->call('showLayout', 'list')
        ->assertDontSee('to sort the cards by it')
        ->assertDontSee('Sort by Location');
});

test('the grid or list pick is remembered for the session', function () {
    $admin = User::factory()->create(['system_admin' => true]);

    Livewire::actingAs($admin)
        ->test(RestaurantsGrid::class)
        ->assertViewHas('currentLayout', 'grid')
        ->call('showLayout', 'list');

    expect(session('data_grid.layout'))->toBe('list');

    Livewire::actingAs($admin)
        ->test(RestaurantsGrid::class)
        ->assertViewHas('currentLayout', 'list')
        ->call('showLayout', 'grid');

    Livewire::actingAs($admin)
        ->test(RestaurantsGrid::class)
        ->assertViewHas('currentLayout', 'grid');
});
