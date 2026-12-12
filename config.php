<?php
/**
 * Konfigurasi Plugin Kartu Katalog AACR2
 * Ubah nilai di bawah ini sesuai kebiasaan perpustakaan Anda.
 */
return [
    // ---- Ukuran kartu (standar internasional 3 x 5 inci = 7,5 x 12,5 cm) ----
    'card_width_mm'  => 125,
    'card_height_mm' => 75,

    // ---- Posisi ketukan (karakter mesin tik, dihitung dari tepi kiri kartu, mulai 1) ----
    'pos_call_number' => 2,   // nomor panggil di margin kiri
    'pos_indent1'     => 9,   // indensi pertama  : tajuk entri utama, lanjutan baris deskripsi
    'pos_indent2'     => 13,  // indensi kedua    : judul, kolasi, catatan, ISBN, tajuk entri tambahan

    // ---- Huruf ----
    'font_family' => "'Courier New', Courier, 'Liberation Mono', monospace",
    'font_size_pt'     => 9,
    'font_size_min_pt' => 7,  // batas bawah pengecilan otomatis bila isi kartu terlalu panjang

    // ---- Lubang kartu (untuk batang pengunci laci katalog) ----
    'show_hole_guide' => true,  // tampilkan lingkaran putus-putus sebagai panduan melubangi

    // ---- Aturan entri ----
    'max_authors_main_entry' => 3,     // AACR2 21.6C: > 3 pengarang -> entri utama di bawah judul
    'corporate_main_entry'   => true,  // badan korporasi (tanpa pengarang perorangan) sebagai entri utama
    'include_author_dates'   => true,  // tambahkan tahun pengarang (mis. "Hamka, 1908-1981")
    'subject_uppercase'      => true,  // tajuk subjek pada kartu subjek ditulis HURUF KAPITAL
    'tracing_on_added_cards' => true,  // sistem "unit card": jejakan juga muncul di kartu tambahan
    'show_gmd'               => false, // tampilkan GMD, mis. [Teks] setelah judul
    'added_entry_editors'    => true,  // buat entri tambahan untuk penyunting/editor
    'added_entry_translators'=> true,  // buat entri tambahan untuk penerjemah
    'max_added_per_role'     => 3,

    // ---- Nomor panggil di kartu ----
    // Entri utama judul (> 3 pengarang, karya suntingan, tanpa pengarang):
    // nomor klas + 3 huruf pertama judul + 1 huruf pertama judul, mis. 001.42 / MET / m
    'auto_call_number_title_main'  => true,
    // Entri utama pengarang: nomor klas + 3 huruf nama entri + 1 huruf judul.
    // Default false = pakai nomor panggil yang sudah diisi pustakawan di SLiMS.
    'auto_call_number_author_main' => false,
    'call_title_letter'            => true,  // baris huruf kecil (1 huruf pertama judul)
    // kata sandang awal judul yang dilewati saat mengambil huruf (aturan penjajaran)
    'initial_articles' => ['The', 'A', 'An', 'Le', 'La', 'Les', "L'", 'Der', 'Die', 'Das', 'El', 'Los', 'Las'],

    // ---- Istilah ----
    'et_al'          => "...\u{00A0}[et\u{00A0}al.]", // spasi tak terputus agar tidak terpenggal
    'no_place'       => '[S.l.]',
    'no_publisher'   => '[s.n.]',
    'no_year'        => '[s.a.]',
    'label_title'    => 'Judul',
    'label_series'   => 'Seri',
    'label_editor'   => 'penyunting',
    'label_translator' => 'penerjemah',
];
