<?php

return [
    'required' => ':Attribute wajib diisi.',
    'required_if' => ':Attribute wajib diisi.',
    'numeric' => ':Attribute harus berupa angka.',
    'between' => ['numeric' => ':Attribute berada di luar batas yang valid.'],
    'in' => 'Pilih :attribute yang tersedia.',
    'string' => ':Attribute harus berupa teks.',
    'integer' => ':Attribute harus berupa angka bulat.',
    'uuid' => 'Formulir sudah tidak valid. Buka kembali halaman ini.',
    'regex' => 'Gunakan huruf Latin, angka, titik, garis bawah, atau tanda hubung.',
    'unique' => ':Attribute sudah digunakan.',
    'min' => [
        'string' => ':Attribute minimal :min karakter.',
        'numeric' => 'Pilih :attribute yang tersedia.',
    ],
    'max' => [
        'string' => ':Attribute maksimal :max karakter.',
    ],
    'attributes' => [
        'name' => 'nama',
        'username' => 'username',
        'password' => 'password',
        'districtId' => 'kecamatan',
        'disturbanceType' => 'jenis gangguan',
        'location' => 'alamat atau patokan',
        'locationMode' => 'metode lokasi',
        'latitude' => 'garis lintang',
        'longitude' => 'garis bujur',
        'description' => 'deskripsi',
        'officer_id' => 'petugas lapangan',
        'version' => 'versi hasil',
        'actionTaken' => 'tindakan',
        'result' => 'hasil penanganan',
    ],
];
