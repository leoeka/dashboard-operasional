<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di lokal lewat ngrok (HTTPS → http://localhost), isi TRUSTED_PROXIES=*
        // supaya link yang dibuat Laravel ikut HTTPS. Kosongkan di server cPanel.
        if ($proxies = env('TRUSTED_PROXIES')) {
            $middleware->trustProxies(at: $proxies === '*' ? '*' : array_map('trim', explode(',', $proxies)));
        }
    })
    
    ->withExceptions(function (Exceptions $exceptions): void {
        // Unggahan yang melebihi post_max_size server ditolak PHP sebelum sampai ke
        // validasi Laravel, sehingga dulu muncul halaman mentah "413 Content Too Large".
        // Kembalikan pengguna ke form dengan pesan yang jelas.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            $limit = ini_get('post_max_size') ?: '-';
            $message = "Total ukuran file yang diunggah melebihi batas server ({$limit}). "
                . 'Isian form belum tersimpan. Kecilkan ukuran gambar atau unggah sebagian file dulu, lalu kirim lagi.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 413);
            }

            return redirect()->back()->with('error', $message);
        });
    })->create();
