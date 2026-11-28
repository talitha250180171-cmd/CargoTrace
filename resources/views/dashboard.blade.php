@extends('layouts.app')

@section('title', 'Dashboard - CargoTrace')

@section('content')
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <h1 class="text-2xl font-bold text-slate-900 mb-2">CargoTrace Dashboard</h1>
    <p class="text-sm text-slate-600 mb-6">
        Welcome, <span class="font-medium text-slate-900">{{ $user->name }}</span>.
        Your active role is <span class="font-semibold">{{ $user->role->label() }}</span>.
    </p>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
        <div class="rounded-lg border border-slate-200 p-4 bg-slate-50">
            <div class="text-slate-500">Scenario Route Focus (Provisional)</div>
            <div class="mt-1 font-semibold text-slate-900">{{ config('cargotrace.scenario.route_focus') }}</div>
        </div>
        <div class="rounded-lg border border-slate-200 p-4 bg-slate-50">
            <div class="text-slate-500">Alert Delay Threshold (Provisional)</div>
            <div class="mt-1 font-semibold text-slate-900">{{ config('cargotrace.scenario.delay_threshold_hours') }} hours</div>
        </div>
        <div class="rounded-lg border border-slate-200 p-4 bg-slate-50">
            <div class="text-slate-500">Target KPI (Provisional)</div>
            <div class="mt-1 font-semibold text-slate-900">{{ config('cargotrace.scenario.kpi_name') }}</div>
        </div>
    </div>
</div>
@endsection
