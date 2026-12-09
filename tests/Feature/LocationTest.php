<?php

use App\Models\Area;
use App\Models\ListItem;
use App\Models\Location;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function locationTypeId(string $name): string
{
    return ListItem::query()->where('list', ListItem::LocationTypes)->where('name', $name)->value('id');
}

/**
 * @return array{name: string, area_id: string, location_type_id: string, seats: int|string, is_active: string}
 */
function locationForm(Area $area, array $overrides = []): array
{
    return [
        'name' => '12',
        'area_id' => $area->id,
        'location_type_id' => locationTypeId('Table'),
        'seats' => 4,
        'is_active' => '1',
        ...$overrides,
    ];
}

test('the owner sees the locations page under the Locations tab', function () {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create(['name' => 'Patio']);
    Location::factory()->for($area)->create(['name' => 'P1']);

    $this->actingAs($area->restaurant->createdBy)
        ->get(route('restaurants.locations.index', $area->restaurant))
        ->assertOk()
        ->assertSee('Locations')
        ->assertSee('P1');
});

test('location pages are not found for anyone but the owner of an approved restaurant', function (Closure $makeRestaurant, bool $asOwner) {
    $restaurant = $makeRestaurant();
    $area = Area::factory()->for($restaurant)->create();
    $location = Location::factory()->for($area)->create();
    $user = $asOwner ? $restaurant->createdBy : User::factory()->create();

    $this->actingAs($user)->get(route('restaurants.locations.index', $restaurant))->assertNotFound();
    $this->actingAs($user)->get(route('restaurants.locations.create', $restaurant))->assertNotFound();
    $this->actingAs($user)->get(route('restaurants.locations.show', [$restaurant, $location]))->assertNotFound();
    $this->actingAs($user)->post(route('restaurants.locations.store', $restaurant), locationForm($area, ['name' => 'New']))->assertNotFound();
    $this->actingAs($user)->put(route('restaurants.locations.update', [$restaurant, $location]), locationForm($area, ['name' => 'New']))->assertNotFound();

    expect($restaurant->locations()->pluck('locations.name')->all())->toBe([$location->name]);
})->with([
    'another user' => [fn () => Restaurant::factory()->approved()->create(), false],
    'the owner of a pending restaurant' => [fn () => Restaurant::factory()->create(), true],
]);

test('a location of another restaurant is not found through this restaurant', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $otherLocation = Location::factory()->create();

    $this->actingAs($restaurant->createdBy)
        ->get(route('restaurants.locations.show', [$restaurant, $otherLocation]))
        ->assertNotFound();
});

test('the add page asks for an area first when the restaurant has none', function () {
    $restaurant = Restaurant::factory()->approved()->create();

    $this->actingAs($restaurant->createdBy)
        ->get(route('restaurants.locations.create', $restaurant))
        ->assertOk()
        ->assertSee('Add an area')
        ->assertDontSee('Add location');
});

test('the owner adds a location, which goes last', function () {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create();
    Location::factory()->for($area)->create(['name' => '1']);

    $this->actingAs($area->restaurant->createdBy)
        ->post(route('restaurants.locations.store', $area->restaurant), locationForm($area, ['name' => 'Bar 3', 'seats' => 1, 'is_active' => '0']))
        ->assertRedirect(route('restaurants.locations.index', $area->restaurant));

    expect($area->locations()->where('name', 'Bar 3')->sole())
        ->seats->toBe(1)
        ->is_active->toBeFalse()
        ->display_order->toBe(2);
});

test('a location name used in any area of the restaurant is rejected', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $bar = Area::factory()->for($restaurant)->create();
    $patio = Area::factory()->for($restaurant)->create();
    Location::factory()->for($bar)->create(['name' => '12']);

    $this->actingAs($restaurant->createdBy)
        ->post(route('restaurants.locations.store', $restaurant), locationForm($patio, ['name' => '12']))
        ->assertSessionHasErrors(['name' => 'This restaurant already has a location with this name.']);

    expect($restaurant->locations()->count())->toBe(1);
});

