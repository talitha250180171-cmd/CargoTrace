@extends('layouts.app')

@section('title', 'Register - CargoTrace')

@section('content')
<div class="bg-white rounded-2xl border border-purple-100 shadow-lg shadow-purple-900/5 p-7 sm:p-9">
    <div class="mb-7">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#1B1035] px-3 py-1 text-[11px] font-semibold text-[#E5C76B] mb-3">
            <span class="w-1.5 h-1.5 rounded-full bg-[#E5C76B]"></span>
            <span>Customer Onboarding</span>
        </span>
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Create Customer Account</h1>
        <p class="text-sm text-slate-500 mt-1">Public registration creates a Customer account to track your shipments.</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <div>
            <label for="name" class="block text-sm font-semibold text-slate-700 mb-1.5">Full Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus
                placeholder="Enter your full name"
                class="w-full rounded-xl border border-purple-200/80 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none transition-all">
        </div>

        <div>
            <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email Address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required
                placeholder="name@company.com"
                class="w-full rounded-xl border border-purple-200/80 bg-[#F9F7FD] px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none transition-all">
        </div>

        <div>
            <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Password</label>
            <div class="relative">
                <input id="password" name="password" type="password" required
                    placeholder="Minimum 8 characters"
                    class="w-full rounded-xl border border-purple-200/80 bg-[#F9F7FD] pl-3.5 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none transition-all">
                <button type="button"
                        onclick="togglePasswordVisibility('password', this)"
                        aria-label="Show password"
                        class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#1B1035] focus:outline-none">
                    <svg data-eye-show class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg data-eye-hide class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-1.5">Confirm Password</label>
            <div class="relative">
                <input id="password_confirmation" name="password_confirmation" type="password" required
                    placeholder="Re-enter your password"
                    class="w-full rounded-xl border border-purple-200/80 bg-[#F9F7FD] pl-3.5 pr-11 py-2.5 text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#5B21B6] focus:ring-2 focus:ring-purple-500/15 focus:outline-none transition-all">
                <button type="button"
                        onclick="togglePasswordVisibility('password_confirmation', this)"
                        aria-label="Show password"
                        class="absolute inset-y-0 right-0 px-3 flex items-center text-slate-400 hover:text-[#1B1035] focus:outline-none">
                    <svg data-eye-show class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    <svg data-eye-hide class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/>
                    </svg>
                </button>
            </div>
        </div>

        <button type="submit"
                class="w-full rounded-xl bg-gradient-to-r from-[#1B1035] to-[#3B1E75] px-4 py-3 text-sm font-semibold text-white hover:brightness-110 shadow-md shadow-purple-950/15 ring-1 ring-[#E5C76B]/40 transition-all">
            Create Account
        </button>
    </form>

    <div class="mt-6 pt-5 border-t border-purple-100 text-center text-sm text-slate-500">
        Already registered?
        <a href="{{ route('login') }}" class="font-semibold text-[#4C1D95] hover:text-[#1B1035] hover:underline">
            Sign In
        </a>
    </div>
</div>
@endsection
