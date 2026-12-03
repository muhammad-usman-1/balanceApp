<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSubcrptionPlanRequest;
use App\Http\Requests\UpdateSubcrptionPlanRequest;
use App\Http\Resources\Admin\SubcrptionPlanResource;
use App\Models\SubcrptionPlan;
use App\Models\UserSubcrption;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SubcrptionPlansApiController extends Controller
{
    /**
     * Public list of active plans. When the app sends the customer's login
     * token (Authorization: Bearer ...), each plan also says whether this
     * customer already bought it — so used one-time (day) plans can be hidden.
     */
    public function index()
    {
        $plans = SubcrptionPlan::where('is_active', true)->get();
        $this->markUsage($plans);

        return SubcrptionPlanResource::collection($plans);
    }

    public function store(StoreSubcrptionPlanRequest $request)
    {
        $subcrptionPlan = SubcrptionPlan::create($request->all());

        return (new SubcrptionPlanResource($subcrptionPlan))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(SubcrptionPlan $subcrptionPlan)
    {
        $this->markUsage(collect([$subcrptionPlan]));

        return new SubcrptionPlanResource($subcrptionPlan);
    }

    /** Optional customer token -> set already_used on each plan (null when not logged in). */
    private function markUsage($plans): void
    {
        $userId = auth('sanctum')->id();
        $used   = $userId
            ? UserSubcrption::where('user_id', $userId)->whereIn('subcrption_plans_id', $plans->pluck('id'))->pluck('subcrption_plans_id')->unique()->all()
            : null;

        foreach ($plans as $plan) {
            $plan->setAttribute('already_used', $used === null ? null : in_array($plan->id, $used));
        }
    }

    public function update(UpdateSubcrptionPlanRequest $request, SubcrptionPlan $subcrptionPlan)
    {
        $subcrptionPlan->update($request->all());

        return (new SubcrptionPlanResource($subcrptionPlan))
            ->response()
            ->setStatusCode(Response::HTTP_ACCEPTED);
    }

    public function destroy(SubcrptionPlan $subcrptionPlan)
    {
        $subcrptionPlan->delete();

        return response(null, Response::HTTP_NO_CONTENT);
    }
}
