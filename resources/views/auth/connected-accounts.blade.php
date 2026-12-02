{{-- "Sign in with Google" under the login form, for the connected providers. --}}
@php
    $panel = filament()->getCurrentOrDefaultPanel();
    $providers = (array) \Filament\Account\Account::option('profile.connected_accounts', []);
@endphp

@if ($providers !== [])
    <div class="fi-account-oauth">
        <div class="fi-account-oauth-divider"><span>{{ __('filament-account::account.or') }}</span></div>

        @foreach ($providers as $provider)
            @php
                $name = __('filament-account::profile.connected.providers.'.$provider);
                $name = str_starts_with($name, 'filament-account::') ? \Illuminate\Support\Str::headline($provider) : $name;
            @endphp

            <x-filament::button
                tag="a"
                color="gray"
                :href="route('filament.'.$panel->getId().'.account.oauth', ['provider' => $provider])"
                class="fi-account-oauth-button"
            >
                {{ __('filament-account::profile.connected.sign_in_with', ['provider' => $name]) }}
            </x-filament::button>
        @endforeach
    </div>
@endif
