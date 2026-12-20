# Logbook kelompok

Catatan harian pekerjaan. Setiap baris menyebut apa yang dikerjakan, siapa yang
mengerjakan, dan bukti yang bisa diperiksa.

| Tanggal | Kegiatan | Pelaksana | Bukti |
|---|---|---|---|
| 15 Des 2026 | Memilih tema peminjaman ruang kelas, menimbang lima alternatif (kolom status tersimpan, Google Form, kalender bersama, cek bentrok di controller, kerangka kerja lain) | Seluruh anggota | `docs/rancangan` dan proposal 4 halaman |
| 15 Des 2026 | Menetapkan lingkup: satu gedung, 15 ruang, slot 30 menit, jam 08.00-18.00, tiga peran | Seluruh anggota | Proposal bagian lingkup |
| 16 Des 2026 | Menyusun enam entitas dan hubungannya, menuliskan delapan skenario uji | Seluruh anggota | ERD awal, daftar T1-T8 |
| 16 Des 2026 | Menetapkan keputusan teknis: ketersediaan dihitung, bukan disimpan; bentrok dijaga constraint PostgreSQL | Seluruh anggota | Proposal bagian keputusan |
| 20 Des 2026 | Memasang lingkungan: PHP 8.5, Composer 2.9, PostgreSQL 18, ekstensi pdo_pgsql dan btree_gist | Aulia | `php -v`, `psql --version`, `\dx` |
| 20 Des 2026 | Membuat proyek Laravel 13 dan mengonfigurasi koneksi basis data pengembangan dan basis data uji | Aulia | `.env`, `php artisan migrate` |
| 20 Des 2026 | Menulis sembilan migrasi: enam tabel, dua constraint EXCLUDE, penambahan kolom peran | Aulia | `database/migrations` |
| 20 Des 2026 | Menulis seeder: 15 ruang tiga lantai (RK1.1-RK3.5), 22 jadwal kuliah, 2 penutupan ruang, 4 akun | Aulia | `database/seeders` |
| 20 Des 2026 | Membangun layanan ketersediaan (slot, rentang kosong, rentang terpakai, penggabungan blok) dan layanan pengajuan | Aulia | `app/Services` |
| 20 Des 2026 | Membangun pengendali dan empat belas rute, termasuk endpoint JSON ketersediaan | Aulia | `routes/web.php`, `php artisan route:list` |
| 20 Des 2026 | Menulis tujuh berkas uji, 16 tes dan 79 asersi, termasuk uji dua koneksi untuk T4 | Aulia | `php artisan test` |
| 20 Des 2026 | Menulis arah desain (`DESIGN.md`): dial, palet dengan rasio kontras, motif, aturan teks | Aulia | `DESIGN.md` |
| 20 Des 2026 | Membangun ulang antarmuka: matriks berblok, daftar kartu di ponsel, pratinjau bentrok, daftar tanggal | Aulia | `resources/views`, `docs/Laporan_Antarmuka.pdf` |
| 20 Des 2026 | Menemukan dan memperbaiki kegagalan login di alamat publik: Laravel menganggap skema http di balik tunnel HTTPS | Aulia | `bootstrap/app.php`, uji login lewat tunnel |
| 20 Des 2026 | Verifikasi terukur: overflow 0 di empat lebar, 0 kontrol di bawah 44 piksel, kontras terendah 5,7:1 | Aulia | `docs/TEST-RESULTS.md` |
| 20 Des 2026 | Menjalankan uji efektivitas internal lima tugas dan mencatat langkah serta waktu | Aulia | Bagian 08 laporan |
| 20 Des 2026 | Menyusun laporan kelompok, proposal satu halaman, ERD, diagram arsitektur, dan refleksi | Seluruh anggota | `docs/` |

## Pembagian tugas yang disepakati

| Anggota | Bagian |
|---|---|
| [nama 1] | Skema basis data, migrasi, constraint |
| [nama 2] | Layanan ketersediaan dan aturan pengajuan |
| [nama 3] | Antarmuka dan pengujian manual |
| [nama 4] | Uji otomatis, laporan, presentasi |

Isi nama pada tabel pembagian tugas sebelum dikumpulkan. Logbook ini mencatat pekerjaan
yang benar-benar terjadi, bukan rencana.