@use('App\Http\Requests\RestaurantApprovalRequest')

<x-app-layout title="Restaurants">
    <x-page-header title="Restaurants">
        <x-slot:actions>
            @if ($hasFilters)
                <x-button variant="secondary" :href="route('admin.restaurants.index')">Clear filters</x-button>
            @endif
            <x-button variant="secondary" type="button" data-modal-open="restaurant-search">Search restaurants</x-button>
            <x-button type="button" data-modal-open="restaurant-approval">Approval</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->hasAny(['decision', 'scope', 'restaurants']))
        <x-alert tone="danger" class="mb-6">{{ $errors->first('restaurants') ?: $errors->first('scope') ?: $errors->first('decision') }}</x-alert>
    @endif

    <x-modal id="restaurant-search" title="Search restaurants">
        <form method="GET" action="{{ route('admin.restaurants.index') }}" class="flex flex-col gap-5">
            <x-field name="name" label="Name" :value="request('name')" />
            <x-field name="city" label="City" :value="request('city')" />

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-field name="state" label="State" :options="$states" placeholder-option="All" :value="request('state')" />
                <x-field name="status" label="Status" :options="$statuses" placeholder-option="All" :value="request('status')" />
            </div>

            <div class="flex justify-center gap-3 border-t border-line pt-5">
                <x-button variant="secondary" :href="route('admin.restaurants.index')">Clear filters</x-button>
                <x-button>Search</x-button>
            </div>
        </form>
    </x-modal>

    {{-- The row checkboxes and the Approval popup share this form. --}}
    <form method="POST" action="{{ route('admin.restaurants.approval') }}">
        @csrf

        <x-modal id="restaurant-approval" title="Approval">
            {{-- "group" lets the warning and the red button appear only while Disapprove is chosen. --}}
            <div class="group flex flex-col gap-5">
                <x-form-section title="Action">
                    <div class="flex gap-6">
                        <x-checkbox type="radio" name="decision" :value="RestaurantApprovalRequest::DecisionApprove" :checked="true" label="Approve" />
                        <x-checkbox type="radio" name="decision" :value="RestaurantApprovalRequest::DecisionDisapprove" :checked="false" label="Disapprove" />
                    </div>
                </x-form-section>

                <x-form-section title="Apply to">
                    <div class="flex flex-col gap-3">
                        <x-checkbox type="radio" name="scope" :value="RestaurantApprovalRequest::ScopeSelected" :checked="false" required data-requires-selection="restaurants[]">
                            Selected (<span data-selected-count="restaurants[]">0</span>)
                        </x-checkbox>
                        <x-checkbox type="radio" name="scope" :value="RestaurantApprovalRequest::ScopeAllPending" :checked="false" required>
                            All pending ({{ $pendingCount }})
                        </x-checkbox>
                    </div>
                </x-form-section>

                <p class="hidden text-sm text-danger group-has-[[value=disapprove]:checked]:block">
                    Disapproving permanently erases these restaurants and their logos. It can't be undone.
                </p>

                <div class="flex justify-center gap-3 border-t border-line pt-5">
                    <x-button variant="secondary" type="button" data-modal-close>Cancel</x-button>
                    <span class="contents group-has-[[value=disapprove]:checked]:hidden"><x-button>Approve</x-button></span>
                    <span class="hidden group-has-[[value=disapprove]:checked]:contents"><x-button variant="danger">Disapprove</x-button></span>
                </div>
            </div>
        </x-modal>

        <x-card :padded="false" class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-line text-xs uppercase tracking-wider text-muted">
                        <th class="px-5 py-3 font-semibold">Actions</th>
                        <th class="px-5 py-3 font-semibold">Restaurant</th>
                        <th class="px-5 py-3 font-semibold">Location</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Created by</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-line">
                    @forelse ($restaurants as $restaurant)
                        <tr>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <x-checkbox name="restaurants[]" :value="$restaurant->id" :label="'Select '.$restaurant->name" hide-label :checked="false" />
                                    <x-icon-button icon="pencil" :label="'Edit '.$restaurant->name" :href="route('admin.restaurants.edit', $restaurant)" />
                                </div>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <x-restaurant-logo :restaurant="$restaurant" />
                                    <span class="font-medium">{{ $restaurant->name }}</span>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-muted">{{ $restaurant->city }}, {{ $restaurant->state }}</td>
                            <td class="px-5 py-3"><x-restaurant-status :restaurant="$restaurant" /></td>
                            <td class="px-5 py-3">{{ $restaurant->createdBy->full_name }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-muted">No restaurants match your search.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-card>
    </form>
</x-app-layout>
