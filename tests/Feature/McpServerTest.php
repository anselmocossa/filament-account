<?php

use Filament\Account\Account;
use Filament\Account\Mcp\McpAuthorization;
use Filament\Account\Models\Activity;
use Filament\Account\Pages\McpServer;
use Filament\Facades\Filament;
use Livewire\Livewire;

function fakeAuthorizations(?array &$revoked = null): void
{
    config([
        'account.mcp.tools' => fn ($user) => ['read' => 52, 'write' => 27, 'role' => 'Gestora'],
        'account.mcp.authorizations' => fn ($user) => [
            new McpAuthorization('tok-1', 'Claude', 'claude', ['read', 'write'], now()->subDays(20), now()->subHours(2), 214),
            new McpAuthorization('tok-2', 'Cursor', 'cursor', ['read'], now()->subDays(4), null, null),
        ],
        'account.mcp.revoke' => function ($user, $id) use (&$revoked) {
            $revoked[] = [$user->getKey(), $id];
        },
    ]);
}

it('is off unless the application turns it on', function () {
    signIn();
    Filament::getPanel('admin')->getPlugin('account')->mcp(false);

    $this->get(McpServer::getUrl())->assertForbidden();
});

it('shows the address, the assistants to connect and the status', function () {
    signIn();

    $this->get(McpServer::getUrl())
        ->assertOk()
        ->assertSee('https://lojademo.store.co.mz/mcp')
        ->assertSee('Ligado')
        ->assertSee('Claude')
        ->assertSee('ChatGPT')
        ->assertSee('Gemini CLI');

    expect(Livewire::test(McpServer::class)->instance()->clients()['codex']['copy'])
        ->toBe('codex mcp add loja-demo --url https://lojademo.store.co.mz/mcp');
});

it('shows the empty states when the application gave no Closures', function () {
    signIn();

    Livewire::test(McpServer::class)
        ->assertSee('Nenhum assistente ligado')
        ->assertSee('Ainda sem pedidos.')
        ->assertSee('A aplicação não indicou as ferramentas disponíveis');
});

it('survives a Closure that throws', function () {
    signIn();
    config(['account.mcp.authorizations' => fn () => throw new RuntimeException('boom')]);

    Livewire::test(McpServer::class)->assertOk()->assertSee('Nenhum assistente ligado');
});

it('lists tools, authorized assistants and the latest requests', function () {
    $user = signIn();
    fakeAuthorizations();
    Account::log($user, 'mcp.request', ['tool' => 'resumo-do-dia']);

    Livewire::test(McpServer::class)
        ->assertSee('52')
        ->assertSee('27')
        ->assertSee('Gestora')
        ->assertSee('Autorizado a')
        ->assertSee('214 pedidos este mês')
        ->assertSee('ainda sem pedidos')
        ->assertSee('resumo-do-dia')
        ->assertDontSee('Nenhum assistente ligado');
});

it('opens the steps of an assistant and the by-hand dialog', function () {
    signIn();

    Livewire::test(McpServer::class)
        ->mountAction('connect', ['client' => 'cursor'])
        ->assertMountedActionModalSee('Adicionar o Cursor')
        ->assertMountedActionModalSee('cursor://anysphere.cursor-deeplink/mcp/install', escape: false)
        ->assertMountedActionModalSee('mcpServers')
        ->unmountAction()
        ->mountAction('manual')
        ->assertMountedActionModalSee('Ligar um cliente à mão')
        ->assertMountedActionModalSee('Claude Desktop')
        ->assertMountedActionModalSee('Authorization: Bearer');
});

it('asks for the password before revoking', function () {
    signIn();
    $revoked = [];
    fakeAuthorizations($revoked);

    Livewire::test(McpServer::class)
        ->mountAction('revoke', ['id' => 'tok-1'])
        ->assertSet('mountedActions.0.name', 'confirmIdentity')
        ->assertMountedActionModalSee('Confirme que é você');

    expect($revoked)->toBeEmpty();
});

it('revokes an assistant and logs it', function () {
    $user = signIn();
    $revoked = [];
    fakeAuthorizations($revoked);
    confirmIdentity();

    Livewire::test(McpServer::class)
        ->callAction('revoke', arguments: ['id' => 'tok-1'])
        ->assertNotified(__('filament-account::mcp.authorized.revoked'));

    expect($revoked)->toBe([[$user->getKey(), 'tok-1']])
        ->and(Activity::query()->where('event', 'mcp.revoked')->sole()->description())->toBe('Revogou o acesso do Claude ao servidor MCP');
});

it('never revokes an assistant that is not in the person\'s list', function () {
    signIn();
    $revoked = [];
    fakeAuthorizations($revoked);
    confirmIdentity();

    Livewire::test(McpServer::class)
        ->callAction('revoke', arguments: ['id' => 'tok-999'])
        ->assertNotified(__('filament-account::mcp.authorized.revoke_failed'));

    expect($revoked)->toBeEmpty();
});
