<?php

namespace Filament\Account\Mcp;

use Carbon\CarbonInterface;

/**
 * One assistant the person has authorized on the MCP server, as the
 * application reports it from its OAuth tokens.
 */
final class McpAuthorization
{
    /**
     * @param  string|int  $id  what the revoke Closure receives back
     * @param  string  $name  "Claude", "Cursor 2.1"
     * @param  string|null  $client  a key of McpClients (claude, cursor...) for the icon, or null
     * @param  array<int, string>  $permissions  e.g. ['read', 'write']
     * @param  int|null  $requests  requests this month, when known
     */
    public function __construct(
        public readonly string|int $id,
        public readonly string $name,
        public readonly ?string $client = null,
        public readonly array $permissions = [],
        public readonly ?CarbonInterface $createdAt = null,
        public readonly ?CarbonInterface $lastUsedAt = null,
        public readonly ?int $requests = null,
    ) {}

    /**
     * "C", "Cu": the two letters of the assistant's tile.
     */
    public function initials(): string
    {
        $known = $this->client !== null ? (McpClients::all()[$this->client]['initials'] ?? null) : null;

        return $known ?? mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
