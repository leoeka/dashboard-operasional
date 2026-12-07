@extends('layouts.auth')
@section('title', 'Lupa Password')

@section('content')
    <div class="w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xl overflow-hidden">

        <div class="px-6 pt-7 sm:px-8">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">Atur ulang password</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Tautan reset dikirim ke email akun Anda</p>
        </div>

        <div class="px-6 pb-7 sm:px-8 sm:pb-8">
            @if (session('status'))
                <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-md border-l-4 border-l-emerald-700 p-4">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Email</label>
                    <x-text-input id="email" name="email" type="email" :value="old('email')" required autofocus
                        placeholder="nama@perusahaan.com" class="dark:border-slate-700 dark:bg-slate-950 dark:text-slate-100" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>

                <div class="flex items-center justify-between">
                    <a class="inline-flex items-center px-1 min-h-11 text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline"
                        href="{{ route('login') }}">Kembali ke login</a>

                    <x-primary-button>Kirim tautan</x-primary-button>
                </div>
            </form>
        </div>
    </div>
@endsection
