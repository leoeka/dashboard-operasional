<?php

declare(strict_types=1);

/*
 * Renewal & Maintenance.
 */
return [

    /*
     * approval : email reminder + invoice ke klien disiapkan sistem, admin cek lalu klik kirim (default).
     * auto     : langsung terkirim sesuai jadwal (perilaku lama Finance).
     */
    'client_email_mode' => env('RENEWAL_CLIENT_EMAIL_MODE', 'approval'),

    /*
     * Jadwal reminder (hari sebelum jatuh tempo) per jenis layanan. Jenis yang
     * tidak tercantum memakai jadwal siklusnya (yearly / monthly). Invoice
     * perpanjangan terbit pada hari reminder terbesar.
     */
    'reminder_days' => [
        'domain' => [30, 14, 7, 3],
        'hosting' => [30, 14, 7, 3],
        'ssl' => [30, 14, 7, 3],
    ],
    'reminder_days_by_cycle' => [
        'yearly' => [30, 14, 7, 3],
        'monthly' => [7, 3, 1],
    ],

    // Penerima notifikasi internal (pisahkan dengan koma). Kosong = hanya tampil di dashboard.
    'notify_email' => env('RENEWAL_NOTIFY_EMAIL'),

    // Pilihan rentang di dashboard jatuh tempo.
    'windows' => [7, 14, 30, 60],

    // Pipeline status renewal (REN-05), berurutan.
    'case_statuses' => [
        'perlu_dihubungi' => ['label' => 'Perlu dihubungi', 'color' => 'slate'],
        'penawaran_dikirim' => ['label' => 'Penawaran dikirim', 'color' => 'blue'],
        'menunggu_pembayaran' => ['label' => 'Menunggu pembayaran', 'color' => 'amber'],
        'lunas' => ['label' => 'Lunas', 'color' => 'emerald'],
        'diperpanjang' => ['label' => 'Diperpanjang', 'color' => 'emerald'],
        'tidak_diperpanjang' => ['label' => 'Tidak diperpanjang', 'color' => 'red'],
    ],

    // Uptime & SSL (REN-07).
    'uptime' => [
        'interval_minutes' => 10,
        // Website dianggap down setelah gagal sekian kali berturut-turut (menghindari alarm palsu).
        'failures_before_alert' => 2,
        'timeout' => 15,
        // Respons lebih lambat dari ini (ms) dicatat "lambat", bukan down.
        'slow_ms' => 5000,
    ],
    'ssl_alert_days' => [30, 14, 7, 3],

    // Maintenance berkala (REN-06).
    'maintenance_types' => [
        'backup' => 'Backup website',
        'update_cms' => 'Update CMS / plugin',
        'security_review' => 'Security review',
        'broken_link_check' => 'Cek broken link',
        'form_check' => 'Cek form & email',
        'other' => 'Lainnya',
    ],
    'maintenance_frequencies' => [
        'weekly' => 'Mingguan',
        'monthly' => 'Bulanan',
        'quarterly' => '3 bulanan',
        'yearly' => 'Tahunan',
    ],
    'maintenance_statuses' => [
        'todo' => ['label' => 'Belum dikerjakan', 'color' => 'slate'],
        'in_progress' => ['label' => 'Sedang dikerjakan', 'color' => 'blue'],
        'done' => ['label' => 'Selesai', 'color' => 'emerald'],
        'skipped' => ['label' => 'Dilewati', 'color' => 'amber'],
    ],
    // Tugas berulang dibuat sekian hari sebelum jatuh tempo.
    'maintenance_lead_days' => 3,
];
