<?php

namespace App\Console\Commands;

use App\Models\UserSubcrption;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Repair end dates of paused plans. Older pauses pushed end_date by calendar
 * days, so off days (e.g. Fri/Sat) ate some of the moved deliveries and the
 * customer got fewer deliveries than the plan includes.
 *
 *   php artisan subscriptions:sync-end-dates --dry-run     (only show changes)
 *   php artisan subscriptions:sync-end-dates               (fix all)
 *   php artisan subscriptions:sync-end-dates --id=123      (one subscription)
 */
class SyncSubscriptionEndDates extends Command
{
    protected $signature = 'subscriptions:sync-end-dates {--id=* : Only these subscription ids} {--dry-run : Show changes without saving}';

    protected $description = 'Recalculate end dates of paused plans so every paid delivery is delivered';

    public function handle(): int
    {
        $ids = array_filter((array) $this->option('id'));

        $subs = UserSubcrption::with('subcrption_plans')
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->when(! $ids, fn ($q) => $q
                ->whereIn('status', ['active', 'queued'])
                ->whereDate('end_date', '>=', Carbon::today()->subDays(7))
                ->where(fn ($q2) => $q2->where('total_paused_days', '>', 0)
                    ->orWhere('is_paused', true)
                    ->orWhereHas('pause_requests', fn ($q3) => $q3->whereIn('status', ['approved', 'resumed']))))
            ->get();

        $rows = [];
        foreach ($subs as $sub) {
            $old       = Carbon::parse($sub->getRawOriginal('end_date'))->toDateString();
            $projected = $sub->projectedEnd();

            if (! $projected) {
                continue;
            }

            $new = $projected['end']->toDateString();
            if ($new === $old) {
                continue;
            }

            if (! $this->option('dry-run')) {
                $sub->syncEndDate();
            }

            $rows[] = [$sub->id, $sub->user_id, Carbon::parse($sub->getRawOriginal('start_date'))->toDateString(), $old, $new, $projected['paused']];
        }

        if ($rows) {
            $this->table(['Sub #', 'User #', 'Start', 'Old end', 'New end', 'Paused days'], $rows);
        }

        $this->info(($this->option('dry-run') ? 'Would update ' : 'Updated ') . count($rows) . ' subscription(s).');

        return self::SUCCESS;
    }
}
