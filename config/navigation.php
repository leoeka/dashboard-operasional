<?php

declare(strict_types=1);

return [

    /*
     * Menu samping aplikasi. Ditambah halaman = tambah satu baris di sini,
     * tidak lagi menyunting layouts/app.blade.php.
     *
     * - group  : judul kelompok menu di sidebar (urutan kelompok mengikuti urutan baris pertama).
     * - route  : nama route tujuan (tidak boleh diubah tanpa mengubah routes/web.php).
     * - active : pola nama route yang membuat menu ini menyala (opsional, default = route).
     */

    'menu' => [
        ['group' => 'Ringkasan', 'label' => 'Dashboard Utama', 'route' => 'dashboard', 'icon' => 'bx-grid-alt'],

        ['group' => 'Klien & Produksi', 'label' => 'Clients & CRM', 'route' => 'pages.crm', 'icon' => 'bx-group', 'active' => ['pages.crm', 'pages.crm-view'], 'badge' => 'clients'],
        ['group' => 'Klien & Produksi', 'label' => 'Proyek Web & SEO', 'route' => 'pages.projects', 'icon' => 'bx-briefcase', 'active' => ['pages.projects', 'pages.projects.*', 'pages.project-workspace', 'pages.workshop'], 'badge' => 'active_projects'],

        ['group' => 'Project', 'label' => 'Project SEO Exito', 'route' => 'pages.seo-analysis', 'icon' => 'bx-check-shield', 'active' => ['pages.seo-analysis', 'pages.seo-analysis.*'], 'badge' => 'seo_dot'],
        ['group' => 'Project', 'label' => 'Analisa Kompetitor', 'route' => 'pages.project-workspace', 'icon' => 'bx-target-lock', 'active' => ['__never__'], 'badge' => 'research'],

        ['group' => 'Project', 'label' => 'Artikel SEO Checker', 'route' => 'articles.index', 'icon' => 'bx-file-find', 'active' => ['articles.*']],

        ['group' => 'Media Sosial', 'label' => 'Instagram Studio', 'route' => 'instagram.index', 'icon' => 'bxl-instagram', 'active' => ['instagram.*']],

        ['group' => 'Website Klien', 'label' => 'Website & Maintenance', 'route' => 'renewal.websites.index', 'icon' => 'bx-wrench', 'active' => ['renewal.websites.*', 'renewal.maintenance', 'renewal.maintenance.*', 'renewal.uptime', 'renewal.alerts', 'renewal.alerts.*']],

        ['group' => 'Keuangan Agensi', 'label' => 'Finance & Pemasukan', 'route' => 'pages.finance', 'icon' => 'bx-wallet', 'active' => ['pages.finance', 'pages.finance.*', 'renewal.index', 'renewal.approvals.*', 'renewal.cases.*', 'renewal.invoice-pdf']],
    ],

];