test('a location name is accepted when only another restaurant or a deleted location uses it', function () {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create();
    Location::factory()->for($area)->create(['name' => '12'])->delete();
    Location::factory()->create(['name' => '12']);

    $this->actingAs($area->restaurant->createdBy)
        ->post(route('restaurants.locations.store', $area->restaurant), locationForm($area, ['name' => '12']))
        ->assertSessionHasNoErrors();

    expect($area->locations()->pluck('name')->all())->toBe(['12']);
});

test('seats must be between 1 and 99', function (mixed $seats) {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create();

    $this->actingAs($area->restaurant->createdBy)
        ->post(route('restaurants.locations.store', $area->restaurant), locationForm($area, ['seats' => $seats]))
        ->assertSessionHasErrors('seats');

    expect($area->locations()->count())->toBe(0);
})->with([
    'empty' => '',
    'zero' => 0,
    'over the limit' => 100,
]);

test('an area of another restaurant cannot be picked', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $otherArea = Area::factory()->create();

    $this->actingAs($restaurant->createdBy)
        ->post(route('restaurants.locations.store', $restaurant), locationForm($otherArea))
        ->assertSessionHasErrors(['area_id' => 'Pick one of this restaurant\'s areas.']);

    expect(Location::query()->count())->toBe(0);
});

test('the owner moves a location to another area, renames it and switches it off', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $bar = Area::factory()->for($restaurant)->create();
    $patio = Area::factory()->for($restaurant)->create();
    $location = Location::factory()->for($bar)->create(['name' => '12', 'display_order' => 3]);

    $this->actingAs($restaurant->createdBy)
        ->put(route('restaurants.locations.update', [$restaurant, $location]), locationForm($patio, ['name' => 'P1', 'seats' => 6, 'is_active' => '0']))
        ->assertRedirect(route('restaurants.locations.index', $restaurant));

    expect($location->fresh())
        ->area_id->toBe($patio->id)
        ->name->toBe('P1')
        ->seats->toBe(6)
        ->is_active->toBeFalse()
        ->display_order->toBe(3);
});

test('saving a location with its own name is allowed', function () {
    $location = Location::factory()->for(Area::factory()->for(Restaurant::factory()->approved()))->create(['name' => '12']);
    $restaurant = $location->area->restaurant;

    $this->actingAs($restaurant->createdBy)
        ->put(route('restaurants.locations.update', [$restaurant, $location]), locationForm($location->area, ['name' => '12']))
        ->assertSessionHasNoErrors();
});

test('a location is saved with its type', function () {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create();

    $this->actingAs($area->restaurant->createdBy)
        ->post(route('restaurants.locations.store', $area->restaurant), locationForm($area, ['name' => 'Bar 1', 'location_type_id' => locationTypeId('Barstool')]))
        ->assertSessionHasNoErrors();

    expect($area->locations()->sole()->type->name)->toBe('Barstool');
});

test('a location needs a switched-on location type', function (string $typeId) {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create();

    $this->actingAs($area->restaurant->createdBy)
        ->post(route('restaurants.locations.store', $area->restaurant), locationForm($area, ['location_type_id' => $typeId]))
        ->assertSessionHasErrors('location_type_id');

    expect($area->locations()->count())->toBe(0);
})->with([
    'missing' => fn (): string => '',
    'switched off' => fn (): string => ListItem::factory()->inactive()->create()->id,
    'from another list' => fn (): string => ListItem::factory()->create(['list' => 'other_list'])->id,
]);

test('a location keeps a type that has been switched off since, which the form still offers', function () {
    $retiredType = ListItem::factory()->create(['name' => 'Counter seat']);
    $location = Location::factory()
        ->for(Area::factory()->for(Restaurant::factory()->approved()))
        ->create(['name' => '12', 'location_type_id' => $retiredType->id]);
    $retiredType->update(['is_active' => false]);
    $restaurant = $location->area->restaurant;

    $this->actingAs($restaurant->createdBy)
        ->get(route('restaurants.locations.show', [$restaurant, $location]))
        ->assertSee('Counter seat');

    $this->actingAs($restaurant->createdBy)
        ->get(route('restaurants.locations.create', $restaurant))
        ->assertDontSee('Counter seat');

    $this->actingAs($restaurant->createdBy)
        ->put(route('restaurants.locations.update', [$restaurant, $location]), locationForm($location->area, ['location_type_id' => $retiredType->id]))
        ->assertSessionHasNoErrors();
});
