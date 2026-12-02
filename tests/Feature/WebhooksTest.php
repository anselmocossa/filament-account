<?php

use Filament\Account\Account;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Webhook;
use Filament\Account\Models\WebhookDelivery;
use Filament\Account\Pages\Webhooks;
use Filament\Account\Tests\Support\TestUser;
use Filament\Account\Webhooks\DeliverWebhook;
use Filament\Account\Webhooks\WebhookPaused;
use Filament\Account\Webhooks\WebhookSender;
use Filament\Account\Webhooks\WebhookUrl;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'account.webhooks.events' => [
            'Vendas' => ['sale.created' => 'Uma venda é criada', 'sale.paid' => 'Uma venda é paga'],
            'Stock' => ['stock.low' => 'O stock baixa'],
        ],
        'account.webhooks.header_prefix' => 'Store',
        'account.webhooks.pause_after' => 3,
        'account.webhooks.retries' => 5,
        'account.webhooks.source_ips' => ['203.0.113.10'],
    ]);
});

function makeWebhook(TestUser $user, array $attributes = []): Webhook
{
    return Webhook::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'url' => 'https://erp.example.com/hooks/store',
        'events' => null,
        'secret' => 'whsec_segredo-de-teste',
        ...$attributes,
    ]);
}

it('opens the page: empty state, then the list with its events and firewall', function () {
    $user = signIn();

    $this->get(Webhooks::getUrl())->assertOk()->assertSee('Nenhum webhook')->assertSee('sale.paid');

    makeWebhook($user, ['description' => 'ERP da contabilidade', 'events' => ['sale.paid']]);

    $this->get(Webhooks::getUrl())
        ->assertOk()
        ->assertSee('https://erp.example.com/hooks/store')
        ->assertSee('Activo')
        ->assertSee('ERP da contabilidade')
        ->assertSee('Store-Signature')
        ->assertSee('203.0.113.10');
});

it('adds a webhook with the chosen events and shows the secret', function () {
    $user = signIn();

    $component = Livewire::test(Webhooks::class)
        ->callAction('addWebhook', [
            'url' => 'https://erp.example.com/hooks/store',
            'description' => 'ERP',
            'scope' => 'pick',
            'events_0' => ['sale.paid'],
            'events_1' => ['stock.low'],
            'active' => true,
        ])
        ->assertActionMounted('newSecret');

    $webhook = Webhook::query()->sole();

    expect($webhook->events)->toBe(['sale.paid', 'stock.low'])
        ->and($webhook->secret)->toStartWith('whsec_')
        ->and($webhook->is_active)->toBeTrue()
        ->and($webhook->user_id)->toBe($user->getKey())
        ->and(Activity::query()->where('event', 'webhooks.created')->exists())->toBeTrue();
});

it('listens to every event when "all" is chosen', function () {
    signIn();

    Livewire::test(Webhooks::class)
        ->callAction('addWebhook', ['url' => 'https://erp.example.com/h', 'scope' => 'all', 'active' => true]);

    expect(Webhook::query()->sole()->events)->toBeNull();
});

it('refuses addresses that are not HTTPS or not public', function (string $url) {
    signIn();

    Livewire::test(Webhooks::class)
        ->callAction('addWebhook', ['url' => $url, 'scope' => 'all', 'active' => true])
        ->assertHasFormErrors(['url']);

    expect(Webhook::query()->count())->toBe(0);
})->with([
    'http' => 'http://erp.example.com/hooks',
    'private ip' => 'https://10.0.0.5/hooks',
    'no host' => 'https:///hooks',
    'other scheme' => 'ftp://erp.example.com/hooks',
]);

it('accepts http://localhost under tests and builds the request path', function () {
    expect(WebhookUrl::valid('http://localhost:8000/hook'))->toBeTrue()
        ->and(WebhookUrl::valid('https://erp.example.com/hook'))->toBeTrue()
        ->and(WebhookUrl::valid('http://erp.example.com/hook'))->toBeFalse();

    expect(WebhookUrl::path('https://erp.example.com/hooks/store?x=1'))->toBe('/hooks/store?x=1');
});

