<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Profile') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if ($user->isDemoAccount())
                <div role="note" class="rounded-md border-l-4 border-amber-500 bg-amber-50 p-4 text-sm text-amber-800">
                    {{ \App\Models\User::DEMO_ACCOUNT_PROTECTION_MESSAGE }}
                </div>
            @endif

            @if ($errors->has('demo_account'))
                <div role="alert" class="rounded-md border-l-4 border-red-500 bg-red-50 p-4 text-sm text-red-700">
                    {{ $errors->first('demo_account') }}
                </div>
            @endif

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-profile-information-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.update-password-form')
                </div>
            </div>

            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                <div class="max-w-xl">
                    @include('profile.partials.delete-user-form')
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
