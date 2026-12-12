**Kartu Katalog AACR2 untuk SLiMS 9 Bulian**
Plugin SLiMS 9 Bulian untuk mencetak kartu katalog konvensional ukuran 12,5 × 7,5 cm langsung dari data bibliografi. Plugin menentukan entri utama, tata letak indensi, tanda baca, dan jejakan menurut AACR2 dan ISBD, jadi pustakawan tidak perlu mengetik kartu satu per satu.
English summary: A SLiMS 9 Bulian plugin that prints traditional 3 × 5 inch (12.5 × 7.5 cm) library catalog cards from bibliographic records. It follows AACR2 main-entry rules, including the "rule of three", and uses ISBD punctuation. The interface is in Indonesian.
Contoh kartu katalog: kartu utama, kartu judul, dan kartu subjek

**Fitur**
•	Enam jenis kartu: kartu utama, kartu judul, kartu pengarang tambahan, kartu subjek, kartu seri, dan shelf list (berisi nomor induk/eksemplar).
•	Entri utama ditentukan otomatis menurut AACR2 Bab 21, termasuk rule of three untuk karya dengan lebih dari tiga pengarang.
•	Pratinjau keputusan sebelum cetak: daftar judul menampilkan jenis entri utama beserta pasal AACR2 yang dipakai.
•	Tata letak kartu ketik: nomor panggil di margin kiri, indensi pertama dan kedua, indensi gantung untuk entri judul, tajuk subjek huruf kapital, dan panduan lubang kartu.
•	Tanda baca ISBD: Judul / penanggung jawab. — Edisi. — Tempat : Penerbit, Tahun.
•	Jejakan: subjek diberi angka Arab (1, 2, …), entri tambahan diberi angka Romawi (I, II, …).
•	Beberapa pilihan kertas: A4 landscape (4 kartu per lembar), F4/Folio (4 kartu), A4 portrait (3 kartu), atau langsung di kertas kartu 12,5 × 7,5 cm.
•	Huruf mengecil otomatis bila isi kartu terlalu panjang. Kartu yang tetap tidak muat ditandai merah.
•	Bisa disesuaikan lewat satu file config.php: ukuran kartu, posisi ketukan, huruf, batas rule of three, dan istilah seperti [S.l.], [s.n.], [s.a.].
•	Tanpa library tambahan. Plugin hanya memakai PHP dan database bawaan SLiMS.

**Aturan entri utama**
Data pengarang di SLiMS	Entri utama	Kartu pengarang tambahan	Pernyataan tanggung jawab*
1 pengarang	Pengarang	–	nama pengarang
2–3 pengarang	Pengarang pertama	pengarang ke-2 dan ke-3	semua nama
Lebih dari 3 pengarang	Judul (indensi gantung)	pengarang pertama saja	Nama pertama ... [et al.]
Hanya badan korporasi	Badan korporasi	–	nama badan
Nama konferensi	Nama konferensi	pengarang lain	–
Hanya editor atau tanpa pengarang	Judul	editor (maks. 3)	penyunting, ...
* Bila kolom Pernyataan Tanggung Jawab di SLiMS sudah terisi, isinya dipakai apa adanya.
Contoh karya dengan lima pengarang (entri utama judul):
Contoh kartu untuk karya dengan lebih dari tiga pengarang

**Persyaratan**
•	SLiMS 9 Bulian, dengan dukungan plugin (\SLiMS\Plugins)
•	PHP 7.4 atau lebih baru, dengan ekstensi mbstring
•	Browser modern untuk mencetak (Chrome, Edge, atau Firefox)

**Instalasi**
1.	Unduh rilis terbaru atau clone repositori ini.
2.	Salin folder kartu_katalog_aacr ke dalam folder plugins/ SLiMS: 
slims/plugins/kartu_katalog_aacr/kartu_katalog_aacr.plugin.php
3.	Login sebagai admin, buka Sistem → Plugin, lalu aktifkan Kartu Katalog AACR2.
4.	Menu baru muncul di Bibliografi → Kartu Katalog AACR2.
Kalau menu tidak muncul untuk akun pustakawan, beri grup pengguna tersebut hak akses ke modul Bibliografi.

**Cara pakai**
1.	Cari judul berdasarkan judul, pengarang, ISBN, atau nomor panggil.
2.	Centang judul yang akan dibuatkan kartu.
3.	Pilih jenis kartu dan ukuran kertas.
4.	Klik Cetak Kartu Terpilih. Hasilnya terbuka di tab baru.
5.	Klik Cetak. Di dialog cetak browser, atur skala ke 100% dan matikan Headers and footers agar ukuran kartu tepat.

**Struktur folder**
kartu_katalog_aacr/
├── kartu_katalog_aacr.plugin.php   # pendaftaran menu plugin
├── index.php                       # halaman admin: pencarian, pilihan, cetak
├── config.php                      # pengaturan
└── lib/
    ├── CatalogCard.php             # aturan AACR2 & ISBD (tanpa database, mudah diuji)
    ├── Renderer.php                # tampilan HTML dan CSS cetak
    └── Repository.php              # pengambilan data dari database SLiMS
    
**Keterbatasan**
•	SLiMS tidak menyimpan urutan pengarang secara pasti. Plugin mengurutkan berdasarkan level, lalu urutan input. Pastikan pengarang pertama dientri dengan level Pengarang Utama.
•	Tajuk diambil apa adanya dari daftar pengarang SLiMS. Pastikan nama sudah dalam bentuk terbalik, misalnya Hartono, Sunaryati.
•	Isi kolom Pernyataan Tanggung Jawab tidak disingkat otomatis menjadi "[et al.]".
•	Plugin belum membuat kartu lanjutan untuk isi yang sangat panjang.
•	Maksimal 200 judul per proses cetak.

**Kontribusi**
Kontribusi sangat diterima, terutama dari pustakawan dan pengajar ilmu perpustakaan.
•	Laporkan bug atau usulan lewat Issues. Sertakan contoh data bibliografi dan tangkapan layar kartu.
•	Kirim perbaikan lewat Pull Request.
•	Rencana pengembangan: kartu lanjutan otomatis, dukungan RDA, pilihan "dkk." atau "et al.", dan ekspor PDF.
Referensi
•	Anglo-American Cataloguing Rules, 2nd ed. (AACR2): pasal 1.1F5, 21.1B2, 21.4A, 21.5A, 21.6C, 21.7
•	Perpustakaan Nasional RI, Pedoman Pengolahan Bahan Pustaka (2013)

**Lisensi**
Dirilis di bawah Lisensi MIT. Anda bebas memakai, mengubah, dan menyebarkan plugin ini.
