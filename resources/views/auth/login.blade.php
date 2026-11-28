@extends('layouts.app')

@section('title', 'Login - CargoTrace')

@section('content')
<div class="max-w-md mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <h1 class="text-xl font-semibold text-slate-900 mb-1">Login to CargoTrace</h1>
    <p class="text-sm text-slate-500 mb-6">Sign in to access your shipment visibility dashboard.</p>

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" name="password" type="password" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <div class="flex items-center gap-2">
            <input id="remember" name="remember" type="checkbox" value="1" class="rounded border-slate-300">
            <label for="remember" class="text-sm text-slate-600">Remember me</label>
        </div>

        <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Login
        </button>
    </form>

    <p class="mt-4 text-center text-sm text-slate-600">
        Don't have an account?
        <a href="{{ route('register') }}" class="font-medium text-slate-900 underline">Register as Customer</a>
    </p>
</div>
@endsection
