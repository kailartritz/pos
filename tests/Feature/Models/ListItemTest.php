<?php

use App\Models\ListItem;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the migrations create the location types in order', function () {
    expect(ListItem::query()->forList(ListItem::LocationTypes)->pluck('name')->all())
        ->toBe(['Table', 'Booth', 'Barstool', 'High-top']);
});

test('a new item goes after the other items of its own list', function () {
    ListItem::factory()->create(['list' => 'other_list', 'display_order' => 20]);

    $item = ListItem::factory()->create();

    expect($item->display_order)->toBe(5);
});

test('choices are the switched-on items plus the one already picked', function () {
    $retired = ListItem::factory()->inactive()->create(['name' => 'Counter seat']);

    expect(ListItem::choices(ListItem::LocationTypes))->not->toContain('Counter seat')
        ->and(ListItem::choices(ListItem::LocationTypes, $retired->id))->toContain('Counter seat');
});
