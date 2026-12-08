<?php

use App\Livewire\Restaurants\AreasGrid;
use App\Models\Area;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('the grid is not found for anyone but the restaurant owner', function () {
    $restaurant = Restaurant::factory()->approved()->create();

    Livewire::actingAs(User::factory()->create())
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->assertNotFound();
});

test('the grid lists only this restaurant\'s areas, in display order', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    Area::factory()->for($restaurant)->create(['name' => 'Patio', 'display_order' => 2]);
    Area::factory()->for($restaurant)->create(['name' => 'Bar', 'display_order' => 1]);
    Area::factory()->create(['name' => 'Rooftop']);

    Livewire::actingAs($restaurant->createdBy)
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->assertSeeInOrder(['Bar', 'Patio'])
        ->assertDontSee('Rooftop');
});

test('clicking Status puts active areas first, then inactive first, keeping display order within each', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    Area::factory()->for($restaurant)->inactive()->create(['name' => 'Patio', 'display_order' => 1]);
    Area::factory()->for($restaurant)->create(['name' => 'Lounge', 'display_order' => 2]);
    Area::factory()->for($restaurant)->inactive()->create(['name' => 'Garden', 'display_order' => 3]);
    Area::factory()->for($restaurant)->create(['name' => 'Bar', 'display_order' => 4]);

    Livewire::actingAs($restaurant->createdBy)
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->call('showLayout', 'list')
        ->call('sortBy', 'is_active')
        ->assertSeeInOrder(['Lounge', 'Bar', 'Patio', 'Garden'])
        ->call('sortBy', 'is_active')
        ->assertSeeInOrder(['Patio', 'Garden', 'Lounge', 'Bar']);
});

test('the red x on a sorted header goes back to display order', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    Area::factory()->for($restaurant)->inactive()->create(['name' => 'Patio', 'display_order' => 1]);
    Area::factory()->for($restaurant)->create(['name' => 'Bar', 'display_order' => 2]);

    Livewire::actingAs($restaurant->createdBy)
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->call('showLayout', 'list')
        ->assertDontSeeHtml('Stop sorting by')
        ->call('sortBy', 'is_active')
        ->assertSeeHtml('aria-label="Stop sorting by Status"')
        ->assertSeeInOrder(['Bar', 'Patio'])
        ->call('clearSort', 'is_active')
        ->assertSet('sort', '')
        ->assertDontSeeHtml('Stop sorting by')
        ->assertSeeInOrder(['Patio', 'Bar']);
});

test('deleting areas soft-deletes them', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $patio = Area::factory()->for($restaurant)->create(['name' => 'Patio']);

    Livewire::actingAs($restaurant->createdBy)
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->set('selected', [$patio->id])
        ->call('runAction', 'delete')
        ->assertSee('Delete 1 area?')
        ->call('confirmAction')
        ->assertDontSee('Patio');

    $this->assertSoftDeleted($patio);
});

test('actions never touch another restaurant\'s areas', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $otherArea = Area::factory()->create();

    Livewire::actingAs($restaurant->createdBy)
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->set('selected', [$otherArea->id])
        ->call('runAction', 'delete')
        ->call('confirmAction');

    $this->assertNotSoftDeleted($otherArea);
});

test('dragging an area and saving keeps the new order', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $bar = Area::factory()->for($restaurant)->create(['display_order' => 1]);
    $patio = Area::factory()->for($restaurant)->create(['display_order' => 2]);

    Livewire::actingAs($restaurant->createdBy)
        ->test(AreasGrid::class, ['restaurantId' => $restaurant->id])
        ->call('startReorder')
        ->call('moveRow', $patio->id, 0)
        ->call('saveOrder');

    expect($patio->fresh()->display_order)->toBe(1)
        ->and($bar->fresh()->display_order)->toBe(2);
});
