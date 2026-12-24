@extends('layouts.app')

@section('content')
<div class="max-w-md mx-auto space-y-6 py-6">
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 sm:p-8 shadow-sm border border-slate-200/80 dark:border-slate-800 space-y-6">
        <div class="text-center space-y-1">
            <div class="w-12 h-12 rounded-2xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 border border-teal-100 dark:border-teal-800/80 flex items-center justify-center mx-auto mb-3">
                <x-lucide-user-check class="w-6 h-6" />
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Complete Account Setup</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">You have been invited to join Fishing Logbook</p>
        </div>

        <form method="POST" action="{{ request()->fullUrl() }}" class="space-y-4">
            @csrf

            <!-- Name Input -->
            <div class="space-y-1.5">
                <label for="name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Full Name</label>
                <div class="relative">
                    <input id="name" type="text" class="w-full h-11 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-colors {{ $errors->has('name') ? 'border-rose-500' : '' }}" name="name" value="{{ old('name', $name ?? '') }}" required autofocus placeholder="John Doe">
                    <x-lucide-user class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                </div>
                @if ($errors->has('name'))
                    <p class="text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1">{{ $errors->first('name') }}</p>
                @endif
            </div>

            <!-- Email Address Input -->
            <div class="space-y-1.5">
                <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">E-Mail Address</label>
                <div class="relative">
                    <input id="email" type="email" class="w-full h-11 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-colors {{ $errors->has('email') ? 'border-rose-500' : '' }}" name="email" value="{{ old('email', $email ?? '') }}" required readonly placeholder="name@example.com">
                    <x-lucide-mail class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                </div>
                @if ($errors->has('email'))
                    <p class="text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1">{{ $errors->first('email') }}</p>
                @endif
            </div>

            <!-- Password Input -->
            <div class="space-y-1.5">
                <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Password</label>
                <div class="relative">
                    <input id="password" type="password" class="w-full h-11 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-colors {{ $errors->has('password') ? 'border-rose-500' : '' }}" name="password" required placeholder="••••••••">
                    <x-lucide-lock class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                </div>
                @if ($errors->has('password'))
                    <p class="text-xs font-semibold text-rose-600 dark:text-rose-400 mt-1">{{ $errors->first('password') }}</p>
                @endif
            </div>

            <!-- Confirm Password Input -->
            <div class="space-y-1.5">
                <label for="password-confirm" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Confirm Password</label>
                <div class="relative">
                    <input id="password-confirm" type="password" class="w-full h-11 pl-10 pr-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-950/80 text-slate-800 dark:text-slate-100 placeholder-slate-400 dark:placeholder-slate-500 text-sm focus:ring-2 focus:ring-teal-500/20 focus:border-teal-500 transition-colors" name="password_confirmation" required placeholder="••••••••">
                    <x-lucide-shield-check class="w-4 h-4 text-slate-400 absolute left-3.5 top-3.5" />
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <button type="submit" class="w-full py-3 px-4 bg-teal-600 hover:bg-teal-500 text-white font-bold text-sm rounded-xl shadow-md shadow-teal-900/10 active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <x-lucide-check-circle-2 class="w-4 h-4" />
                    <span>Set Password & Activate</span>
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
