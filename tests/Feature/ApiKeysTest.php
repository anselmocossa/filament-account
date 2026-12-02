<?php

use Filament\Account\ApiKeys\ApiKeyManager;
use Filament\Account\ApiKeys\KeyExpiring;
use Filament\Account\Models\Activity;
use Filament\Account\Models\ApiKey;
use Filament\Account\Pages\ApiKeys;
use Filament\Account\Tests\Support\TestUser;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\PersonalAccessToken;
use Livewire\Livewire;

beforeEach(function () {
    config([
        'account.api_keys.resources' => [
            'products' => ['label' => 'Produtos', 'description' => 'catálogo, preços'],
            'sales' => ['label' => 'Vendas', 'description' => 'vendas, recibos'],
            'reports' => ['label' => 'Relatórios', 'description' => 'relatórios'],
        ],
        'account.api_keys.prefix' => 'ld_',
        'account.api_keys.base_url' => 'https://lojademo.store.co.mz/api/v1',
        'account.api_keys.max_permissions' => fn () => ['products' => 'read', 'sales' => 'write', 'reports' => 'read'],
    ]);
});

function makeKey(TestUser $user, array $permissions = ['sales' => 'read'], array $ips = [], ?DateTimeInterface $expires = null): array
{
    return ApiKeyManager::create($user, 'Power BI', $expires ? Carbon::instance($expires) : now()->addDays(90), $permissions, $ips);
}

it('opens the page and shows the empty state', function () {
    signIn();

    $this->get(ApiKeys::getUrl())->assertOk()->assertSee('Ainda não tem chaves');
});

it('lists the keys with hint, permissions and expiry', function () {
    $user = signIn();
    [$key] = makeKey($user, ['sales' => 'write', 'reports' => 'read']);

    $this->get(ApiKeys::getUrl())
        ->assertOk()
        ->assertSee('Power BI')
        ->assertSee('ld_••••'.$key->hint)
        ->assertSee('Ler e escrever')
        ->assertSee('Vendas')
        ->assertSee('1 de 10 chaves', false);
});

it('creates a key with the permissions the role allows and shows it once', function () {
    $user = signIn();
    confirmIdentity();

    $component = Livewire::test(ApiKeys::class)
        ->callAction('createKey', [
            'name' => 'Relatórios Power BI',
            'validity' => '30',
            'permissions' => ['products' => 'read', 'sales' => 'write', 'reports' => 'none'],
            'ips' => '102.165.4.20, 41.220.0.0/16',
        ])
        ->assertActionMounted('showKey');

    $key = ApiKey::query()->sole();
    $token = PersonalAccessToken::query()->sole();

    expect($key->permissions)->toBe(['products' => 'read', 'sales' => 'write'])
        ->and($key->allowed_ips)->toBe(['102.165.4.20', '41.220.0.0/16'])
        ->and($token->name)->toBe('Relatórios Power BI')
        ->and($token->abilities)->toBe(['products:read', 'sales:read', 'sales:write'])
        ->and($token->expires_at->isSameDay(now()->addDays(30)))->toBeTrue()
        ->and($key->hint)->toHaveLength(4)
        ->and(Activity::query()->where('event', 'api_keys.created')->exists())->toBeTrue();

    $shown = $component->instance()->mountedActions[0]['arguments'];

    expect($shown['plain'])->toStartWith('ld_')
        ->and($shown['plain'])->toEndWith($key->hint)
        ->and($shown['permissions'])->toBe('Produtos (ler), Vendas (ler e escrever)');
});

it('refuses a permission above the role', function () {
    signIn();
    confirmIdentity();

    Livewire::test(ApiKeys::class)
        ->callAction('createKey', [
            'name' => 'Demais',
            'validity' => '30',
            'permissions' => ['products' => 'write', 'sales' => 'read', 'reports' => 'none'],
        ])
        ->assertHasFormErrors();

    expect(ApiKey::query()->count())->toBe(0);
});

it('clamps what the role does not allow, even when the form is bypassed', function () {
    $user = signIn();

    [$key] = ApiKeyManager::create($user, 'Directa', now()->addDay(), ['products' => 'write', 'sales' => 'read']);

    expect($key->permissions)->toBe(['products' => 'read', 'sales' => 'read']);
});

it('asks for at least one permission and for valid IPs', function () {
    signIn();
    confirmIdentity();

    Livewire::test(ApiKeys::class)
        ->callAction('createKey', [
            'name' => 'Vazia',
            'validity' => '30',
            'permissions' => ['products' => 'none', 'sales' => 'none', 'reports' => 'none'],
        ])
        ->assertHasFormErrors();

    Livewire::test(ApiKeys::class)
        ->callAction('createKey', [
            'name' => 'IP mau',
            'validity' => '30',
            'permissions' => ['sales' => 'read'],
            'ips' => 'não-é-ip, 10.0.0.0/99',
        ])
        ->assertHasFormErrors(['ips']);

    expect(ApiKey::query()->count())->toBe(0);
});

it('asks for the password before creating a key', function () {
    signIn();

    Livewire::test(ApiKeys::class)
        ->mountAction('createKey')
        ->assertActionMounted('confirmIdentity');
});

it('respects the limit of keys', function () {
    $user = signIn();
    confirmIdentity();
    config(['account.api_keys.limit' => 1]);
    makeKey($user);

    Livewire::test(ApiKeys::class)
        ->callAction('createKey', ['name' => 'Segunda', 'validity' => '30', 'permissions' => ['sales' => 'read']]);

    expect(ApiKey::query()->count())->toBe(1);
});

