<?php

return [
    'required' => ':Attribute wajib diisi.',
    'string' => ':Attribute harus berupa teks.',
    'integer' => ':Attribute harus berupa bilangan bulat.',
    'numeric' => ':Attribute harus berupa angka.',
    'boolean' => ':Attribute harus dipilih.',
    'exists' => ':Attribute yang dipilih tidak tersedia.',
    'unique' => ':Attribute sudah digunakan.',
    'regex' => 'Format :attribute tidak valid.',
    'decimal' => ':Attribute dapat memiliki maksimal dua angka desimal.',
    'date_format' => 'Format :attribute tidak valid.',
    'after_or_equal' => ':Attribute harus sama dengan atau setelah :date.',
    'before_or_equal' => ':Attribute tidak boleh lewat dari hari ini.',
    'gt' => ['numeric' => ':Attribute harus lebih dari :value.'],
    'min' => ['numeric' => ':Attribute minimal :min.'],
    'max' => [
        'numeric' => ':Attribute maksimal :max.',
        'string' => ':Attribute maksimal :max karakter.',
    ],
];
