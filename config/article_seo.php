<?php

declare(strict_types=1);

/*
 * Aturan Article SEO Checker.
 *
 * Semua angka di sini adalah PANDUAN editorial, bukan aturan Google. Tool
 * menandainya "perlu review", bukan "gagal", dan editor tetap yang memutuskan.
 * Ubah angka atau tambah jenis artikel di sini; tidak perlu menyentuh kode.
 */
return [

    // Jenis artikel = profil checklist. Dipilih per artikel di form.
    'profiles' => [
        'blog' => [
            'label' => 'Artikel blog',
            'min_words' => 600,
            'single_h1' => true,
            'require_internal_link' => true,
            'require_external_link' => false,
            'require_image' => true,
            'require_faq' => false,
            'max_density' => 3.0,
        ],
        'pillar' => [
            'label' => 'Artikel pilar / panduan lengkap',
            'min_words' => 1500,
            'single_h1' => true,
            'require_internal_link' => true,
            'require_external_link' => true,
            'require_image' => true,
            'require_faq' => true,
            'max_density' => 2.5,
        ],
        'landing' => [
            'label' => 'Halaman layanan / landing page',
            'min_words' => 300,
            'single_h1' => true,
            'require_internal_link' => true,
            'require_external_link' => false,
            'require_image' => true,
            'require_faq' => false,
            'max_density' => 3.5,
        ],
        'news' => [
            'label' => 'Berita / update singkat',
            'min_words' => 300,
            'single_h1' => true,
            'require_internal_link' => false,
            'require_external_link' => false,
            'require_image' => true,
            'require_faq' => false,
            'max_density' => 3.0,
        ],
    ],

    // Panjang karakter yang biasanya tampil utuh di hasil Google (panduan tampilan).
    'meta_title' => ['min' => 30, 'max' => 60],
    'meta_description' => ['min' => 70, 'max' => 160],
    'slug_max' => 75,

    // Cek kemiripan konten (ART-01).
    'similarity' => [
        // Persentase gabungan di atas angka ini ditandai "perlu ditinjau".
        'review_above' => 15,
        // Satu kalimat dianggap cocok bila minimal sekian bagian frasanya ada di sumber.
        'passage_ratio' => 0.5,
        // Jumlah kalimat yang dicari di Google dan jumlah sumber maksimal yang dibuka.
        'sample_sentences' => 5,
        'max_sources' => 8,
        'gemini_model' => env('ARTICLE_SIMILARITY_MODEL', 'gemini-3.6-flash'),
    ],

    // Cek status link (ART-06).
    'link_check' => [
        'max_links' => 40,
        'timeout' => 8,
    ],

    // Riwayat versi disimpan maksimal sekian per artikel (yang tertua dihapus).
    'max_versions' => 30,
];
