<?php

use App\Models\Area;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the owner sees the areas page under the Areas tab', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    Area::factory()->for($restaurant)->create(['name' => 'Patio']);

    $this->actingAs($restaurant->createdBy)
        ->get(route('restaurants.areas.index', $restaurant))
        ->assertOk()
        ->assertSee('Areas')
        ->assertSee('Patio');
});

test('area pages are not found for anyone but the owner of an approved restaurant', function (Closure $makeRestaurant, bool $asOwner) {
    $restaurant = $makeRestaurant();
    $area = Area::factory()->for($restaurant)->create();
    $user = $asOwner ? $restaurant->createdBy : User::factory()->create();

    $this->actingAs($user)->get(route('restaurants.areas.index', $restaurant))->assertNotFound();
    $this->actingAs($user)->get(route('restaurants.areas.create', $restaurant))->assertNotFound();
    $this->actingAs($user)->get(route('restaurants.areas.show', [$restaurant, $area]))->assertNotFound();
    $this->actingAs($user)->post(route('restaurants.areas.store', $restaurant), ['name' => 'Bar'])->assertNotFound();
    $this->actingAs($user)->put(route('restaurants.areas.update', [$restaurant, $area]), ['name' => 'Bar'])->assertNotFound();

    expect($restaurant->areas()->pluck('name')->all())->toBe([$area->name]);
})->with([
    'another user' => [fn () => Restaurant::factory()->approved()->create(), false],
    'the owner of a pending restaurant' => [fn () => Restaurant::factory()->create(), true],
]);

test('an area of another restaurant is not found through this restaurant', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    $otherArea = Area::factory()->create();

    $this->actingAs($restaurant->createdBy)
        ->get(route('restaurants.areas.show', [$restaurant, $otherArea]))
        ->assertNotFound();
});

test('the owner adds an area, which goes last', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    Area::factory()->for($restaurant)->create(['name' => 'Bar']);

    $this->actingAs($restaurant->createdBy)
        ->post(route('restaurants.areas.store', $restaurant), ['name' => 'Patio', 'is_active' => '0'])
        ->assertRedirect(route('restaurants.areas.index', $restaurant));

    $area = $restaurant->areas()->where('name', 'Patio')->sole();
    expect($area->is_active)->toBeFalse()
        ->and($area->display_order)->toBe(2);
});

test('an area name already used in the restaurant is rejected', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    Area::factory()->for($restaurant)->create(['name' => 'Patio']);

    $this->actingAs($restaurant->createdBy)
        ->from(route('restaurants.areas.create', $restaurant))
        ->post(route('restaurants.areas.store', $restaurant), ['name' => 'Patio', 'is_active' => '1'])
        ->assertRedirect(route('restaurants.areas.create', $restaurant))
        ->assertSessionHasErrors(['name' => 'This restaurant already has an area with this name.']);

    expect($restaurant->areas()->count())->toBe(1);
});

test('an area name is accepted when only another restaurant or a deleted area uses it', function () {
    $restaurant = Restaurant::factory()->approved()->create();
    Area::factory()->for($restaurant)->create(['name' => 'Patio'])->delete();
    Area::factory()->create(['name' => 'Patio']);

    $this->actingAs($restaurant->createdBy)
        ->post(route('restaurants.areas.store', $restaurant), ['name' => 'Patio', 'is_active' => '1'])
        ->assertSessionHasNoErrors();

    expect($restaurant->areas()->pluck('name')->all())->toBe(['Patio']);
});

test('the owner renames an area and switches it off', function () {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create(['name' => 'Patio']);

    $this->actingAs($area->restaurant->createdBy)
        ->put(route('restaurants.areas.update', [$area->restaurant, $area]), ['name' => 'Garden', 'is_active' => '0'])
        ->assertRedirect(route('restaurants.areas.index', $area->restaurant));

    expect($area->fresh())
        ->name->toBe('Garden')
        ->is_active->toBeFalse();
});

test('saving an area with its own name is allowed', function () {
    $area = Area::factory()->for(Restaurant::factory()->approved())->create(['name' => 'Patio']);

    $this->actingAs($area->restaurant->createdBy)
        ->put(route('restaurants.areas.update', [$area->restaurant, $area]), ['name' => 'Patio', 'is_active' => '1'])
        ->assertSessionHasNoErrors();
});
