<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('filament-account::account.alerts.done_title') }} · {{ $brand }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #f4f4f5; color: #18181b; font: 15px/1.6 system-ui, -apple-system, "Segoe UI", sans-serif; }
        main { max-width: 28rem; margin: 1rem; padding: 2rem; background: #fff; border-radius: 0.75rem; box-shadow: 0 0 0 1px rgb(0 0 0 / 0.06), 0 1px 2px rgb(0 0 0 / 0.05); }
        h1 { margin: 0 0 0.75rem; font-size: 1.25rem; }
        p { margin: 0.5rem 0; color: #52525b; }
        @media (prefers-color-scheme: dark) { body { background: #09090b; color: #fafafa; } main { background: #18181b; box-shadow: 0 0 0 1px rgb(255 255 255 / 0.1); } p { color: #a1a1aa; } }
    </style>
</head>
<body>
<main>
    <h1>{{ __('filament-account::account.alerts.done_title') }}</h1>
    <p>{{ __('filament-account::account.alerts.done_sessions') }}</p>
    <p>{{ __('filament-account::account.alerts.done_next') }}</p>
</main>
</body>
</html>
