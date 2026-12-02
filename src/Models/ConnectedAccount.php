<?php

namespace Filament\Account\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property string $provider
 * @property string $provider_id
 * @property string|null $email
 * @property string|null $name
 */
class ConnectedAccount extends Model
{
    protected $table = 'account_connected_accounts';

    protected $guarded = [];

    public function user(): MorphTo
    {
        return $this->morphTo();
    }
}
