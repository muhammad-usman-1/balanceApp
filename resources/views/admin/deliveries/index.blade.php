@extends('layouts.admin')
@section('content')

@include('partials.idx-styles')
<style>
    .content-wrapper { background: #f5f6f8 !important; }

    /* ── Header ── */
    .do-head {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        margin-bottom: 16px; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px 22px;
    }
    .do-title { font-size: 1.35rem; font-weight: 700; color: #111827; margin: 0; }
    .do-sub { font-size: .84rem; color: #6b7280; margin-top: 3px; }
    .do-sub b { color: #111827; }
    .do-sub .do-ok { color: #15803d; }
    .do-sub .do-wait { color: #b45309; }
    .do-head-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .do-btn {
        height: 36px; padding: 0 14px; border-radius: 10px; font-size: .8rem; font-weight: 600;
        border: 1px solid #e5e7eb; background: #fff; color: #374151; cursor: pointer;
        display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important;
    }
    .do-btn:hover { background: #f9fafb; color: #111827; }
    .do-btn-green { background: #16a34a; border-color: #16a34a; color: #fff; }
    .do-btn-green:hover { background: #15803d; color: #fff; }
    .do-btn-dark { background: #111827; border-color: #111827; color: #fff; }
    .do-btn-dark:hover { background: #1f2937; color: #fff; }

    /* ── Card + toolbar ── */
    .do-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; }
    .do-toolbar { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; padding: 14px 18px; border-bottom: 1px solid #f0f0f0; }
    .do-daynav { display: flex; align-items: center; gap: 6px; }
    .do-daynav a { height: 36px; min-width: 36px; padding: 0 10px; border: 1px solid #e5e7eb; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: .8rem; font-weight: 600; color: #374151; text-decoration: none !important; background: #fff; }
    .do-daynav a:hover { background: #f9fafb; }
    .do-daynav a.today { border-color: #16a34a; color: #15803d; }
    .do-input { height: 36px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 0 12px; font-size: .84rem; outline: none; color: #111827; }
    .do-input:focus { border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.12); }
    .do-legend { margin-left: auto; display: flex; gap: 14px; font-size: .76rem; color: #6b7280; }
    .do-legend i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; }

    /* ── Table ── */
    .do-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .do-table thead th {
        font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #6b7280;
        background: #fafafa; padding: 10px 14px; border-bottom: 1px solid #eee; white-space: nowrap;
    }
    .do-table tbody td { padding: 14px; border-bottom: 1px solid #f3f4f6; vertical-align: top; font-size: .82rem; color: #374151; }
    .do-table tbody tr:hover td { background: #fcfcfd; }
    .do-table tbody tr.is-delivered td { background: #f7fdf9; }
    .do-name { font-weight: 700; color: #111827; }
    .do-muted { display: block; font-size: .73rem; color: #9ca3af; margin-top: 2px; }
    .do-slot { display: inline-block; background: #eef2ff; color: #3730a3; border-radius: 8px; padding: 4px 10px; font-size: .76rem; font-weight: 700; white-space: nowrap; }

    .meal-item { display: flex; align-items: flex-start; gap: 9px; margin-bottom: 8px; }
    .meal-item:last-child { margin-bottom: 0; }
    .meal-thumb { width: 40px; height: 40px; border-radius: 8px; object-fit: cover; flex-shrink: 0; border: 1px solid #e5e7eb; background: #f3f4f6; }
    .meal-name { font-size: .83rem; font-weight: 600; line-height: 1.3; color: #111827; }
    .no-items { color: #9ca3af; font-size: .78rem; }
    .meal-extras { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 3px; }
    .extra-chip { font-size: .66rem; color: #0f766e; background: #f0fdfa; border: 1px solid #99f6e4; padding: 1px 7px; border-radius: 20px; display: inline-flex; gap: 3px; line-height: 1.5; }
    .extra-chip strong { font-weight: 700; }

    .diet-chip { display: inline-block; font-size: .7rem; font-weight: 700; padding: 2px 8px; border-radius: 8px; background: #dbeafe; color: #1e40af; margin-bottom: 4px; }
    .diet-label { font-size: .75rem; color: #374151; margin-top: 3px; line-height: 1.4; }
    .diet-label strong { color: #b91c1c; font-weight: 700; }
    .diet-label.dislike strong { color: #111827; }
    .diet-note { font-size: .78rem; color: #111827; background: #fffbeb; border: 1px solid #fde68a; border-radius: 8px; padding: 6px 9px; line-height: 1.4; }
    .diet-none { font-size: .78rem; color: #9ca3af; }
    .do-addr { font-size: .8rem; color: #111827; line-height: 1.4; }

    /* Status */
    .status-select {
        -webkit-appearance: none; appearance: none; width: 100%;
        border-radius: 10px; padding: 6px 28px 6px 12px; font-size: .78rem; font-weight: 700; cursor: pointer;
        border: 1.5px solid;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='6'%3E%3Cpath d='M0 0l5 6 5-6z' fill='%23666'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 10px center; outline: none;
    }
    .status-pending   { border-color: #fbbf24; color: #92400e; background-color: #fef3c7; }
    .status-delivered { border-color: #34d399; color: #065f46; background-color: #d1fae5; }
    .status-locked {
        display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%;
        border-radius: 10px; padding: 6px 12px; font-size: .78rem; font-weight: 700; cursor: not-allowed;
        border: 1.5px solid #34d399; color: #065f46; background-color: #d1fae5;
    }
    .status-locked .fa-lock { font-size: .66rem; opacity: .8; }

    .do-print { height: 32px; padding: 0 12px; border-radius: 8px; border: 1px solid #e5e7eb; background: #fff; color: #374151; font-size: .76rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important; white-space: nowrap; }
    .do-print:hover { background: #f9fafb; color: #111827; }

    .do-empty { text-align: center; padding: 48px 16px; color: #6b7280; font-size: .86rem; }
    .do-empty b { display: block; color: #111827; font-size: 1rem; margin-bottom: 4px; }
</style>

@php
    $formatSlot   = fn($slot) => $slotLabels[$slot] ?? ($slot ? ucwords(str_replace('_', ' ', $slot)) : 'Any time');
    $total        = $deliveryOrders->total();
    $pendingCount = $total - $deliveredCount;
    $dayUrl       = fn ($d) => route('admin.delivery-orders.index', array_filter(['date' => $d->format('Y-m-d'), 'search' => $search ?: null]));
@endphp

<div class="do-head">
    <div>
        <h1 class="do-title"><i class="fas fa-truck mr-2" style="color:#0d9488;"></i>Delivery Orders</h1>
        <div class="do-sub">
            <b>{{ $date->format('l, d M Y') }}</b>{{ $date->isToday() ? ' (today)' : '' }}
            · <b>{{ $total }}</b> {{ \Illuminate\Support\Str::plural('order', $total) }}
            · <span class="do-ok">{{ $deliveredCount }} delivered</span>
            · <span class="do-wait">{{ $pendingCount }} pending</span>
        </div>
    </div>
    <div class="do-head-actions">
        <a href="{{ route('admin.delivery-orders.print-all', ['date' => $date->format('Y-m-d')]) }}" target="_blank" class="do-btn">
            <i class="fas fa-print"></i> Print all notes
        </a>
        @if($pendingCount > 0)
            <button id="makeAllDeliveredBtn" class="do-btn do-btn-green">
                <i class="fas fa-check-double"></i> Mark all {{ $pendingCount }} delivered
            </button>
        @endif
    </div>
</div>

<div class="do-card">
    <form method="GET" action="{{ route('admin.delivery-orders.index') }}" class="do-toolbar">
        <div class="do-daynav">
            <a href="{{ $dayUrl($date->copy()->subDay()) }}" title="Previous day">&lsaquo;</a>
            <a href="{{ $dayUrl(\Carbon\Carbon::today()) }}" class="{{ $date->isToday() ? 'today' : '' }}">Today</a>
            <a href="{{ $dayUrl($date->copy()->addDay()) }}" title="Next day">&rsaquo;</a>
        </div>
        <input type="date" name="date" class="do-input" value="{{ $date->format('Y-m-d') }}" onchange="this.form.submit()">
        <input type="text" name="search" value="{{ $search }}" class="do-input" style="width:230px;" placeholder="Search customer name">
        <button type="submit" class="do-btn do-btn-dark">Search</button>
        @if(!$date->isToday() || $search)
            <a href="{{ route('admin.delivery-orders.index') }}" class="do-btn">Clear</a>
        @endif
        <div class="do-legend">
            <span><i style="background:#fbbf24;"></i>Pending</span>
            <span><i style="background:#34d399;"></i>Delivered</span>
        </div>
    </form>

    <div class="table-responsive">
        <table class="do-table">
            <thead>
                <tr>
                    <th style="width:16%;">Customer</th>
                    <th style="width:120px;">Delivery Time</th>
                    <th>Meals</th>
                    <th>Snacks</th>
                    <th style="width:14%;">Diet</th>
                    <th style="width:18%;">Address &amp; Delivery Notes</th>
                    <th style="width:150px;">Status</th>
                    <th style="width:90px;">Print</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deliveryOrders as $order)
                @php
                    $sub    = $order->subscription;
                    $addr   = $sub->address;
                    $day    = $order->subscriptionDay;
                    $meals  = $day->subscription_meals->where('type', 'is meal');
                    $snacks = $day->subscription_meals->where('type', 'is snack');
                    $user   = $sub->user;
                    $area   = $sub->area->name ?? ($addr->area ?? null);
                @endphp
                <tr data-order-id="{{ $order->id }}" class="{{ $order->status === 'delivered' ? 'is-delivered' : '' }}">
                    <td>
                        <span class="do-name">{{ $user->name ?? '—' }}</span>
                        <span class="do-muted">{{ $addr?->phone_number ?? $user->mobile ?? 'No phone' }}</span>
                        @if($area)
                            <span class="do-muted">{{ $area }}</span>
                        @endif
                    </td>
                    <td>
                        <span class="do-slot">{{ $formatSlot($addr?->preferred_delivery_slot ?? '') }}</span>
                    </td>
                    <td>
                        @forelse($meals as $sm)
                            <div class="meal-item">
                                <img src="{{ $sm->meal?->image ? $sm->meal->image->getUrl('thumb') : '/images/placeholder.png' }}" class="meal-thumb" alt="">
                                <div>
                                    <div class="meal-name">{{ $sm->meal->title ?? '—' }}</div>
                                    @include('admin.deliveries._extras', ['sm' => $sm])
                                </div>
                            </div>
                        @empty
                            <span class="no-items">No meals</span>
                        @endforelse
                    </td>
                    <td>
                        @forelse($snacks as $sm)
                            <div class="meal-item">
                                <img src="{{ $sm->meal?->image ? $sm->meal->image->getUrl('thumb') : '/images/placeholder.png' }}" class="meal-thumb" alt="">
                                <div>
                                    <div class="meal-name">{{ $sm->meal->title ?? '—' }}</div>
                                    @include('admin.deliveries._extras', ['sm' => $sm])
                                </div>
                            </div>
                        @empty
                            <span class="no-items">No snacks</span>
                        @endforelse
                    </td>
                    <td>
                        @php
                            $hasAllergies = $user && $user->has_food_allergies && !empty($user->allergies);
                            $hasDislikes  = $user && !empty($user->dislikes);
                        @endphp
                        @if($sub->is_personalized)
                            <span class="diet-chip">Protein {{ $sub->protein ?? '—' }}g · Carbs {{ $sub->carbs ?? '—' }}g</span>
                        @endif
                        @if($hasAllergies)
                            <div class="diet-label"><strong>Allergies:</strong> {{ implode(', ', (array) $user->allergies) }}</div>
                        @endif
                        @if($hasDislikes)
                            <div class="diet-label dislike"><strong>Dislikes:</strong> {{ implode(', ', (array) $user->dislikes) }}</div>
                        @endif
                        @if(!$sub->is_personalized && !$hasAllergies && !$hasDislikes)
                            <span class="diet-none">No restrictions</span>
                        @endif
                    </td>
                    <td>
                        @if($addr)
                            @php
                                $addrLine = collect([
                                    $addr->area ?: ($sub->area->name ?? null),
                                    $addr->block_number ? 'Block ' . $addr->block_number : null,
                                    $addr->street ? 'Street ' . $addr->street : null,
                                    $addr->house_building ? 'House ' . $addr->house_building : null,
                                ])->filter()->implode(', ');
                            @endphp
                            <div class="do-addr">{{ $addrLine ?: '—' }}</div>
                            @if($addr->floor_apartment)
                                <span class="do-muted">{{ $addr->floor_apartment }}</span>
                            @endif
                            @if($addr->remarks)
                                <span class="do-muted">{{ $addr->remarks }}</span>
                            @endif
                        @else
                            <span class="diet-none">No address</span>
                        @endif
                        @if($addr?->delivery_notes)
                            <div class="diet-note" style="margin-top:6px;">{{ $addr->delivery_notes }}</div>
                        @endif
                    </td>
                    <td>
                        @if($order->status === 'delivered')
                            <span class="status-locked" title="Delivered — locked">
                                <i class="fas fa-lock"></i> Delivered
                            </span>
                        @else
                            <select class="status-select status-{{ $order->status }}" data-order-id="{{ $order->id }}">
                                <option value="pending"   {{ $order->status === 'pending'   ? 'selected' : '' }}>Pending</option>
                                <option value="delivered" {{ $order->status === 'delivered' ? 'selected' : '' }}>Delivered</option>
                            </select>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('admin.delivery-orders.print', $order->id) }}" target="_blank" class="do-print" title="Print delivery note">
                            <i class="fas fa-print"></i> Print
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="do-empty">
                        <b>No delivery orders for {{ $date->format('l, d M Y') }}</b>
                        @if($search)
                            Nothing matches "{{ $search }}".
                        @else
                            No active plan delivers on this day.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($deliveryOrders->hasPages())
    <div style="padding: 14px 18px; border-top: 1px solid #f3f4f6;">
        {{ $deliveryOrders->links('partials.pagination') }}
    </div>
    @endif
</div>

@endsection

@section('scripts')
@parent
<script>
$(function () {
    var csrfToken     = '{{ csrf_token() }}';
    var deliveryDate  = @json($date->format('Y-m-d'));
    var deliveryLabel = @json($date->format('d M Y'));

    $(document).on('change', '.status-select', function () {
        var $sel    = $(this);
        var orderId = $sel.data('order-id');
        var status  = $sel.val();
        $sel.removeClass('status-pending status-delivered').addClass('status-' + status);
        $.post('/admin/delivery-orders/' + orderId + '/status', {
            _token: csrfToken, status: status
        }).done(function () {
            // Once delivered, lock the row so it can't be changed back.
            if (status === 'delivered') {
                $sel.closest('tr').addClass('is-delivered');
                $sel.replaceWith(
                    '<span class="status-locked" title="Delivered — locked">' +
                    '<i class="fas fa-lock"></i> Delivered</span>'
                );
            }
        }).fail(function () {
            Swal.fire({ icon: 'error', title: 'Could not update', text: 'Failed to update the order status. Please try again.' });
        });
    });

    $('#makeAllDeliveredBtn').on('click', function () {
        Swal.fire({
            title: 'Mark all delivered?',
            html: 'Mark every order for <strong>' + deliveryLabel + '</strong> as delivered?<br><span style="font-size:.85rem;color:#6b7280;">Delivered orders are locked and can\'t be changed back.</span>',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, mark delivered',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
        }).then(function (result) {
            if (!result.isConfirmed) return;
            $.post('{{ route("admin.delivery-orders.make-all-delivered") }}', {
                _token: csrfToken, date: deliveryDate
            }).done(function () {
                // Reload so every newly-delivered order renders in its locked state.
                location.reload();
            }).fail(function () {
                Swal.fire({ icon: 'error', title: 'Could not update', text: 'Failed to mark orders as delivered.' });
            });
        });
    });
});
</script>
@endsection
