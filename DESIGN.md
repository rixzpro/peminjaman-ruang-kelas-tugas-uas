# DESIGN.md — Peminjaman Ruang Kelas

## What this is

Sistem kampus untuk melihat ruang kelas yang kosong dan mengajukan pemakaian.
Gedung tiga lantai, 15 ruang, 06.00-22.00.

## Audience

Mahasiswa yang membuka dari ponsel di koridor, dan pengelola gedung yang memutuskan
pengajuan. Keduanya butuh jawaban cepat, bukan penjelasan.

## Identity

- Personality: rapi, tenang, seperti aplikasi kampus yang dipakai setiap hari
- Never be: pengumuman kertas, situs promosi, atau dasbor penuh kartu statistik

## Dials

Dial: ENERGY 1 / RHYTHM 2 / MOTION 1

Alat kerja harian. Permukaan tenang, komposisi berubah antar halaman dan antar lebar
layar, gerak hanya di hover dan fokus.

## Palette

- Surface: #FFFFFF
- Page: #F7F8FA
- Ink: #0E1521, 18,3:1 di atas Surface
- Muted: #5A6472, 6,0:1 di atas Surface
- Border: #E4E8EF
- Accent: #0B6B5B, putih di atasnya 6,4:1, aksen di atas Surface 6,4:1
- Status terisi (latar / teks):
  - kosong #E8F5EF / #0B6B5B, 5,7:1
  - kuliah #EEF1F6 / #3A4657, 8,5:1
  - dipinjam #FFF1E0 / #8A4B08, 6,1:1
  - menunggu #FEF7DC / #6B5300, 6,8:1
  - tutup #FDE8E8 / #8F1F1F, 7,5:1
- Tidak ada warna lain. Setiap pasangan diukur, bukan diperkirakan.

## Typography

- Satu keluarga: system sans (Segoe UI, system-ui, Roboto, Arial).
- Alasan: aplikasi ini dibaca cepat di layar kecil dan sering di perangkat kampus
  yang beragam; huruf sistem tidak menunggu unduhan dan tidak berkedip saat dimuat.
- Skala: h1 22px/600, h2 16px/600, badan 14,5px/1.5, kecil 13px. Angka jam tabular.

## Layout language

- Kontainer 1200px, padding 16px di ponsel.
- Kepala aplikasi 58px, putih, garis bawah 1px, menempel saat digulir (alasan: tombol
  tanggal tetap terjangkau saat matriks panjang digulir).
- Papan: matriks 30 menit di layar 760px ke atas, kartu rentang di bawahnya. Tiga
  keadaan, bukan dua.
- Formulir pengajuan: dua kolom di layar lebar (formulir dan riwayat), satu kolom di
  ponsel dengan formulir lebih dulu.

## Motion

Hanya transisi hover dan fokus 120ms. Tidak ada animasi masuk, tidak ada pulsa.
Semua berhenti di bawah `prefers-reduced-motion: reduce`.

## Identity motif

Penanda status berbentuk huruf di dalam kotak slot (K, P, M, T) dengan sudut 4px, dan
garis jam yang menebal setiap dua jam. Status tidak pernah disampaikan lewat warna saja.

## Language and voice

- Language: Indonesia.
- Tone: langsung dan pendek. Label tombol menyebut aksinya: "Kirim pengajuan",
  "Setujui", "Tolak", "Tampilkan".
- Kalimat penjelas maksimal satu baris per halaman. Tidak ada paragraf pengantar.
- Kata yang tidak dipakai: seamless, powerful, solusi digital, terintegrasi penuh.

## Content sources

- Ruang, jadwal, dan penutupan ruang: data di basis data, diisi lewat seeder dan impor CSV.
- Tidak ada testimoni, angka pemakaian, atau logo mitra. Tidak dibuat.

## Overrides

Pemilik meminta tampilan siap pakai, bukan demo: teks pengantar dan keterangan akun
contoh dihapus dari antarmuka, dan keterangan data contoh dipindahkan ke README.