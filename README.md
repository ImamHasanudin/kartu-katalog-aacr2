# Plugin Kartu Katalog AACR2 — SLiMS 9 Bulian

Mencetak kartu katalog konvensional ukuran **12,5 × 7,5 cm** langsung dari data bibliografi SLiMS,
dengan aturan entri utama dan tanda baca menurut **AACR2** dan **ISBD**.

## Instalasi
1. Ekstrak folder `kartu_katalog_aacr` ke dalam folder `plugins/` SLiMS
   (hasilnya: `slims/plugins/kartu_katalog_aacr/kartu_katalog_aacr.plugin.php`).
2. Login admin → **Sistem → Plugin** → aktifkan **Kartu Katalog AACR2**.
3. Menu muncul di **Bibliografi → Kartu Katalog AACR2**.
4. Jika submenu tidak tampil untuk akun pustakawan, beri hak akses modul Bibliografi pada grup pengguna tersebut.

## Cara pakai
1. Cari judul (judul / pengarang / ISBN / nomor panggil), centang judul yang akan dibuat kartunya.
   Kolom **Entri Utama (AACR2)** menunjukkan keputusan otomatis beserta pasal AACR2-nya.
2. Pilih jenis kartu: utama, judul, pengarang tambahan, subjek, seri, shelf list.
3. Pilih kertas: A4 landscape (4 kartu), F4 (4 kartu), A4 portrait (3 kartu), atau kertas kartu 12,5 × 7,5 cm.
4. Klik **Cetak Kartu Terpilih** → tab baru terbuka → **Cetak**.
   Di dialog cetak browser, atur *Scale/Skala = 100%* dan matikan *Headers and footers*.

## Aturan yang diterapkan
| Kondisi (data pengarang SLiMS) | Entri utama | Entri tambahan pengarang | Pernyataan tanggung jawab* |
|---|---|---|---|
| 1 pengarang | Pengarang | – | nama pengarang |
| 2–3 pengarang | Pengarang pertama | pengarang ke-2 dan ke-3 | semua nama |
| **> 3 pengarang** | **Judul** (indensi gantung) | **pengarang pertama saja** | `Nama pertama ... [et al.]` |
| Hanya badan korporasi | Badan korporasi | – | nama badan |
| Nama konferensi | Nama konferensi | pengarang lain | – |
| Hanya editor / tanpa pengarang | Judul | editor (maks. 3) | `penyunting, ...` |

\* Bila field *Pernyataan Tanggung Jawab* di SLiMS terisi, isinya dipakai apa adanya.

Yang dihitung sebagai "pengarang" adalah pengarang perorangan dengan tingkat *Pengarang Utama* (level 1)
atau *Pengarang Tambahan* (level 2). Editor (3) dan penerjemah (4) hanya jadi entri tambahan.

**Tata letak kartu** (ketukan dihitung dari tepi kiri, bisa diubah di `config.php`):
- Nomor panggil: ketukan ke-2, dipecah per baris (kelas / 3 huruf pengarang / 1 huruf judul).
- Indensi I (ketukan ke-9): tajuk entri utama; baris lanjutan deskripsi.
- Indensi II (ketukan ke-13): judul, kolasi, catatan, ISBN, dan tajuk entri tambahan (judul/pengarang/SUBJEK).
- Entri utama judul memakai indensi gantung (baris pertama indensi I, baris lanjutan indensi II).
- Jejakan: subjek angka Arab (1, 2, …), entri tambahan angka Romawi (I, II, …), lalu *Judul* dan *Seri*.
- Tajuk subjek ditulis HURUF KAPITAL; lubang kartu di tengah bawah diberi panduan putus-putus.
- Bila isi terlalu panjang, huruf dikecilkan otomatis (sampai 7 pt); kalau masih tidak muat, kartu ditandai merah.

**Daerah deskripsi (ISBD):**
`Judul : anak judul / penanggung jawab. — Edisi. — Tempat : Penerbit, Tahun.`
`Kolasi. — (Seri)` · `Catatan` · `ISBN`

## Konfigurasi
Semua pengaturan ada di `config.php`: ukuran kartu, posisi ketukan, huruf, batas "rule of three",
tahun pengarang pada tajuk, GMD, singkatan [S.l.] / [s.n.] / [s.a.], dan lain-lain.

## Catatan
- SLiMS tidak menyimpan urutan pengarang secara eksplisit; urutan diambil dari level lalu urutan input pengarang.
  Pastikan pengarang pertama dientri sebagai *Pengarang Utama*.
- Tajuk diambil apa adanya dari daftar pengarang SLiMS, jadi pastikan bentuk nama sudah terbalik
  (mis. `Hartono, Sunaryati`), kecuali nama yang memang tidak dibalik.
- Batas cetak 200 judul per proses.
