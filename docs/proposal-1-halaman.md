# Proposal satu halaman

**Judul:** Peminjaman Ruang Kelas dengan Papan Ketersediaan
**Kerangka kerja:** Laravel 13 · **Basis data:** PostgreSQL 18
**Anggota:** [isi nama dan NPM tiap anggota]

## Masalah

Untuk mengetahui ruang kelas yang kosong, orang bertanya ke bagian akademik, ke petugas
gedung, atau menebak dari jadwal yang tertempel di pintu. Jawaban datang lambat dan sering
salah karena jadwal kuliah berubah dan peminjaman lain tidak tercatat di tempat yang sama.
Akibatnya ruang kosong tidak terpakai sementara orang lain mencari tempat, peminjaman ganda
terjadi, dan tidak ada catatan siapa menyetujui apa.

## Yang dibangun

Satu aplikasi web dengan tiga peran (mahasiswa, pengelola, admin) dan satu halaman publik
tanpa akun. Papan ketersediaan menampilkan matriks 15 ruang kali 20 slot 30 menit untuk satu
tanggal. Peminjaman diajukan dari slot yang kosong, lalu diputuskan pengelola dengan catatan
siapa dan kapan.

## Tiga hal yang membuatnya bukan CRUD

1. **Ketersediaan tidak disimpan, tetapi dihitung.** Jam operasional 08.00-18.00 dikurangi
   jadwal kuliah, peminjaman disetujui, dan penutupan ruang. Tidak ada kolom status yang
   bisa basi.
2. **Bentrok dicegah di basis data**, bukan di controller:
   `EXCLUDE USING gist (room_id WITH =, tsrange(date + start_time, date + end_time) WITH &&)
   WHERE status = 'disetujui'`. Dua pengajuan bersamaan tidak bisa dua-duanya tersimpan.
3. **Papan publik tanpa akun dan tanpa nama peminjam.** Hanya status dan jenis kegiatan yang
   tampil, sehingga orang bisa memeriksa tanpa login namun privasi pemohon terjaga.

## Lingkup data

Enam entitas: `users`, `rooms`, `course_schedules`, `bookings`, `booking_logs`,
`room_blackouts`. Data awal 15 ruang pada tiga lantai (RK1.1 sampai RK3.5), 22 jadwal kuliah,
dan 2 penutupan ruang. Jadwal dapat diimpor dari CSV BAAK, dan baris rusak dilaporkan tanpa
menggagalkan seluruh berkas.

## Rencana uji

Delapan skenario: papan tanpa login (T1), pengajuan slot kosong (T2), bentrok jadwal kuliah
(T3), dua pengajuan bersamaan (T4), batas durasi dan jam (T5), membatalkan milik orang lain
(T6), persetujuan pengelola (T7), impor 50 baris dengan 3 baris rusak (T8). Tiga di antaranya
diuji otomatis: T3, T4 dengan dua koneksi basis data, dan T6.

## Rencana kerja sepuluh hari

Hari 1-2 skema dan migrasi termasuk constraint. Hari 3-4 layanan ketersediaan dan aturan
pengajuan. Hari 5-6 antarmuka papan dan formulir. Hari 7 persetujuan dan log. Hari 8 impor
CSV. Hari 9 uji otomatis dan perbaikan. Hari 10 laporan, diagram, dan presentasi.