it('asks for at least one event when choosing them', function () {
    signIn();

    Livewire::test(Webhooks::class)
        ->callAction('addWebhook', ['url' => 'https://erp.example.com/h', 'scope' => 'pick', 'active' => true])
        ->assertHasFormErrors();

    expect(Webhook::query()->count())->toBe(0);
});

it('respects the limit of webhooks', function () {
    $user = signIn();
    config(['account.webhooks.limit' => 1]);
    makeWebhook($user);

    Livewire::test(Webhooks::class)
        ->callAction('addWebhook', ['url' => 'https://outro.example.com/h', 'scope' => 'all', 'active' => true]);

    expect(Webhook::query()->count())->toBe(1);
});

it('edits a webhook and keeps the secret', function () {
    $user = signIn();
    $webhook = makeWebhook($user);

    Livewire::test(Webhooks::class)
        ->mountAction('editWebhook', ['id' => $webhook->getKey()])
        ->setActionData(['url' => 'https://novo.example.com/h', 'scope' => 'pick', 'events_0' => ['sale.created']])
        ->callMountedAction();

    $webhook->refresh();

    expect($webhook->url)->toBe('https://novo.example.com/h')
        ->and($webhook->events)->toBe(['sale.created'])
        ->and($webhook->secret)->toBe('whsec_segredo-de-teste');
});

it('sends the event signed with the secret, in the headers of the app', function () {
    Http::fake(['erp.example.com/*' => Http::response('ok', 200)]);
    $user = signIn();
    makeWebhook($user, ['events' => ['sale.paid']]);

    expect(Account::dispatchWebhook('sale.paid', ['numero' => 'FR 2026/1842']))->toBe(1);

    Http::assertSent(function (Request $request): bool {
        $signature = $request->header('Store-Signature')[0] ?? '';
        preg_match('/^t=(\d+),v1=([0-9a-f]{64})$/', $signature, $parts);

        return $request->url() === 'https://erp.example.com/hooks/store'
            && $request->method() === 'POST'
            && ($request->header('Store-Event')[0] ?? null) === 'sale.paid'
            && filled($request->header('Store-Delivery')[0] ?? null)
            && $parts !== []
            && hash_equals(hash_hmac('sha256', $parts[1].'.'.$request->body(), 'whsec_segredo-de-teste'), $parts[2])
            && ($request->data()['data']['numero'] ?? null) === 'FR 2026/1842'
            && ($request->data()['event'] ?? null) === 'sale.paid';
    });

    $delivery = WebhookDelivery::query()->sole();
    $webhook = Webhook::query()->sole();

    expect($delivery->status)->toBe('delivered')
        ->and($delivery->attempts)->toBe(1)
        ->and($delivery->response_status)->toBe(200)
        ->and($delivery->duration_ms)->not->toBeNull()
        ->and($webhook->last_status)->toBe(200)
        ->and($webhook->last_delivery_at)->not->toBeNull()
        ->and($webhook->consecutive_failures)->toBe(0);
});

it('verifies a signature the way the docs say', function () {
    $body = '{"event":"sale.paid"}';
    $signature = WebhookSender::signature('segredo', 1764667915, $body);

    expect($signature)->toBe('t=1764667915,v1='.hash_hmac('sha256', '1764667915.'.$body, 'segredo'));
});

it('only reaches webhooks that listen, are active and whose owner may receive the event', function () {
    Http::fake();
    $user = signIn();
    $other = TestUser::query()->create(['name' => 'Outro', 'email' => 'o@ted.co.mz', 'password' => Hash::make('x')]);

    makeWebhook($user, ['events' => ['stock.low']]);
    makeWebhook($user, ['url' => 'https://pausado.example.com/h', 'is_active' => false]);
    makeWebhook($other, ['url' => 'https://outro.example.com/h']);

    expect(Account::dispatchWebhook('sale.paid', []))->toBe(1);

    config(['account.webhooks.can_receive' => fn ($person, string $event): bool => $person->is($user)]);

    expect(Account::dispatchWebhook('sale.paid', []))->toBe(0)
        ->and(Account::dispatchWebhook('sale.paid', [], $user))->toBe(0);

    makeWebhook($user, ['url' => 'https://tres.example.com/h']);

    expect(Account::dispatchWebhook('sale.paid', [], $user))->toBe(1)
        ->and(Account::dispatchWebhook('sale.paid', [], $other))->toBe(0);
});

