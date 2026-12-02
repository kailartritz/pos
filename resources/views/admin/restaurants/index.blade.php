@use('App\Http\Requests\RestaurantApprovalRequest')

<x-app-layout title="Restaurants">
    <x-page-header title="Restaurants">
        <x-slot:actions>
            <x-button type="button" data-modal-open="restaurant-approval">Approval</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($errors->hasAny(['decision', 'scope', 'restaurants']))
        <x-alert tone="danger" class="mb-6">{{ $errors->first('restaurants') ?: $errors->first('scope') ?: $errors->first('decision') }}</x-alert>
    @endif

    {{-- The grid's row checkboxes join this form through form="restaurant-approval-form". --}}
    <form id="restaurant-approval-form" method="POST" action="{{ route('admin.restaurants.approval') }}">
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
    </form>

    <livewire:admin.restaurants-grid />
</x-app-layout>
