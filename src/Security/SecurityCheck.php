<?php

namespace Filament\Account\Security;

use Illuminate\Support\Facades\Lang;

/**
 * One recommendation: its texts are filament-account::security.checkup.{key}.*
 * A "variant" parameter picks another description, e.g. done_description_unknown.
 */
final class SecurityCheck
{
    /**
     * @param  array<string, string|int>  $parameters
     */
    public function __construct(
        public readonly string $key,
        public readonly bool $done,
        public readonly bool $visible,
        public readonly array $parameters,
    ) {}

    public function heading(): string
    {
        return __("filament-account::security.checkup.{$this->key}.".($this->done ? 'done' : 'todo'), $this->parameters);
    }

    public function description(): string
    {
        $key = "filament-account::security.checkup.{$this->key}.".($this->done ? 'done_description' : 'todo_description');
        $variant = $this->parameters['variant'] ?? null;

        if (filled($variant) && Lang::has("{$key}_{$variant}")) {
            $key .= "_{$variant}";
        }

        return __($key, $this->parameters);
    }
}
