<?php
declare(strict_types=1);

return [
    'artists' => [
        'title' => 'Artists',
        'singular' => 'artist',
        'table' => 'artists',
        'pk' => 'artist_id',
        'search' => ['first_name', 'last_name', 'country', 'genre'],
        'list_sql' => 'SELECT artist_id, first_name, last_name, country, genre FROM artists',
        'columns' => ['artist_id' => 'ID', 'first_name' => 'First name', 'last_name' => 'Last name', 'country' => 'Country', 'genre' => 'Genre'],
        'fields' => [
            ['name' => 'first_name', 'label' => 'First name', 'type' => 'text', 'required' => true, 'maxlength' => 100],
            ['name' => 'last_name', 'label' => 'Last name', 'type' => 'text', 'required' => false, 'maxlength' => 100],
            ['name' => 'country', 'label' => 'Country', 'type' => 'text', 'required' => true, 'maxlength' => 100],
            ['name' => 'genre', 'label' => 'Genre', 'type' => 'text', 'required' => true, 'maxlength' => 80],
        ],
    ],
    'albums' => [
        'title' => 'Albums',
        'singular' => 'album',
        'table' => 'albums',
        'pk' => 'album_id',
        'search' => ['al.album_name', 'ar.first_name', 'ar.last_name'],
        'list_sql' => 'SELECT al.album_id, al.album_name, al.release_date, CONCAT(ar.first_name, " ", COALESCE(ar.last_name, "")) AS artist_name FROM albums al INNER JOIN artists ar ON ar.artist_id = al.artist_id',
        'columns' => ['album_id' => 'ID', 'album_name' => 'Album', 'artist_name' => 'Artist', 'release_date' => 'Release date'],
        'fields' => [
            ['name' => 'album_name', 'label' => 'Album name', 'type' => 'text', 'required' => true, 'maxlength' => 150],
            ['name' => 'artist_id', 'label' => 'Artist', 'type' => 'select', 'required' => true, 'options_sql' => 'SELECT artist_id AS id, CONCAT(first_name, " ", COALESCE(last_name, "")) AS label FROM artists ORDER BY first_name, last_name'],
            ['name' => 'release_date', 'label' => 'Release date', 'type' => 'date', 'required' => false],
        ],
    ],
    'songs' => [
        'title' => 'Songs',
        'singular' => 'song',
        'table' => 'songs',
        'pk' => 'song_id',
        'search' => ['s.song_name', 's.genre', 'al.album_name', 'ar.first_name', 'ar.last_name'],
        'list_sql' => 'SELECT s.song_id, s.song_name, s.genre, s.duration, al.album_name, CONCAT(ar.first_name, " ", COALESCE(ar.last_name, "")) AS artist_name FROM songs s INNER JOIN albums al ON al.album_id = s.album_id INNER JOIN artists ar ON ar.artist_id = al.artist_id',
        'columns' => ['song_id' => 'ID', 'song_name' => 'Song', 'album_name' => 'Album', 'artist_name' => 'Artist', 'genre' => 'Genre', 'duration' => 'Duration'],
        'fields' => [
            ['name' => 'song_name', 'label' => 'Song name', 'type' => 'text', 'required' => true, 'maxlength' => 150],
            ['name' => 'album_id', 'label' => 'Album', 'type' => 'select', 'required' => true, 'options_sql' => 'SELECT al.album_id AS id, CONCAT(al.album_name, " — ", ar.first_name, " ", COALESCE(ar.last_name, "")) AS label FROM albums al INNER JOIN artists ar ON ar.artist_id = al.artist_id ORDER BY al.album_name'],
            ['name' => 'genre', 'label' => 'Genre', 'type' => 'text', 'required' => true, 'maxlength' => 80],
            ['name' => 'duration', 'label' => 'Duration (seconds)', 'type' => 'number', 'required' => true, 'min' => 1, 'data_duration' => true],
        ],
    ],
    'users' => [
        'title' => 'Users',
        'singular' => 'user',
        'table' => 'users',
        'pk' => 'user_id',
        'search' => ['user_name', 'email', 'phone_number'],
        'list_sql' => 'SELECT user_id, user_name, email, phone_number, created_at FROM users',
        'columns' => ['user_id' => 'ID', 'user_name' => 'Name', 'email' => 'Email', 'phone_number' => 'Phone', 'created_at' => 'Registered'],
        'fields' => [
            ['name' => 'user_name', 'label' => 'Name', 'type' => 'text', 'required' => true, 'maxlength' => 120],
            ['name' => 'email', 'label' => 'Email address', 'type' => 'email', 'required' => true, 'maxlength' => 254],
            ['name' => 'phone_number', 'label' => 'Phone number', 'type' => 'tel', 'required' => true, 'maxlength' => 30],
            ['name' => 'password', 'label' => 'Password', 'type' => 'password', 'required' => true, 'minlength' => 8, 'placeholder' => 'At least 8 characters', 'storage' => 'password_hash'],
        ],
    ],
];
