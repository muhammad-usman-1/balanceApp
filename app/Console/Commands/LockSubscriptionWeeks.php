<?php

namespace App\Console\Commands;

use App\Models\UserSubcrption;
use App\Services\SubscriptionWeekService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

/**
 * Freeze every week once its first day is frozen (start_date - CUTOFF_DAYS):
 * its resolved content is copied into its own day/meal rows, so later changes
 * to the template can't alter food the kitchen is already preparing.
 * The customer can still change the week's remaining (non-frozen) days.
 * Week 1 is the checkout template itself and is not copied.
 */
class LockSubscriptionWeeks extends Command
{
    protected $signature = 'subscriptions:lock-weeks';

    protected $description = 'Lock subscription weeks whose edit deadline has passed';

    public function handle(SubscriptionWeekService $weeks): void
    {
        $today  = Carbon::today();
        $locked = 0;

        UserSubcrption::whereIn('status', ['active', 'queued'])
            ->whereDate('end_date', '>=', $today)
            ->chunkById(100, function ($subs) use ($weeks, $today, &$locked) {
                foreach ($subs as $sub) {
                    $weeks->syncWeeks($sub);

                    foreach ($weeks->weeks($sub) as $week) {
                        if ($week->week_number <= 1 || $week->locked_at || $today->lte($weeks->lockDate($week))) {
                            continue;
                        }

                        $weeks->lockWeek($sub, $week);
                        $locked++;
                    }

                    $sub->unsetRelation('weeks');
                }
            });

        Log::info("subscriptions:lock-weeks: locked {$locked} week(s).");
        $this->info("Locked {$locked} week(s).");
    }
}
