<?php

use Filament\Account\Account;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Contact;
use Filament\Account\Notifications\Channels\SmsChannel;
use Filament\Account\Notifications\Channels\WhatsAppChannel;
use Filament\Account\Notifications\Digest;
use Filament\Account\Notifications\NotificationEvent;
use Filament\Account\Notifications\NotificationRouter;
use Filament\Account\Notifications\TestNotification;
use Filament\Account\Pages\Notifications;
use Filament\Account\Tests\Support\SentMessages;
use Filament\Account\Tests\Support\TestUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Illuminate\Support\Str;
use Livewire\Livewire;

function registerEvents(): void
{
    config(['account.notifications.events' => [
        NotificationEvent::make('sales.voided')
            ->label('A sale is voided')
            ->group('Sales')
            ->channels(['database', 'mail', 'sms', 'whatsapp'])
            ->default(['database', 'mail']),
        NotificationEvent::make('reports.ready')
            ->label('A report is ready')
            ->group('Billing')
            ->channels(['database', 'mail'])
            ->default(['database']),
    ]]);
}

function addPhone($user): Contact
{
    return Contact::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'type' => 'phone',
        'value' => '+258843124580',
        'is_primary' => true,
        'verified_at' => now(),
    ]);
}

it('saves a channel and reads it back', function () {
    $user = signIn();

    Livewire::test(Notifications::class)
        ->assertSet('channels.mail', true)
        ->call('toggleChannel', 'mail')
        ->assertSet('channels.mail', false);

    expect(Account::settings($user)->fresh()->notifications['channels']['mail'])->toBeFalse();

    Livewire::test(Notifications::class)->assertSet('channels.mail', false);

    expect(Activity::query()->where('event', 'notifications.updated')->exists())->toBeTrue();
});

it('only turns phone channels on with a sender and a verified phone', function () {
    $user = signIn();

    Livewire::test(Notifications::class)
        ->call('toggleChannel', 'sms')
        ->assertSet('channels.sms', false);

    addPhone($user);

    Livewire::test(Notifications::class)
        ->call('toggleChannel', 'sms')
        ->assertSet('channels.sms', true)
        ->call('toggleChannel', 'whatsapp')
        ->assertSet('channels.whatsapp', true);

    // Without a sender the channel is not offered at all.
    config(['account.senders.whatsapp' => null]);

    expect(NotificationRouter::offered())->toBe(['database', 'mail', 'sms']);
});

it('shows only the security alerts and an empty state without events', function () {
    signIn();

    $this->get(Notifications::getUrl())
        ->assertOk()
        ->assertSee(__('filament-account::notifications.events.empty_heading'))
        ->assertSee(__('filament-account::notifications.events.security.new_device.label'));
});

it('saves the matrix and refuses to turn a locked alert off', function () {
    $user = signIn();
    registerEvents();

    Livewire::test(Notifications::class)
        ->call('toggleEvent', 'sales.voided', 'mail')
        ->call('toggleEvent', 'reports.ready', 'mail')
        ->call('toggleEvent', 'security.new_device', 'mail')
        ->call('toggleEvent', 'security.new_device', 'database');

    $events = Account::settings($user)->fresh()->notifications['events'];

    expect($events['sales.voided'])->toBe(['database'])
        ->and($events['reports.ready'])->toEqualCanonicalizing(['database', 'mail'])
        ->and($events)->not->toHaveKey('security.new_device');

    Livewire::test(Notifications::class)->call('resetEvents');

    expect(Account::settings($user)->fresh()->notifications['events'])->toBe([]);
});

it('does not let a channel that is off be ticked in the matrix', function () {
    $user = signIn();
    registerEvents();

    Livewire::test(Notifications::class)
        ->call('toggleEvent', 'sales.voided', 'sms');

    expect(Account::settings($user)->fresh()->notifications ?? [])->not->toHaveKey('events');
});