it('retries a failed delivery, counts the failures and pauses the webhook at the limit', function () {
    Notification::fake();
    Http::fake(['erp.example.com/*' => Http::response('{"error": "Database unavailable"}', 500)]);
    $user = signIn();
    $webhook = makeWebhook($user);

    Account::dispatchWebhook('sale.paid', ['numero' => 1]);

    $webhook->refresh();
    $delivery = WebhookDelivery::query()->sole();

    expect($webhook->is_active)->toBeFalse()
        ->and($webhook->paused_reason)->toBe('failures')
        ->and($webhook->consecutive_failures)->toBe(3)
        ->and($webhook->last_status)->toBe(500)
        ->and($delivery->status)->toBe('failed')
        ->and($delivery->attempts)->toBe(3)
        ->and($delivery->response_status)->toBe(500)
        ->and($delivery->response_body)->toContain('Database unavailable')
        ->and($delivery->next_attempt_at)->toBeNull()
        ->and(Activity::query()->where('event', 'webhooks.paused_failures')->exists())->toBeTrue();

    Http::assertSentCount(3);
    Notification::assertSentTo($user, WebhookPaused::class);

    // a paused webhook receives nothing new
    expect(Account::dispatchWebhook('sale.paid', []))->toBe(0);
});

it('gives up after the retries when the failures do not reach the pause limit', function () {
    config(['account.webhooks.pause_after' => 50, 'account.webhooks.retries' => 4]);
    Http::fake(['erp.example.com/*' => Http::response('', 503)]);
    $user = signIn();
    $webhook = makeWebhook($user);

    Account::dispatchWebhook('sale.paid', []);

    $delivery = WebhookDelivery::query()->sole();

    expect($delivery->status)->toBe('failed')
        ->and($delivery->attempts)->toBe(4)
        ->and($webhook->fresh()->is_active)->toBeTrue()
        ->and($webhook->fresh()->consecutive_failures)->toBe(4);
});

it('schedules the next attempt with a growing wait while it still retries', function () {
    Queue::fake();
    Http::fake(['erp.example.com/*' => Http::response('', 500)]);
    $user = signIn();
    makeWebhook($user);

    Account::dispatchWebhook('sale.paid', []);

    Queue::assertPushed(DeliverWebhook::class, 1);

    (new DeliverWebhook(WebhookDelivery::query()->sole()->getKey()))->handle();

    $delivery = WebhookDelivery::query()->sole();

    expect($delivery->status)->toBe('pending')
        ->and($delivery->attempts)->toBe(1)
        ->and($delivery->next_attempt_at->isFuture())->toBeTrue();

    Queue::assertPushed(DeliverWebhook::class, 2);
});

it('resets the failures on success', function () {
    Http::fake(['erp.example.com/*' => Http::response('ok', 200)]);
    $user = signIn();
    $webhook = makeWebhook($user, ['consecutive_failures' => 2]);

    Account::dispatchWebhook('sale.paid', []);

    expect($webhook->fresh()->consecutive_failures)->toBe(0);
});

it('resumes a paused webhook', function () {
    $user = signIn();
    $webhook = makeWebhook($user, ['is_active' => false, 'paused_reason' => 'failures', 'consecutive_failures' => 15]);

    Livewire::test(Webhooks::class)->call('resumeWebhook', $webhook->getKey());

    $webhook->refresh();

    expect($webhook->is_active)->toBeTrue()
        ->and($webhook->paused_reason)->toBeNull()
        ->and($webhook->consecutive_failures)->toBe(0)
        ->and(Activity::query()->where('event', 'webhooks.resumed')->exists())->toBeTrue();
});

