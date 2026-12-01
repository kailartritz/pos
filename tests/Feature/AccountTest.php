<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('the account menu links to my account and logs out', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('href="'.route('account.show').'"', false)
        ->assertSee('action="'.route('logout').'"', false);
});

test('my account lives at /my_account and shows the user details without letting them be edited', function () {
    $user = User::factory()->create([
        'first_name' => 'Jane',
        'last_name' => 'Doe',
        'email' => 'jane@example.com',
        'date_of_birth' => '1990-04-15',
        'state' => 'TX',
    ]);

    $response = $this->actingAs($user)->get('/my_account');

    $response->assertOk()
        ->assertSee('value="Jane"', false)
        ->assertSee('value="Doe"', false)
        ->assertSee('value="jane@example.com"', false)
        ->assertSee('value="1990-04-15"', false)
        ->assertSee('<option value="TX" selected>', false)
        ->assertDontSee('<form method="POST" action="'.route('account.show'), false);
    $content = $response->getContent();
    $fieldCount = preg_match_all('/<(input|select)\b(?![^>]*type="hidden")[^>]*>/', $content);
    $disabledFieldCount = preg_match_all('/<(input|select)\b(?![^>]*type="hidden")[^>]*\sdisabled[\s>=]/', $content);
    expect($fieldCount)->toBe(5)
        ->and($disabledFieldCount)->toBe(5);
});

test('a guest is sent to login from my account', function () {
    $this->get(route('account.show'))->assertRedirect(route('login'));
});
