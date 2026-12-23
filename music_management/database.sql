CREATE DATABASE IF NOT EXISTS music_management
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE music_management;

CREATE TABLE IF NOT EXISTS artists (
    artist_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NULL,
    country VARCHAR(100) NOT NULL,
    genre VARCHAR(80) NOT NULL,
    PRIMARY KEY (artist_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS albums (
    album_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    album_name VARCHAR(150) NOT NULL,
    artist_id INT UNSIGNED NOT NULL,
    release_date DATE NULL,
    PRIMARY KEY (album_id),
    CONSTRAINT fk_albums_artist
        FOREIGN KEY (artist_id) REFERENCES artists (artist_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS songs (
    song_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    song_name VARCHAR(150) NOT NULL,
    album_id INT UNSIGNED NOT NULL,
    genre VARCHAR(80) NOT NULL,
    duration INT UNSIGNED NOT NULL COMMENT 'Duration in seconds',
    PRIMARY KEY (song_id),
    CONSTRAINT chk_songs_duration CHECK (duration > 0),
    CONSTRAINT fk_songs_album
        FOREIGN KEY (album_id) REFERENCES albums (album_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone_number VARCHAR(30) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT chk_users_email CHECK (email LIKE '%_@_%._%')
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS playlist (
    playlist_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    playlist_name VARCHAR(120) NOT NULL,
    created_date DATE NOT NULL DEFAULT (CURRENT_DATE),
    PRIMARY KEY (playlist_id),
    CONSTRAINT fk_playlist_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS playlist_songs (
    playlist_id INT UNSIGNED NOT NULL,
    song_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (playlist_id, song_id),
    CONSTRAINT fk_playlist_songs_playlist
        FOREIGN KEY (playlist_id) REFERENCES playlist (playlist_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_playlist_songs_song
        FOREIGN KEY (song_id) REFERENCES songs (song_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS song_play (
    play_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    song_id INT UNSIGNED NOT NULL,
    played_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    play_time INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Listening duration in seconds',
    PRIMARY KEY (play_id),
    CONSTRAINT chk_song_play_time CHECK (play_time >= 0),
    CONSTRAINT fk_song_play_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_song_play_song
        FOREIGN KEY (song_id) REFERENCES songs (song_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE INDEX idx_albums_artist ON albums (artist_id);
CREATE INDEX idx_songs_album ON songs (album_id);
CREATE INDEX idx_playlist_user ON playlist (user_id);
CREATE INDEX idx_song_play_user_time ON song_play (user_id, played_at);
CREATE INDEX idx_song_play_song_time ON song_play (song_id, played_at);

CREATE OR REPLACE VIEW v_song_catalog AS
SELECT s.song_id, s.song_name, s.genre, s.duration,
       al.album_id, al.album_name, ar.artist_id,
       CONCAT(ar.first_name, ' ', COALESCE(ar.last_name, '')) AS artist_name
FROM songs AS s
INNER JOIN albums AS al ON al.album_id = s.album_id
INNER JOIN artists AS ar ON ar.artist_id = al.artist_id;

