<?php

/*
| Tagalog validation messages. Any rule missing here falls back to English.
| Keep :attribute, :min, :max etc. exactly as written - Laravel fills them in.
*/

return [
    'accepted' => 'Dapat tanggapin ang :attribute.',
    'array' => 'Dapat listahan ang :attribute.',
    'after_or_equal' => 'Hindi maaaring nasa nakaraan ang :attribute.',
    'between' => [
        'numeric' => 'Dapat nasa pagitan ng :min at :max ang :attribute.',
        'file' => 'Dapat nasa pagitan ng :min at :max kilobytes ang :attribute.',
        'string' => 'Dapat nasa pagitan ng :min at :max na character ang :attribute.',
        'array' => 'Dapat may :min hanggang :max na item ang :attribute.',
    ],
    'boolean' => 'Dapat oo o hindi ang :attribute.',
    'confirmed' => 'Hindi tugma ang kumpirmasyon ng :attribute.',
    'current_password' => 'Mali ang password.',
    'date' => 'Hindi wastong petsa ang :attribute.',
    'different' => 'Dapat magkaiba ang :attribute at :other.',
    'dimensions' => 'Hindi wasto ang sukat ng larawan ng :attribute.',
    'distinct' => 'May nadobleng halaga ang :attribute.',
    'email' => 'Dapat wastong email address ang :attribute.',
    'exists' => 'Hindi wasto ang napiling :attribute.',
    'file' => 'Dapat file ang :attribute.',
    'image' => 'Dapat larawan ang :attribute.',
    'in' => 'Hindi wasto ang napiling :attribute.',
    'integer' => 'Dapat buong numero ang :attribute.',
    'max' => [
        'numeric' => 'Hindi dapat lumampas sa :max ang :attribute.',
        'file' => 'Hindi dapat lumampas sa :max kilobytes ang :attribute.',
        'string' => 'Hindi dapat lumampas sa :max na character ang :attribute.',
        'array' => 'Hindi dapat lumampas sa :max na item ang :attribute.',
    ],
    'mimes' => 'Dapat file na uri ng: :values ang :attribute.',
    'min' => [
        'numeric' => 'Dapat hindi bababa sa :min ang :attribute.',
        'file' => 'Dapat hindi bababa sa :min kilobytes ang :attribute.',
        'string' => 'Dapat hindi bababa sa :min na character ang :attribute.',
        'array' => 'Dapat may hindi bababa sa :min na item ang :attribute.',
    ],
    'numeric' => 'Dapat numero ang :attribute.',
    'regex' => 'Hindi wasto ang format ng :attribute.',
    'required' => 'Kailangan ang :attribute.',
    'required_if' => 'Kailangan ang :attribute.',
    'string' => 'Dapat teksto ang :attribute.',
    'unique' => 'Nagamit na ang :attribute.',
    'uploaded' => 'Hindi na-upload ang :attribute.',

    'custom' => [],

    // Friendly names of the form fields
    'attributes' => [
        'name' => 'pangalan',
        'email' => 'email',
        'password' => 'password',
        'password_confirmation' => 'kumpirmasyon ng password',
        'current_password' => 'kasalukuyang password',
        'role' => 'uri ng account',
        'phone' => 'numero ng telepono',
        'location' => 'lokasyon',
        'address' => 'address',
        'description' => 'paglalarawan',
        'experience' => 'karanasan',
        'availability' => 'availability',
        'skills' => 'mga skill',
        'skills.*' => 'skill',
        'skill' => 'skill',
        'skill_id' => 'serbisyo',
        'skill_name' => 'pangalan ng skill',
        'worker_id' => 'manggagawa',
        'preferred_date' => 'gustong petsa',
        'status' => 'status',
        'worker_note' => 'dahilan o mensahe',
        'rating' => 'rating',
        'comment' => 'komento',
        'photo' => 'litrato',
        'q' => 'hinahanap',
        'min_rating' => 'pinakamababang rating',
        'is_active' => 'status ng account',
    ],
];
