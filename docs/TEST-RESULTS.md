# Hasil uji

Dijalankan 20 Desember 2026 di host ini: Laravel 13.48, PHP 8.5.4, PostgreSQL 18.7.
Basis data uji `ruang_kelas_test`, bukan SQLite, karena constraint `EXCLUDE USING gist`
tidak tersedia di SQLite.

Perintah: `php artisan test`

Hasil: **15 tes lulus, 0 gagal, 68 asersi, 2,2 detik**.

## Pemetaan delapan skenario proposal ke uji otomatis

| Kode | Skenario | Tes | Hasil |
|---|---|---|---|
| T1 | Pengunjung membuka papan tanpa login, nama peminjam tidak tampil | `PublicBoardTest::test_pengunjung_melihat_papan_tanpa_login_dan_tanpa_nama_peminjam` | Lulus. 200, ruang tampil, nama peminjam tidak muncul di HTML, slot berstatus dipinjam terlihat |
| T2 | Mahasiswa mengajukan 2 jam pada slot kosong | `BookingFlowTest::test_pengajuan_pada_slot_kosong_tersimpan_menunggu` | Lulus. Tersimpan `menunggu`, redirect, log `pengajuan dibuat` tercatat |
| T3 | Pengajuan pada slot yang sudah dipakai jadwal kuliah | `BookingFlowTest::test_pengajuan_pada_slot_jadwal_kuliah_ditolak` | Lulus. Ditolak, pesan menyebut slot bentrok `08:00-10:00`, tidak ada baris tersimpan |
| T4 | Dua pengajuan bersamaan untuk ruang dan slot sama | `ConcurrencyTest::test_constraint_basis_data_menolak_peminjaman_disetujui_yang_bentrok` dan `test_pengajuan_kedua_lewat_http_ditolak_dengan_pesan_jelas` | Lulus. Koneksi kedua ditolak PostgreSQL dengan SQLSTATE **23P01** dan nama constraint `bookings_no_overlap`; lewat HTTP pengajuan kedua gagal dengan pesan di kolom `start_time` |
| T5 | Durasi 6 jam, jam lewat 18.00, dan pengajuan hari yang sama | `BookingFlowTest::test_durasi_dan_jam_di_luar_operasional_ditolak` | Lulus. Tiga kasus ditolak di kolom yang tepat, tidak ada data tersimpan |
| T6 | Mahasiswa membatalkan peminjaman milik orang lain | `BookingFlowTest::test_membatalkan_milik_orang_lain_ditolak` | Lulus. **403**, status tetap `menunggu` |
| T7 | Pengelola menyetujui pengajuan | `BookingFlowTest::test_pengelola_menyetujui_dan_riwayat_mencatat` | Lulus. Status `disetujui`, `decided_by` dan `decided_at` terisi, log mencatat aktor, papan menampilkan `dipinjam` |
| T8 | Impor jadwal 50 baris dengan 3 baris rusak | `ScheduleImportTest::test_impor_melaporkan_baris_rusak_tanpa_menggagalkan_sisanya` | Lulus. **47 masuk, 3 gagal**, nomor baris yang dilaporkan 8, 24, 42, tiap pesan menyebut penyebabnya |

Uji tambahan di luar delapan skenario:

| Tes | Yang dijaga | Hasil |
|---|---|---|
| `BookingFlowTest::test_mahasiswa_tidak_boleh_kelola_dan_impor` | Mahasiswa tidak bisa membuka `/kelola` dan `/impor-jadwal` | Lulus, keduanya 403 |
| `ScheduleImportTest::test_admin_bisa_mengunggah_csv_dan_melihat_laporan` | Unggah CSV lewat halaman admin dan laporan per baris tampil | Lulus, "1 dari 2 baris masuk" dan pesan kesalahan tampil |
| `AvailabilityApiTest::test_pengunjung_mendapat_20_slot_dan_rentang_kosong_tanpa_nama_peminjam` | Endpoint `/ketersediaan` mengembalikan 20 slot dan rentang kosong, tanpa nama atau keperluan peminjam | Lulus, 20 slot, slot 08.00 berstatus `dipinjam`, nama peminjam tidak ada di respons |
| `AvailabilityApiTest::test_ruang_tidak_dikenal_atau_tidak_aktif_ditolak_dengan_rapi` | Ruang tidak dikenal dan ruang nonaktif | Lulus, 422 untuk id asing, 404 dengan pesan "Ruang tidak aktif." |

## Uji manual di aplikasi berjalan (`php artisan serve`)

Dilakukan lewat peramban sungguhan, bukan hanya `curl`, pada 20 Desember 2026.

