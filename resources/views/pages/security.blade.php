@php
    use Filament\Account\Pages\Activity as ActivityPage;
    use Filament\Support\Enums\IconSize;
    use Filament\Support\Icons\Heroicon;

    use function Filament\Support\generate_icon_html;

    $user = $this->user();
    $checks = $this->checks();
    $done = $checks->where('done', true)->count();
    $app = $this->appProvider();
    $email = $this->emailProvider();
    $sms = $this->smsProvider();
    $appOn = $app?->isEnabled($user) ?? false;
    $emailOn = $email?->isEnabled($user) ?? false;
    $smsOn = $sms?->isEnabled($user) ?? false;
    $devices = $this->devices();
    $recent = $this->recentActivity();
    $confirmedAgo = $this->identityConfirmedAgo();
    $trustedDays = \Filament\Account\Auth\TrustedDevices::days();
    $idleDays = (int) \Filament\Account\Account::option('security.session_idle_days', 30);
@endphp

<x-filament-account::layout style="security">
    {{-- Security check-up --}}
    <x-filament-account::card
        :heading="__('filament-account::security.checkup.heading')"
        :description="__('filament-account::security.checkup.description', ['done' => $done, 'total' => $checks->count()]).($done < $checks->count() ? ' '.__('filament-account::security.checkup.quick') : '')"
        flush
    >
        <x-slot name="actions">
            <div class="fi-account-meter fi-account-checkup-meter" role="img" aria-label="{{ $done }}/{{ $checks->count() }}">
                @foreach ($checks as $check)
                    <span @class(['fi-account-meter-on' => $loop->index < $done])></span>
                @endforeach
            </div>
        </x-slot>

        <x-filament-account::rows>
            @foreach ($checks->sortBy('done') as $check)
                <x-filament-account::row
                    wire:key="check-{{ $check->key }}"
                    :icon="$check->done ? Heroicon::Check : Heroicon::OutlinedExclamationTriangle"
                    :tone="$check->done ? 'success-icon' : 'warning-icon'"
                    :heading="$check->heading()"
                    :description="$check->description()"
                >
                    @unless ($check->done)
                        <x-slot name="actions">
                            @switch ($check->key)
                                @case ('app')
                                    {{ $this->configureAppAction }}
                                    @break
                                @case ('sessions')
                                    <x-filament::button tag="a" href="#fi-account-devices" color="gray" size="sm">
                                        {{ __('filament-account::security.checkup.sessions.action') }}
                                    </x-filament::button>
                                    @break
                                @case ('password')
                                    {{ $this->changePasswordAction }}
                                    @break
                                @case ('recovery_contact')
                                    <x-filament::button tag="a" :href="\Filament\Account\Pages\Profile::getUrl()" color="gray" size="sm">
                                        {{ __('filament-account::security.checkup.recovery_contact.action') }}
                                    </x-filament::button>
                                    @break
                                @case ('recovery_codes')
                                    @if ($appOn)
                                        {{ $this->regenerateAppAuthenticationRecoveryCodesAction }}
                                    @endif
                                    @break
                            @endswitch
                        </x-slot>
                    @endunless
                </x-filament-account::row>
            @endforeach
        </x-filament-account::rows>
    </x-filament-account::card>

    {{-- Ways to sign in --}}
    <x-filament-account::card
        :heading="__('filament-account::security.ways.heading')"
        :description="__('filament-account::security.ways.description')"
        flush
    >
        <x-filament-account::rows>
            <x-filament-account::row
                :icon="Heroicon::OutlinedLockClosed"
                :heading="__('filament-account::security.password.label')"
                :description="($changed = $this->passwordChangedAt()) ? __('filament-account::security.password.changed_on', ['date' => $changed]) : __('filament-account::security.password.never_changed')"
            >
                <x-slot name="actions">{{ $this->changePasswordAction }}</x-slot>
            </x-filament-account::row>

            @if ($this->passkeysAvailable())
                <x-filament-account::row :icon="Heroicon::OutlinedFingerPrint" :heading="__('filament-account::security.passkeys.label')" :description="__('filament-account::security.passkeys.description')">
                    <x-slot name="badges">
                        <x-filament::badge color="gray" size="sm">
                            {{ trans_choice('filament-account::security.passkeys.count', $this->passkeyCount(), ['count' => $this->passkeyCount()]) }}
                        </x-filament::badge>
                    </x-slot>
                    <x-slot name="actions">{{ $this->managePasskeysAction }}</x-slot>
                </x-filament-account::row>
            @endif
        </x-filament-account::rows>
    </x-filament-account::card>

    {{-- Two-step verification --}}
    @if ($this->hasTwoSteps())
        <x-filament-account::card
            :heading="__('filament-account::security.two_steps.heading')"
            :description="__('filament-account::security.two_steps.description')"
            flush
        >
            <x-filament-account::rows>
                @if ($app)
                    <x-filament-account::row :icon="Heroicon::OutlinedDevicePhoneMobile" :heading="__('filament-account::security.two_steps.app')" :description="__('filament-account::security.two_steps.app_description')">
                        <x-slot name="badges">
                            @if ($appOn)
                                <x-filament::badge color="success" size="sm" class="fi-account-dot">{{ __('filament-account::security.two_steps.active') }}</x-filament::badge>
                            @else
                                <x-filament::badge color="info" size="sm" class="fi-account-dot">{{ __('filament-account::security.two_steps.recommended') }}</x-filament::badge>
                            @endif
                        </x-slot>
                        <x-slot name="actions">
                            @if ($appOn)
                                <x-filament-actions::group :actions="[$this->disableAppAuthenticationAction]" :icon="Heroicon::EllipsisHorizontal" color="gray" :tooltip="__('filament-account::account.actions.more')" />
                            @else
                                {{ $this->setUpAppAuthenticationAction }}
                            @endif
                        </x-slot>
                    </x-filament-account::row>
                @endif

                @if ($email)
                    <x-filament-account::row
                        :icon="Heroicon::OutlinedEnvelope"
                        :heading="__('filament-account::security.two_steps.email')"
                        :description="__('filament-account::security.two_steps.email_description', ['email' => $user->getAttribute('email'), 'minutes' => $email->getCodeExpiryMinutes()])"
                    >
                        <x-slot name="badges">
                            @if ($emailOn)
                                <x-filament::badge color="success" size="sm" class="fi-account-dot">{{ __('filament-account::security.two_steps.active') }}</x-filament::badge>
                            @endif
                        </x-slot>
                        <x-slot name="actions">
                            @if ($emailOn)
                                <x-filament-actions::group :actions="[$this->disableEmailAuthenticationAction]" :icon="Heroicon::EllipsisHorizontal" color="gray" :tooltip="__('filament-account::account.actions.more')" />
                            @else
                                {{ $this->setUpEmailAuthenticationAction }}
                            @endif
                        </x-slot>
                    </x-filament-account::row>
                @endif

                @if ($sms)
                    <x-filament-account::row
                        :icon="Heroicon::OutlinedChatBubbleOvalLeft"
                        :heading="__('filament-account::security.two_steps.sms', ['channels' => $this->smsChannelsText()])"
                        :description="($phone = $this->smsPhoneMasked())
                            ? __('filament-account::security.two_steps.sms_description', ['phone' => $phone])
                            : __('filament-account::security.two_steps.sms_no_phone')"
                    >
                        <x-slot name="badges">
                            @if ($smsOn)
                                <x-filament::badge color="success" size="sm" class="fi-account-dot">{{ __('filament-account::security.two_steps.active') }}</x-filament::badge>
                                @if (! $appOn && ! $emailOn)
                                    <x-filament::badge color="gray" size="sm">{{ __('filament-account::security.two_steps.main') }}</x-filament::badge>
                                @endif
                            @endif
                        </x-slot>
                        <x-slot name="actions">
                            @if ($smsOn)
                                <x-filament-actions::group :actions="[$this->changeSmsNumberAction, $this->disableSmsAction]" :icon="Heroicon::EllipsisHorizontal" color="gray" :tooltip="__('filament-account::account.actions.more')" />
                            @else
                                {{ $this->enableSmsAction }}
                            @endif
                        </x-slot>
                    </x-filament-account::row>
                @endif

                @if ($app?->isRecoverable() && $appOn)
                    <x-filament-account::row
                        :icon="Heroicon::OutlinedKey"
                        :heading="__('filament-account::security.recovery.label')"
                        :description="__('filament-account::security.recovery.description', ['left' => $this->recoveryCodesLeft(), 'total' => $app->getRecoveryCodeCount()])"
                    >
                        <x-slot name="actions">{{ $this->regenerateAppAuthenticationRecoveryCodesAction }}</x-slot>
                    </x-filament-account::row>
                @endif

                @if ($trustedDays > 0)
                    <div class="fi-account-row fi-account-switch-row">
                        <button
                            type="button"
                            role="switch"
                            aria-checked="{{ $this->trustsDevices() ? 'true' : 'false' }}"
                            @class(['fi-account-switch', 'is-on' => $this->trustsDevices()])
                            wire:click="toggleTrustedDevices"
                            id="fi-account-trust-devices"
                        ></button>
                        <label for="fi-account-trust-devices" class="fi-account-row-heading">
                            {{ __('filament-account::security.trusted.checkbox', ['days' => $trustedDays]) }}
                        </label>
                    </div>
                @endif
            </x-filament-account::rows>
        </x-filament-account::card>
    @endif

    {{-- Devices with a session --}}
    <x-filament-account::card
        id="fi-account-devices"
        :heading="__('filament-account::security.devices.heading')"
        :description="__('filament-account::security.devices.description')"
        flush
    >
        <x-filament-account::rows>
            @forelse ($devices as $device)
                <x-filament-account::row
                    wire:key="device-{{ $device->getKey() }}"
                    :icon="$device->agent()->icon()"
                    :heading="$device->agent()->label()"
                    :description="$this->deviceDescription($device)"
                >
                    <x-slot name="badges">
                        @if ($device->isCurrent())
                            <x-filament::badge color="success" size="sm" class="fi-account-dot">{{ __('filament-account::account.device.this') }}</x-filament::badge>
                        @elseif ($device->isIdle())
                            <x-filament::badge color="warning" size="sm" class="fi-account-dot">
                                {{ __('filament-account::security.devices.idle', ['days' => (int) $device->last_active_at->diffInDays(now(), absolute: true)]) }}
                            </x-filament::badge>
                        @endif

                        @if ($device->isTrusted())
                            <x-filament::badge color="gray" size="sm">
                                {{ __('filament-account::security.devices.trusted_until', ['date' => $device->trustedDevice->trusted_until->format('d/m/Y')]) }}
                            </x-filament::badge>
                        @endif
                    </x-slot>

                    @unless ($device->isCurrent())
                        <x-slot name="actions">{{ ($this->endDeviceAction)(['device' => $device->getKey()]) }}</x-slot>
                    @endunless
                </x-filament-account::row>
            @empty
                <x-filament-account::empty :icon="Heroicon::OutlinedComputerDesktop" :heading="__('filament-account::security.devices.empty')" />
            @endforelse
        </x-filament-account::rows>

        <x-slot name="footer">
            <span class="fi-account-help">
                {{ $idleDays > 0 ? __('filament-account::security.devices.footer_idle', ['days' => $idleDays]) : '' }}
                {{ $trustedDays > 0 ? __('filament-account::security.devices.footer_trusted', ['days' => $trustedDays]) : '' }}
            </span>
            @if ($this->endOtherSessionsAction->isVisible())
                {{ $this->endOtherSessionsAction }}
            @endif
        </x-slot>
    </x-filament-account::card>

    <x-slot name="aside">
        <x-filament-account::summary class="fi-account-recent" :heading="__('filament-account::security.recent.heading')">
            @forelse ($recent as $activity)
                <div class="fi-account-kv" wire:key="recent-{{ $activity->getKey() }}">
                    <span @class(['fi-account-kv-label', 'fi-account-recent-warning' => $activity->is_suspicious])>
                        {{ generate_icon_html($this->activityIcon($activity), size: IconSize::Small) }}
                        <span>{{ $this->recentLabel($activity) }}</span>
                    </span>
                    <span class="fi-account-kv-value">{{ $this->activityWhen($activity) }}</span>
                </div>
            @empty
                <p>{{ __('filament-account::security.recent.empty') }}</p>
            @endforelse

            @if (ActivityPage::canAccess())
                <a href="{{ ActivityPage::getUrl() }}" class="fi-account-summary-link" wire:navigate>
                    {{ __('filament-account::security.recent.all') }}
                    {{ generate_icon_html(Heroicon::ArrowRight, size: IconSize::Small) }}
                </a>
            @endif
        </x-filament-account::summary>

        @if ((int) \Filament\Account\Account::option('security.password_confirmation_minutes', 120) > 0)
            <x-filament-account::summary :heading="__('filament-account::security.identity.heading')">
                <p>{{ __('filament-account::security.identity.description', ['hours' => $this->identityHours()]) }}</p>
                <div class="fi-account-kv">
                    <span @class(['fi-account-kv-label', 'fi-account-identity-on' => $confirmedAgo !== null])>
                        <span class="fi-account-status-dot"></span>
                        {{ $confirmedAgo !== null ? __('filament-account::security.identity.confirmed') : __('filament-account::account.identity.not_confirmed') }}
                    </span>
                    @if ($confirmedAgo !== null)
                        <span class="fi-account-kv-value">{{ $confirmedAgo }}</span>
                    @endif
                </div>
            </x-filament-account::summary>
        @endif

        <x-filament-account::summary :heading="__('filament-account::security.alerts.heading')">
            <p>{{ __('filament-account::security.alerts.description', ['count' => (int) \Filament\Account\Account::option('activity.failed_logins_alert', 3)]) }}</p>
        </x-filament-account::summary>
    </x-slot>
</x-filament-account::layout>
