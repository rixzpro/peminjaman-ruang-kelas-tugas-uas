<?php

/**
 * Pesan validasi Bahasa Indonesia.
 *
 * Tanpa ini Laravel memakai bahasa Inggris ("The purpose field is required")
 * dan halaman jadi campur bahasa. Atribut diterjemahkan di bagian bawah supaya
 * pesannya menyebut nama kolom yang dilihat pengguna, bukan nama kolom basis data.
 */
return [
    'required' => 'Kolom :attribute wajib diisi.',
    'email' => 'Kolom :attribute harus berupa alamat email yang sah.',
    'string' => 'Kolom :attribute harus berupa teks.',
    'integer' => 'Kolom :attribute harus berupa angka bulat.',
    'date' => 'Kolom :attribute harus berupa tanggal yang sah.',
    'in' => 'Pilihan :attribute tidak dikenal.',
    'exists' => ':attribute yang dipilih tidak ada.',
    'confirmed' => 'Konfirmasi :attribute tidak cocok.',
    'min' => [
        'string' => 'Kolom :attribute minimal :min karakter.',
        'numeric' => 'Kolom :attribute minimal :min.',
        'file' => 'Berkas :attribute minimal :min kilobyte.',
        'array' => 'Kolom :attribute minimal berisi :min item.',
    ],
    'max' => [
        'string' => 'Kolom :attribute maksimal :max karakter.',
        'numeric' => 'Kolom :attribute maksimal :max.',
        'file' => 'Berkas :attribute maksimal :max kilobyte.',
        'array' => 'Kolom :attribute maksimal berisi :max item.',
    ],
    'file' => 'Kolom :attribute harus berupa berkas.',
    'mimes' => 'Berkas :attribute harus berjenis: :values.',
    'uploaded' => 'Berkas :attribute gagal diunggah.',
    'unique' => ':attribute sudah dipakai.',
    'attributes' => [
        'email' => 'email',
        'password' => 'kata sandi',
        'name' => 'nama',
        'room_id' => 'ruang',
        'date' => 'tanggal',
        'start_time' => 'jam mulai',
        'end_time' => 'jam selesai',
        'purpose' => 'keperluan',
        'activity_type' => 'jenis kegiatan',
        'note' => 'alasan',
        'file' => 'berkas',
        'ruang' => 'ruang',
        'tanggal' => 'tanggal',
    ],
];