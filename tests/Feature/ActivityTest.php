<?php

use Filament\Account\Models\Activity;
use Filament\Account\Models\Device;
use Filament\Account\Pages\Activity as ActivityPage;
use Filament\Account\Pages\Security;
use Filament\Account\Tests\Support\TestUser;
use Livewire\Livewire;

/**
 * signIn() fires a Login event, which logs a line: start from an empty log.
 */
function signInClean(): TestUser
{
    $user = signIn();
    Activity::query()->delete();

    return $user;
}

function lineFor($user, string $event, array $attributes = []): Activity
{
    return Activity::query()->create($attributes + [
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'category' => explode('.', $event)[0],
        'event' => $event,
        'ip_address' => '41.220.140.18',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 Chrome/131.0 Safari/537.36',
        'location' => 'Maputo',
        'created_at' => now(),
    ]);
}

it('shows only the activity of the signed-in person', function () {
    $user = signInClean();
    $other = TestUser::query()->create(['name' => 'Outra', 'email' => 'outra@ted.co.mz', 'password' => 'x']);

    lineFor($user, 'access.signed_in');
    lineFor($other, 'access.failed', ['location' => 'Nampula', 'ip_address' => '41.220.201.7']);

    Livewire::test(ActivityPage::class)
        ->assertSee('Entrou')
        ->assertSee('Chrome no macOS')
        ->assertSee('41.220.140.18')
        ->assertDontSee('Entrada falhada')
        ->assertDontSee('41.220.201.7');
});

it('hides lines older than the retention window', function () {
    $user = signInClean();
    lineFor($user, 'access.signed_in', ['created_at' => now()->subDays(91)]);

    Livewire::test(ActivityPage::class)->set('period', 'all')->assertSee('Nada neste período');
});

it('filters by type, period and search', function () {
    $user = signInClean();
    lineFor($user, 'access.signed_in');
    lineFor($user, 'access.failed', ['location' => 'Nampula', 'is_suspicious' => true]);
    lineFor($user, 'access.signed_in', ['created_at' => now()->subDays(10), 'location' => 'Beira']);
    lineFor($user, 'mcp.request', ['properties' => ['tool' => 'resumo-do-dia'], 'category' => 'mcp']);

    $page = Livewire::test(ActivityPage::class);

    expect($page->instance()->activities()->total())->toBe(4);

    $page->set('category', 'mcp');
    expect($page->instance()->activities()->total())->toBe(1);

    $page->set('category', '')->set('period', 'today');
    expect($page->instance()->activities()->total())->toBe(3);

    $page->set('period', '30')->set('search', 'nampula');
    expect($page->instance()->activities()->total())->toBe(1);

    $page->set('search', 'resumo-do');
    expect($page->instance()->activities()->total())->toBe(1);

    // The text of the event is translated, so it is searched too.
    $page->set('search', 'falhada');
    expect($page->instance()->activities()->total())->toBe(1);

    $page->set('search', '41.220')->assertSee('41.220.140.18');
});

it('says so when nothing matches and clears the filters', function () {
    $user = signInClean();
    lineFor($user, 'access.signed_in');

    Livewire::test(ActivityPage::class)
        ->set('search', 'inexistente')
        ->assertSee('Nada neste período')
        ->assertSee('Limpar filtros')
        ->call('clearFilters')
        ->assertSet('search', '')
        ->assertSee('Entrou');
});

it('paginates', function () {
    $user = signInClean();
    config(['account.activity.per_page' => 2]);
    foreach (range(1, 5) as $i) {
        lineFor($user, 'access.signed_in', ['created_at' => now()->subMinutes($i)]);
    }

    Livewire::test(ActivityPage::class)
        ->assertSee('A mostrar 2 de 5')
        ->call('nextPage')
        ->assertSee('A mostrar 2 de 5');
});

