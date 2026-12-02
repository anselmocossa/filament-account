<?php

use Filament\Account\Account;
use Filament\Account\Auth\SmsAuthentication;
use Filament\Account\Jobs\ExportAccountData;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Contact;
use Filament\Account\Notifications\ContactVerificationCode;
use Filament\Account\Pages\Profile;
use Filament\Account\Support\DataExport;
use Filament\Account\Tests\Support\SentMessages;
use Filament\Account\Tests\Support\TestUser;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('shows the person and their contacts', function () {
    $user = signIn();
    $user->accountContacts()->create(['type' => Contact::PHONE, 'value' => '+258843124580', 'is_primary' => true, 'verified_at' => now(), 'purposes' => ['two_factor']]);

    Livewire::test(Profile::class)
        ->assertSee('Dados pessoais')
        ->assertSee('celia.machava@ted.co.mz')
        ->assertSee('+258 84 312 4580')
        ->assertSee('Protecção da conta')
        ->assertSet('data.name', 'Célia Machava');
});

it('saves the name and the short name', function () {
    $user = signIn();

    Livewire::test(Profile::class)
        ->set('data.name', 'Célia M. Machava')
        ->set('data.short_name', 'Célia')
        ->call('save')
        ->assertHasNoErrors();

    expect($user->refresh()->name)->toBe('Célia M. Machava')
        ->and(Account::settings($user)->refresh()->profile['short_name'])->toBe('Célia')
        ->and(Activity::query()->where('event', 'profile.updated')->exists())->toBeTrue();
});

it('requires the full name', function () {
    signIn();

    Livewire::test(Profile::class)
        ->set('data.name', '')
        ->call('save')
        ->assertHasErrors(['data.name' => 'required']);
});

it('stores and removes the photo', function () {
    Storage::fake('public');
    $user = signIn();

    $component = Livewire::test(Profile::class)
        ->set('photo', UploadedFile::fake()->image('celia.jpg', 800, 600))
        ->assertHasNoErrors();

    $path = Account::settings($user)->refresh()->profile['avatar'];
    Storage::disk('public')->assertExists($path);
    expect(getimagesizefromstring(Storage::disk('public')->get($path))[0])->toBe(512);
    expect($user->getFilamentAvatarUrl())->not->toBeNull();

    Account::forgetSettings();
    $component->call('removePhoto');

    Storage::disk('public')->assertMissing($path);
    expect(Account::settings($user)->refresh()->profile)->not->toHaveKey('avatar');
});

it('refuses a photo that is not an image', function () {
    Storage::fake('public');
    signIn();

    Livewire::test(Profile::class)
        ->set('photo', UploadedFile::fake()->create('cv.pdf', 100, 'application/pdf'))
        ->assertHasErrors('photo');
});

it('adds a phone and verifies it with the SMS code', function () {
    $user = signIn();
    $this->get(Profile::getUrl());

    Livewire::test(Profile::class)
        ->callAction('addPhone', ['number' => '+258 86 455 1209', 'channel' => 'sms', 'purposes' => ['two_factor', 'recovery']])
        ->assertHasNoActionErrors();

    $contact = Contact::query()->sole();

    expect($contact->value)->toBe('+258864551209')
        ->and($contact->isVerified())->toBeFalse()
        ->and(SentMessages::last()['phone'])->toBe('+258864551209');

    Livewire::test(Profile::class)
        ->callAction(TestAction::make('verifyContact')->arguments(['contact' => $contact->getKey()]), ['code' => '000000'])
        ->assertHasActionErrors(['code']);

    Livewire::test(Profile::class)
        ->callAction(TestAction::make('verifyContact')->arguments(['contact' => $contact->getKey()]), ['code' => SentMessages::code()])
        ->assertHasNoActionErrors();

    expect($contact->refresh()->isVerified())->toBeTrue()
        ->and($contact->is_primary)->toBeTrue()
        ->and(SmsAuthentication::make()->isEnabled($user->refresh()))->toBeTrue();
});