it('routes by the matrix, the channels that are off and the phone', function () {
    $user = signIn();
    registerEvents();
    $router = app(NotificationRouter::class);

    expect($router->channelsFor($user, 'sales.voided'))->toBe(['database', 'mail']);

    Account::settings($user)->forceFill(['notifications' => [
        'channels' => ['mail' => false],
        'events' => ['sales.voided' => ['database', 'mail', 'sms']],
    ]])->save();

    // E-mail is off, SMS has no verified phone yet.
    expect($router->channelsFor($user, 'sales.voided'))->toBe(['database']);

    addPhone($user);
    Account::settings($user)->forceFill(['notifications' => [
        'channels' => ['sms' => true, 'whatsapp' => true],
        'events' => ['sales.voided' => ['database', 'sms', 'whatsapp']],
    ]])->save();

    expect($router->channelsFor($user, 'sales.voided'))->toBe(['database', SmsChannel::class, WhatsAppChannel::class]);
});

it('keeps security alerts on every channel the person did not switch away from', function () {
    $user = signIn();
    $router = app(NotificationRouter::class);

    Account::settings($user)->forceFill(['notifications' => ['channels' => ['database' => false, 'mail' => false]]])->save();

    expect($router->channelsFor($user, 'security.new_device', ['mail']))->toBe(['database', 'mail']);
});

it('passes unknown events through the channel switches', function () {
    $user = signIn();

    Account::settings($user)->forceFill(['notifications' => ['channels' => ['mail' => false]]])->save();

    expect(app(NotificationRouter::class)->channelsFor($user, 'billing.late', ['database', 'mail']))->toBe(['database']);
});

it('holds alerts back during do not disturb, but not security', function () {
    $user = signIn();
    registerEvents();
    $router = app(NotificationRouter::class);

    Account::settings($user)->forceFill(['preferences' => ['timezone' => 'Africa/Maputo'], 'notifications' => [
        'quiet' => ['enabled' => true, 'from' => '20:00', 'to' => '07:00', 'weekends' => false],
    ]])->save();

    // 22:30 in Maputo (UTC+2), a Wednesday.
    Carbon::setTestNow(Carbon::parse('2026-12-02 20:30:00', 'UTC'));
    expect($router->channelsFor($user, 'sales.voided'))->toBe(['database'])
        ->and($router->channelsFor($user, 'security.new_device'))->toBe(['database', 'mail'])
        ->and(NotificationRouter::silenced($user))->toBe(1);

    // 10:30 in Maputo.
    Carbon::setTestNow(Carbon::parse('2026-12-02 08:30:00', 'UTC'));
    expect($router->channelsFor($user, 'sales.voided'))->toBe(['database', 'mail']);

    Carbon::setTestNow();
});

it('treats the whole weekend as quiet when asked to', function () {
    $user = signIn();

    Account::settings($user)->forceFill(['notifications' => [
        'quiet' => ['enabled' => true, 'from' => '20:00', 'to' => '07:00', 'weekends' => true],
    ]])->save();

    $saturday = Carbon::parse('2026-12-05 12:00:00', config('app.timezone'));

    expect(NotificationRouter::isQuiet($user, null, $saturday))->toBeTrue()
        ->and(NotificationRouter::isQuiet($user, null, $saturday->copy()->addDays(3)))->toBeFalse();
});

it('saves the digest and the quiet hours, and rejects bad times', function () {
    $user = signIn();

    Livewire::test(Notifications::class)
        ->call('setFrequency', 'weekly')
        ->set('digest.day', 3)
        ->set('digest.time', '09:30')
        ->call('toggleQuiet')
        ->set('quiet.from', '22:00')
        ->set('quiet.to', 'nonsense')
        ->set('quiet.weekends', true);

    $saved = Account::settings($user)->fresh()->notifications;

    expect($saved['digest'])->toMatchArray(['frequency' => 'weekly', 'day' => 3, 'time' => '09:30'])
        ->and($saved['quiet'])->toMatchArray(['enabled' => true, 'from' => '22:00', 'to' => '07:00', 'weekends' => true]);
});

