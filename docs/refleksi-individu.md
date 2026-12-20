# Refleksi individu

Berkas ini memuat refleksi 200-300 kata per anggota. Refleksi anggota 1 sudah diisi.
Anggota lain mengisi berkas masing-masing memakai kerangka di bawah, lalu hapus catatan
pengisian sebelum dikumpulkan.

## Anggota 1 — Aulia (G1A024029)

Pekerjaan bagian saya adalah membangun prototipe dari rancangan yang sudah kami sepakati,
sekaligus menguji apakah keputusan di atas kertas benar-benar berjalan.

Hal pertama yang saya pelajari adalah bahwa keputusan "ketersediaan dihitung, bukan
disimpan" terlihat sederhana di proposal, tetapi menuntut disiplin saat menulis kode. Setiap
tampilan harus memanggil perhitungan yang sama, dan setiap perubahan jadwal langsung
mengubah papan tanpa proses sinkronisasi. Saya sempat membuat tampilan yang menghitung
sendiri di sisi Blade, dan hasilnya berbeda dengan layanan ketika penggabungan slot salah.
Perbedaan itu baru ketahuan setelah ada uji yang membandingkan hasil pemadatan slot dengan
rentang yang diharapkan. Sejak itu semua tampilan memakai satu layanan.

Pelajaran kedua datang dari uji konkurensi. Uji pertama saya menggantung lebih dari sepuluh
menit, bukan gagal. Penyebabnya, kerangka uji membungkus setiap tes dalam satu transaksi,
sehingga koneksi kedua menunggu kunci tanpa batas. Kalau saya biarkan, laporan bisa memuji
pencegahan bentrok yang sebenarnya belum pernah diuji. Setelah memakai pemotongan tabel dan
batas waktu pernyataan, koneksi kedua benar-benar ditolak PostgreSQL dengan kode 23P01.

Pelajaran ketiga soal kejujuran angka. Saya pernah menghitung laba dengan mengonversi
pendapatan memakai kurs pasar dan biaya memakai kurs kredit, sehingga rugi terlihat untung.
Kesalahan seperti itu tidak terlihat dari kode, hanya dari kebiasaan memeriksa ulang asumsi.
Saya sekarang menulis asumsi di samping setiap angka.

Terakhir, kegagalan login di alamat publik mengingatkan saya bahwa "berjalan di komputer
saya" bukan bukti. Yang membuktikan adalah mencoba jalur yang sama dengan yang dipakai
pengguna. (238 kata)

---

## Anggota 2 — [nama] (NPM)

Tulis 200-300 kata: bagian yang Anda kerjakan, satu masalah yang Anda temui, cara Anda
menyelesaikannya, dan satu hal yang akan Anda ubah bila mengulang.

---

## Anggota 3 — [nama] (NPM)

Tulis 200-300 kata: bagian yang Anda kerjakan, satu masalah yang Anda temui, cara Anda
menyelesaikannya, dan satu hal yang akan Anda ubah bila mengulang.

---

## Anggota 4 — [nama] (NPM)

Tulis 200-300 kata: bagian yang Anda kerjakan, satu masalah yang Anda temui, cara Anda
menyelesaikannya, dan satu hal yang akan Anda ubah bila mengulang.