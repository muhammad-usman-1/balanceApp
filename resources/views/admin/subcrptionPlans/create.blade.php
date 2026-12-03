@extends('layouts.admin')
@section('content')

@include('admin.subcrptionPlans._form', [
    'plan'        => null,
    'action'      => route('admin.subcrption-plans.store'),
    'method'      => 'POST',
    'heading'     => 'Add Subscription Plan',
    'icon'        => 'fa-plus-circle',
    'iconColor'   => '#16a34a',
    'submitLabel' => 'Create plan',
])

@endsection
