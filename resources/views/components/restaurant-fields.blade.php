@props(['states', 'restaurant' => null])

{{-- The restaurant form fields, shared by the create page and the admin edit page. --}}
<x-form-section title="Restaurant">
    <x-field name="name" label="Name" :value="$restaurant?->name" required autofocus autocomplete="organization" placeholder="Joe's Burger Shack" />
</x-form-section>

<x-form-section title="Location">
    <x-field name="address" label="Street address" :value="$restaurant?->address" required autocomplete="street-address" placeholder="123 Main Street" />

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-6">
        <x-field name="city" label="City" :value="$restaurant?->city" required autocomplete="address-level2" class="sm:col-span-3" />
        <x-field name="state" label="State" :options="$states" :value="$restaurant?->state" required autocomplete="address-level1" class="sm:col-span-2" />
        <x-field name="zip" label="ZIP" :value="$restaurant?->zip" required autocomplete="postal-code" inputmode="numeric" class="sm:col-span-1" />
    </div>
</x-form-section>

<x-form-section title="Online presence">
    @if ($restaurant?->logo_url)
        <div class="flex items-center gap-3">
            <x-restaurant-logo :restaurant="$restaurant" />
            <span class="text-sm text-muted">Current logo</span>
        </div>
    @endif
    <x-field
        name="logo"
        :label="$restaurant?->logo_url ? 'Replace logo' : 'Logo'"
        type="file"
        optional
        accept="image/jpeg,image/png,image/webp"
        :hint="$restaurant?->logo_url ? 'JPG, PNG, or WebP, up to 2 MB. Leave empty to keep the current logo.' : 'JPG, PNG, or WebP, up to 2 MB.'"
    />
    <x-field name="website_url" label="Website" type="url" :value="$restaurant?->website_url" optional placeholder="https://example.com" />
</x-form-section>
