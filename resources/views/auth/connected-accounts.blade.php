{{-- "Sign in with Google" under the login form, for the connected providers. --}}
@php
    $panel = filament()->getCurrentOrDefaultPanel();
    $providers = (array) \Filament\Account\Account::option('profile.connected_accounts', []);

    // Hidden while the person answers the second step.
    $page = \Livewire\Livewire::current();
    $challenged = is_object($page) && filled($page->userUndertakingMultiFactorAuthentication ?? null);
@endphp

@if ($providers !== [] && ! $challenged)
    <div class="fi-account-oauth">
        <div class="fi-account-oauth-divider">
            <span>{{ __('filament-account::account.or') }}</span>
        </div>

        @foreach ($providers as $provider)
            @php
                $name = __('filament-account::profile.connected.providers.'.$provider);
                $name = str_starts_with($name, 'filament-account::') ? \Illuminate\Support\Str::headline($provider) : $name;
            @endphp

            <x-filament::button
                tag="a"
                color="gray"
                outlined
                :spa-mode="false"
                :href="route('filament.'.$panel->getId().'.account.oauth', ['provider' => $provider])"
                class="fi-account-oauth-button"
            >
                <span class="fi-account-oauth-label">
                    @if ($provider === 'google')
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" />
                            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" />
                            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18A10.99 10.99 0 001 12c0 1.77.42 3.45 1.18 4.93l3.66-2.84z" />
                            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84C6.71 7.31 9.14 5.38 12 5.38z" />
                        </svg>
                    @elseif ($provider === 'microsoft' || $provider === 'azure')
                        <svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path fill="#F25022" d="M1 1h10.5v10.5H1z" />
                            <path fill="#7FBA00" d="M12.5 1H23v10.5H12.5z" />
                            <path fill="#00A4EF" d="M1 12.5h10.5V23H1z" />
                            <path fill="#FFB900" d="M12.5 12.5H23V23H12.5z" />
                        </svg>
                    @endif

                    {{ __('filament-account::profile.connected.sign_in_with', ['provider' => $name]) }}
                </span>
            </x-filament::button>
        @endforeach
    </div>
@endif