it('pauses by hand', function () {
    $user = signIn();
    $webhook = makeWebhook($user);

    Livewire::test(Webhooks::class)->call('pauseWebhook', $webhook->getKey());

    expect($webhook->fresh()->is_active)->toBeFalse()
        ->and($webhook->fresh()->paused_reason)->toBe('manual');
});

it('resends a failed delivery now', function () {
    Http::fake(['erp.example.com/*' => Http::sequence()->push('', 500)->push('ok', 200)]);
    config(['account.webhooks.pause_after' => 50, 'account.webhooks.retries' => 1]);
    $user = signIn();
    $webhook = makeWebhook($user);

    Account::dispatchWebhook('sale.paid', []);

    $delivery = WebhookDelivery::query()->sole();
    expect($delivery->status)->toBe('failed');

    Livewire::test(Webhooks::class)->call('resendDelivery', $delivery->uuid);

    $delivery->refresh();

    expect($delivery->status)->toBe('delivered')
        ->and($delivery->response_status)->toBe(200)
        ->and($delivery->attempts)->toBe(1);
});

it('does not resend the delivery of another person', function () {
    Http::fake();
    $other = TestUser::query()->create(['name' => 'Outro', 'email' => 'o@ted.co.mz', 'password' => Hash::make('x')]);
    $foreign = makeWebhook($other)->deliveries()->create(['event' => 'sale.paid', 'payload' => ['event' => 'sale.paid'], 'status' => 'failed']);

    signIn();

    try {
        Livewire::test(Webhooks::class)->call('resendDelivery', $foreign->uuid);
    } catch (Throwable) {
        // not theirs: nothing to find
    }

    Http::assertNothingSent();
    expect($foreign->fresh()->status)->toBe('failed');
});

it('sends a test event and does not count it as a failure', function () {
    Http::fake(['erp.example.com/*' => Http::response('', 500)]);
    $user = signIn();
    $webhook = makeWebhook($user);

    Livewire::test(Webhooks::class)->call('testWebhook', $webhook->getKey());

    $delivery = WebhookDelivery::query()->sole();

    expect($delivery->is_test)->toBeTrue()
        ->and($delivery->event)->toBe('webhook.test')
        ->and($delivery->status)->toBe('failed')
        ->and($webhook->fresh()->consecutive_failures)->toBe(0)
        ->and($webhook->fresh()->is_active)->toBeTrue();

    Http::assertSentCount(1);
});

it('tests the address from the dialog without saving it', function () {
    Http::fake(['novo.example.com/*' => Http::response('ok', 200)]);
    signIn();

    Livewire::test(Webhooks::class)
        ->mountAction('addWebhook')
        ->setActionData(['url' => 'https://novo.example.com/h', 'scope' => 'all', 'active' => true])
        ->callMountedAction(arguments: ['test' => true]);

    Http::assertSentCount(1);
    expect(Webhook::query()->count())->toBe(0);
});

it('asks for the password before deleting, viewing or regenerating the secret', function (string $action) {
    $user = signIn();
    $webhook = makeWebhook($user);

    Livewire::test(Webhooks::class)
        ->mountAction($action, ['id' => $webhook->getKey()])
        ->assertActionMounted('confirmIdentity');
})->with(['deleteWebhook', 'revealSecret', 'regenerateSecret']);

it('deletes a webhook with its deliveries', function () {
    Http::fake();
    $user = signIn();
    confirmIdentity();
    $webhook = makeWebhook($user);
    $webhook->deliveries()->create(['event' => 'sale.paid', 'payload' => ['event' => 'sale.paid']]);

    Livewire::test(Webhooks::class)
        ->mountAction('deleteWebhook', ['id' => $webhook->getKey()])
        ->callMountedAction();

    expect(Webhook::query()->count())->toBe(0)
        ->and(WebhookDelivery::query()->count())->toBe(0)
        ->and(Activity::query()->where('event', 'webhooks.deleted')->exists())->toBeTrue();
});

