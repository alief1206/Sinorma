<?php

return [
    'attributes' => [
        'id_district' => 'kabupaten',
        'id_subdistrict' => 'kecamatan',
        'name' => 'nama',
    ],
    'required' => ':attribute harus diisi.',
    'max' => [
        'string' => 'Panjang :attribute maksimal :max karakter.',
        'integer' => 'Panjang :attribute maksimal :max karakter.',
    ],
    'min' => [
        'string' => 'Panjang :attribute minimal :min karakter.',
        'integer' => 'Panjang :attribute minimal :min karakter.',
    ],
    'integer' => ':attribute harus berupa angka yang valid.',
    'numeric' => ':attribute harus berupa angka.',
    'digits_between' => 'Panjang :attribute harus antara :min dan :max karakter.',
    'digits' => 'Panjang :attribute harus :digits karakter.',
    'in' => ':attribute tidak ditemukan/tidak sesuai.',
    'exists' => ':attribute tidak ditemukan/tidak sesuai.',
    'regex' => ':attribute harus mengandung minimal satu huruf kecil, satu huruf besar, dan satu angka.',
    'email' => ':attribute harus berupa email yang valid.',
    'confirmed' => 'Password dan konfirmasi password tidak sama.',
    'boolean' => ':attribute harus berupa 0 atau 1.',
    'unique' => ':attribute telah dipakai.',
];
