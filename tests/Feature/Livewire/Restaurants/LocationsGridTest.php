<?php

use App\Livewire\Restaurants\AreasGrid;
use App\Livewire\Restaurants\LocationsGrid;
use App\Models\Area;
use App\Models\ListItem;
use App\Models\Location;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the grid is not found for anyone but the restaurant owner', function () {
    $restaurant = Restaurant::factory()->approved()->create();

    Livewire::actingAs(User::factory()->create())
        ->test(LocationsGrid::class, ['restaurantId' => $restaurant->id])
        ->assertNotFound();
});

test('the grid lists only this restaurant\'s locations, across its areas, in display order', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $bar = Area::factory()->for($restaurant)->create(['name' => 'Bar']);
    $patio = Area::factory()->for($restaurant)->create(['name' => 'Patio']);
    Location::factory()->for($patio)->create(['name' => 'P1', 'display_order' => 2]);
    Location::factory()->for($bar)->create(['name' => 'Bar 1', 'display_order' => 1]);
    Location::factory()->create(['name' => 'Elsewhere']);

    Livewire::actingAs($restaurant->createdBy)
        ->test(LocationsGrid::class, ['restaurantId' => $restaurant->id])
        ->call('showLayout', 'list')
        ->assertSeeInOrder(['Bar 1', 'Bar', 'P1', 'Patio'])
        ->assertDontSee('Elsewhere');
});

test('clicking Area sorts by the areas\' own order', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $patio = Area::factory()->for($restaurant)->create(['display_order' => 2]);
    $bar = Area::factory()->for($restaurant)->create(['display_order' => 1]);
    Location::factory()->for($patio)->create(['name' => 'P1', 'display_order' => 1]);
    Location::factory()->for($bar)->create(['name' => 'Bar 1', 'display_order' => 2]);

    Livewire::actingAs($restaurant->createdBy)
        ->test(LocationsGrid::class, ['restaurantId' => $restaurant->id])
        ->assertSeeInOrder(['P1', 'Bar 1'])
        ->call('sortBy', 'area')
        ->assertSeeInOrder(['Bar 1', 'P1']);
});

test('filtering by several areas shows the locations of any of them', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $bar = Area::factory()->for($restaurant)->create();
    $patio = Area::factory()->for($restaurant)->create();
    $partyRoom = Area::factory()->for($restaurant)->create();
    Location::factory()->for($bar)->create(['name' => 'Bar 1']);
    Location::factory()->for($patio)->create(['name' => 'P1']);
    Location::factory()->for($partyRoom)->create(['name' => 'PR1']);

    Livewire::actingAs($restaurant->createdBy)
        ->test(LocationsGrid::class, ['restaurantId' => $restaurant->id])
        ->set('filterInputs', ['area_id' => [$patio->id, $partyRoom->id]])
        ->call('applyFilters')
        ->assertSee('P1')
        ->assertSee('PR1')
        ->assertDontSee('Bar 1');
});

test('deleting locations soft-deletes them', function () {
    $location = Location::factory()->for(Area::factory()->for(Restaurant::factory()->approved()))->create(['name' => 'P1']);
    $restaurant = $location->area->restaurant;

    Livewire::actingAs($restaurant->createdBy)
        ->test(LocationsGrid::class, ['restaurantId' => $restaurant->id])
        ->set('selected', [$location->id])
        ->call('runAction', 'delete')
        ->assertSee('Delete 1 location?')
        ->call('confirmAction')
        ->assertDontSee('P1');

    $this->assertSoftDeleted($location);
});

test('actions never touch another restaurant\'s locations', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $otherLocation = Location::factory()->create();

    Livewire::actingAs($restaurant->createdBy)
        ->test(LocationsGrid::class, ['restaurantId' => $restaurant->id])
        ->set('selected', [$otherLocation->id])
        ->call('runAction', 'delete')
        ->call('confirmAction');

    $this->assertNotSoftDeleted($otherLocation);
});

test('dragging a location and saving keeps the new order', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $bar = Area::factory()->for($restaurant)->create();
    $patio = Area::factory()->for($restaurant)->create();
    $first = Location::factory()->for($bar)->create(['display_order' => 1]);
    $second = Location::factory()->for($patio)->create(['display_order' => 2]);

    Livewire::actingAs($restaurant->createdBy)
        ->test(LocationsGrid::class, ['restaurantId' => $restaurant->id])
        ->call('startReorder')
        ->call('moveRow', $second->id, 0)
        ->call('saveOrder');

    expect($second->fresh()->display_order)->toBe(1)
        ->and($first->fresh()->display_order)->toBe(2);
});

test('deleting an area in the Areas grid deletes its locations too', function () {
    $location = Location::factory()->for(Area::factory()->for(Restaurant::factory()->approved()))->create();
    $restaurant = $location->area->restaurant;

    Livewire::actingAs($restaurant->createdBy)
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->set('selected', [$location->area_id])
        ->call('runAction', 'delete')
        ->call('confirmAction');

    $this->assertSoftDeleted($location);
});

test('the grid shows each location\'s type and filters by several types', function () {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create();
    $types = ListItem::query()->forList(ListItem::LocationTypes)->pluck('id', 'name');
    Location::factory()->for($area)->create(['name' => 'B1', 'location_type_id' => $types['Booth']]);
    Location::factory()->for($area)->create(['name' => 'Bar 1', 'location_type_id' => $types['Barstool']]);
    Location::factory()->for($area)->create(['name' => 'H1', 'location_type_id' => $types['High-top']]);

    Livewire::actingAs($area->restaurant->createdBy)
        ->test(LocationsGrid::class, ['restaurantId' => $area->restaurant_id])
        ->call('showLayout', 'list')
        ->assertSeeInOrder(['B1', 'Booth', 'Bar 1', 'Barstool'])
        ->set('filterInputs', ['location_type_id' => [$types['Barstool'], $types['High-top']]])
        ->call('applyFilters')
        ->assertSee('Bar 1')
        ->assertSee('H1')
        ->assertDontSee('B1');
});
