<?php

use App\Models\Area;
use App\Models\Restaurant;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('a new area goes after the other areas of its own restaurant', function () {
    $restaurant = Restaurant::factory()->create();
    Area::factory()->for($restaurant)->create(['display_order' => 4]);
    Area::factory()->create(['display_order' => 9]);

    $area = Area::factory()->for($restaurant)->create();

    expect($area->display_order)->toBe(5);
});

test('the first area of a restaurant gets display order 1', function () {
    $area = Area::factory()->create();

    expect($area->display_order)->toBe(1);
});

test('a restaurant lists its areas in display order without deleted ones', function () {
    $restaurant = Restaurant::factory()->create();
    Area::factory()->for($restaurant)->create(['name' => 'Patio', 'display_order' => 2]);
    Area::factory()->for($restaurant)->create(['name' => 'Bar', 'display_order' => 1]);
    Area::factory()->for($restaurant)->create(['name' => 'Rooftop', 'display_order' => 3])->delete();

    expect($restaurant->areas->pluck('name')->all())->toBe(['Bar', 'Patio']);
});

test('the active scope leaves out switched-off areas', function () {
    $restaurant = Restaurant::factory()->create();
    Area::factory()->for($restaurant)->create(['name' => 'Bar']);
    Area::factory()->for($restaurant)->inactive()->create(['name' => 'Patio']);

    expect($restaurant->areas()->active()->pluck('name')->all())->toBe(['Bar']);
});

test('deleting a restaurant deletes its areas', function () {
    $area = Area::factory()->create();

    $area->restaurant->delete();

    $this->assertDatabaseMissing('areas', ['id' => $area->id]);
});