it('adds a recovery e-mail with a code by e-mail', function () {
    Notification::fake();
    signIn();

    Livewire::test(Profile::class)
        ->callAction('addEmail', ['email' => 'celia.machava@gmail.com', 'purposes' => ['recovery']])
        ->assertHasNoActionErrors();

    $contact = Contact::query()->sole();

    Notification::assertSentOnDemand(ContactVerificationCode::class, function (ContactVerificationCode $notification, array $channels, object $notifiable) use ($contact): bool {
        return $notifiable->routes['mail'] === $contact->value;
    });
});

it('does not add the same e-mail twice', function () {
    signIn();

    Livewire::test(Profile::class)
        ->callAction('addEmail', ['email' => 'celia.machava@ted.co.mz', 'purposes' => ['recovery']])
        ->assertHasActionErrors(['email']);
});

it('removes a contact', function () {
    $user = signIn();
    $contact = $user->accountContacts()->create(['type' => Contact::EMAIL, 'value' => 'celia@gmail.com', 'verified_at' => now()]);

    Livewire::test(Profile::class)
        ->callAction(TestAction::make('removeContact')->arguments(['contact' => $contact->getKey()]));

    expect(Contact::query()->count())->toBe(0);
});

it('never touches the contacts of someone else', function () {
    signIn();
    $other = TestUser::query()->create(['name' => 'Outro', 'email' => 'outro@ted.co.mz']);
    $contact = $other->accountContacts()->create(['type' => Contact::EMAIL, 'value' => 'outro@gmail.com']);

    // The lookup is scoped to the person: the request fails (404) and nothing is deleted.
    expect(fn () => Livewire::test(Profile::class)
        ->callAction(TestAction::make('removeContact')->arguments(['contact' => $contact->getKey()])))
        ->toThrow(Exception::class);

    expect(Contact::query()->count())->toBe(1);
});

it('asks for the password before changing the e-mail', function () {
    signIn();

    Livewire::test(Profile::class)
        ->mountAction('changeEmail')
        ->assertActionMounted('confirmIdentity');
});

it('changes the e-mail after the password when the panel has no verification', function () {
    $user = signIn();
    confirmIdentity();

    Livewire::test(Profile::class)
        ->callAction('changeEmail', ['email' => 'celia@ted.co.mz'])
        ->assertHasNoActionErrors();

    expect($user->refresh()->email)->toBe('celia@ted.co.mz');
});

it('queues a copy of the data and builds the ZIP', function () {
    Bus::fake();
    $user = signIn();

    Livewire::test(Profile::class)->callAction('requestExport');

    Bus::assertDispatched(ExportAccountData::class);

    $id = DataExport::build($user);
    $zip = new ZipArchive;
    $zip->open(DataExport::path($id));

    expect($zip->locateName('profile.json'))->not->toBeFalse()
        ->and($zip->getFromName('profile.json'))->not->toContain('segredo')
        ->and($zip->getFromName('profile.json'))->not->toContain('password');

    $zip->close();
    @unlink(DataExport::path($id));
});

it('hides the account deletion unless the app allows it', function () {
    signIn();

    Livewire::test(Profile::class)->assertActionHidden('deleteAccount');
});

it('schedules the deletion with the word and the password', function () {
    config(['account.profile.delete_account.enabled' => true]);
    $user = signIn();
    confirmIdentity();

    Livewire::test(Profile::class)
        ->callAction('deleteAccount', ['confirmation' => 'ELIMINAR', 'password' => 'errada'])
        ->assertHasActionErrors(['password']);

    Livewire::test(Profile::class)
        ->callAction('deleteAccount', ['confirmation' => 'ELIMINAR', 'password' => 'segredo-da-celia'])
        ->assertRedirect();

    expect(Account::settings($user)->refresh()->deletion_requested_at)->not->toBeNull()
        ->and(auth()->check())->toBeFalse();
});
