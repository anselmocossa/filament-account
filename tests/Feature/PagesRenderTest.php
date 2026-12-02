<?php

use Filament\Account\AccountPlugin;
use Filament\Account\ApiKeys\ApiKeyManager;
use Filament\Account\Pages\AccountCluster;
use Filament\Account\Pages\ApiKeys;
use Filament\Account\Pages\McpServer;
use Filament\Account\Pages\Profile;

it('opens every account page for a signed-in person', function (string $key, string $page) {
    signIn();

    $this->get($page::getUrl())->assertOk();
})->with(collect(AccountPlugin::PAGES)->map(fn (string $page, string $key) => [$key, $page])->all());

it('sends the cluster to the profile', function () {
    signIn();

    $this->get(AccountCluster::getUrl())->assertRedirect(Profile::getUrl());
});

it('asks a guest to sign in', function () {
    $this->get(Profile::getUrl())->assertRedirect();
});

it('leaves no Blade directive unparsed inside component attributes', function (string $view, array $data) {
    $html = view($view, $data)->render();

    expect($html)->not->toContain('@js(')
        ->and($html)->toContain('navigator.clipboard.writeText(');
})->with([
    'api key created' => ['filament-account::pages.partials.api-keys-created', ['plain' => "ld_it's", 'name' => 'Power BI', 'validity' => '02/03/2027', 'permissions' => 'Vendas (ler)']],
    'webhook secret' => ['filament-account::pages.partials.webhooks-secret', ['secret' => 'whsec_abc']],
    'mcp code' => ['filament-account::pages.partials.mcp-code', ['code' => "{\n  \"url\": \"x\"\n}"]],
]);

it('renders the API keys and MCP pages without unparsed directives', function () {
    $user = signIn();
    config(['account.api_keys.base_url' => 'https://lojademo.store.co.mz/api', 'account.mcp.url' => 'https://lojademo.store.co.mz/mcp']);
    ApiKeyManager::create($user, 'Power BI', now()->addDays(90), []);

    $this->get(ApiKeys::getUrl())->assertOk()->assertDontSee('@js(', false);
    $this->get(McpServer::getUrl())->assertOk()->assertDontSee('@js(', false);
});