it('regenerates the secret and logs the viewing', function () {
    $user = signIn();
    confirmIdentity();
    $webhook = makeWebhook($user);

    Livewire::test(Webhooks::class)
        ->mountAction('revealSecret', ['id' => $webhook->getKey()])
        ->assertActionMounted('revealSecret');

    expect(Activity::query()->where('event', 'webhooks.secret_viewed')->exists())->toBeTrue();

    Livewire::test(Webhooks::class)
        ->mountAction('regenerateSecret', ['id' => $webhook->getKey()])
        ->callMountedAction()
        ->assertActionMounted('newSecret');

    expect($webhook->fresh()->secret)->not->toBe('whsec_segredo-de-teste')
        ->and($webhook->fresh()->secret)->toStartWith('whsec_');
});

it('never exposes the secret in clear in the database', function () {
    $user = signIn();
    $webhook = makeWebhook($user);

    expect(DB::table('account_webhooks')->where('id', $webhook->getKey())->value('secret'))
        ->not->toContain('segredo-de-teste');
});

it('lists the deliveries with the request and the response of the one opened', function () {
    Http::fake(['erp.example.com/*' => Http::response('{"error": "Database unavailable"}', 500)]);
    config(['account.webhooks.pause_after' => 50, 'account.webhooks.retries' => 1]);
    $user = signIn();
    $webhook = makeWebhook($user);

    Account::dispatchWebhook('sale.paid', ['numero' => 'FR 2026/1842']);

    $delivery = WebhookDelivery::query()->sole();

    $component = Livewire::test(Webhooks::class)
        ->mountAction('deliveries', ['id' => $webhook->getKey()])
        ->call('toggleDelivery', $delivery->uuid);

    $page = $component->instance();
    $html = view('filament-account::pages.partials.webhooks-deliveries', [...$page->deliveriesData($webhook->getKey()), 'page' => $page])->render();

    expect($html)->toContain('sale.paid')
        ->toContain('POST /hooks/store')
        ->toContain('Store-Event: sale.paid')
        ->toContain('Store-Signature: t=')
        ->toContain('500 Internal Server Error')
        ->toContain('Database unavailable')
        ->toContain('FR 2026/1842')
        ->toContain('Reenviar agora');

    $page->setDeliveryFilter('failed');
    $html = view('filament-account::pages.partials.webhooks-deliveries', [...$page->deliveriesData($webhook->getKey()), 'page' => $page])->render();

    expect($html)->toContain('sale.paid');
});

it('shows the empty state of the deliveries', function () {
    $user = signIn();
    $webhook = makeWebhook($user);

    $page = Livewire::test(Webhooks::class)->instance();
    $html = view('filament-account::pages.partials.webhooks-deliveries', [...$page->deliveriesData($webhook->getKey()), 'page' => $page])->render();

    expect($html)->toContain('Ainda sem entregas');
});

it('shows the figures of the last 24 hours', function () {
    $user = signIn();
    $webhook = makeWebhook($user);

    foreach ([200, 200, 500] as $status) {
        $webhook->deliveries()->create([
            'event' => 'sale.paid',
            'payload' => ['event' => 'sale.paid'],
            'status' => $status === 200 ? 'delivered' : 'failed',
            'response_status' => $status,
            'duration_ms' => 300,
        ]);
    }

    $webhook->deliveries()->create(['event' => 'old', 'payload' => [], 'status' => 'failed', 'duration_ms' => 9000])
        ->forceFill(['created_at' => now()->subDays(2)])->save();

    $stats = Livewire::test(Webhooks::class)->instance()->stats();

    expect($stats)->toBe(['total' => 3, 'success' => 66.7, 'failed' => 1, 'average' => 300]);
});

it('renders the secret dialog', function () {
    $html = view('filament-account::pages.partials.webhooks-secret', ['secret' => 'whsec_abc'])->render();

    expect($html)->toContain('whsec_abc');
});

it('refuses a host that resolves to a private address', function () {
    expect(WebhookUrl::publicAddress('https://10.0.0.5/hook'))->toBeNull()
        ->and(WebhookUrl::publicAddress('https://169.254.169.254/latest'))->toBeNull()
        ->and(WebhookUrl::publicAddress('https://localhost/hook'))->toBeNull()
        ->and(WebhookUrl::publicAddress('https://8.8.8.8/hook'))->toBe('8.8.8.8');
});
