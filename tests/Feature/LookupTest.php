<?php

use App\Models\User;
use App\Support\Lookups\Lookup;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are sent to log in', function () {
    $this->get(route('lookups.show', 'users'))->assertRedirect(route('login'));
});

test('users who may not use a lookup are refused', function () {
    $this->actingAs(User::factory()->create())
        ->getJson(route('lookups.show', ['lookup' => 'users', 'search' => 'a']))
        ->assertForbidden();
});

test('an unknown lookup is not found', function () {
    $this->actingAs(User::factory()->create(['system_admin' => true]))
        ->getJson(route('lookups.show', 'nothing'))
        ->assertNotFound();
});

test('every typed word must start a first name, last name or email, listed by last then first name', function () {
    $admin = User::factory()->create(['system_admin' => true, 'first_name' => 'Admin', 'last_name' => 'Person', 'email' => 'admin@example.com']);
    $john = User::factory()->create(['first_name' => 'John', 'last_name' => 'Smith', 'email' => 'john@example.com']);
    $jane = User::factory()->create(['first_name' => 'Jane', 'last_name' => 'Smithers', 'email' => 'jane@example.com']);
    User::factory()->create(['first_name' => 'Joan', 'last_name' => 'Brown', 'email' => 'joan@example.com']);
    User::factory()->create(['first_name' => 'Ann', 'last_name' => 'Ojsmith', 'email' => 'ann@example.com']);

    $this->actingAs($admin)
        ->getJson(route('lookups.show', ['lookup' => 'users', 'search' => 'smith']))
        ->assertExactJson([
            'options' => [
                ['value' => $john->id, 'label' => 'John Smith (john@example.com)'],
                ['value' => $jane->id, 'label' => 'Jane Smithers (jane@example.com)'],
            ],
            'more' => false,
        ]);

    $this->actingAs($admin)
        ->getJson(route('lookups.show', ['lookup' => 'users', 'search' => 'j smith']))
        ->assertJsonPath('options.*.value', [$john->id, $jane->id]);

    $this->actingAs($admin)
        ->getJson(route('lookups.show', ['lookup' => 'users', 'search' => 'jane@']))
        ->assertJsonPath('options.*.value', [$jane->id]);
});

test('a search lists at most the first page of matches and says when there are more', function () {
    $admin = User::factory()->create(['system_admin' => true]);
    User::factory()->count(Lookup::MaxResults)->create();

    $this->actingAs($admin)
        ->getJson(route('lookups.show', 'users'))
        ->assertJsonCount(Lookup::MaxResults, 'options')
        ->assertJsonPath('more', true);
});

test('a select search shows the labels of its chosen values and posts them as hidden inputs', function () {
    $owner = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => 'ada@example.com']);
    $this->actingAs(User::factory()->create(['system_admin' => true]));

    $this->withViewErrors([])->blade('<x-select-search name="owners" label="Owners" lookup="users" multiple :value="$value" />', ['value' => [$owner->id, 'not-a-user']])
        ->assertSee('Ada Lovelace (ada@example.com)')
        ->assertDontSee('not-a-user')
        ->assertSee('name="owners[]"', false);
});

test('a select search shows no labels to users who may not use its lookup', function () {
    $owner = User::factory()->create(['first_name' => 'Ada', 'last_name' => 'Lovelace']);
    $this->actingAs(User::factory()->create());

    $this->withViewErrors([])->blade('<x-select-search name="owner" label="Owner" lookup="users" :value="$value" />', ['value' => $owner->id])
        ->assertDontSee('Lovelace');
});
