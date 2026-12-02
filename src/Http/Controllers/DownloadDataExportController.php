<?php

namespace Filament\Account\Http\Controllers;

use Filament\Account\Support\DataExport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DownloadDataExportController
{
    public function __invoke(string $export): BinaryFileResponse
    {
        $path = DataExport::path($export);

        abort_unless($path !== null && is_file($path), 404);

        return response()->download($path, DataExport::downloadName());
    }
}
