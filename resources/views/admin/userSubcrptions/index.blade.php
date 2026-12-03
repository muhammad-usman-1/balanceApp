@extends('layouts.admin')
@section('content')

@include('partials.idx-styles')
<style>
    .content-wrapper { background: #f5f6f8 !important; }

    /* ── Page header ── */
    .sl-head {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        margin-bottom: 16px; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px 22px;
    }
    .sl-title { font-size: 1.35rem; font-weight: 700; color: #111827; margin: 0; }
    .sl-sub { font-size: .82rem; color: #6b7280; margin-top: 2px; }

    /* ── Main card ── */
    .sl-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; }
    .sl-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 14px 18px; border-bottom: 1px solid #f0f0f0; }
    .sl-tabs { display: flex; gap: 4px; background: #f3f4f6; padding: 4px; border-radius: 10px; flex-wrap: wrap; }
    .sl-tab { padding: 6px 14px; border-radius: 8px; font-size: .8rem; font-weight: 600; color: #4b5563; text-decoration: none !important; display: inline-flex; align-items: center; gap: 6px; }
    .sl-tab em { font-style: normal; font-size: .7rem; background: #e5e7eb; color: #374151; padding: 1px 7px; border-radius: 20px; }
    .sl-tab.active { background: #fff; color: #111827; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .sl-tab.active em { background: #16a34a; color: #fff; }
    .sl-search { display: flex; gap: 8px; align-items: center; }
    .sl-search input {
        height: 36px; width: 260px; border: 1px solid #e5e7eb; border-radius: 10px; padding: 0 12px;
        font-size: .84rem; outline: none;
    }
    .sl-search input:focus { border-color: #16a34a; box-shadow: 0 0 0 3px rgba(22,163,74,.12); }
    .sl-btn { height: 36px; padding: 0 14px; border-radius: 10px; font-size: .8rem; font-weight: 600; border: 1px solid #e5e7eb; background: #fff; color: #374151; display: inline-flex; align-items: center; text-decoration: none !important; cursor: pointer; }
    .sl-btn-dark { background: #111827; border-color: #111827; color: #fff; }
    .sl-hint { padding: 10px 18px; font-size: .76rem; color: #6b7280; background: #fafafa; border-bottom: 1px solid #f0f0f0; }
    .sl-hint b { color: #111827; }

    /* ── Table ── */
    .sl-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .sl-table thead th {
        font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #6b7280;
        background: #fafafa; padding: 10px 14px; border-bottom: 1px solid #eee; white-space: nowrap;
    }
    .sl-table tbody td { padding: 14px; border-bottom: 1px solid #f3f4f6; vertical-align: top; font-size: .82rem; color: #374151; }
    .sl-table tbody tr:hover td { background: #fcfcfd; }
    .sl-main { font-weight: 700; color: #111827; }
    .sl-muted { display: block; font-size: .72rem; color: #9ca3af; margin-top: 2px; }
    .sl-id { font-weight: 700; color: #111827; text-decoration: none !important; }
    .sl-pill { display: inline-block; font-size: .7rem; font-weight: 700; padding: 3px 9px; border-radius: 20px; white-space: nowrap; }
    .sl-p-green  { background: #dcfce7; color: #15803d; }
    .sl-p-orange { background: #ffedd5; color: #c2410c; }
    .sl-p-blue   { background: #dbeafe; color: #1d4ed8; }
    .sl-p-amber  { background: #fef3c7; color: #b45309; }
    .sl-p-gray   { background: #f3f4f6; color: #6b7280; }
    .sl-p-violet { background: #ede9fe; color: #6d28d9; }
    .sl-p-teal   { background: #ccfbf1; color: #0f766e; font-family: monospace; letter-spacing: .03em; }

    /* ── Actions ── */
    .sl-actions { display: flex; flex-direction: column; gap: 6px; min-width: 150px; }
    .sl-act {
        display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%;
        height: 30px; padding: 0 12px; border-radius: 8px; font-size: .74rem; font-weight: 600;
        border: 1px solid transparent; cursor: pointer; text-decoration: none !important; white-space: nowrap;
    }
    .sl-act-view { background: #111827; color: #fff; }
    .sl-act-view:hover { background: #1f2937; color: #fff; }
    .sl-act-meals { background: #f0fdf4; color: #15803d; border-color: #bbf7d0; }
    .sl-act-meals:hover { background: #dcfce7; color: #15803d; }
    .sl-act-pay { background: #fff7ed; color: #c2410c; border-color: #fed7aa; }
    .sl-act-pay:hover { background: #ffedd5; }
    .sl-act-del { background: #fff; color: #dc2626; border-color: #fecaca; }
    .sl-act-del:hover { background: #fef2f2; }
    .sl-actions form { margin: 0; }

    .sl-empty { text-align: center; padding: 48px 16px; color: #6b7280; font-size: .86rem; }
    .sl-empty b { display: block; color: #111827; font-size: 1rem; margin-bottom: 4px; }
</style>

@php
    $today = \Carbon\Carbon::today();
    $tabUrl = fn ($f) => route('admin.user-subcrptions.index', array_filter(['status_filter' => $f, 'search' => $search ?: null]));
@endphp

<div class="sl-head">
    <div>
        <h1 class="sl-title"><i class="fas fa-clipboard-list mr-2" style="color:#16a34a;"></i>Subscriptions</h1>
        <div class="sl-sub">Every customer plan, who it's for, when it runs, payment, and what to do next.</div>
    </div>
</div>

@if(session('success'))
    <div class="idx-flash idx-flash-success" style="margin:0 0 14px;">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="idx-flash idx-flash-error" style="margin:0 0 14px;">{{ session('error') }}</div>
@endif

<div class="sl-card">
    <div class="sl-toolbar">
        <div class="sl-tabs">
            @foreach(['active' => 'Active', 'queued' => 'Queued', 'pending' => 'Payment pending', 'ended' => 'Ended', 'all' => 'All'] as $key => $label)
                <a href="{{ $tabUrl($key) }}" class="sl-tab {{ $statusFilter === $key ? 'active' : '' }}">{{ $label }} <em>{{ $counts[$key] }}</em></a>
            @endforeach
        </div>
        <form method="GET" action="{{ route('admin.user-subcrptions.index') }}" class="sl-search">
            <input type="hidden" name="status_filter" value="{{ $statusFilter }}">
            <input type="text" name="search" value="{{ $search }}" placeholder="Search customer name or phone">
            <button type="submit" class="sl-btn sl-btn-dark">Search</button>
            @if($search)
                <a href="{{ route('admin.user-subcrptions.index', ['status_filter' => $statusFilter]) }}" class="sl-btn">Clear</a>
            @endif
        </form>
    </div>

    <div class="sl-hint">
        <b>Record payment</b> shows only for cash-on-delivery plans that are still pending — use it after the driver has collected the cash. Card and KNET payments are marked paid automatically.
    </div>

    <div class="table-responsive">
        <table class="sl-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Customer</th>
                    <th>Plan</th>
                    <th>Area</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Personalized?</th>
                    <th>Coupon</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($userSubcrptions as $sub)
                @php
                    $start    = $sub->getRawOriginal('start_date') ? \Carbon\Carbon::parse($sub->getRawOriginal('start_date')) : null;
                    $end      = $sub->getRawOriginal('end_date')   ? \Carbon\Carbon::parse($sub->getRawOriginal('end_date'))   : null;
                    $hasEnded = $end && $end->lt($today);
                    $isEnded  = $sub->status === 'inactive' || ($sub->status === 'active' && $hasEnded);
                    $plan     = $sub->subcrption_plans;
                    $areaName = $sub->area->name ?? ($sub->address->area ?? null);
                    $gateway  = $sub->payment_gateway;
                    $paidVia  = [
                        'cash'               => 'Cash on delivery',
                        'hesabe_knet'        => 'KNET',
                        'hesabe_credit_card' => 'Credit card',
                        'hesabe_debit_card'  => 'Debit card',
                        'hesabe'             => 'Card',
                    ][$gateway] ?? ($gateway ? ucwords(str_replace('_', ' ', $gateway)) : null);
                    $canRecordPayment = $sub->payment !== 'paid' && $gateway === 'cash';
                @endphp
                <tr>
                    <td>
                        <a href="{{ route('admin.user-subcrptions.show', $sub->id) }}" class="sl-id">#{{ $sub->id }}</a>
                    </td>
                    <td>
                        <span class="sl-main">{{ $sub->user->name ?? '—' }}</span>
                        <span class="sl-muted">{{ $sub->user->mobile ?? 'No phone' }}</span>
                    </td>
                    <td>
                        <span class="sl-pill sl-p-violet">{{ $plan->title ?? '—' }}</span>
                        @if($plan)
                            <span class="sl-muted">
                                {{ $plan->durationLabel() }}
                                · {{ number_format($sub->price ?? 0, 3) }} {{ $sub->currency ?? 'KWD' }}
                            </span>
                        @endif
                    </td>
                    <td>
                        {{ $areaName ?? '—' }}
                    </td>
                    <td style="white-space:nowrap;">
                        {{ $start?->format('d M Y') ?? '—' }}
                        @if($start && $start->gt($today))
                            <span class="sl-muted">starts in {{ $today->diffInDays($start) }} {{ \Illuminate\Support\Str::plural('day', $today->diffInDays($start)) }}</span>
                        @endif
                    </td>
                    <td style="white-space:nowrap;">
                        {{ $end?->format('d M Y') ?? '—' }}
                        @if($end && ! $isEnded && $sub->status === 'active')
                            @php $left = $today->diffInDays($end); @endphp
                            <span class="sl-muted">{{ $left === 0 ? 'ends today' : $left . ' ' . \Illuminate\Support\Str::plural('day', $left) . ' left' }}</span>
                        @endif
                    </td>
                    <td>
                        @if($sub->payment === 'paid')
                            <span class="sl-pill sl-p-green">Paid</span>
                            <span class="sl-muted">{{ $paidVia ? 'via ' . $paidVia : 'payment received' }}</span>
                        @else
                            <span class="sl-pill sl-p-orange">{{ ucfirst($sub->payment ?? 'pending') }}</span>
                            <span class="sl-muted">{{ $gateway === 'cash' ? 'to collect on delivery' : 'awaiting payment' }}</span>
                        @endif
                    </td>
                    <td>
                        @if($isEnded)
                            <span class="sl-pill sl-p-gray">Ended</span>
                        @elseif($sub->is_paused)
                            <span class="sl-pill sl-p-amber">Paused</span>
                            @if($sub->paused_until)
                                <span class="sl-muted">until {{ \Carbon\Carbon::parse($sub->paused_until)->format('d M') }}</span>
                            @endif
                        @elseif($sub->status === 'active')
                            <span class="sl-pill sl-p-green">Active</span>
                        @elseif($sub->status === 'queued')
                            <span class="sl-pill sl-p-blue">Queued</span>
                            <span class="sl-muted">after current plan</span>
                        @else
                            <span class="sl-pill sl-p-gray">{{ ucfirst($sub->status ?? 'inactive') }}</span>
                        @endif
                    </td>
                    <td>
                        @if($sub->is_personalized)
                            <span class="sl-pill sl-p-blue">Yes</span>
                            <span class="sl-muted">Protein {{ $sub->protein ?? '—' }} · Carbs {{ $sub->carbs ?? '—' }}</span>
                        @else
                            <span class="sl-muted" style="margin-top:0;">No — standard plan</span>
                        @endif
                    </td>
                    <td>
                        @if($sub->coupon_code)
                            <span class="sl-pill sl-p-teal">{{ $sub->coupon_code }}</span>
                            @if($sub->discount_amount)
                                <span class="sl-muted">−{{ number_format($sub->discount_amount, 3) }} KWD</span>
                            @endif
                        @else
                            <span class="sl-muted" style="margin-top:0;">None</span>
                        @endif
                    </td>
                    <td>
                        <div class="sl-actions">
                            @can('user_subcrption_show')
                                <a href="{{ route('admin.user-subcrptions.show', $sub->id) }}" class="sl-act sl-act-view" title="Calendar, weekly plan, pauses and payment">View details</a>
                                @can('user_subcrption_edit')
                                    <a href="{{ route('admin.user-subcrptions.show', $sub->id) }}?manage=meals" class="sl-act sl-act-meals" title="Change this customer's meals week by week">Manage meals</a>
                                @endcan
                            @endcan
                            @if($canRecordPayment)
                                @can('user_subcrption_edit')
                                <form action="{{ route('admin.user-subcrptions.mark-paid', $sub->id) }}" method="POST" class="mark-paid-form">
                                    @csrf
                                    <button type="button" class="sl-act sl-act-pay swal-mark-paid-btn"
                                        data-name="{{ $sub->user->name ?? 'subscription #'.$sub->id }}">Record cash payment</button>
                                </form>
                                @endcan
                            @endif
                            @can('user_subcrption_delete')
                            <form action="{{ route('admin.user-subcrptions.destroy', $sub->id) }}" method="POST" class="delete-form">
                                @csrf @method('DELETE')
                                <button type="button" class="sl-act sl-act-del swal-delete-btn"
                                    data-name="{{ $sub->user->name ?? 'subscription #'.$sub->id }}">Delete</button>
                            </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="11" class="sl-empty">
                        <b>No subscriptions found</b>
                        @if($search)
                            Nothing matches "{{ $search }}".
                        @elseif($statusFilter !== 'all')
                            Try the "All" tab.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($userSubcrptions->hasPages())
    <div style="padding: 14px 18px; border-top: 1px solid #f3f4f6;">
        {{ $userSubcrptions->links('partials.pagination') }}
    </div>
    @endif
</div>

@endsection
@section('scripts')
<script>
document.querySelectorAll('.swal-mark-paid-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var name = this.dataset.name || 'this subscription';
        var f    = this.closest('.mark-paid-form');
        Swal.fire({
            title: 'Record payment received?',
            html: 'Mark the cash-on-delivery payment for <strong>' + name + '</strong> as paid?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#15803d',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, mark as paid',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
        }).then(function (result) {
            if (result.isConfirmed) f.submit();
        });
    });
});

document.querySelectorAll('.swal-delete-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var name = this.dataset.name || 'this subscription';
        var f    = this.closest('.delete-form');
        Swal.fire({
            title: 'Delete subscription?',
            html: 'Delete subscription for <strong>' + name + '</strong>?<br><span style="font-size:.85rem;color:#6b7280;">This action cannot be undone.</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
        }).then(function (result) {
            if (result.isConfirmed) f.submit();
        });
    });
});
</script>
@endsection
