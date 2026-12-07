<?php

declare(strict_types=1);

/*
 * Kategori website resmi dari atasan (dokumen "Kategori Website", Desember 2026).
 * Tambah/ubah kategori cukup di file ini.
 *
 * - key (kunci array) : disimpan di kolom projects.website_category, jangan diubah setelah dipakai.
 * - label             : nama yang tampil di aplikasi dan dikirim ke brief mockup.
 * - types             : pilihan "Jenis Website" untuk kategori ini, disimpan di projects.type.
 * - icon              : ikon Boxicons.
 * - local             : true jika bisnis biasanya punya lokasi fisik (dipakai cek schema LocalBusiness).
 */

return [
    'hospitality' => [
        'label' => 'Hospitality & Hotel',
        'types' => ['Hotel', 'Resort', 'Villa', 'Guest House'],
        'icon' => 'bx-hotel',
        'local' => true,
    ],
    'travel' => [
        'label' => 'Travel & Tourism',
        'types' => ['Travel Agent', 'Tour Operator', 'Paket Wisata'],
        'icon' => 'bx-trip',
        'local' => true,
    ],
    'restaurant' => [
        'label' => 'Restaurant & F&B',
        'types' => ['Restaurant', 'Cafe', 'Beach Club', 'Catering'],
        'icon' => 'bx-restaurant',
        'local' => true,
    ],
    'diving' => [
        'label' => 'Diving & Marine Tourism',
        'types' => ['Diving Center', 'Snorkeling', 'Watersport'],
        'icon' => 'bx-water',
        'local' => true,
    ],
    'real_estate' => [
        'label' => 'Real Estate & Property',
        'types' => ['Property', 'Villa Rental', 'Developer'],
        'icon' => 'bx-building-house',
        'local' => true,
    ],
    'corporate' => [
        'label' => 'Corporate & Company Profile',
        'types' => ['Website Profil Perusahaan'],
        'icon' => 'bx-buildings',
        'local' => false,
    ],
    'ecommerce' => [
        'label' => 'E-Commerce',
        'types' => ['Online Shop', 'Katalog Produk', 'Marketplace'],
        'icon' => 'bx-cart',
        'local' => false,
    ],
    'health' => [
        'label' => 'Health & Wellness',
        'types' => ['Spa', 'Klinik', 'Wellness', 'Yoga'],
        'icon' => 'bx-spa',
        'local' => true,
    ],
    'education' => [
        'label' => 'Education & Training',
        'types' => ['Sekolah', 'Kursus', 'Training Center'],
        'icon' => 'bx-book-reader',
        'local' => true,
    ],
    'automotive' => [
        'label' => 'Automotive',
        'types' => ['Rental Mobil', 'Dealer', 'Automotive Service'],
        'icon' => 'bx-car',
        'local' => true,
    ],
    'event' => [
        'label' => 'Entertainment & Event',
        'types' => ['Event Organizer', 'Wedding', 'Entertainment'],
        'icon' => 'bx-party',
        'local' => false,
    ],
    'personal_brand' => [
        'label' => 'Lifestyle & Personal Brand',
        'types' => ['Personal Website', 'Influencer', 'Portfolio'],
        'icon' => 'bx-user-circle',
        'local' => false,
    ],
    'digital_business' => [
        'label' => 'Digital Business',
        'types' => ['Digital Agency', 'IT Services', 'Software Company'],
        'icon' => 'bx-code-alt',
        'local' => false,
    ],
    'non_profit' => [
        'label' => 'Non-Profit & Organization',
        'types' => ['Yayasan', 'Komunitas', 'Organisasi'],
        'icon' => 'bx-donate-heart',
        'local' => false,
    ],
];