| Langkah | Hasil terukur |
|---|---|
| Buka `/` tanpa login | 200, **15 ruang x 20 slot**, tanpa overflow horizontal, nama peminjam tidak tampil |
| Tanggal 20 Desember 2026 (Minggu) | Semua slot kosong, 480 slot kosong dari 15 ruang |
| Login `mahasiswa@kampus.test` | Berhasil, diarahkan ke `/peminjaman` |
| Ajukan RK1.1 23 Desember 13.00-15.00 | Tersimpan, muncul "Pengajuan terkirim", status `menunggu` |
| Ajukan RK1.1 23 Desember 14.00-16.00 | Ditolak dengan pesan "Slot 13:00-15:00 sudah terpakai (menunggu: akademik)" |
| Login `pengelola@kampus.test` lalu setujui | Status berubah, pesan "Peminjaman RK1.1 disetujui" |
| Buka `/?tanggal=2026-12-23` setelah disetujui | Slot 13.00-15.00 berstatus **dipinjam**, tanpa nama peminjam |
| Buka `/?tanggal=2026-12-22` | Dua penutupan ruang tampil sebagai huruf **T**: RK2.3 13.00-16.00 dan RK1.4 08.00-09.00 |
| Papan di 390px, 820px, 1024px, 1400px | Tanpa overflow mendatar di keempat lebar; di bawah 760px papan berubah jadi 15 kartu rentang kosong |
| Semua kontrol disentuh keyboard (Tab) | Fokus terlihat: outline 3px `rgb(11,63,110)` pada tombol Batalkan |
| Ukuran sasaran sentuh | Tidak ada kontrol di bawah 44px pada 390px |
| Teks em dash di HTML | 0 |
| Unggah CSV 50 baris (3 rusak) lewat halaman admin | "**47 dari 50 baris masuk**", tiga baris gagal dilaporkan pada baris **8, 24, 42** dengan pesan penyebab masing-masing |
| Buka `/?tanggal=bukan-tanggal` | Tidak galat 500, jatuh ke tanggal hari ini, 6 baris ruang tetap tampil |

Tangkapan layar: `docs/shot-board.png`, `docs/shot-board-mobile.png`, `docs/shot-peminjaman.png`, `docs/shot-kelola.png`, `docs/shot-impor.png`, `docs/shot-impor-hasil.png`.


## Click-through setiap kontrol (bukti R-35)

Dijalankan di peramban sungguhan pada 20 Desember 2026, setelah UI diperbarui.

| Kontrol | Yang terjadi |
|---|---|
| Tautan Papan | Kembali ke `/`, `aria-current` pindah ke Papan |
| Tautan Masuk | Membuka `/masuk`, formulir tampil |
| Tautan Peminjaman saya | Membuka `/peminjaman`, formulir dan riwayat tampil |
| Tautan Kelola pengajuan | Membuka `/kelola`, hanya untuk pengelola dan admin |
| Tautan Impor jadwal | Membuka `/impor-jadwal`, hanya untuk admin |
| Tombol Keluar | Sesi berakhir, kembali ke papan sebagai tamu |
| Tombol hari sebelumnya dan berikutnya | Tanggal berubah, papan dihitung ulang |
| Tombol Hari ini | Kembali ke tanggal berjalan |
| Formulir tanggal lain lalu Tampilkan | Papan menampilkan tanggal yang diisi, tanggal ngawur jatuh ke hari ini tanpa galat |
| Slot kosong di matriks | Membuka formulir dengan ruang, tanggal, dan jam sudah terisi |
| Pratinjau ketersediaan | Memuat lewat `/ketersediaan`, menampilkan rentang kosong dan 32 kotak status |
| Tombol Kirim pengajuan | Tersimpan, tombol berubah jadi "Mengirim pengajuan..." saat proses |
| Tombol Batalkan | Status jadi dibatalkan setelah konfirmasi server |
| Tombol Setujui | Status jadi disetujui, papan menampilkan huruf P |
| Kolom alasan lalu Tolak | Status jadi ditolak, alasan tercatat di riwayat |
| Unggah CSV lalu Impor jadwal | Laporan per baris tampil, tombol berubah saat proses |

Tidak ada galat konsol selama penelusuran. Tidak ada kontrol yang hanya menampilkan pesan tanpa melakukan aksinya.

## Batasan yang dinyatakan terbuka

1. Uji T4 membuktikan penolakan di dua lapis, tetapi tidak menjalankan dua proses HTTP
   benar-benar paralel dalam milidetik yang sama. Yang diuji adalah koneksi basis data
   kedua (bukti kunci ada di DB) dan pengajuan kedua lewat HTTP.
2. Data jadwal kuliah adalah contoh yang dibuat untuk demo, bukan tarikan langsung dari
   BAAK. Jalur impor CSV sudah tersedia untuk data sebenarnya.
3. Belum ada uji beban. Semua uji memakai data kecil.
4. Antarmuka diuji di satu peramban (Chromium) pada lebar 1400px dan 390px.