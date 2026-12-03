@extends('layouts.admin')
@section('content')

@include('partials.idx-styles')
<style>
    .content-wrapper { background: #f5f6f8 !important; }

    .pl-head {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        margin-bottom: 16px; background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 18px 22px;
    }
    .pl-title { font-size: 1.35rem; font-weight: 700; color: #111827; margin: 0; }
    .pl-sub { font-size: .82rem; color: #6b7280; margin-top: 2px; }
    .pl-add { height: 38px; padding: 0 16px; border-radius: 10px; background: #16a34a; color: #fff !important; font-size: .84rem; font-weight: 600; display: inline-flex; align-items: center; gap: 6px; text-decoration: none !important; }
    .pl-add:hover { background: #15803d; }

    .pl-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; overflow: hidden; }
    .pl-toolbar { padding: 14px 18px; border-bottom: 1px solid #f0f0f0; display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
    .pl-tabs { display: flex; gap: 4px; background: #f3f4f6; padding: 4px; border-radius: 10px; flex-wrap: wrap; }
    .pl-tab { padding: 6px 14px; border-radius: 8px; font-size: .8rem; font-weight: 600; color: #4b5563; text-decoration: none !important; display: inline-flex; align-items: center; gap: 6px; }
    .pl-tab em { font-style: normal; font-size: .7rem; background: #e5e7eb; color: #374151; padding: 1px 7px; border-radius: 20px; }
    .pl-tab.active { background: #fff; color: #111827; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
    .pl-tab.active em { background: #16a34a; color: #fff; }
    .pl-hint { font-size: .76rem; color: #6b7280; margin-left: auto; }

    .pl-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .pl-table thead th { font-size: .68rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; background: #fafafa; padding: 10px 14px; border-bottom: 1px solid #eee; white-space: nowrap; }
    .pl-table tbody td { padding: 14px; border-bottom: 1px solid #f3f4f6; vertical-align: top; font-size: .82rem; color: #374151; }
    .pl-table tbody tr:hover td { background: #fcfcfd; }
    .pl-table tbody tr.is-off td { opacity: .65; }
    .pl-name { font-weight: 700; color: #111827; }
    .pl-ar { display: block; font-size: .76rem; color: #6b7280; margin-top: 2px; direction: rtl; text-align: left; }
    .pl-muted { display: block; font-size: .72rem; color: #9ca3af; margin-top: 2px; }
    .pl-desc { color: #6b7280; max-width: 260px; }
    .pl-price { font-weight: 700; color: #111827; white-space: nowrap; }
    .pl-pill { display: inline-block; font-size: .7rem; font-weight: 700; padding: 3px 9px; border-radius: 20px; white-space: nowrap; }
    .pl-weeks { background: #e0e7ff; color: #3730a3; }
    .pl-days  { background: #fef3c7; color: #b45309; }
    .pl-on    { background: #dcfce7; color: #15803d; }
    .pl-off   { background: #f3f4f6; color: #6b7280; }
    .pl-num   { display: inline-flex; align-items: center; justify-content: center; min-width: 28px; height: 24px; padding: 0 8px; border-radius: 8px; font-weight: 700; font-size: .78rem; }
    .pl-meal  { background: #dbeafe; color: #1d4ed8; }
    .pl-snack { background: #fef3c7; color: #b45309; }

    .pl-actions { display: flex; flex-direction: column; gap: 6px; min-width: 110px; }
    .pl-act { display: flex; align-items: center; justify-content: center; height: 30px; padding: 0 12px; border-radius: 8px; font-size: .74rem; font-weight: 600; border: 1px solid transparent; text-decoration: none !important; cursor: pointer; width: 100%; white-space: nowrap; }
    .pl-act-view { background: #111827; color: #fff; }
    .pl-act-view:hover { background: #1f2937; color: #fff; }
    .pl-act-edit { background: #eef2ff; color: #3730a3; border-color: #c7d2fe; }
    .pl-act-edit:hover { background: #e0e7ff; color: #3730a3; }
    .pl-act-del { background: #fff; color: #dc2626; border-color: #fecaca; }
    .pl-act-del:hover { background: #fef2f2; }
    .pl-actions form { margin: 0; }

    .pl-empty { text-align: center; padding: 48px 16px; color: #6b7280; font-size: .86rem; }
    .pl-empty b { display: block; color: #111827; font-size: 1rem; margin-bottom: 4px; }
</style>

<div class="pl-head">
    <div>
        <h1 class="pl-title"><i class="fas fa-layer-group mr-2" style="color:#4338ca;"></i>Subscription Plans</h1>
        <div class="pl-sub">Weekly plans, and day plans (e.g. a 1-day trial) that each customer can buy only once.</div>
    </div>
    @can('subcrption_plan_create')
        <a href="{{ route('admin.subcrption-plans.create') }}" class="pl-add"><i class="fas fa-plus"></i> Add plan</a>
    @endcan
</div>

@if(session('success'))
    <div class="idx-flash idx-flash-success" style="margin:0 0 14px;">{{ session('success') }}</div>
@endif

<div class="pl-card">
    <div class="pl-toolbar">
        <div class="pl-tabs">
            @foreach(['all' => 'All plans', 'weeks' => 'Weekly plans', 'days' => 'Day plans', 'inactive' => 'Inactive'] as $key => $label)
                <a href="{{ route('admin.subcrption-plans.index', $key === 'all' ? [] : ['type' => $key]) }}"
                   class="pl-tab {{ $type === $key ? 'active' : '' }}">{{ $label }} <em>{{ $counts[$key] }}</em></a>
            @endforeach
        </div>
        <span class="pl-hint">Customers on a plan = subscriptions running today.</span>
    </div>

    <div class="table-responsive">
        <table class="pl-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Description</th>
                    <th>Price (KWD)</th>
                    <th>Duration</th>
                    <th>Delivery days</th>
                    <th>Meals</th>
                    <th>Snacks</th>
                    <th>Customers</th>
                    <th>Active</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($subcrptionPlans as $plan)
                <tr class="{{ $plan->is_active ? '' : 'is-off' }}">
                    <td style="font-weight:700;color:#111827;">#{{ $plan->id }}</td>
                    <td>
                        <span class="pl-name">{{ $plan->title ?? '—' }}</span>
                        @if($plan->title_ar)
                            <span class="pl-ar">{{ $plan->title_ar }}</span>
                        @endif
                    </td>
                    <td class="pl-desc">{{ \Illuminate\Support\Str::limit($plan->description ?? '', 80) ?: '—' }}</td>
                    <td class="pl-price">{{ $plan->price ? number_format($plan->price, 3) : '—' }}</td>
                    <td>
                        @if($plan->hasDuration())
                            <span class="pl-pill {{ $plan->isDayPlan() ? 'pl-days' : 'pl-weeks' }}">{{ $plan->durationLabel() }}</span>
                            <span class="pl-muted">{{ $plan->isDayPlan() ? 'Day plan · once per customer' : 'Weekly plan' }}</span>
                        @else
                            <span class="pl-muted" style="margin-top:0;color:#dc2626;">Not set</span>
                        @endif
                    </td>
                    <td>
                        @if($plan->min_days || $plan->max_days)
                            {{ $plan->min_days && $plan->max_days && $plan->min_days != $plan->max_days
                                ? $plan->min_days . '–' . $plan->max_days
                                : ($plan->max_days ?: $plan->min_days) }} per week
                        @else
                            <span class="pl-muted" style="margin-top:0;">Any</span>
                        @endif
                    </td>
                    <td>
                        @if($plan->meal_count)
                            <span class="pl-num pl-meal">{{ $plan->meal_count }}</span>
                            <span class="pl-muted">per day</span>
                        @else — @endif
                    </td>
                    <td>
                        @if($plan->snack_count)
                            <span class="pl-num pl-snack">{{ $plan->snack_count }}</span>
                            <span class="pl-muted">per day</span>
                        @else — @endif
                    </td>
                    <td>
                        <span class="pl-name">{{ $plan->running_count }}</span>
                        <span class="pl-muted">{{ $plan->total_count }} total</span>
                    </td>
                    <td>
                        <span class="pl-pill {{ $plan->is_active ? 'pl-on' : 'pl-off' }}">{{ $plan->is_active ? 'Active' : 'Inactive' }}</span>
                        <span class="pl-muted">{{ $plan->is_active ? 'shown in the app' : 'hidden from the app' }}</span>
                    </td>
                    <td style="white-space:nowrap;color:#6b7280;">
                        {{ $plan->created_at ? \Carbon\Carbon::parse($plan->created_at)->format('d M Y') : '—' }}
                    </td>
                    <td>
                        <div class="pl-actions">
                            @can('subcrption_plan_show')
                                <a href="{{ route('admin.subcrption-plans.show', $plan->id) }}" class="pl-act pl-act-view">View</a>
                            @endcan
                            @can('subcrption_plan_edit')
                                <a href="{{ route('admin.subcrption-plans.edit', $plan->id) }}" class="pl-act pl-act-edit">Edit plan</a>
                            @endcan
                            @can('subcrption_plan_delete')
                                <form action="{{ route('admin.subcrption-plans.destroy', $plan->id) }}" method="POST" class="pl-delete-form">
                                    @csrf @method('DELETE')
                                    <button type="button" class="pl-act pl-act-del pl-delete-btn"
                                            data-name="{{ $plan->title }}" data-running="{{ $plan->running_count }}">Delete</button>
                                </form>
                            @endcan
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="12" class="pl-empty">
                        <b>No plans here</b>
                        @can('subcrption_plan_create')
                            Use "Add plan" to create one.
                        @endcan
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($subcrptionPlans->hasPages())
    <div style="padding: 14px 18px; border-top: 1px solid #f3f4f6;">
        {{ $subcrptionPlans->links('partials.pagination') }}
    </div>
    @endif
</div>

@endsection
@section('scripts')
@parent
<script>
document.querySelectorAll('.pl-delete-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var name    = this.dataset.name || 'this plan';
        var running = parseInt(this.dataset.running || '0', 10);
        var form    = this.closest('.pl-delete-form');
        Swal.fire({
            title: 'Delete plan?',
            html: 'Delete <strong>' + name + '</strong>?' + (running > 0
                ? '<br><span style="font-size:.85rem;color:#b45309;">' + running + ' customer(s) are on this plan right now. Their plans keep running.</span>'
                : ''),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, delete it',
            cancelButtonText: 'Cancel',
            reverseButtons: true,
        }).then(function (result) {
            if (result.isConfirmed) form.submit();
        });
    });
});
</script>
@endsection