it('exports the filtered log as CSV', function () {
    $user = signInClean();
    lineFor($user, 'access.signed_in');
    lineFor($user, 'mcp.request', ['properties' => ['tool' => 'resumo'], 'category' => 'mcp', 'location' => '=1+1']);

    $response = Livewire::test(ActivityPage::class)
        ->set('category', 'mcp')
        ->callAction('export')
        ->assertFileDownloaded();

    $csv = $response->effects['download']['content'] ?? null;
    $csv = $csv !== null ? base64_decode($csv) : '';

    expect($csv)->toContain("'=1+1")->not->toContain('Entrou');
});

it('marks a suspicious line as reviewed with "it was me"', function () {
    $user = signInClean();
    $line = lineFor($user, 'access.failed', ['is_suspicious' => true]);

    Livewire::test(ActivityPage::class)
        ->assertSee('Fui eu')
        ->assertSee('Não fui eu')
        ->callAction('itWasMe', arguments: ['activity' => $line->id]);

    expect($line->fresh()->review)->toBe('me');

    Livewire::test(ActivityPage::class)->assertDontSee('Não fui eu')->assertSee('Foi você');
});

it('ends the sessions with "it was not me"', function () {
    $user = signInClean();
    $line = lineFor($user, 'access.failed', ['is_suspicious' => true]);
    $device = Device::query()->create([
        'user_type' => $user->getMorphClass(),
        'user_id' => $user->getKey(),
        'session_id' => 'another-session',
        'last_active_at' => now(),
    ]);

    Livewire::test(ActivityPage::class)
        ->mountAction('itWasNotMe', ['activity' => $line->id])
        ->assertMountedActionModalSee('Não foi você?')
        ->callMountedAction();

    expect($line->fresh()->review)->toBe('not_me')
        ->and($device->fresh()->ended_at)->not->toBeNull()
        ->and(Activity::query()->where('event', 'security.reported_not_me')->exists())->toBeTrue();
});

it('cannot review the line of someone else', function () {
    $user = signInClean();
    $other = TestUser::query()->create(['name' => 'Outra', 'email' => 'outra@ted.co.mz', 'password' => 'x']);
    $line = lineFor($other, 'access.failed', ['is_suspicious' => true]);

    try {
        Livewire::test(ActivityPage::class)->callAction('itWasMe', arguments: ['activity' => $line->id]);
    } catch (Throwable) {
        // The line is not in the person's log: the action fails before reviewing it.
    }

    expect($line->fresh()->review)->toBeNull();
});

it('counts the last 24 hours and the places of the last 30 days', function () {
    $user = signInClean();
    foreach (range(1, 4) as $i) {
        lineFor($user, 'access.signed_in', ['location' => $i === 4 ? 'Beira' : 'Maputo']);
    }
    lineFor($user, 'access.signed_in', ['location' => 'Nampula', 'created_at' => now()->subDays(3)]);
    lineFor($user, 'access.signed_in', ['location' => 'Tete', 'created_at' => now()->subDays(4)]);
    lineFor($user, 'access.signed_in', ['location' => 'Lichinga', 'created_at' => now()->subDays(5)]);
    lineFor($user, 'access.signed_in', ['location' => null, 'created_at' => now()->subDays(5)]);
    lineFor($user, 'access.failed', ['is_suspicious' => true]);
    lineFor($user, 'profile.updated');

    $page = Livewire::test(ActivityPage::class)->instance();

    expect($page->lastDay())->toMatchArray(['sign_ins' => 4, 'failed' => 1, 'changes' => 1, 'api' => null])
        ->and($page->places())->toBe([
            ['label' => 'Maputo', 'count' => 3],
            ['label' => 'Beira', 'count' => 1],
            ['label' => 'Nampula', 'count' => 1],
            ['label' => 'Outros locais', 'count' => 2],
            ['label' => 'Sem localização', 'count' => 1],
        ]);
});

it('links to the devices in Security', function () {
    signInClean();

    $this->get(ActivityPage::getUrl())
        ->assertOk()
        ->assertSee('Ver os aparelhos')
        ->assertSee(Security::getUrl());
});
