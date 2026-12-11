<?php

use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

test('new users are not system admins and use a uuid', function () {
    $user = User::factory()->create();

    expect($user->system_admin)->toBeFalse()
        ->and(Str::isUuid($user->id))->toBeTrue();
});

test('an empty dashboard offers to create a restaurant', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Create a restaurant')
        ->assertDontSee('Admin');
});

test('the dashboard lists only restaurants created by the signed-in user', function () {
    $user = User::factory()->create();
    $own = Restaurant::factory()->create([
        'created_by_id' => $user->id,
        'name' => 'Own Grill',
    ]);
    Restaurant::factory()->create(['name' => 'Other Grill']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($own->name)
        ->assertDontSee('Other Grill');
});

test('a user can submit a restaurant with an uploaded logo that stays pending', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('restaurants.store'), [
            'name' => 'Harbor House',
            'address' => '10 Dock Street',
            'city' => 'Austin',
            'state' => 'TX',
            'zip' => '78701',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'website_url' => 'https://example.com',
        ])
        ->assertRedirect(route('dashboard'));

    $restaurant = Restaurant::query()->first();

    expect($restaurant->created_by_id)->toBe($user->id)
        ->and($restaurant->status)->toBe('P')
        ->and($restaurant->approved_at)->toBeNull()
        ->and(Str::isUuid($restaurant->id))->toBeTrue()
        ->and($restaurant->logo_path)->toStartWith('restaurants/logos/');
    Storage::disk('public')->assertExists($restaurant->logo_path);
});

test('a restaurant can be submitted without a logo', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('restaurants.store'), [
            'name' => 'Harbor House',
            'address' => '10 Dock Street',
            'city' => 'Austin',
            'state' => 'TX',
            'zip' => '78701',
        ])
        ->assertRedirect(route('dashboard'));

    expect(Restaurant::query()->first()->logo_path)->toBeNull();
    Storage::disk('public')->assertDirectoryEmpty('restaurants/logos');
});

test('a logo that is not an allowed image is rejected', function (Closure $makeFile, string $message) {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('restaurants.store'), [
            'name' => 'Harbor House',
            'address' => '10 Dock Street',
            'city' => 'Austin',
            'state' => 'TX',
            'zip' => '78701',
            'logo' => $makeFile(),
        ])
        ->assertSessionHasErrors(['logo' => $message]);

    expect(Restaurant::query()->count())->toBe(0);
    Storage::disk('public')->assertDirectoryEmpty('restaurants/logos');
})->with([
    'a pdf' => [fn () => UploadedFile::fake()->create('logo.pdf', 100, 'application/pdf'), 'The logo field must be an image.'],
    'an svg' => [fn () => UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'), 'The logo field must be an image.'],
    'a gif' => [fn () => UploadedFile::fake()->image('logo.gif'), 'The logo field must be a file of type: jpg, jpeg, png, webp.'],
    'an image over 2 MB' => [fn () => UploadedFile::fake()->image('logo.png')->size(2049), 'The logo field must not be greater than 2048 kilobytes.'],
]);

test('a rejected restaurant form shows the error and keeps what the owner typed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->from(route('restaurants.create'))
        ->followingRedirects()
        ->post(route('restaurants.store'), [
            'name' => '',
            'address' => '10 Dock Street',
            'city' => 'Austin',
            'state' => 'TX',
            'zip' => '78701',
        ])
        ->assertOk()
        ->assertSee('The name field is required.')
        ->assertSee('value="10 Dock Street"', false)
        ->assertSee('<option value="TX" selected>', false);

    expect(Restaurant::query()->count())->toBe(0);
});

test('a normal user cannot open the admin restaurant table', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.restaurants.index'))
        ->assertForbidden();
});

