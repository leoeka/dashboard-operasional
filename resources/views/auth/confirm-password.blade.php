@extends('layouts.auth')
@section('title', 'Konfirmasi Password')

@section('content')
    <div class="max-w-sm w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xl overflow-hidden">

        <div class="p-6 pb-0">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Konfirmasi password</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Area ini aman. Masukan password Anda lagi untuk lanjut.</p>
        </div>

        <div class="p-6">
            <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">Password</label>
                    <x-text-input id="password" name="password" type="password" required
                        autocomplete="current-password" placeholder="Password akun Anda" />
                    <x-input-error :messages="$errors->get('password')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between">
                    <a class="inline-flex items-center px-1 min-h-11 text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline"
                        href="{{ route('login') }}">Batal</a>

                    <x-primary-button>Konfirmasi</x-primary-button>
                </div>
            </form>
        </div>
    </div>
@endsection
