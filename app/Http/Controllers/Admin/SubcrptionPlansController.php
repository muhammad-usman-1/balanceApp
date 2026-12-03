<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MassDestroySubcrptionPlanRequest;
use App\Http\Requests\StoreSubcrptionPlanRequest;
use App\Http\Requests\UpdateSubcrptionPlanRequest;
use App\Models\SubcrptionPlan;
use Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SubcrptionPlansController extends Controller
{
    public function index(Request $request)
    {
        abort_if(Gate::denies('subcrption_plan_access'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $type  = in_array($request->get('type'), ['weeks', 'days', 'inactive'], true) ? $request->get('type') : 'all';
        $today = now()->toDateString();

        $counts = [
            'all'      => SubcrptionPlan::count(),
            'weeks'    => SubcrptionPlan::where('duration_type', '!=', 'days')->count(),
            'days'     => SubcrptionPlan::where('duration_type', 'days')->count(),
            'inactive' => SubcrptionPlan::where('is_active', false)->count(),
        ];

        $subcrptionPlans = SubcrptionPlan::query()
            ->when($type === 'weeks', fn ($q) => $q->where('duration_type', '!=', 'days'))
            ->when($type === 'days', fn ($q) => $q->where('duration_type', 'days'))
            ->when($type === 'inactive', fn ($q) => $q->where('is_active', false))
            ->withCount([
                'subscriptions as running_count' => fn ($q) => $q->where('status', 'active')->whereDate('end_date', '>=', $today),
                'subscriptions as total_count',
            ])
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.subcrptionPlans.index', compact('subcrptionPlans', 'counts', 'type'));
    }

    public function create()
    {
        abort_if(Gate::denies('subcrption_plan_create'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.subcrptionPlans.create');
    }

    public function store(StoreSubcrptionPlanRequest $request)
    {
        $subcrptionPlan = SubcrptionPlan::create($this->planData($request));

        return redirect()->route('admin.subcrption-plans.index');
    }

    public function edit(SubcrptionPlan $subcrptionPlan)
    {
        abort_if(Gate::denies('subcrption_plan_edit'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.subcrptionPlans.edit', compact('subcrptionPlan'));
    }

    public function update(UpdateSubcrptionPlanRequest $request, SubcrptionPlan $subcrptionPlan)
    {
        $subcrptionPlan->update($this->planData($request));

        return redirect()->route('admin.subcrption-plans.index');
    }

    public function show(SubcrptionPlan $subcrptionPlan)
    {
        abort_if(Gate::denies('subcrption_plan_show'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        return view('admin.subcrptionPlans.show', compact('subcrptionPlan'));
    }

    public function destroy(SubcrptionPlan $subcrptionPlan)
    {
        abort_if(Gate::denies('subcrption_plan_delete'), Response::HTTP_FORBIDDEN, '403 Forbidden');

        $subcrptionPlan->delete();

        return back();
    }

    /**
     * Day plans are a fixed number of delivery days: they have no weeks and no
     * days-per-week limits. Weekly plans have no day count.
     */
    private function planData(Request $request): array
    {
        $data = $request->all();

        if (($data['duration_type'] ?? 'weeks') === SubcrptionPlan::DURATION_DAYS) {
            $data['no_of_weeks'] = null;
            $data['min_days']    = null;
            $data['max_days']    = null;
        } else {
            $data['no_of_days'] = null;
        }

        return $data;
    }

    public function massDestroy(MassDestroySubcrptionPlanRequest $request)
    {
        $subcrptionPlans = SubcrptionPlan::find(request('ids'));

        foreach ($subcrptionPlans as $subcrptionPlan) {
            $subcrptionPlan->delete();
        }

        return response(null, Response::HTTP_NO_CONTENT);
    }
}
