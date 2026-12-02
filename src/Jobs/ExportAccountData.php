<?php

namespace Filament\Account\Jobs;

use Filament\Account\Account;
use Filament\Account\Notifications\DataExportReady;
use Filament\Account\Support\DataExport;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExportAccountData implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(public Model $user) {}

    public function handle(): void
    {
        $id = DataExport::build($this->user);

        if (method_exists($this->user, 'notify')) {
            $this->user->notify(new DataExportReady($id));
        }

        Account::log($this->user, 'profile.data_exported');
    }
}
