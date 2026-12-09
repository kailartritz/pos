<?php

use App\Models\Area;
use App\Models\Location;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a new location goes after every other location of its restaurant, whatever their area', function () {
    $restaurant = Restaurant::factory()->create();
    $bar = Area::factory()->for($restaurant)->create();
    $patio = Area::factory()->for($restaurant)->create();
    Location::factory()->for($bar)->create(['display_order' => 4]);
    Location::factory()->create(['display_order' => 9]);

    $location = Location::factory()->for($patio)->create();

    expect($location->display_order)->toBe(5);
});

test('a restaurant lists the locations of all its areas in display order without deleted ones', function () {
    $restaurant = Restaurant::factory()->create();
    $bar = Area::factory()->for($restaurant)->create();
    $patio = Area::factory()->for($restaurant)->create();
    Location::factory()->for($patio)->create(['name' => 'P1', 'display_order' => 2]);
    Location::factory()->for($bar)->create(['name' => 'Bar 1', 'display_order' => 1]);
    Location::factory()->for($bar)->create(['name' => 'Bar 2', 'display_order' => 3])->delete();
    Location::factory()->create(['name' => 'Elsewhere']);

    expect($restaurant->locations->pluck('name')->all())->toBe(['Bar 1', 'P1']);
});

test('the active scope leaves out switched-off locations', function () {
    $area = Area::factory()->create();
    Location::factory()->for($area)->create(['name' => '1']);
    Location::factory()->for($area)->inactive()->create(['name' => '2']);

    expect($area->locations()->active()->pluck('name')->all())->toBe(['1']);
});

test('deleting an area soft-deletes its locations', function () {
    $location = Location::factory()->create();

    $location->area->delete();

    $this->assertSoftDeleted($location);
});

test('removing an area for good removes its locations', function () {
    $location = Location::factory()->create();

    $location->area->forceDelete();

    $this->assertDatabaseMissing('locations', ['id' => $location->id]);
});
