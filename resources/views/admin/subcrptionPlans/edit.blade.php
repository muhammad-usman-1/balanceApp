@extends('layouts.admin')
@section('content')

@include('admin.subcrptionPlans._form', [
    'plan'        => $subcrptionPlan,
    'action'      => route('admin.subcrption-plans.update', [$subcrptionPlan->id]),
    'method'      => 'PUT',
    'heading'     => 'Edit Subscription Plan',
    'icon'        => 'fa-pen',
    'iconColor'   => '#b45309',
    'submitLabel' => 'Save changes',
])

@endsection
