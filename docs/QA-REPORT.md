# Laporan QA: bug ditemukan dan diperbaiki

Diuji 20 Desember 2026 pada aplikasi yang berjalan (port 8085), setelah cache tampilan
dibersihkan. Metode: crawl HTTP semua rute untuk tiga peran, lalu telusuri peramban
dengan pencatat galat konsol, klik setiap kontrol, dan ukur tata letak di empat lebar.

## Ringkasan

| Ukuran | Sebelum | Sesudah |
|---|---|---|
| Cek HTTP (rute + aksi per peran) | 19 cek, 3 gagal | 19 cek, **0 gagal** |
| Uji otomatis | 16 tes / 79 asersi | **17 tes / 82 asersi** |
| Sel kosong bisa diklik (tamu) | 0 dari 19 | **20 dari 20** |
| Tombol aksi per ruang | 0 | **15** |
| Pesan validasi Bahasa Indonesia | 0 dari 4 pesan | **semua** |
| Overflow mendatar (390/820/1024/1400) | 0 | 0 |
| Kontrol di bawah 44 piksel | 0 | 0 |
| Kontras isi status terendah | 5,7:1 | 5,43:1 (masih di atas 4,5:1) |

## Bug yang ditemukan dan diperbaiki

| # | Tingkat | Gejala | Penyebab | Perbaikan |
|---|---|---|---|---|
| 1 | Tinggi | Sel hijau di papan tidak bereaksi saat diklik oleh pengunjung tanpa akun | Sel dirender `<span>` ketika belum masuk, jadi tidak ada tautan sama sekali | Sel kosong kini `<a>` ke halaman masuk, dan setiap baris punya tombol **Ajukan** |
| 2 | Tinggi | Pesan galat campur bahasa: "The purpose field is required." | Berkas terjemahan tidak ada, `APP_LOCALE=en` | `lang/id/validation.php` + locale `id`, termasuk nama kolom Indonesia |
| 3 | Sedang | Baris RK1.1 tampak tertutup kepala tabel saat digulir | Kepala tabel sticky di bawah header aplikasi, tinggi tidak cocok | Kepala tabel tidak lagi sticky; 15 ruang tidak membutuhkannya |
| 4 | Sedang | Tidak ada aksi yang terlihat per ruang; pengguna harus menebak bahwa kotak hijau bisa diklik | Aksi hanya ada di dalam sel | Kolom **Aksi** dengan tombol **Ajukan** per baris, terhubung ke slot kosong pertama |
| 5 | Sedang | Tidak ada ringkasan sebelum mengirim pengajuan | Tidak ada | Baris "Akan diajukan: RK1.2 · Kam, 24 Des 2026 · 06.00-08.00" yang ikut berubah saat pilihan diubah |
| 6 | Sedang | 15 ruang memaksa menggulir jauh; tidak bisa menyaring | Fitur belum ada | Saringan **Semua / Lantai 1 / 2 / 3**, dengan uji otomatis |
| 7 | Rendah | Legenda memakai huruf K/P/M/T sementara blok memakai kata penuh | Tidak konsisten | Legenda dan blok memakai istilah yang sama |
| 8 | Rendah | Warna status terlalu pucat di layar redup | Palet awal terlalu terang | Isi status diperkuat: kuliah 8,51:1, dipinjam 6,33:1, menunggu 7,48:1, tutup 7,33:1, kosong 5,43:1 |

## Bukti setelah perbaikan

- Tamu: 20 sel kosong bisa diklik, 15 tombol **Ajukan**; klik sel membuka `/masuk`.
- Masuk sebagai mahasiswa: tombol **Ajukan** membuka formulir dengan ruang, tanggal, dan jam terisi, ditambah ringkasan pilihan.
- Validasi server: "Kolom keperluan wajib diisi.", "Durasi maksimal 4 jam per pengajuan.", "Kolom berkas CSV wajib diisi."
- Saringan lantai: `?lantai=2` menampilkan 5 baris, hanya RK2.1 sampai RK2.5.
- Galat konsol selama penelusuran: tidak ada.
- Uji otomatis: 17 tes, 82 asersi, termasuk uji baru untuk saringan lantai.

## Yang belum dikerjakan (dinyatakan terbuka)

1. **Saringan rentang jam** ("butuh 2 jam setelah pukul 15.00") belum ada. Saat ini penyaringan hanya per tanggal dan lantai.
2. **Riwayat di halaman kelola dibatasi 20 baris** dan belum ada halaman penuh atau ekspor.
3. **Pemberitahuan** ke pemohon saat pengajuan disetujui atau ditolak belum ada; status hanya terlihat saat membuka halaman.
4. **Penanda waktu sekarang** di papan belum ada, sehingga pengguna harus membaca jam sendiri.
5. **Uji hanya di Chromium** pada empat lebar; Firefox dan Safari belum diuji.
6. **Data jadwal masih dari seeder**, bukan tarikan BAAK.

## Cara mengulang uji

```bash
php artisan test                       # 17 tes, 82 asersi
/usr/bin/python3 docs/tools/qa_http.py # crawl HTTP semua peran, 19 cek
```