test('the admin table lists pending restaurants first and can be searched', function () {
    $admin = User::factory()->create(['system_admin' => true]);
    $owner = User::factory()->create();
    Restaurant::factory()->approved()->create([
        'created_by_id' => $owner->id,
        'name' => 'Approved Place',
        'city' => 'Dallas',
        'state' => 'TX',
    ]);
    Restaurant::factory()->create([
        'created_by_id' => $owner->id,
        'name' => 'Pending Place',
        'city' => 'Austin',
        'state' => 'TX',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.restaurants.index'));

    $response->assertOk()
        ->assertSee($owner->full_name)
        ->assertDontSee($owner->id);
    expect(strpos($response->getContent(), 'Pending Place'))
        ->toBeLessThan(strpos($response->getContent(), 'Approved Place'));

    $this->actingAs($admin)
        ->get(route('admin.restaurants.index', ['filter' => ['name' => 'Pending']]))
        ->assertSee('Pending Place')
        ->assertDontSee('Approved Place');

    $this->actingAs($admin)
        ->get(route('admin.restaurants.index', ['filter' => ['city' => 'Dallas']]))
        ->assertSee('Approved Place')
        ->assertDontSee('Pending Place');

    $this->actingAs($admin)
        ->get(route('admin.restaurants.index', ['filter' => ['state' => 'TX', 'status' => 'P']]))
        ->assertSee('Pending Place')
        ->assertDontSee('Approved Place');
});

test('the dashboard links approved restaurants but not pending ones', function () {
    $owner = User::factory()->create();
    $approved = Restaurant::factory()->approved()->create(['created_by_id' => $owner->id]);
    $pending = Restaurant::factory()->create(['created_by_id' => $owner->id]);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('restaurants.show', $approved).'"', false)
        ->assertDontSee('href="'.route('restaurants.show', $pending).'"', false);
});

test('the dashboard lists restaurants by name with no Columns button', function () {
    $owner = User::factory()->create();
    Restaurant::factory()->create(['created_by_id' => $owner->id, 'name' => 'Zulu Grill']);
    Restaurant::factory()->create(['created_by_id' => $owner->id, 'name' => 'Alpha Diner']);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSeeInOrder(['Alpha Diner', 'Zulu Grill'])
        ->assertDontSee('data-grid-columns', false);
});

test('the owner can open their approved restaurant page', function () {
    $owner = User::factory()->create();
    $restaurant = Restaurant::factory()->approved()->create([
        'created_by_id' => $owner->id,
        'name' => 'Harbor House',
        'address' => '10 Dock Street',
        'city' => 'Austin',
        'state' => 'TX',
        'zip' => '78701',
        'website_url' => 'https://harborhouse.example',
        'logo_path' => 'restaurants/logos/harbor.png',
    ]);

    $this->actingAs($owner)
        ->get(route('restaurants.show', $restaurant))
        ->assertOk()
        ->assertSee('Harbor House')
        ->assertSee('src="'.Storage::disk('public')->url('restaurants/logos/harbor.png').'"', false);
});

test('the owner gets not found for their pending restaurant', function () {
    $owner = User::factory()->create();
    $restaurant = Restaurant::factory()->create(['created_by_id' => $owner->id]);

    $this->actingAs($owner)
        ->get(route('restaurants.show', $restaurant))
        ->assertNotFound();
});

test('a user who is not the owner gets not found for a restaurant page', function (bool $isSystemAdmin) {
    $otherUser = User::factory()->create(['system_admin' => $isSystemAdmin]);
    $restaurant = Restaurant::factory()->approved()->create();

    $this->actingAs($otherUser)
        ->get(route('restaurants.show', $restaurant))
        ->assertNotFound();
})->with([
    'another owner' => false,
    'the system admin' => true,
]);

test('a guest is sent to login from a restaurant page', function () {
    $restaurant = Restaurant::factory()->approved()->create();

    $this->get(route('restaurants.show', $restaurant))
        ->assertRedirect(route('login'));
});

test('the admin page shows clear filters beside search only while a search is active', function () {
    $admin = User::factory()->create(['system_admin' => true]);

    $unfiltered = $this->actingAs($admin)->get(route('admin.restaurants.index'));
    $filtered = $this->actingAs($admin)->get(route('admin.restaurants.index', ['filter' => ['city' => 'Austin']]));

    // The search popup always has its own "Clear filter". While filtering, the toolbar adds one more, plus its hidden copy in the "More" menu.
    $unfiltered->assertOk()->assertSee('-search">Search</button>', false);
    expect(substr_count($unfiltered->getContent(), 'Clear filter'))->toBe(1)
        ->and(substr_count($filtered->getContent(), 'Clear filter'))->toBe(3);
});

test('the admin page links back to the home page', function () {
    $admin = User::factory()->create(['system_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.restaurants.index'))
        ->assertOk()
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertSee('My restaurants');
});

test('each admin table row links to its edit page, which shows the current values', function () {
    $admin = User::factory()->create(['system_admin' => true]);
    $restaurant = Restaurant::factory()->approved()->create(['name' => 'Harbor House', 'city' => 'Austin']);

    $this->actingAs($admin)
        ->get(route('admin.restaurants.index'))
        ->assertSee(route('admin.restaurants.edit', $restaurant));

    $this->actingAs($admin)
        ->get(route('admin.restaurants.edit', $restaurant))
        ->assertOk()
        ->assertSee('value="Harbor House"', false)
        ->assertSee('value="Austin"', false);
});

test('a system admin can edit a restaurant and replace its logo', function () {
    Storage::fake('public');
    Storage::disk('public')->put('restaurants/logos/old.png', 'old');
    $admin = User::factory()->create(['system_admin' => true]);
    $restaurant = Restaurant::factory()->approved()->create(['logo_path' => 'restaurants/logos/old.png']);

    $this->actingAs($admin)
        ->put(route('admin.restaurants.update', $restaurant), [
            'name' => 'Renamed Grill',
            'address' => '5 New Street',
            'city' => 'Dallas',
            'state' => 'TX',
            'zip' => '75201',
            'logo' => UploadedFile::fake()->image('new.png'),
            'website_url' => '',
        ])
        ->assertRedirect(route('admin.restaurants.index'));

    $restaurant->refresh();

    expect($restaurant->only(['name', 'address', 'city', 'state', 'zip', 'website_url']))->toBe([
        'name' => 'Renamed Grill',
        'address' => '5 New Street',
        'city' => 'Dallas',
        'state' => 'TX',
        'zip' => '75201',
        'website_url' => null,
    ])->and($restaurant->status)->toBe('A');
    Storage::disk('public')->assertExists($restaurant->logo_path);
    Storage::disk('public')->assertMissing('restaurants/logos/old.png');
});

test('editing without a new logo keeps the current one', function () {
    Storage::fake('public');
    Storage::disk('public')->put('restaurants/logos/old.png', 'old');
    $admin = User::factory()->create(['system_admin' => true]);
    $restaurant = Restaurant::factory()->create(['logo_path' => 'restaurants/logos/old.png']);

    $this->actingAs($admin)
        ->put(route('admin.restaurants.update', $restaurant), [
            'name' => 'Renamed Grill',
            'address' => '5 New Street',
            'city' => 'Dallas',
            'state' => 'TX',
            'zip' => '75201',
        ])
        ->assertRedirect(route('admin.restaurants.index'));

    expect($restaurant->refresh()->logo_path)->toBe('restaurants/logos/old.png');
    Storage::disk('public')->assertExists('restaurants/logos/old.png');
});

test('an invalid edit is rejected and changes nothing', function () {
    $admin = User::factory()->create(['system_admin' => true]);
    $restaurant = Restaurant::factory()->create(['name' => 'Harbor House']);

    $this->actingAs($admin)
        ->put(route('admin.restaurants.update', $restaurant), [
            'name' => '',
            'address' => '5 New Street',
            'city' => 'Dallas',
            'state' => 'ZZ',
            'zip' => '75201',
        ])
        ->assertSessionHasErrors(['name', 'state']);

    expect($restaurant->refresh()->name)->toBe('Harbor House');
});

test('a normal user cannot edit restaurants through the admin pages', function () {
    $owner = User::factory()->create();
    $restaurant = Restaurant::factory()->create(['created_by_id' => $owner->id, 'name' => 'Harbor House']);

    $this->actingAs($owner)
        ->get(route('admin.restaurants.edit', $restaurant))
        ->assertForbidden();

    $this->actingAs($owner)
        ->put(route('admin.restaurants.update', $restaurant), ['name' => 'Hijacked'])
        ->assertForbidden();

    expect($restaurant->refresh()->name)->toBe('Harbor House');
});

test('the restaurant page reaches its settings through a tab, not the dashboard', function () {
    $owner = User::factory()->create();
    $restaurant = Restaurant::factory()->approved()->create(['created_by_id' => $owner->id, 'name' => 'Harbor House', 'city' => 'Austin']);

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertDontSee(route('restaurants.edit', $restaurant));

    $this->actingAs($owner)
        ->get(route('restaurants.show', $restaurant))
        ->assertSee('href="'.route('restaurants.edit', $restaurant).'"', false);

    $this->actingAs($owner)
        ->get(route('restaurants.edit', $restaurant))
        ->assertOk()
        ->assertSee('href="'.route('restaurants.show', $restaurant).'"', false)
        ->assertSee('value="Harbor House"', false)
        ->assertSee('value="Austin"', false);
});

test('the owner gets not found for editing their pending restaurant', function () {
    $owner = User::factory()->create();
    $restaurant = Restaurant::factory()->create(['created_by_id' => $owner->id, 'name' => 'Harbor House']);

    $this->actingAs($owner)
        ->get(route('restaurants.edit', $restaurant))
        ->assertNotFound();

    $this->actingAs($owner)
        ->put(route('restaurants.update', $restaurant), [
            'name' => 'Renamed Grill',
            'address' => '5 New Street',
            'city' => 'Dallas',
            'state' => 'TX',
            'zip' => '75201',
        ])
        ->assertNotFound();

    expect($restaurant->refresh()->name)->toBe('Harbor House');
});

test('the owner can edit their approved restaurant, which stays approved', function () {
    Storage::fake('public');
    Storage::disk('public')->put('restaurants/logos/old.png', 'old');
    $owner = User::factory()->create();
    $restaurant = Restaurant::factory()->approved()->create([
        'created_by_id' => $owner->id,
        'logo_path' => 'restaurants/logos/old.png',
    ]);

    $this->actingAs($owner)
        ->put(route('restaurants.update', $restaurant), [
            'name' => 'Renamed Grill',
            'address' => '5 New Street',
            'city' => 'Dallas',
            'state' => 'TX',
            'zip' => '75201',
            'logo' => UploadedFile::fake()->image('new.png'),
        ])
        ->assertRedirect(route('restaurants.show', $restaurant));

    $restaurant->refresh();

    expect($restaurant->name)->toBe('Renamed Grill')
        ->and($restaurant->city)->toBe('Dallas')
        ->and($restaurant->status)->toBe('A');
    Storage::disk('public')->assertExists($restaurant->logo_path);
    Storage::disk('public')->assertMissing('restaurants/logos/old.png');
});

test('a user who is not the owner gets not found for editing a restaurant', function (bool $isSystemAdmin) {
    $otherUser = User::factory()->create(['system_admin' => $isSystemAdmin]);
    $restaurant = Restaurant::factory()->create(['name' => 'Harbor House']);

    $this->actingAs($otherUser)
        ->get(route('restaurants.edit', $restaurant))
        ->assertNotFound();

    $this->actingAs($otherUser)
        ->put(route('restaurants.update', $restaurant), [
            'name' => 'Hijacked',
            'address' => '5 New Street',
            'city' => 'Dallas',
            'state' => 'TX',
            'zip' => '75201',
        ])
        ->assertNotFound();

    expect($restaurant->refresh()->name)->toBe('Harbor House');
})->with([
    'another owner' => false,
    'the system admin' => true,
]);
