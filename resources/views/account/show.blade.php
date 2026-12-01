<x-app-layout title="My account">
    <div class="mx-auto w-full max-w-xl">
        <x-page-header title="My account" />

        {{-- Read-only for now: every field is disabled and there is no form to submit. --}}
        <x-card>
            <div class="flex flex-col gap-8">
                <x-form-section title="Personal">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <x-field name="first_name" label="First name" :value="$user->first_name" disabled />
                        <x-field name="last_name" label="Last name" :value="$user->last_name" disabled />
                    </div>
                    <x-field name="date_of_birth" label="Date of birth" type="date" :value="$user->date_of_birth?->format('Y-m-d')" disabled />
                </x-form-section>

                <x-form-section title="Location">
                    <x-field name="state" label="State" :options="$states" :value="$user->state" disabled />
                </x-form-section>

                <x-form-section title="Login">
                    <x-field name="email" label="Email" type="email" :value="$user->email" disabled />
                </x-form-section>

                <p class="border-t border-line pt-6 text-center text-sm text-muted">Member since {{ $user->created_at?->format('F j, Y') }}</p>
            </div>
        </x-card>
    </div>
</x-app-layout>
