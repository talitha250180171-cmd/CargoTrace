@extends('layouts.app')

@section('title', 'Register - CargoTrace')

@section('content')
<div class="max-w-md mx-auto bg-white rounded-xl border border-slate-200 shadow-sm p-6">
    <h1 class="text-xl font-semibold text-slate-900 mb-1">Create Customer Account</h1>
    <p class="text-sm text-slate-500 mb-6">Public registration creates a Customer account to track your shipments.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-slate-700 mb-1">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
            <input id="password" name="password" type="password" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-slate-700 mb-1">Confirm Password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
        </div>

        <button type="submit" class="w-full rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">
            Register
        </button>
    </form>

    <p class="mt-4 text-center text-sm text-slate-600">
        Already registered?
        <a href="{{ route('login') }}" class="font-medium text-slate-900 underline">Login</a>
    </p>
</div>
@endsection