it('sends a test alert to every channel that is on', function () {
    $user = signIn();
    addPhone($user);
    NotificationFacade::fake();

    Account::settings($user)->forceFill(['notifications' => ['channels' => ['whatsapp' => true]]])->save();

    Livewire::test(Notifications::class)->call('sendTest');

    NotificationFacade::assertSentTo($user, TestNotification::class, fn ($notification) => in_array('mail', $notification->via($user), true));
    NotificationFacade::assertSentTo($user, TestNotification::class, fn ($notification) => in_array(WhatsAppChannel::class, $notification->via($user), true));
    expect(Activity::query()->where('event', 'notifications.test_sent')->exists())->toBeTrue();
});

it('delivers a phone notification through the plugin sender', function () {
    $user = signIn();
    addPhone($user);

    app(WhatsAppChannel::class)->send($user, new TestNotification([]));

    expect(SentMessages::last())->toMatchArray(['channel' => 'whatsapp', 'phone' => '+258843124580']);
});

it('sends the digest only to whoever is due, with what they have not read', function () {
    $user = signIn();
    $other = TestUser::query()->create(['name' => 'Outra', 'email' => 'outra@ted.co.mz']);

    Account::settings($user)->forceFill(['preferences' => ['timezone' => 'UTC'], 'notifications' => [
        'digest' => ['frequency' => 'daily', 'day' => 1, 'time' => '08:00'],
    ]])->save();
    Account::settings($other)->forceFill(['notifications' => ['digest' => ['frequency' => 'never']]])->save();

    foreach ([$user, $other] as $person) {
        $person->notifications()->create([
            'id' => (string) Str::uuid(),
            'type' => 'x',
            'data' => ['title' => 'Venda anulada'],
            'created_at' => now()->subHours(2),
        ]);
    }

    NotificationFacade::fake();

    // Before 08:00 nothing is due.
    Carbon::setTestNow(Carbon::parse(now()->format('Y-m-d').' 07:00:00', 'UTC'));
    $this->artisan('account:send-digests')->assertSuccessful();
    NotificationFacade::assertNothingSent();

    Carbon::setTestNow(Carbon::parse(now()->format('Y-m-d').' 08:30:00', 'UTC'));
    $user->notifications()->update(['created_at' => now()->subHour()]);
    $this->artisan('account:send-digests')->assertSuccessful();

    NotificationFacade::assertSentTo($user, Digest::class);
    NotificationFacade::assertNotSentTo($other, Digest::class);

    expect(Account::settings($user)->fresh()->notifications['digest']['last_sent_at'])->not->toBeNull();

    // Already sent for today's slot.
    NotificationFacade::fake();
    $this->artisan('account:send-digests')->assertSuccessful();
    NotificationFacade::assertNothingSent();

    Carbon::setTestNow();
});

it('sends a weekly digest only on the chosen weekday', function () {
    $user = signIn();

    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'x',
        'data' => ['title' => 'Aviso'],
        'created_at' => Carbon::parse('2026-12-02 06:00:00', 'UTC'),
    ]);

    Account::settings($user)->forceFill(['preferences' => ['timezone' => 'UTC'], 'notifications' => [
        'digest' => ['frequency' => 'weekly', 'day' => 1, 'time' => '08:00'],
    ]])->save();

    NotificationFacade::fake();

    // 2026-12-02 is a Wednesday.
    Carbon::setTestNow(Carbon::parse('2026-12-02 09:00:00', 'UTC'));
    $this->artisan('account:send-digests')->assertSuccessful();
    NotificationFacade::assertNothingSent();

    Carbon::setTestNow(Carbon::parse('2026-12-07 09:00:00', 'UTC'));
    $this->artisan('account:send-digests')->assertSuccessful();
    NotificationFacade::assertSentTo($user, Digest::class);

    Carbon::setTestNow();
});
