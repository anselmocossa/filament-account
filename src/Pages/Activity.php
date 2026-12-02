<?php

namespace Filament\Account\Pages;

use Closure;
use Filament\Account\Account;
use Filament\Account\Models\Activity as ActivityModel;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Activity extends AccountPage
{
    use WithPagination;

    protected static string $key = 'activity';

    protected static string $group = 'log';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 8;

    protected string $view = 'filament-account::pages.activity';

    public const CATEGORIES = ['access', 'security', 'profile', 'notifications', 'preferences', 'api_keys', 'webhooks', 'mcp'];

    public const PERIODS = ['today', '7', '30', 'all'];

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $category = '';

    #[Url(except: '30')]
    public string $period = '30';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedCategory(): void
    {
        $this->resetPage();
    }

    public function updatedPeriod(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'category', 'period');
        $this->resetPage();
    }

    public function hasFilters(): bool
    {
        return filled($this->search) || filled($this->category) || $this->period !== '30';
    }

    public function retentionDays(): int
    {
        return max(1, (int) Account::option('activity.retention_days', 90));
    }

    /**
     * The person's own lines inside the retention window.
     *
     * @return Builder<ActivityModel>
     */
    protected function base(): Builder
    {
        $user = $this->user();

        return ActivityModel::query()
            ->where('user_type', $user->getMorphClass())
            ->where('user_id', $user->getKey())
            ->where('created_at', '>=', now()->subDays($this->retentionDays()));
    }

    /**
     * The base with the search box, type and period applied.
     *
     * @return Builder<ActivityModel>
     */
    protected function filtered(): Builder
    {
        $query = $this->base();

        if (in_array($this->category, self::CATEGORIES, true)) {
            $query->where('category', $this->category);
        }

        $since = match ($this->period) {
            'today' => now()->startOfDay(),
            '7' => now()->subDays(7),
            '30' => now()->subDays(30),
            default => null,
        };

        if ($since !== null) {
            $query->where('created_at', '>=', $since);
        }

        $term = trim($this->search);

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';
            $events = $this->eventsReading($term);
            $properties = match (DB::connection()->getDriverName()) {
                'pgsql' => 'properties::text',
                'mysql', 'mariadb' => 'CAST(properties AS CHAR)',
                default => 'CAST(properties AS TEXT)',
            };

            $query->where(function (Builder $query) use ($like, $events, $properties): void {
                $query->whereRaw("LOWER(event) LIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("LOWER(COALESCE(location, '')) LIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("LOWER(COALESCE(user_agent, '')) LIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("COALESCE(ip_address, '') LIKE ? ESCAPE '\\'", [$like])
                    ->orWhereRaw("LOWER(COALESCE({$properties}, '')) LIKE ? ESCAPE '\\'", [$like]);

                if ($events !== []) {
                    $query->orWhereIn('event', $events);
                }
            });
        }

        return $query->latest('created_at')->latest('id');
    }

    /**
     * Events of the person whose translated text mentions the term (the text
     * is not stored, so it cannot be searched in the database).
     *
     * @return array<int, string>
     */
    protected function eventsReading(string $term): array
    {
        return $this->base()
            ->distinct()
            ->pluck('event')
            ->filter(function (string $event) use ($term): bool {
                [$file, $key] = array_pad(explode('.', $event, 2), 2, 'unknown');

                return mb_stripos((string) __("filament-account::{$file}.activity.{$key}"), $term) !== false;
            })
            ->values()
            ->all();
    }

    public function activities(): LengthAwarePaginator
    {
        return $this->filtered()
            ->paginate((int) Account::option('activity.per_page', 25));
    }

    /**
     * The page's lines grouped by day: "Today", "Yesterday", "Monday, 30/11/2026".
     *
     * @return Collection<string, Collection<int, ActivityModel>>
     */
    public function grouped(LengthAwarePaginator $page): Collection
    {
        return collect($page->items())->groupBy(fn (ActivityModel $activity): string => $this->dayLabel($activity->created_at));
    }

    protected function dayLabel(Carbon $date): string
    {
        return match (true) {
            $date->isToday() => __('filament-account::activity.days.today'),
            $date->isYesterday() => __('filament-account::activity.days.yesterday'),
            default => ucfirst($date->translatedFormat('l, d/m/Y')),
        };
    }

    /**
     * Counts for the last 24 hours.
     *
     * @return array<string, int|null>
     */
    public function lastDay(): array
    {
        $day = $this->base()->where('created_at', '>=', now()->subDay());
        $api = Account::option('activity.api_requests');

        return [
            'sign_ins' => (clone $day)->where('event', 'access.signed_in')->count(),
            'failed' => (clone $day)->where('event', 'access.failed')->count(),
            'changes' => (clone $day)->where('category', '!=', 'access')->count(),
            'api' => $api instanceof Closure ? (int) $api($this->user()) : null,
        ];
    }

    /**
     * Where the person signed in from in the last 30 days: the three most
     * used places, then the rest together.
     *
     * @return array<int, array{label: string, count: int}>
     */
    public function places(): array
    {
        $counts = $this->base()
            ->whereIn('event', ['access.signed_in', 'access.new_device'])
            ->where('created_at', '>=', now()->subDays(30))
            ->get(['location'])
            ->countBy(fn (ActivityModel $activity): string => filled($activity->location) ? $activity->location : '')
            ->sortDesc();

        $known = $counts->except('');
        $places = $known->take(3)->map(fn (int $count, string $place): array => ['label' => $place, 'count' => $count])->values();
        $others = (int) $known->slice(3)->sum();
        $unknown = (int) $counts->get('', 0);

        if ($others > 0) {
            $places->push(['label' => __('filament-account::activity.where.others'), 'count' => $others]);
        }

        if ($unknown > 0) {
            $places->push(['label' => __('filament-account::activity.where.unknown'), 'count' => $unknown]);
        }

        return $places->all();
    }

    public static function iconFor(ActivityModel $activity): string
    {
        if ($activity->is_suspicious) {
            return 'heroicon-o-exclamation-triangle';
        }

        return match ($activity->category) {
            'access' => 'heroicon-o-arrow-right-end-on-rectangle',
            'security' => 'heroicon-o-lock-closed',
            'profile' => 'heroicon-o-user',
            'notifications' => 'heroicon-o-bell',
            'preferences' => 'heroicon-o-adjustments-horizontal',
            'api_keys' => 'heroicon-o-key',
            'webhooks' => 'heroicon-o-bolt',
            'mcp' => 'heroicon-o-command-line',
            default => 'heroicon-o-clock',
        };
    }

    public function exportAction(): Action
    {
        return Action::make('export')
            ->label(__('filament-account::activity.export'))
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('gray')
            ->action(fn (): StreamedResponse => $this->exportCsv());
    }

    public function itWasMeAction(): Action
    {
        return Action::make('itWasMe')
            ->action(function (array $arguments): void {
                $activity = $this->owned($arguments['activity'] ?? null);

                Account::reviewActivity($activity, wasMe: true);

                Notification::make()->title(__('filament-account::activity.me_done'))->success()->send();
            });
    }

    public function itWasNotMeAction(): Action
    {
        return Action::make('itWasNotMe')
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading(__('filament-account::activity.not_me_heading'))
            ->modalDescription(__('filament-account::activity.not_me_description'))
            ->modalSubmitActionLabel(__('filament-account::activity.not_me_submit'))
            ->action(function (array $arguments): void {
                $activity = $this->owned($arguments['activity'] ?? null);

                Account::reviewActivity($activity, wasMe: false);

                Notification::make()->title(__('filament-account::activity.not_me_done'))->warning()->send();
            });
    }

    /**
     * A line of the person's own log (anyone else's is a 404).
     */
    protected function owned(mixed $id): ActivityModel
    {
        return $this->base()->whereKey((int) $id)->firstOrFail();
    }

    /**
     * Every line that matches the filters, as a CSV download.
     */
    public function exportCsv(): StreamedResponse
    {
        $query = $this->filtered();
        $name = __('filament-account::activity.csv.file').'-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(
                fn (string $column): string => __("filament-account::activity.csv.{$column}"),
                ['when', 'type', 'activity', 'device', 'location', 'ip', 'suspicious', 'review'],
            ), escape: '\\');

            $query->lazyById()->each(function (ActivityModel $activity) use ($out): void {
                fputcsv($out, array_map($this->safeCell(...), [
                    $activity->created_at?->format('Y-m-d H:i:s'),
                    __("filament-account::activity.categories.{$activity->category}"),
                    $activity->description(),
                    $activity->agent()->label(),
                    $activity->location,
                    $activity->ip_address,
                    __('filament-account::activity.csv.'.($activity->is_suspicious ? 'yes' : 'no')),
                    match ($activity->review) {
                        'me' => __('filament-account::activity.csv.me'),
                        'not_me' => __('filament-account::activity.csv.not_me'),
                        default => '',
                    },
                ]), escape: '\\');
            });

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Stops a spreadsheet from running a cell that starts like a formula.
     */
    protected function safeCell(mixed $value): string
    {
        $text = (string) $value;

        return $text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$text : $text;
    }
}
