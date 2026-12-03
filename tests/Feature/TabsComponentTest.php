<?php

test('tabs render every tab as a link, marking only the current one', function () {
    $html = (string) $this->blade(
        '<x-tabs label="Restaurant"><x-tab href="/one" :active="true">Details</x-tab><x-tab href="/two">Menu &amp; hours</x-tab></x-tabs>',
    );

    expect($html)
        ->toContain('aria-label="Restaurant"')
        ->toContain('data-overflow-more')
        ->and(preg_match('#<a href="/one"\s+aria-current="page"\s+class="tab">Details</a>#', $html))->toBe(1)
        ->and(preg_match('#<a href="/two"\s+class="tab">Menu &amp; hours</a>#', $html))->toBe(1)
        ->and(substr_count($html, 'aria-current="page"'))->toBe(1);
});

test('tab text is escaped', function () {
    $this->blade('<x-tabs><x-tab href="/one">{{ $name }}</x-tab></x-tabs>', ['name' => '<b>Bold</b>'])
        ->assertSee('&lt;b&gt;Bold&lt;/b&gt;', false)
        ->assertDontSee('<b>Bold</b>', false);
});
