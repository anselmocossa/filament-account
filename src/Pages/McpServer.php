<?php

namespace Filament\Account\Pages;

use Closure;
use Filament\Account\Account;
use Filament\Account\Mcp\McpAuthorization;
use Filament\Account\Mcp\McpClients;
use Filament\Account\Models\Activity as ActivityModel;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Throwable;

class McpServer extends AccountPage
{
    protected static string $key = 'mcp';

    protected static string $group = 'developers';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCommandLine;

    protected static ?int $navigationSort = 7;

    protected string $view = 'filament-account::pages.mcp';

    protected function identityActions(): array
    {
        return ['revoke'];
    }

    public function url(): ?string
    {
        $url = Account::option('mcp.url');

        return filled($url) ? (string) $url : null;
    }

    public function serverName(): string
    {
        return (string) (Account::option('mcp.name') ?: Account::brand());
    }

    public function docsUrl(): ?string
    {
        $url = Account::option('mcp.docs_url');

        return filled($url) ? (string) $url : null;
    }

    /**
     * @return array{read: int, write: int, role: ?string}|null null when the application did not say
     */
    public function tools(): ?array
    {
        $tools = $this->callback('mcp.tools');

        if (! is_array($tools)) {
            return null;
        }

        return [
            'read' => (int) ($tools['read'] ?? 0),
            'write' => (int) ($tools['write'] ?? 0),
            'role' => filled($tools['role'] ?? null) ? (string) $tools['role'] : null,
        ];
    }

    /**
     * @return Collection<int, McpAuthorization>
     */
    public function authorizations(): Collection
    {
        $list = $this->callback('mcp.authorizations');

        return collect(is_iterable($list) ? $list : [])
            ->filter(fn (mixed $item): bool => $item instanceof McpAuthorization)
            ->values();
    }

    /**
     * The last lines of the person's activity about the MCP server.
     *
     * @return Collection<int, ActivityModel>
     */
    public function recentRequests(): Collection
    {
        $user = $this->user();

        return ActivityModel::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('category', 'mcp')
            ->latest('created_at')
            ->latest('id')
            ->limit(4)
            ->get();
    }

    /**
     * Cards of the "connect an assistant" grid.
     *
     * @return array<string, array<string, mixed>>
     */
    public function clients(): array
    {
        $url = $this->url();

        return collect(McpClients::all())
            ->map(fn (array $client, string $key): array => $client + [
                'name' => __("filament-account::mcp.clients.{$key}.name"),
                'hint' => __("filament-account::mcp.clients.{$key}.hint"),
                'copy' => $client['action'] === 'copy' && $url !== null
                    ? McpClients::config($key, $url, $this->serverName())['code']
                    : null,
            ])
            ->all();
    }

    /**
     * One assistant's steps and configuration, for its dialog.
     *
     * @return array<string, mixed>
     */
    public function clientDetails(string $client): array
    {
        abort_unless(array_key_exists($client, McpClients::all()), 404);

        $url = (string) $this->url();
        $name = $this->serverName();
        $slug = McpClients::slug($name);
        $steps = collect((array) trans("filament-account::mcp.clients.{$client}.steps"))
            ->map(fn (string $step): string => str_replace([':name', ':slug'], [$name, $slug], $step))
            ->all();

        return McpClients::config($client, $url, $name) + [
            'name' => __("filament-account::mcp.clients.{$client}.name"),
            'steps' => $steps,
        ];
    }

    /**
     * "Add Claude": the steps and the block to paste.
     */
    public function connectAction(): Action
    {
        return Action::make('connect')
            ->modalWidth(Width::Large)
            ->modalHeading(fn (array $arguments): string => __('filament-account::mcp.connect.heading_for', [
                'client' => __('filament-account::mcp.clients.'.($arguments['client'] ?? 'claude').'.name'),
            ]))
            ->modalDescription(__('filament-account::mcp.connect.oauth_note'))
            ->modalIcon(Heroicon::OutlinedCommandLine)
            ->modalContent(fn (array $arguments) => view('filament-account::pages.partials.mcp-connect', [
                'details' => $this->clientDetails((string) ($arguments['client'] ?? 'claude')),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('filament-account::mcp.manual.done'))
            ->visible(fn (): bool => $this->url() !== null);
    }

    /**
     * "Set up by hand": the file of each client.
     */
    public function manualAction(): Action
    {
        return Action::make('manual')
            ->label(__('filament-account::mcp.connect.manual'))
            ->icon(Heroicon::OutlinedCodeBracket)
            ->color('gray')
            ->modalWidth(Width::Large)
            ->modalHeading(__('filament-account::mcp.manual.heading'))
            ->modalDescription(__('filament-account::mcp.manual.description'))
            ->modalIcon(Heroicon::OutlinedCodeBracket)
            ->modalContent(fn () => view('filament-account::pages.partials.mcp-manual', [
                'files' => McpClients::manual((string) $this->url(), $this->serverName()),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('filament-account::mcp.manual.done'))
            ->visible(fn (): bool => $this->url() !== null);
    }

    public function revokeAction(): Action
    {
        return Action::make('revoke')
            ->label(__('filament-account::mcp.authorized.revoke'))
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(fn (array $arguments): string => __('filament-account::mcp.authorized.revoke_heading', [
                'name' => $this->find($arguments['id'] ?? null)?->name ?? '',
            ]))
            ->modalDescription(__('filament-account::mcp.authorized.revoke_description'))
            ->modalSubmitActionLabel(__('filament-account::mcp.authorized.revoke'))
            ->action(function (array $arguments): void {
                $user = $this->user();
                $revoke = Account::option('mcp.revoke');
                $authorization = $this->find($arguments['id'] ?? null);

                // Only an assistant this person was shown can be revoked.
                if ($authorization === null || ! $revoke instanceof Closure) {
                    Notification::make()->title(__('filament-account::mcp.authorized.revoke_failed'))->danger()->send();

                    return;
                }

                $revoke($user, $authorization->id);
                Account::log($user, 'mcp.revoked', ['name' => $authorization->name]);

                Notification::make()->title(__('filament-account::mcp.authorized.revoked'))->success()->send();
            });
    }

    protected function find(mixed $id): ?McpAuthorization
    {
        return $this->authorizations()->first(fn (McpAuthorization $item): bool => (string) $item->id === (string) $id);
    }

    /**
     * Runs one of the application's Closures; a failure is reported and reads as "nothing".
     */
    protected function callback(string $key): mixed
    {
        $callback = Account::option($key);

        if (! $callback instanceof Closure) {
            return null;
        }

        try {
            return $callback($this->user());
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }
}
