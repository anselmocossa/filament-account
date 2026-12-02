<?php

namespace Filament\Account\Http\Middleware;

use Closure;
use Filament\Account\Account;
use Filament\Account\Auth\TrustedDevices;
use Filament\Account\Models\Activity;
use Filament\Account\Models\Device;
use Filament\Account\Notifications\SecurityAlert;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Keeps the row of "Devices signed in" for this session: made on the first
 * request after the login (the session id changes at login), refreshed at
 * most once a minute, and closed when the person ended it from another device.
 */
class TrackDevice
{
    public const SESSION_KEY = 'filament_account.device_id';

    public function handle(Request $request, Closure $next): Response
    {
        $user = Account::user();

        if ($user === null || ! $request->hasSession()) {
            return $next($request);
        }

        try {
            $device = $this->device($request, $user);
        } catch (Throwable $exception) {
            report($exception);

            return $next($request);
        }

        if ($device?->ended_at !== null) {
            Filament::auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->to(Filament::getCurrentOrDefaultPanel()?->getLoginUrl() ?? '/');
        }

        return $next($request);
    }

    protected function device(Request $request, Model $user): ?Device
    {
        $session = $request->session();
        $id = $session->get(static::SESSION_KEY);

        $device = $id === null ? null : Device::query()
            ->whereKey($id)
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->first();

        if ($device !== null) {
            $changes = [];

            if ($device->session_id !== $session->getId()) {
                $changes['session_id'] = $session->getId();
            }

            if ($device->ended_at === null && ($device->last_active_at === null || $device->last_active_at->lt(now()->subMinute()))) {
                $changes['last_active_at'] = now();
                $changes['ip_address'] = $request->ip();
            }

            if ($changes !== []) {
                $device->forceFill($changes)->save();
            }

            return $device;
        }

        $isNew = ! Device::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('user_agent', Str::limit((string) $request->userAgent(), 497))
            ->exists();

        $device = Device::query()->create([
            'user_type' => $user->getMorphClass(),
            'user_id' => $user->getKey(),
            'session_id' => $session->getId(),
            'trusted_device_id' => TrustedDevices::current($user)?->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 497),
            'location' => Account::locate($request->ip()),
            'last_active_at' => now(),
        ]);

        $session->put(static::SESSION_KEY, $device->getKey());

        // The login was logged before the session existed: give it its device.
        $signIn = Activity::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('event', 'access.signed_in')
            ->whereNull('device_id')
            ->where('created_at', '>=', now()->subMinutes(5))
            ->latest('created_at')
            ->first();

        $signIn?->forceFill(['device_id' => $device->getKey()])->save();

        $hasOlderDevices = Device::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->whereKeyNot($device->getKey())
            ->exists();

        if ($isNew && $hasOlderDevices) {
            $activity = Account::log($user, 'access.new_device', ['device' => $device->agent()->label()]);

            SecurityAlert::send($user, SecurityAlert::NEW_DEVICE, $activity);
        }

        return $device;
    }
}