it('revokes one key and all of them', function () {
    $user = signIn();
    confirmIdentity();
    [$first] = makeKey($user);
    makeKey($user);

    Livewire::test(ApiKeys::class)
        ->mountAction('revokeKey', ['key' => $first->getKey()])
        ->callMountedAction();

    expect(ApiKey::query()->count())->toBe(1)
        ->and(PersonalAccessToken::query()->count())->toBe(1)
        ->and(Activity::query()->where('event', 'api_keys.revoked')->exists())->toBeTrue();

    Livewire::test(ApiKeys::class)->callAction('revokeAllKeys');

    expect(ApiKey::query()->count())->toBe(0)
        ->and(PersonalAccessToken::query()->count())->toBe(0);
});

it('never touches the keys of another person', function () {
    $other = TestUser::query()->create(['name' => 'Outro', 'email' => 'outro@ted.co.mz', 'password' => Hash::make('x')]);
    [$foreign] = makeKey($other);

    signIn();
    confirmIdentity();

    try {
        Livewire::test(ApiKeys::class)
            ->mountAction('revokeKey', ['key' => $foreign->getKey()])
            ->callMountedAction();
    } catch (Throwable) {
        // the key is not theirs: nothing to find
    }

    expect(ApiKey::query()->count())->toBe(1);
});

it('renews a key from today and clears its warning', function () {
    $user = signIn();
    confirmIdentity();
    [$key] = makeKey($user, expires: now()->addDays(5));
    $key->forceFill(['expiry_warned_at' => now()])->save();

    Livewire::test(ApiKeys::class)
        ->mountAction('renewKey', ['key' => $key->getKey()])
        ->callMountedAction();

    expect($key->fresh()->expiry_warned_at)->toBeNull()
        ->and($key->token->fresh()->expires_at->isSameDay(now()->addDays(90)))->toBeTrue();
});

function apiRoute(): void
{
    config(['auth.guards.sanctum' => ['driver' => 'sanctum', 'provider' => null]]);
    Route::middleware('auth:sanctum')->get('/_api/ping', fn () => response()->json(['ok' => true]));
}

it('refuses a request from an IP outside the list and records the last IP of the others', function () {
    $user = TestUser::query()->create(['name' => 'Célia', 'email' => 'c@ted.co.mz', 'password' => Hash::make('x')]);
    [$key, $plain] = makeKey($user, ['sales' => 'read'], ['102.165.4.20', '41.220.0.0/16']);
    apiRoute();

    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
        ->withToken($plain)
        ->getJson('/_api/ping')
        ->assertUnauthorized();

    expect($key->fresh()->last_used_ip)->toBeNull();

    $this->withServerVariables(['REMOTE_ADDR' => '41.220.7.9'])
        ->withToken($plain)
        ->getJson('/_api/ping')
        ->assertOk();

    expect($key->fresh()->last_used_ip)->toBe('41.220.7.9');

    $this->withServerVariables(['REMOTE_ADDR' => '102.165.4.20'])
        ->withToken($plain)
        ->getJson('/_api/ping')
        ->assertOk();
});

it('lets a key without a list, and a token the app made itself, in from anywhere', function () {
    $user = TestUser::query()->create(['name' => 'Célia', 'email' => 'c@ted.co.mz', 'password' => Hash::make('x')]);
    [, $plain] = makeKey($user);
    $own = $user->createToken('feito pela app')->plainTextToken;
    apiRoute();

    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->withToken($plain)->getJson('/_api/ping')->assertOk();
    $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->withToken($own)->getJson('/_api/ping')->assertOk();
});

it('warns once about keys that expire soon and revokes the unused ones', function () {
    Notification::fake();
    $user = signIn();

    [$soon] = makeKey($user, expires: now()->addDays(5));
    [$later] = makeKey($user, expires: now()->addDays(60));
    [$idle] = makeKey($user, expires: now()->addDays(300));
    [$old] = makeKey($user, expires: now()->addDays(300));

    $idle->token->forceFill(['last_used_at' => now()->subDays(100)])->save();
    $old->token->forceFill(['created_at' => now()->subDays(100)])->save();

    $this->artisan('account:warn-expiring-keys')->assertSuccessful();

    Notification::assertSentToTimes($user, KeyExpiring::class, 1);

    expect($soon->fresh()->expiry_warned_at)->not->toBeNull()
        ->and($later->fresh()->expiry_warned_at)->toBeNull()
        ->and(ApiKey::query()->whereKey([$idle->getKey(), $old->getKey()])->count())->toBe(0)
        ->and(ApiKey::query()->count())->toBe(2)
        ->and(Activity::query()->where('event', 'api_keys.revoked_unused')->count())->toBe(2);

    $this->artisan('account:warn-expiring-keys')->assertSuccessful();

    Notification::assertSentToTimes($user, KeyExpiring::class, 1);
});

it('hides the page from a person whose user cannot make tokens', function () {
    expect(ApiKeyManager::available(null))->toBeFalse();
});

it('renders the dialog that shows the key once', function () {
    $html = view('filament-account::pages.partials.api-keys-created', [
        'plain' => 'ld_a8f3c19e7b2d4f0a96e1c5b7d3e89c07',
        'name' => 'Power BI',
        'validity' => '02/03/2027',
        'permissions' => 'Vendas (ler)',
    ])->render();

    expect($html)->toContain('ld_a8f3c19e7b2d4f0a96e1c5b7d3e89c07')
        ->toContain('Power BI')
        ->toContain('Vendas (ler)')
        ->toContain('Copiar');
});

it('shows the API usage card only with a base address and the curl example', function () {
    $user = signIn();
    makeKey($user);

    $this->get(ApiKeys::getUrl())
        ->assertOk()
        ->assertSee('Usar a API')
        ->assertSee('https://lojademo.store.co.mz/api/v1/products', false);

    config(['account.api_keys.base_url' => null]);

    $this->get(ApiKeys::getUrl())->assertOk()->assertDontSee('Usar a API');
});
