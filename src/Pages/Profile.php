<?php

namespace Filament\Account\Pages;

use Closure;
use Filament\Account\Account;
use Filament\Account\Auth\SmsAuthentication;
use Filament\Account\Jobs\ExportAccountData;
use Filament\Account\Models\Activity as ActivityModel;
use Filament\Account\Models\ConnectedAccount;
use Filament\Account\Models\Contact;
use Filament\Account\Security\SecurityCheckup;
use Filament\Account\Support\ContactVerification;
use Filament\Actions\Action;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\OneTimeCodeInput;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\FusedGroup;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema as DatabaseSchema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

/**
 * Personal details and photo, contacts verified by a code, connected
 * accounts, a copy of the data and the end of the account.
 */
class Profile extends AccountPage
{
    protected static string $key = 'profile';

    protected static string $group = 'personal';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUser;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament-account::pages.profile';

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public mixed $photo = null;

    public function mount(): void
    {
        $this->fillProfileForm();
    }

    protected function identityActions(): array
    {
        return ['changeEmail', 'deleteAccount', 'disconnectAccount'];
    }

    // Personal details ------------------------------------------------------

    public function profileForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    TextInput::make('name')
                        ->label(__('filament-account::profile.details.name'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('short_name')
                        ->label(__('filament-account::profile.details.short_name'))
                        ->helperText(__('filament-account::profile.details.short_name_help'))
                        ->maxLength(60),
                    ...$this->extraFields(),
                ]),
            ]);
    }

    /**
     * @return array<int, mixed>
     */
    protected function extraFields(): array
    {
        $fields = Account::option('profile.fields');

        if ($fields instanceof Closure) {
            $fields = app()->call($fields, ['user' => $this->user()]);
        }

        return array_values((array) ($fields ?? []));
    }

    protected function fillProfileForm(): void
    {
        $user = $this->user();
        $profile = Account::settings($user)->profile ?? [];
        $data = ['name' => $user->getAttribute('name'), 'short_name' => $profile['short_name'] ?? null];

        foreach ($this->extraFieldNames() as $name) {
            $data[$name] = $this->hasUserColumn($name) ? $user->getAttribute($name) : ($profile[$name] ?? null);
        }

        $this->getSchema('profileForm')->fill($data);
    }

    /**
     * @return array<int, string>
     */
    protected function extraFieldNames(): array
    {
        return collect($this->extraFields())
            ->filter(fn (mixed $field): bool => is_object($field) && method_exists($field, 'getName'))
            ->map(fn (object $field): string => $field->getName())
            ->values()
            ->all();
    }

    protected function hasUserColumn(string $column): bool
    {
        static $columns = [];

        $table = $this->user()->getTable();

        return $columns[$table][$column] ??= DatabaseSchema::hasColumn($table, $column);
    }

    public function save(): void
    {
        $data = $this->getSchema('profileForm')->getState();
        $user = $this->user();
        $settings = Account::settings($user);
        $profile = $settings->profile ?? [];

        $user->forceFill(['name' => $data['name']]);
        $profile['short_name'] = filled($data['short_name'] ?? null) ? $data['short_name'] : null;

        foreach ($this->extraFieldNames() as $name) {
            if (! array_key_exists($name, $data)) {
                continue;
            }

            if ($this->hasUserColumn($name)) {
                $user->forceFill([$name => $data[$name]]);
            } else {
                $profile[$name] = $data[$name];
            }
        }

        $user->save();
        $settings->forceFill(['profile' => $profile])->save();

        Account::log($user, 'profile.updated');

        Notification::make()->success()->title(__('filament-account::account.actions.saved'))->send();
    }

    public function cancel(): void
    {
        $this->fillProfileForm();
        $this->resetValidation();
    }

    // Photo -------------------------------------------------------------------

    public function avatarEnabled(): bool
    {
        return (bool) Account::option('profile.avatar.enabled', true);
    }

    public function avatarUrl(): ?string
    {
        $path = Account::settings($this->user())->profile['avatar'] ?? null;

        return $path ? Storage::disk((string) Account::option('profile.avatar.disk', 'public'))->url($path) : null;
    }

    public function initials(): string
    {
        return Str::of((string) $this->user()->getAttribute('name'))
            ->explode(' ')
            ->filter()
            ->pipe(fn ($words) => collect([$words->first(), $words->count() > 1 ? $words->last() : null]))
            ->filter()
            ->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))
            ->implode('');
    }

    public function updatedPhoto(): void
    {
        $maxKb = (int) Account::option('profile.avatar.max_kb', 2048);

        $this->validate(['photo' => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$maxKb}"]], [], ['photo' => __('filament-account::profile.photo.attribute')]);

        if (! $this->photo instanceof TemporaryUploadedFile) {
            return;
        }

        $disk = (string) Account::option('profile.avatar.disk', 'public');
        $directory = trim((string) Account::option('profile.avatar.directory', 'account/avatars'), '/');
        $user = $this->user();
        $settings = Account::settings($user);
        $profile = $settings->profile ?? [];

        $path = $directory.'/'.$user->getKey().'-'.Str::lower(Str::random(12)).'.'.$this->photoExtension();
        Storage::disk($disk)->put($path, $this->squarePhoto($this->photo->getRealPath()) ?? $this->photo->get(), 'public');

        if (filled($profile['avatar'] ?? null)) {
            Storage::disk($disk)->delete($profile['avatar']);
        }

        $profile['avatar'] = $path;
        $settings->forceFill(['profile' => $profile])->save();
        $this->photo = null;

        Account::log($user, 'profile.photo_changed');
    }

    protected function photoExtension(): string
    {
        return function_exists('imagecreatefromstring') ? 'png' : ($this->photo->guessExtension() ?: 'jpg');
    }

    /**
     * Crops the photo to its centred square at most 512 pixels wide.
     */
    protected function squarePhoto(string $file): ?string
    {
        if (! function_exists('imagecreatefromstring')) {
            return null;
        }

        try {
            $image = imagecreatefromstring((string) file_get_contents($file));

            if ($image === false) {
                return null;
            }

            $side = min(imagesx($image), imagesy($image));
            $size = min($side, 512);
            $square = imagecreatetruecolor($size, $size);
            imagealphablending($square, false);
            imagesavealpha($square, true);
            imagecopyresampled($square, $image, 0, 0, intdiv(imagesx($image) - $side, 2), intdiv(imagesy($image) - $side, 2), $size, $size, $side, $side);

            ob_start();
            imagepng($square);

            return (string) ob_get_clean();
        } catch (Throwable) {
            return null;
        }
    }

    public function removePhoto(): void
    {
        $user = $this->user();
        $settings = Account::settings($user);
        $profile = $settings->profile ?? [];

        if (filled($profile['avatar'] ?? null)) {
            Storage::disk((string) Account::option('profile.avatar.disk', 'public'))->delete($profile['avatar']);
        }

        unset($profile['avatar']);
        $settings->forceFill(['profile' => $profile])->save();

        Account::log($user, 'profile.photo_removed');
    }

    // Contacts ----------------------------------------------------------------

    /**
     * @return Collection<int, Contact>
     */
    public function contacts(): Collection
    {
        $user = $this->user();

        return Contact::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->orderByRaw("case when type = 'email' then 0 else 1 end")
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();
    }

    public function canAddContact(string $type): bool
    {
        if (! Account::option('profile.contacts.'.($type === Contact::EMAIL ? 'emails' : 'phones'), true)) {
            return false;
        }

        if ($type === Contact::PHONE && ContactVerification::phoneChannels() === []) {
            return false;
        }

        return $this->contacts()->count() < (int) Account::option('profile.contacts.max', 5);
    }

    public function contactDescription(Contact $contact): string
    {
        if ($contact->isPending()) {
            return __('filament-account::profile.contacts.pending', [
                'channel' => __('filament-account::profile.contacts.channels.'.($contact->code_channel ?? 'mail')),
                'ago' => $contact->code_sent_at?->diffForHumans() ?? '',
            ]);
        }

        if ($contact->type === Contact::EMAIL) {
            return __('filament-account::profile.contacts.email_'.($contact->servesFor('notifications') ? 'notifications' : 'recovery'));
        }

        $channels = collect(ContactVerification::phoneChannels())
            ->map(fn (string $channel): string => __('filament-account::profile.contacts.channels.'.$channel))
            ->join(', ', ' '.__('filament-account::profile.contacts.and').' ');

        if ($contact->servesFor('two_factor') || $contact->servesFor('notifications')) {
            return __('filament-account::profile.contacts.phone_codes', ['channels' => $channels]);
        }

        return __('filament-account::profile.contacts.phone_recovery');
    }

    protected function findContact(mixed $id): Contact
    {
        $user = $this->user();

        return Contact::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->findOrFail($id);
    }

    public function changeEmailAction(): Action
    {
        return Action::make('changeEmail')
            ->label(__('filament-account::profile.contacts.change'))
            ->color('gray')
            ->size('sm')
            ->modalIcon(Heroicon::OutlinedEnvelope)
            ->modalHeading(__('filament-account::profile.contacts.change_heading'))
            ->modalDescription(__('filament-account::profile.contacts.change_description'))
            ->modalWidth(Width::Medium)
            ->modalSubmitActionLabel(__('filament-account::profile.contacts.change_submit'))
            ->schema([
                TextInput::make('email')
                    ->label(__('filament-account::profile.contacts.new_email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->notIn(fn (): array => [Str::lower((string) $this->user()->getAttribute('email'))])
                    ->validationMessages(['not_in' => __('filament-account::profile.contacts.same_email')])
                    ->unique($this->user()->getTable(), 'email', ignorable: $this->user()),
            ])
            ->action(function (array $data): void {
                $user = $this->user();
                $email = Str::lower(trim((string) $data['email']));

                if (Filament::hasEmailChangeVerification()) {
                    // Filament's own flow: a link to the new address, a notice to the old one.
                    Closure::bind(fn () => $this->sendEmailChangeVerification($user, $email), new EditProfile, EditProfile::class)();
                    Account::log($user, 'profile.email_change_requested', ['email' => $email]);

                    return;
                }

                $old = $user->getAttribute('email');
                $user->forceFill(['email' => $email])->save();
                Account::log($user, 'profile.email_changed', ['from' => $old, 'to' => $email]);

                Notification::make()->success()->title(__('filament-account::profile.contacts.changed', ['email' => $email]))->send();
            });
    }

    /**
     * @return array<string, string>
     */
    protected function purposeOptions(string $type): array
    {
        $options = $type === Contact::PHONE && SmsAuthentication::isRegistered()
            ? ['two_factor' => __('filament-account::profile.contacts.purposes.two_factor')]
            : [];

        return $options + [
            'recovery' => __('filament-account::profile.contacts.purposes.recovery'),
            'notifications' => __('filament-account::profile.contacts.purposes.notifications'),
        ];
    }

    public function addEmailAction(): Action
    {
        return Action::make('addEmail')
            ->label(__('filament-account::profile.contacts.add_email'))
            ->icon(Heroicon::Plus)
            ->link()
            ->color('gray')
            ->visible(fn (): bool => $this->canAddContact(Contact::EMAIL))
            ->modalIcon(Heroicon::OutlinedEnvelope)
            ->modalHeading(__('filament-account::profile.contacts.add_email_heading'))
            ->modalDescription(__('filament-account::profile.contacts.add_email_description'))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('filament-account::profile.contacts.send_code'))
            ->schema([
                TextInput::make('email')
                    ->label(__('filament-account::profile.contacts.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->notIn(fn (): array => [Str::lower((string) $this->user()->getAttribute('email')), ...$this->contacts()->pluck('value')->all()])
                    ->validationMessages(['not_in' => __('filament-account::profile.contacts.exists')]),
                CheckboxList::make('purposes')
                    ->label(__('filament-account::profile.contacts.use_for'))
                    ->options(fn (): array => $this->purposeOptions(Contact::EMAIL))
                    ->descriptions(['notifications' => __('filament-account::profile.contacts.purposes.notifications_help')])
                    ->default(['recovery'])
                    ->required(),
            ])
            ->action(function (array $data, Action $action): void {
                $user = $this->user();
                $contact = $user->accountContacts()->create([
                    'type' => Contact::EMAIL,
                    'value' => Str::lower(trim((string) $data['email'])),
                    'purposes' => array_values($data['purposes'] ?? []),
                ]);

                ContactVerification::send($contact);
                Account::log($user, 'profile.contact_added', ['contact' => $contact->value]);

                $this->replaceMountedAction('verifyContact', ['contact' => $contact->getKey()]);
            });
    }

    public function addPhoneAction(): Action
    {
        $countries = Account::option('profile.contacts.countries');
        $channels = ContactVerification::phoneChannels();

        return Action::make('addPhone')
            ->label(__('filament-account::profile.contacts.add_phone'))
            ->icon(Heroicon::Plus)
            ->link()
            ->color('gray')
            ->visible(fn (): bool => $this->canAddContact(Contact::PHONE))
            ->modalIcon(Heroicon::OutlinedDevicePhoneMobile)
            ->modalHeading(__('filament-account::profile.contacts.add_phone_heading'))
            ->modalDescription(__('filament-account::profile.contacts.add_phone_description'))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('filament-account::profile.contacts.send_code'))
            ->fillForm(fn (array $arguments): array => [
                'country' => $arguments['country'] ?? (is_array($countries) ? array_key_first($countries) : null),
                'number' => $arguments['number'] ?? null,
                'channel' => $channels[0] ?? null,
                'purposes' => $arguments['purposes'] ?? array_keys(array_slice($this->purposeOptions(Contact::PHONE), 0, 2, true)),
            ])
            ->schema([
                is_array($countries) && $countries !== []
                    ? FusedGroup::make([
                        Select::make('country')
                            ->options(collect($countries)->mapWithKeys(fn (string $code, string $iso): array => [$iso => "{$iso} {$code}"])->all())
                            ->selectablePlaceholder(false)
                            ->required()
                            ->columnSpan(1),
                        TextInput::make('number')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->columnSpan(3),
                    ])->label(__('filament-account::profile.contacts.number'))->columns(4)
                    : TextInput::make('number')
                        ->label(__('filament-account::profile.contacts.number'))
                        ->tel()
                        ->placeholder('+258 84 000 0000')
                        ->required()
                        ->maxLength(20),
                ToggleButtons::make('channel')
                    ->label(__('filament-account::profile.contacts.send_by'))
                    ->options(collect($channels)->mapWithKeys(fn (string $channel): array => [$channel => __('filament-account::profile.contacts.channels.'.$channel)])->all())
                    ->icons(collect($channels)->mapWithKeys(fn (string $channel): array => [$channel => Heroicon::OutlinedChatBubbleOvalLeftEllipsis])->all())
                    ->inline()
                    ->grouped()
                    ->required()
                    ->visible(count($channels) > 1),
                CheckboxList::make('purposes')
                    ->label(__('filament-account::profile.contacts.use_for'))
                    ->options(fn (): array => $this->purposeOptions(Contact::PHONE))
                    ->descriptions(['notifications' => __('filament-account::profile.contacts.purposes.notifications_help')])
                    ->required(),
            ])
            ->action(function (array $data) use ($countries, $channels): void {
                $user = $this->user();
                $code = is_array($countries) ? ($countries[$data['country'] ?? ''] ?? null) : null;
                $number = ContactVerification::normalisePhone((string) $data['number'], $code);

                if (strlen(preg_replace('/\D/', '', $number) ?? '') < 8) {
                    throw ValidationException::withMessages(['mountedActions.0.data.number' => __('filament-account::profile.contacts.invalid_number')]);
                }

                if ($this->contacts()->contains('value', $number)) {
                    throw ValidationException::withMessages(['mountedActions.0.data.number' => __('filament-account::profile.contacts.exists')]);
                }

                $contact = $user->accountContacts()->create([
                    'type' => Contact::PHONE,
                    'value' => $number,
                    'purposes' => array_values($data['purposes'] ?? []),
                ]);

                ContactVerification::send($contact, $data['channel'] ?? $channels[0] ?? null);
                Account::log($user, 'profile.contact_added', ['contact' => $contact->formatted()]);

                $this->replaceMountedAction('verifyContact', ['contact' => $contact->getKey()]);
            });
    }

    public function verifyContactAction(): Action
    {
        return Action::make('verifyContact')
            ->label(__('filament-account::profile.contacts.verify'))
            ->color('gray')
            ->size('sm')
            ->modalIcon(fn (array $arguments): Heroicon => ($this->findContact($arguments['contact'] ?? null)->type === Contact::EMAIL) ? Heroicon::OutlinedEnvelope : Heroicon::OutlinedChatBubbleOvalLeftEllipsis)
            ->modalHeading(__('filament-account::profile.contacts.code_heading'))
            ->modalDescription(function (array $arguments): string {
                $contact = $this->findContact($arguments['contact'] ?? null);

                return __('filament-account::profile.contacts.code_sent', [
                    'channel' => __('filament-account::profile.contacts.channels.'.($contact->code_channel ?? 'mail')),
                    'contact' => $contact->formatted(),
                ]);
            })
            ->modalWidth(Width::Medium)
            ->modalSubmitActionLabel(__('filament-account::profile.contacts.verify'))
            ->modalCancelActionLabel(__('filament-account::account.actions.back'))
            ->schema(fn (array $arguments): array => [
                OneTimeCodeInput::make('code')
                    ->hiddenLabel()
                    ->required(),
                Text::make(fn (): string => __('filament-account::profile.contacts.code_help', [
                    'wait' => gmdate('i:s', ContactVerification::waitSeconds($this->findContact($arguments['contact'] ?? null))),
                    'minutes' => (int) Account::option('profile.contacts.code_minutes', 10),
                ])),
                Actions::make($this->verifyContactLinks($this->findContact($arguments['contact'] ?? null)))
                    ->key('codeLinks'),
            ])
            ->action(function (array $data, array $arguments): void {
                $contact = $this->findContact($arguments['contact'] ?? null);

                if (! ContactVerification::verify($contact, (string) $data['code'])) {
                    throw ValidationException::withMessages(['mountedActions.0.data.code' => __('filament-account::profile.contacts.wrong_code')]);
                }

                $this->afterContactVerified($contact->refresh());

                Notification::make()->success()->title(__('filament-account::profile.contacts.verified', ['contact' => $contact->formatted()]))->send();
            });
    }

    /**
     * Resend, send by the other channel, change the number: links under the code.
     *
     * @return array<int, Action>
     */
    protected function verifyContactLinks(Contact $contact): array
    {
        $other = $contact->type === Contact::PHONE
            ? collect(ContactVerification::phoneChannels())->first(fn (string $channel): bool => $channel !== $contact->code_channel)
            : null;

        return array_values(array_filter([
            Action::make('resendCode')
                ->label(__('filament-account::profile.contacts.resend'))
                ->link()
                ->disabled(ContactVerification::waitSeconds($contact) > 0)
                ->action(function () use ($contact): void {
                    if (ContactVerification::waitSeconds($contact->refresh()) === 0) {
                        ContactVerification::send($contact);
                    }
                }),
            $other === null ? null : Action::make('sendByOther')
                ->label(__('filament-account::profile.contacts.send_instead', ['channel' => __('filament-account::profile.contacts.channels.'.$other)]))
                ->link()
                ->action(function () use ($contact, $other): void {
                    ContactVerification::send($contact->refresh(), $other);
                }),
            $contact->type !== Contact::PHONE ? null : Action::make('changeNumber')
                ->label(__('filament-account::profile.contacts.change_number'))
                ->link()
                ->color('gray')
                ->action(function () use ($contact): void {
                    $purposes = $contact->purposes;
                    $contact->delete();
                    $this->replaceMountedAction('addPhone', ['purposes' => $purposes]);
                }),
        ]));
    }

    protected function afterContactVerified(Contact $contact): void
    {
        $user = $this->user();
        $sameType = $this->contacts()->where('type', $contact->type)->where('id', '!=', $contact->getKey());

        if ($contact->type === Contact::PHONE && $sameType->where('is_primary', true)->isEmpty()) {
            $contact->forceFill(['is_primary' => true])->save();
        }

        if ($contact->type === Contact::PHONE && $contact->servesFor('two_factor') && SmsAuthentication::isRegistered()) {
            SmsAuthentication::make()->enable($user);
            Account::log($user, 'security.sms_enabled');
        }

        Account::log($user, 'profile.contact_verified', ['contact' => $contact->formatted()]);
    }

    public function makePrimaryAction(): Action
    {
        return Action::make('makePrimary')
            ->label(__('filament-account::profile.contacts.make_primary'))
            ->icon(Heroicon::OutlinedStar)
            ->visible(fn (array $arguments): bool => ($contact = $this->findContact($arguments['contact'] ?? null))->type === Contact::PHONE && $contact->isVerified() && ! $contact->is_primary)
            ->action(function (array $arguments): void {
                $contact = $this->findContact($arguments['contact'] ?? null);

                Contact::query()
                    ->where('user_type', $contact->user_type)
                    ->where('user_id', $contact->user_id)
                    ->where('type', $contact->type)
                    ->update(['is_primary' => false]);

                $contact->forceFill(['is_primary' => true])->save();
                Account::log($this->user(), 'profile.contact_primary', ['contact' => $contact->formatted()]);
            });
    }

    public function removeContactAction(): Action
    {
        return Action::make('removeContact')
            ->label(__('filament-account::profile.contacts.remove'))
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => __('filament-account::profile.contacts.remove_heading', ['contact' => $this->findContact($arguments['contact'] ?? null)->formatted()]))
            ->modalDescription(fn (array $arguments): string => $this->removeContactWarning($this->findContact($arguments['contact'] ?? null)))
            ->action(function (array $arguments): void {
                $contact = $this->findContact($arguments['contact'] ?? null);
                $user = $this->user();
                $wasSecondStep = $contact->is_primary && $contact->type === Contact::PHONE && $contact->isVerified();

                $contact->delete();

                if ($wasSecondStep && ($next = $this->contacts()->where('type', Contact::PHONE)->first(fn (Contact $phone): bool => $phone->isVerified())) !== null) {
                    $next->forceFill(['is_primary' => true])->save();
                }

                Account::log($user, 'profile.contact_removed', ['contact' => $contact->formatted()]);
            });
    }

    protected function removeContactWarning(Contact $contact): string
    {
        $user = $this->user();
        $isSecondStep = $contact->type === Contact::PHONE && $contact->is_primary && SmsAuthentication::isRegistered() && Account::settings($user)->has_sms_authentication;
        $hasOther = $this->contacts()->where('type', Contact::PHONE)->where('id', '!=', $contact->getKey())->contains(fn (Contact $phone): bool => $phone->isVerified());

        return __($isSecondStep && ! $hasOther ? 'filament-account::profile.contacts.remove_second_step' : 'filament-account::profile.contacts.remove_description');
    }

    // Connected accounts ------------------------------------------------------

    /**
     * @return array<int, string>
     */
    public function connectedProviders(): array
    {
        if (! class_exists(Socialite::class)) {
            return [];
        }

        return array_values((array) Account::option('profile.connected_accounts', []));
    }

    /**
     * @return Collection<int, ConnectedAccount>
     */
    public function connectedAccounts(): Collection
    {
        $user = $this->user();

        return ConnectedAccount::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->get();
    }

    public function connectAccountAction(): Action
    {
        return Action::make('connectAccount')
            ->label(__('filament-account::profile.connected.connect'))
            ->color('gray')
            ->size('sm')
            ->url(fn (array $arguments): string => route('filament.'.Filament::getCurrentOrDefaultPanel()->getId().'.account.oauth', ['provider' => $arguments['provider'] ?? '']));
    }

    public function disconnectAccountAction(): Action
    {
        return Action::make('disconnectAccount')
            ->label(__('filament-account::profile.connected.disconnect'))
            ->color('gray')
            ->size('sm')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => __('filament-account::profile.connected.disconnect_heading', ['provider' => Str::headline((string) ($arguments['provider'] ?? ''))]))
            ->modalDescription(__('filament-account::profile.connected.disconnect_description'))
            ->action(function (array $arguments): void {
                $provider = (string) ($arguments['provider'] ?? '');
                $user = $this->user();

                ConnectedAccount::query()
                    ->where('user_type', $user->getMorphClass())
                    ->where('user_id', $user->getKey())
                    ->where('provider', $provider)
                    ->delete();

                Account::log($user, 'profile.account_disconnected', ['provider' => Str::headline($provider)]);
            });
    }

    // Data and the account ------------------------------------------------------

    public function requestExportAction(): Action
    {
        return Action::make('requestExport')
            ->label(__('filament-account::profile.export.request'))
            ->color('gray')
            ->size('sm')
            ->visible(fn (): bool => (bool) Account::option('profile.data_export', true))
            ->action(function (): void {
                $user = $this->user();
                $key = 'filament-account:export:'.$user->getMorphClass().':'.$user->getKey();

                if (RateLimiter::tooManyAttempts($key, 1)) {
                    Notification::make()->warning()->title(__('filament-account::profile.export.throttled'))->send();

                    return;
                }

                RateLimiter::hit($key, 3600);
                ExportAccountData::dispatch($user);

                Notification::make()->success()
                    ->title(__('filament-account::profile.export.requested'))
                    ->body(__('filament-account::profile.export.requested_body', ['email' => $user->getAttribute('email')]))
                    ->send();
            });
    }

    public function deleteAccountAction(): Action
    {
        $graceDays = (int) Account::option('profile.delete_account.grace_days', 30);

        return Action::make('deleteAccount')
            ->label(__('filament-account::profile.delete.button'))
            ->color('danger')
            ->outlined()
            ->size('sm')
            ->visible(fn (): bool => (bool) Account::option('profile.delete_account.enabled', false))
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalIconColor('danger')
            ->modalHeading(__('filament-account::profile.delete.heading'))
            ->modalDescription(__('filament-account::profile.delete.grace', ['days' => $graceDays]))
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel(__('filament-account::profile.delete.button'))
            ->schema([
                Text::make(fn (): string => $this->deletionConsequences()),
                TextInput::make('confirmation')
                    ->label(__('filament-account::profile.delete.type', ['word' => __('filament-account::profile.delete.word')]))
                    ->required()
                    ->in([__('filament-account::profile.delete.word')])
                    ->validationMessages(['in' => __('filament-account::profile.delete.type_error', ['word' => __('filament-account::profile.delete.word')])]),
                TextInput::make('password')
                    ->label(__('filament-account::account.identity.password'))
                    ->password()
                    ->revealable()
                    ->required(),
            ])
            ->action(function (array $data): void {
                $user = $this->user();

                if (! Hash::check((string) $data['password'], (string) $user->getAuthPassword())) {
                    throw ValidationException::withMessages(['mountedActions.0.data.password' => __('filament-account::account.identity.wrong')]);
                }

                Account::settings($user)->forceFill(['deletion_requested_at' => now()])->save();
                Account::log($user, 'profile.deletion_requested');
                Account::endSessions($user);

                Filament::auth()->logout();
                session()->invalidate();
                session()->regenerateToken();

                $this->redirect(Filament::getLoginUrl() ?? '/');
            });
    }

    protected function deletionConsequences(): string
    {
        $user = $this->user();
        $keys = method_exists($user, 'accountApiKeys') ? $user->accountApiKeys()->count() : 0;
        $webhooks = method_exists($user, 'accountWebhooks') ? $user->accountWebhooks()->count() : 0;

        return trim(__('filament-account::profile.delete.consequences', [
            'brand' => Account::brand(),
            'keys' => trans_choice('filament-account::profile.delete.keys', $keys, ['count' => $keys]),
            'webhooks' => trans_choice('filament-account::profile.delete.webhooks', $webhooks, ['count' => $webhooks]),
        ]));
    }

    // Summary -----------------------------------------------------------------

    /**
     * @return array<string, string>
     */
    public function accountSummary(): array
    {
        $user = $this->user();
        $rows = [];

        if (method_exists($user, 'getRoleNames')) {
            $roles = $user->getRoleNames()->map(fn (string $role): string => Str::headline($role))->join(', ');

            if ($roles !== '') {
                $rows['roles'] = $roles;
            }
        }

        $tenant = Filament::getTenant();

        if ($tenant instanceof Model) {
            $rows['company'] = (string) Filament::getTenantName($tenant);
        } elseif (Account::brand() !== '') {
            $rows['company'] = Account::brand();
        }

        if ($user->getAttribute('created_at') !== null) {
            $rows['member_since'] = $user->getAttribute('created_at')->format('d/m/Y');
        }

        $lastSignIn = ActivityModel::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('event', 'access.signed_in')
            ->latest('created_at')
            ->skip(1)
            ->value('created_at');

        if ($lastSignIn !== null) {
            $lastSignIn = Carbon::parse($lastSignIn);
            $rows['last_access'] = $lastSignIn->isToday()
                ? __('filament-account::account.time.today_at', ['time' => $lastSignIn->format('H:i')])
                : ($lastSignIn->isYesterday() ? __('filament-account::account.time.yesterday_at', ['time' => $lastSignIn->format('H:i')]) : $lastSignIn->format('d/m/Y H:i'));
        }

        return $rows;
    }

    /**
     * @return array{done: int, total: int, missing: array<int, string>}
     */
    public function protection(): array
    {
        $checks = SecurityCheckup::for($this->user());

        return [
            'done' => $checks->where('done', true)->count(),
            'total' => $checks->count(),
            'missing' => $checks->where('done', false)->map(fn ($check): string => __("filament-account::security.checkup.{$check->key}.short"))->values()->all(),
        ];
    }
}
