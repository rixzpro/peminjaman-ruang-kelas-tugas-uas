# Peminjaman Ruang Kelas dengan Papan Ketersediaan

Project Akhir, Pemrograman Berbasis Kerangka Kerja (TUGAS UAS), Kelompok 15. Laravel 13 + PostgreSQL 18.

Repositori: https://github.com/rixzpro/peminjaman-ruang-kelas-tugas-uas

Inti sistem: **ketersediaan ruang bukan kolom yang disimpan, tapi hasil hitung**.
Jam operasional 08.00-18.00 (20 slot 30 menit) dikurangi jadwal kuliah, peminjaman
yang disetujui, dan penutupan ruang. Papan bisa dibuka siapa pun tanpa akun, dan
bentrok dicegah di level basis data lewat constraint rentang waktu PostgreSQL,
bukan hanya pemeriksaan di controller.

Berkas pendukung ada di `docs/`: proposal satu halaman, laporan kelompok, logbook,
refleksi individu, laporan antarmuka, laporan QA, hasil uji, diagram ERD dan
arsitektur, serta presentasi seminar proposal (`.pptx` dan `.pdf`).

## Menjalankan

```bash
composer install
cp .env.example .env            # isi DB_* sesuai PostgreSQL lokal
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Akun demo (kata sandi semuanya `password`):

| Email | Peran |
|---|---|
| admin@kampus.test | admin, boleh impor jadwal |
| pengelola@kampus.test | pengelola, boleh menyetujui/menolak |
| mahasiswa@kampus.test | mahasiswa, boleh mengajukan |
| okta@kampus.test | mahasiswa kedua, untuk uji otorisasi |

Data awal: gedung tiga lantai dengan 15 ruang berkode `RK<lantai>.<nomor>`
(RK1.1 sampai RK1.5, RK2.1 sampai RK2.5, RK3.1 sampai RK3.5), 22 jadwal kuliah,
dan 2 penutupan ruang (pemeliharaan dan pembersihan).

## Halaman

| Rute | Akses | Isi |
|---|---|---|
| `GET /` | publik | papan matriks ruang x slot, tanpa nama peminjam |
| `GET /masuk` | publik | login |
| `GET /peminjaman` | mahasiswa | formulir pengajuan dan riwayat milik sendiri |
| `GET /kelola` | pengelola, admin | daftar pengajuan menunggu, setujui atau tolak |
| `GET /impor-jadwal` | admin | unggah CSV jadwal dari BAAK |

## Aturan yang diuji

1. Durasi maksimal 4 jam per pengajuan.
2. Paling lambat diajukan satu hari sebelum pemakaian.
3. Hanya di dalam jam operasional 08.00-18.00, tanpa melewati tengah malam.
4. Waktu harus kelipatan 30 menit.
5. Slot tidak boleh menabrak jadwal kuliah, peminjaman disetujui, atau penutupan ruang.
6. Dua peminjaman disetujui untuk slot yang sama ditolak **constraint basis data**
   (`bookings_no_overlap`, `EXCLUDE USING gist`), bukan oleh validasi aplikasi.
7. Mahasiswa hanya bisa membatalkan miliknya sendiri dan yang belum diputuskan.
8. Impor CSV tidak menggagalkan seluruh berkas karena satu baris rusak.

## Struktur penting

```
app/Services/AvailabilityService.php   hitung slot dan bentrok
app/Services/BookingService.php        aturan pengajuan, setujui, tolak, batal
app/Services/ScheduleImportService.php impor CSV dengan laporan per baris
database/migrations/                   enam entitas + dua constraint EXCLUDE
tests/Feature/                         uji T1-T8 (13 tes, 56 asersi)
docs/TEST-RESULTS.md                   hasil uji terukur
```

## Uji

```bash
php artisan test
```

Uji berjalan di PostgreSQL (`ruang_kelas_test`), bukan SQLite, karena constraint
`EXCLUDE USING gist` tidak ada di SQLite. Buat dulu basis data uji:

```sql
CREATE DATABASE ruang_kelas_test OWNER ruang;
\c ruang_kelas_test
CREATE EXTENSION IF NOT EXISTS btree_gist;
```

Hasil terakhir: **15 tes lulus, 68 asersi** (lihat `docs/TEST-RESULTS.md`).

## Antarmuka

Arah visual ada di `DESIGN.md` (kertas, huruf berkait untuk judul, hijau papan tulis
sebagai satu-satunya aksen). Tiga hal yang menentukan bentuknya:

- Papan berubah bentuk, bukan mengecil: matriks slot di layar lebar, daftar rentang
  jam kosong di ponsel ("08.00-10.00, 13.00-18.00").
- Status terisi membawa huruf (K kuliah, P dipinjam, M menunggu, T tutup), jadi tidak
  bergantung pada warna saja.
- Formulir pengajuan menampilkan ketersediaan ruang yang sedang dipilih lewat
  `GET /ketersediaan` (JSON, isinya status slot saja).

## Menjalankan di Windows

Laravel yang sama bisa dijalankan di Windows tanpa perubahan kode:

1. Pasang PHP 8.3+ (ekstensi `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`), Composer, dan PostgreSQL.
2. Buat basis data `ruang_kelas` dan `ruang_kelas_test`, lalu di masing-masing jalankan
   `CREATE EXTENSION IF NOT EXISTS btree_gist;`.
3. Salin `.env.example` menjadi `.env`, isi `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.
4. `composer install`, `php artisan key:generate`, `php artisan migrate --seed`, `php artisan serve`.
5. `php artisan test` untuk menjalankan 13 uji. Uji WAJIB memakai PostgreSQL (lihat `phpunit.xml`),
   bukan SQLite, karena constraint `EXCLUDE` tidak ada di SQLite.

## Dokumen dan bukti

| Berkas | Isi |
|---|---|
| `docs/Proposal_1_Halaman.pdf` | proposal satu halaman (juga versi `.md`) |
| `docs/Laporan_Kelompok.pdf` | laporan 6 halaman: masalah, asumsi, alternatif, arsitektur, implementasi, inovasi, hasil uji, efektivitas, revisi, referensi |
| `docs/Laporan_Antarmuka.pdf` | laporan verifikasi antarmuka dan perbaikan login |
| `docs/erd.svg` | ERD enam entitas, dibuat ulang dari data lewat `docs/tools/make_diagrams.py` |
| `docs/arsitektur.svg` | diagram arsitektur berlapis |
| `docs/TEST-RESULTS.md` | hasil uji terukur, click-through, batasan |
| `docs/logbook.md` | logbook pekerjaan harian |
| `docs/refleksi-individu.md` | refleksi 200-300 kata per anggota |
| `database/seeders/data/jadwal-contoh.csv` | contoh CSV impor jadwal |

Skema basis data: `database/migrations` (6 tabel, 2 constraint EXCLUDE, kolom peran).
Data contoh: `database/seeders` (15 ruang tiga lantai, 22 jadwal, 2 penutupan, 4 akun).

## Catatan teknis

- Constraint `bookings_no_overlap` memakai `tsrange(date + start_time, date + end_time)`
  dengan `WHERE status = 'disetujui'`, jadi hanya peminjaman disetujui yang saling
  mengunci. Pengajuan yang masih menunggu tetap memblokir pengajuan lain di lapisan
  aplikasi, tapi tidak mengunci basis data sampai disetujui.
- `btree_gist` diperlukan agar kolom `room_id` bisa digabung dengan rentang waktu
  dalam satu indeks EXCLUDE.
- Tidak ada aset dari CDN. CSS ditulis langsung di layout supaya halaman tetap
  tampil saat jaringan kampus memblokir domain luar.