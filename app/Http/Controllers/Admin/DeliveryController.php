<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOrder;
use App\Models\DeliveryTimeSlot;
use App\Models\SubscriptionDay;
use App\Models\UserSubcrption;
use App\Services\SubscriptionWeekService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class DeliveryController extends Controller
{
    public function __construct(private readonly SubscriptionWeekService $weeks)
    {
    }

    public function index(Request $request)
    {
        $branchId  = auth()->user()->isBranchUser() ? auth()->user()->branch_id : null;
        $search    = trim($request->get('search', ''));

        $dateInput = $request->filled('date') ? trim($request->input('date')) : null;
        $date = ($dateInput && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateInput))
            ? Carbon::createFromFormat('Y-m-d', $dateInput)->startOfDay()
            : Carbon::today();
        $dayName = strtolower($date->format('l'));

        Log::info('DeliveryOrders.index', [
            'raw_date_param'  => $request->input('date'),
            'date_input'      => $dateInput,
            'parsed_date'     => $date->toDateTimeString(),
            'day_name'        => $dayName,
            'is_today'        => $date->isToday(),
            'server_timezone' => config('app.timezone'),
            'url'             => $request->fullUrl(),
        ]);

        $allOrders = $this->ordersForDate($date, $branchId, $search);

        Log::info('DeliveryOrders.index result', [
            'orders_count' => $allOrders->count(),
            'date'         => $date->toDateString(),
        ]);

        $perPage  = 25;
        $page     = max(1, (int) $request->get('page', 1));
        $total    = $allOrders->count();
        $items    = $allOrders->slice(($page - 1) * $perPage, $perPage)->values();

        $deliveryOrders = new LengthAwarePaginator($items, $total, $perPage, $page, [
            'path'  => $request->url(),
            'query' => $request->query(),
        ]);

        $slotLabels = DeliveryTimeSlot::pluck('label_en', 'value')->all();

        $deliveredCount = $allOrders->where('status', 'delivered')->count();

        return view('admin.deliveries.index', compact('deliveryOrders', 'date', 'slotLabels', 'search', 'deliveredCount'));
    }

    public function printNote(DeliveryOrder $deliveryOrder)
    {
        $deliveryOrder->load([
            'subscription.user',
            'subscription.address',
            'subscription.branch',
            'subscription.area',
            'subscriptionDay.subscription_meals.meal',
            'subscriptionDay.subscription_meals.selectedIngredients.mealExtra',
        ]);

        // Use this week's meals when the customer customised (or the week was locked)
        $date = Carbon::parse($deliveryOrder->delivery_date);
        $deliveryOrder->setRelation('subscriptionDay', $this->dayWithMeals(
            $deliveryOrder->subscription,
            $deliveryOrder->subscriptionDay,
            strtolower($date->format('l')),
            $this->weeks->dayPlan($deliveryOrder->subscription, $date)
        ));

        $slotLabels = DeliveryTimeSlot::pluck('label_en', 'value')->all();

        return view('admin.deliveries.print', compact('deliveryOrder', 'slotLabels'));
    }

    public function printAll(Request $request)
    {
        $branchId  = auth()->user()->isBranchUser() ? auth()->user()->branch_id : null;

        $dateInput = $request->filled('date') ? trim($request->input('date')) : null;
        $date = ($dateInput && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateInput))
            ? Carbon::createFromFormat('Y-m-d', $dateInput)->startOfDay()
            : Carbon::today();

        $deliveryOrders = $this->ordersForDate($date, $branchId);

        $slotLabels = DeliveryTimeSlot::pluck('label_en', 'value')->all();

        return view('admin.deliveries.print-all', compact('deliveryOrders', 'date', 'slotLabels'));
    }

    public function updateStatus(Request $request, DeliveryOrder $deliveryOrder)
    {
        $request->validate(['status' => 'required|in:pending,delivered']);

        // Once an order is delivered it is locked — it can't be reverted.
        if ($deliveryOrder->status === 'delivered') {
            return response()->json([
                'success' => false,
                'locked'  => true,
                'message' => 'This order is already delivered and can no longer be changed.',
            ], 422);
        }

        $deliveryOrder->update(['status' => $request->status]);

        return response()->json(['success' => true]);
    }

    public function makeAllDelivered(Request $request)
    {
        $date = $request->input('date', Carbon::today()->toDateString());

        DeliveryOrder::whereDate('delivery_date', $date)
            ->update(['status' => 'delivered']);

        return response()->json(['success' => true]);
    }

    /**
     * Delivery orders for one date: every active, un-paused subscription that
     * delivers on this date — its weekday template, or its weekly plan when a
     * week was customised/locked (moved off days, different meals) — capped so
     * a plan never gets more deliveries than it includes (selected days per
     * week x plan weeks). Once the plan has used them all it no longer appears.
     */
    private function ordersForDate(Carbon $date, ?int $branchId, string $search = ''): Collection
    {
        $dayName = strtolower($date->format('l'));

        $eligible = function ($q) use ($date, $branchId, $search) {
            $q->where('status', 'active')
              ->whereDate('start_date', '<=', $date)
              ->whereDate('end_date', '>=', $date)
              ->when($branchId, fn($q2) => $q2->where('branch_id', $branchId))
              ->when($search, fn($q2) => $q2->whereHas('user', fn($q3) => $q3->where('name', 'like', '%'.$search.'%')))
              ->where(function ($q2) use ($date) {
                  // Exclude only if $date actually falls inside [paused_at, paused_until].
                  // A pause scheduled for a future day must not cancel delivery on
                  // earlier days that come before it even starts.
                  $q2->where('is_paused', false)
                     ->orWhere(function ($q3) use ($date) {
                         $q3->where('is_paused', true)
                            ->where(function ($q4) use ($date) {
                                $q4->whereDate('paused_until', '<', $date->toDateString())
                                   ->orWhereDate('paused_at', '>', $date->toDateString());
                            });
                     });
              })
              ->whereDoesntHave('pause_requests', function ($q2) use ($date) {
                  $q2->where('status', 'approved')
                     ->whereDate('pause_start_date', '<=', $date->toDateString())
                     ->whereDate('pause_end_date', '>=', $date->toDateString());
              });
        };

        $subRelations = ['subscription_days', 'user', 'address', 'branch', 'area', 'subcrption_plans', 'weeks.days'];

        // 1. Subscriptions whose weekday template includes this day
        $subscriptionDays = SubscriptionDay::where('day', $dayName)
            ->with(array_merge(
                [
                    'subscription_meals.meal',
                    'subscription_meals.selectedIngredients.mealExtra',
                    'user_subcrption' => fn ($q) => $q->withCount('subscription_days'),
                ],
                array_map(fn ($r) => 'user_subcrption.' . $r, $subRelations)
            ))
            ->whereHas('user_subcrption', $eligible)
            ->get();

        // 2. Subscriptions that moved a delivery onto this weekday in a customised week
        $movedIn = UserSubcrption::where($eligible)
            ->whereDoesntHave('subscription_days', fn ($q) => $q->where('day', $dayName))
            ->whereHas('weeks', fn ($q) => $q->where('plan_mode', 'custom'))
            ->with($subRelations)
            ->withCount('subscription_days')
            ->get();

        $candidates = $subscriptionDays->map(fn ($sd) => [$sd->user_subcrption, $sd])
            ->concat($movedIn->map(fn ($sub) => [$sub, null]));

        // Order dates each subscription already had before this date (one query);
        // counted per plan by countUsedDeliveries() so duplicates / off days don't count.
        $pastOrderDates = DeliveryOrder::whereIn('user_subcrption_id', $candidates->map(fn ($c) => $c[0]->id)->unique())
            ->whereDate('delivery_date', '<', $date->toDateString())
            ->get(['user_subcrption_id', 'delivery_date'])
            ->groupBy('user_subcrption_id');

        $orders = collect();
        foreach ($candidates as [$sub, $subDay]) {
            $plan       = $this->weeks->dayPlan($sub, $date);   // null = template applies
            $delivering = $plan ? $plan['is_delivery'] : $subDay !== null;

            $total = $sub->totalDeliveries();
            $used  = $sub->countUsedDeliveries(($pastOrderDates[$sub->id] ?? collect())->pluck('delivery_date'));

            if (! $delivering || ($total !== null && $used >= $total)) {
                // Off day this week, or the plan already got all its deliveries —
                // drop any untouched order created for this date earlier.
                DeliveryOrder::where('user_subcrption_id', $sub->id)
                    ->whereDate('delivery_date', $date->toDateString())
                    ->where('status', 'pending')
                    ->delete();
                continue;
            }

            $order = DeliveryOrder::firstOrCreate([
                'user_subcrption_id'  => $sub->id,
                'subscription_day_id' => $subDay?->id,
                'delivery_date'       => $date->toDateString(),
            ], ['status' => 'pending']);

            $order->setRelation('subscriptionDay', $this->dayWithMeals($sub, $subDay, $dayName, $plan));
            $order->setRelation('subscription', $sub);
            $orders->push($order);
        }

        return $orders;
    }

    /**
     * The day the delivery views render: the template day, with this week's
     * meals swapped in when the week was customised/locked.
     */
    private function dayWithMeals(UserSubcrption $sub, ?SubscriptionDay $subDay, string $dayName, ?array $plan): SubscriptionDay
    {
        $day = $subDay ?? new SubscriptionDay(['user_subcrptions_id' => $sub->id, 'day' => $dayName]);

        if ($plan) {
            $day->setRelation('subscription_meals', $plan['meals']);
        } elseif (! $day->relationLoaded('subscription_meals')) {
            $day->setRelation('subscription_meals', collect());
        }

        return $day;
    }
}
