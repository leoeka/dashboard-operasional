@extends('layouts.auth')
@section('title', 'Login')

@section('content')
    <div class="w-full bg-white dark:bg-slate-900 rounded-2xl border border-slate-200 dark:border-slate-800 shadow-xl overflow-hidden">

        <div class="px-6 py-7 sm:px-8 sm:py-8">
            <div class="mb-6">
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Masuk ke SiteFlow</h1>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Masuk dengan akun Anda untuk melanjutkan ke dashboard operasional.</p>
            </div>
            @if (session('status'))
                <div class="mb-4 text-sm text-emerald-700 bg-emerald-50 rounded-md border-l-4 border-l-emerald-700 p-4">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 dark:bg-red-950/30 dark:border-red-900 p-4 text-sm text-red-700 dark:text-red-300" role="alert">
                    <p class="font-semibold">Tidak dapat masuk. Periksa kembali data akun Anda.</p>
                    <ul class="mt-2 list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="username" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">Username</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500">
                            <i class='bx bx-user text-xl' aria-hidden="true"></i>
                        </span>
                        <input id="username" type="text" name="username" value="{{ old('username') }}" required autofocus
                            placeholder="Masukkan username"
                            class="w-full pl-12 pr-4 min-h-12 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 text-sm bg-white dark:bg-slate-950 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition placeholder:text-slate-500" />
                    </div>
                    @error('username')
                        <p class="mt-2 text-xs text-red-700 flex items-center gap-2">
                            <i class='bx bx-error-circle' aria-hidden="true"></i> {{ $message }}
                        </p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">Password</label>
                    <div class="relative" x-data="{ showPassword: false }">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-slate-500">
                            <i class='bx bx-lock-alt text-xl' aria-hidden="true"></i>
                        </span>
                        <input id="password" :type="showPassword ? 'text' : 'password'" type="password" name="password" required
                            placeholder="Masukkan password"
                            class="w-full pl-12 pr-12 min-h-12 rounded-xl border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-100 text-sm bg-white dark:bg-slate-950 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500 transition placeholder:text-slate-500" />
                        <button type="button" @click="showPassword = !showPassword" :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                            class="absolute inset-y-0 right-0 inline-flex w-11 items-center justify-center text-slate-500 hover:text-brand-600">
                            <i class='bx' :class="showPassword ? 'bx-show' : 'bx-hide'" aria-hidden="true"></i>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-2 text-xs text-red-700 flex items-center gap-2">
                            <i class='bx bx-error-circle' aria-hidden="true"></i> {{ $message }}
                        </p>
                    @enderror
                </div>

                <div class="flex items-center justify-between">
                    <label for="remember_me"
                        class="inline-flex items-center gap-2 cursor-pointer min-h-11 px-1 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <input id="remember_me" type="checkbox" name="remember"
                            class="w-5 h-5 rounded-md border-slate-500 text-brand-600 focus:outline-none focus:ring-2 focus:ring-brand-500">
                        Ingat saya
                    </label>

                    @if (Route::has('password.request'))
                        <a class="inline-flex items-center px-1 min-h-11 text-xs font-semibold text-brand-600 hover:text-brand-700 hover:underline"
                            href="{{ route('password.request') }}">
                            Lupa password?
                        </a>
                    @endif
                </div>

                <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-3 text-sm font-semibold text-white hover:bg-brand-700 transition focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-brand-500">
                    <span>Masuk</span>
                </button>
            </form>
        </div>

        <div class="bg-slate-50 dark:bg-slate-950 border-t border-slate-100 dark:border-slate-800 px-6 py-4 text-center">
            <p class="text-xs text-slate-600 dark:text-slate-400">&copy; {{ date('Y') }} PT. Exito Bali Digital</p>
        </div>
    </div>
@endsection
