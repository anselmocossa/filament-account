<?php

namespace Filament\Account\Mcp;

use Illuminate\Support\Str;

/**
 * The assistants the MCP page knows how to connect, and the configuration
 * each one needs for a server address.
 */
final class McpClients
{
    /**
     * key => initials, and how the card acts: "add" opens the steps,
     * "copy" copies the command or file.
     *
     * @return array<string, array{initials: string, action: string}>
     */
    public static function all(): array
    {
        return [
            'claude' => ['initials' => 'C', 'action' => 'add'],
            'chatgpt' => ['initials' => 'GP', 'action' => 'add'],
            'cursor' => ['initials' => 'Cu', 'action' => 'add'],
            'vscode' => ['initials' => 'VS', 'action' => 'add'],
            'codex' => ['initials' => 'Cx', 'action' => 'copy'],
            'gemini' => ['initials' => 'Ge', 'action' => 'copy'],
        ];
    }

    /**
     * "Loja Demo" => "loja-demo".
     */
    public static function slug(string $name): string
    {
        return Str::slug($name) ?: 'mcp';
    }

    /**
     * What to paste or run for one assistant: the text, its language label and,
     * when the client installs from a link, that link.
     *
     * @return array{code: string, language: string, link: ?string}
     */
    public static function config(string $client, string $url, string $name): array
    {
        $slug = self::slug($name);

        return match ($client) {
            'claude', 'chatgpt' => ['code' => $url, 'language' => 'url', 'link' => null],
            'cursor' => [
                'code' => self::json(['mcpServers' => [$slug => ['url' => $url]]]),
                'language' => 'json',
                'link' => 'cursor://anysphere.cursor-deeplink/mcp/install?name='.rawurlencode($slug).'&config='.base64_encode(json_encode(['url' => $url], JSON_UNESCAPED_SLASHES)),
            ],
            'vscode' => [
                'code' => self::json(['servers' => [$slug => ['type' => 'http', 'url' => $url]]]),
                'language' => 'json',
                'link' => 'vscode:mcp/install?'.rawurlencode(json_encode(['name' => $slug, 'type' => 'http', 'url' => $url], JSON_UNESCAPED_SLASHES)),
            ],
            'codex' => ['code' => 'codex mcp add '.$slug.' --url '.$url, 'language' => 'shell', 'link' => null],
            'gemini' => [
                'code' => self::json(['mcpServers' => [$slug => ['httpUrl' => $url]]]),
                'language' => 'json',
                'link' => null,
            ],
            default => ['code' => $url, 'language' => 'url', 'link' => null],
        };
    }

    /**
     * The tabs of the "set up by hand" dialog: tab key => file text.
     *
     * @return array<string, string>
     */
    public static function manual(string $url, string $name): array
    {
        $slug = self::slug($name);

        return [
            'claude_desktop' => self::json(['mcpServers' => [$slug => ['type' => 'http', 'url' => $url]]]),
            'cursor' => self::json(['mcpServers' => [$slug => ['url' => $url]]]),
            'vscode' => self::json(['servers' => [$slug => ['type' => 'http', 'url' => $url]]]),
            'other' => $url,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function json(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
