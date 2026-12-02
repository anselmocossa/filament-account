@php
    use Filament\Account\Models\Contact;
    use Filament\Support\Icons\Heroicon;

    $contacts = $this->contacts();
    $email = $this->user()->getAttribute('email');
    $providers = $this->connectedProviders();
    $connected = $providers === [] ? collect() : $this->connectedAccounts()->keyBy('provider');
    $exportEnabled = (bool) \Filament\Account\Account::option('profile.data_export', true);
    $deleteEnabled = (bool) \Filament\Account\Account::option('profile.delete_account.enabled', false);
    $summary = $this->accountSummary();
    $protection = $this->protection();
@endphp

<x-filament-account::layout style="profile">
    {{-- Personal details --}}
    <x-filament-account::card
        :heading="__('filament-account::profile.details.heading')"
        :description="__('filament-account::profile.details.description')"
    >
        <form wire:submit="save" class="fi-account-stack">
            @if ($this->avatarEnabled())
                <div class="fi-account-photo">
                    <div class="fi-account-photo-image">
                        @if ($url = $this->avatarUrl())
                            <img src="{{ $url }}" alt="" />
                        @else
                            <span>{{ $this->initials() }}</span>
                        @endif

                        <div wire:loading.flex wire:target="photo" class="fi-account-photo-loading">
                            <x-filament::loading-indicator class="fi-account-photo-spinner" />
                        </div>
                    </div>

                    <div class="fi-account-photo-text">
                        <div class="fi-account-photo-buttons">
                            <label class="fi-account-photo-upload">
                                <input type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="fi-account-photo-input" />
                                <x-filament::button tag="span" color="gray" size="sm" :icon="Heroicon::OutlinedArrowUpTray">
                                    {{ __('filament-account::profile.photo.upload') }}
                                </x-filament::button>
                            </label>

                            @if ($this->avatarUrl())
                                <x-filament::link tag="button" type="button" color="gray" wire:click="removePhoto">
                                    {{ __('filament-account::profile.photo.remove') }}
                                </x-filament::link>
                            @endif
                        </div>

                        <p class="fi-account-help">
                            {{ __('filament-account::profile.photo.help', ['size' => round(((int) \Filament\Account\Account::option('profile.avatar.max_kb', 2048)) / 1024, 1)]) }}
                        </p>

                        @error('photo')
                            <p class="fi-account-error">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            @endif

            {{ $this->profileForm }}
        </form>

        <x-slot name="footer">
            <span class="fi-account-help">{{ __('filament-account::profile.details.required') }}</span>
            <x-filament::button color="gray" wire:click="cancel">
                {{ __('filament-account::account.actions.cancel') }}
            </x-filament::button>
            <x-filament::button wire:click="save" wire:loading.attr="disabled" wire:target="save">
                {{ __('filament-account::account.actions.save') }}
            </x-filament::button>
        </x-slot>
    </x-filament-account::card>

    {{-- Contacts --}}
    <x-filament-account::card
        :heading="__('filament-account::profile.contacts.heading')"
        :description="__('filament-account::profile.contacts.description')"
        flush
    >
        <x-filament-account::rows>
            @if (filled($email))
                <x-filament-account::row :icon="Heroicon::OutlinedEnvelope" :heading="$email" :description="__('filament-account::profile.contacts.email_main')">
                    <x-slot name="badges">
                        <x-filament::badge color="gray" size="sm">{{ __('filament-account::profile.contacts.primary') }}</x-filament::badge>
                        <x-filament::badge color="success" size="sm" class="fi-account-dot">{{ __('filament-account::profile.contacts.verified_badge') }}</x-filament::badge>
                    </x-slot>
                    <x-slot name="actions">{{ $this->changeEmailAction }}</x-slot>
                </x-filament-account::row>
            @endif

            @foreach ($contacts as $contact)
                <x-filament-account::row
                    wire:key="contact-{{ $contact->getKey() }}"
                    :icon="$contact->type === Contact::EMAIL ? Heroicon::OutlinedEnvelope : Heroicon::OutlinedDevicePhoneMobile"
                    :heading="$contact->formatted()"
                    :description="$this->contactDescription($contact)"
                >
                    <x-slot name="badges">
                        @if ($contact->is_primary)
                            <x-filament::badge color="gray" size="sm">{{ __('filament-account::profile.contacts.primary') }}</x-filament::badge>
                        @elseif ($contact->type === Contact::EMAIL && $contact->servesFor('recovery'))
                            <x-filament::badge color="gray" size="sm">{{ __('filament-account::profile.contacts.recovery') }}</x-filament::badge>
                        @endif

                        @if ($contact->isVerified())
                            <x-filament::badge color="success" size="sm" class="fi-account-dot">{{ __('filament-account::profile.contacts.verified_badge') }}</x-filament::badge>
                        @else
                            <x-filament::badge color="warning" size="sm" class="fi-account-dot">{{ __('filament-account::profile.contacts.pending_badge') }}</x-filament::badge>
                        @endif
                    </x-slot>

                    <x-slot name="actions">
                        @if ($contact->isPending())
                            {{ ($this->verifyContactAction)(['contact' => $contact->getKey()]) }}
                            {{ ($this->removeContactAction)(['contact' => $contact->getKey()])->iconButton()->icon(Heroicon::XMark)->color('gray')->tooltip(__('filament-account::profile.contacts.remove')) }}
                        @else
                            <x-filament-actions::group
                                :actions="[
                                    ($this->makePrimaryAction)(['contact' => $contact->getKey()]),
                                    ($this->removeContactAction)(['contact' => $contact->getKey()]),
                                ]"
                                :icon="Heroicon::EllipsisHorizontal"
                                color="gray"
                                :tooltip="__('filament-account::account.actions.more')"
                            />
                        @endif
                    </x-slot>
                </x-filament-account::row>
            @endforeach
        </x-filament-account::rows>

        <x-slot name="footer">
            <div class="fi-account-contacts-add">
                @if ($this->addEmailAction->isVisible())
                    {{ $this->addEmailAction }}
                @endif

                @if ($this->addPhoneAction->isVisible())
                    {{ $this->addPhoneAction }}
                @endif
            </div>
            <span class="fi-account-help fi-account-contacts-note">{{ __('filament-account::profile.contacts.note') }}</span>
        </x-slot>
    </x-filament-account::card>

    {{-- Connected accounts --}}
    @if ($providers !== [])
        <x-filament-account::card
            :heading="__('filament-account::profile.connected.heading')"
            :description="__('filament-account::profile.connected.description')"
            flush
        >
            <x-filament-account::rows>
                @foreach ($providers as $provider)
                    @php($account = $connected->get($provider))

                    <div class="fi-account-row" wire:key="provider-{{ $provider }}">
                        <span class="fi-account-row-icon fi-account-provider">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($provider, 0, 1)) }}</span>
                        <div class="fi-account-row-text">
                            <div class="fi-account-row-heading">{{ __('filament-account::profile.connected.providers.'.$provider) === 'filament-account::profile.connected.providers.'.$provider ? \Illuminate\Support\Str::headline($provider) : __('filament-account::profile.connected.providers.'.$provider) }}</div>
                            <div class="fi-account-row-description">
                                @if ($account)
                                    {{ collect([$account->email, __('filament-account::profile.connected.since', ['date' => $account->created_at?->format('d/m/Y')])])->filter()->join(' · ') }}
                                @else
                                    {{ __('filament-account::profile.connected.not_connected') }}
                                @endif
                            </div>
                        </div>
                        <div class="fi-account-row-actions">
                            @if ($account)
                                {{ ($this->disconnectAccountAction)(['provider' => $provider]) }}
                            @else
                                {{ ($this->connectAccountAction)(['provider' => $provider]) }}
                            @endif
                        </div>
                    </div>
                @endforeach
            </x-filament-account::rows>
        </x-filament-account::card>
    @endif

    {{-- Data and the account --}}
    @if ($exportEnabled || $deleteEnabled)
        <x-filament-account::card
            :heading="__('filament-account::profile.data.heading')"
            :description="__('filament-account::profile.data.description')"
            flush
        >
            <x-filament-account::rows>
                @if ($exportEnabled)
                    <x-filament-account::row :icon="Heroicon::OutlinedArrowDownTray" :heading="__('filament-account::profile.export.heading')" :description="__('filament-account::profile.export.description')">
                        <x-slot name="actions">{{ $this->requestExportAction }}</x-slot>
                    </x-filament-account::row>
                @endif

                @if ($deleteEnabled)
                    <x-filament-account::row :icon="Heroicon::OutlinedTrash" tone="danger-icon" :heading="__('filament-account::profile.delete.heading')" :description="__('filament-account::profile.delete.description')">
                        <x-slot name="actions">{{ $this->deleteAccountAction }}</x-slot>
                    </x-filament-account::row>
                @endif
            </x-filament-account::rows>
        </x-filament-account::card>
    @endif

    <x-slot name="aside">
        @if ($summary !== [])
            <x-filament-account::summary :heading="__('filament-account::profile.summary.heading')">
                @foreach ($summary as $key => $value)
                    <div class="fi-account-kv">
                        <span class="fi-account-kv-label">
                            {{ \Filament\Support\generate_icon_html(match ($key) {
                                'roles' => Heroicon::OutlinedBriefcase,
                                'company' => Heroicon::OutlinedBuildingOffice,
                                'member_since' => Heroicon::OutlinedCalendar,
                                default => Heroicon::OutlinedArrowRightEndOnRectangle,
                            }, size: \Filament\Support\Enums\IconSize::Small) }}
                            {{ __('filament-account::profile.summary.'.$key) }}
                        </span>
                        @if ($key === 'roles')
                            <x-filament::badge color="gray" size="sm">{{ $value }}</x-filament::badge>
                        @else
                            <span class="fi-account-kv-value">{{ $value }}</span>
                        @endif
                    </div>
                @endforeach
            </x-filament-account::summary>
        @endif

        @if (\Filament\Account\Pages\Security::canAccess() && $protection['total'] > 0)
            <x-filament-account::summary :heading="__('filament-account::profile.protection.heading')">
                <p class="fi-account-score">
                    <strong>{{ $protection['done'] }}</strong>
                    {{ __('filament-account::profile.protection.of', ['total' => $protection['total']]) }}
                </p>
                <div class="fi-account-meter" role="img" aria-label="{{ $protection['done'] }}/{{ $protection['total'] }}">
                    @for ($i = 0; $i < $protection['total']; $i++)
                        <span @class(['fi-account-meter-on' => $i < $protection['done']])></span>
                    @endfor
                </div>
                @if ($protection['missing'] !== [])
                    <p>{{ __('filament-account::profile.protection.missing', ['items' => collect($protection['missing'])->take(2)->join(' '.__('filament-account::profile.contacts.and').' ')]) }}</p>
                @else
                    <p>{{ __('filament-account::profile.protection.all_done') }}</p>
                @endif
                <a href="{{ \Filament\Account\Pages\Security::getUrl() }}" class="fi-account-summary-link" wire:navigate>
                    {{ __('filament-account::profile.protection.link') }}
                    {{ \Filament\Support\generate_icon_html(Heroicon::ArrowRight, size: \Filament\Support\Enums\IconSize::Small) }}
                </a>
            </x-filament-account::summary>
        @endif
    </x-slot>
</x-filament-account::layout>
