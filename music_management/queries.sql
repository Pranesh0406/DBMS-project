USE music_management;

-- DDL: use a temporary table so CREATE, ALTER, and DROP can be run safely.
CREATE TEMPORARY TABLE ddl_practice_demo (demo_id INT PRIMARY KEY);
ALTER TABLE ddl_practice_demo ADD COLUMN demo_note VARCHAR(40) NULL;
DROP TEMPORARY TABLE ddl_practice_demo;

-- Avoid running destructive cleanup against the project database:
-- DROP TABLE playlist_songs;
-- DROP DATABASE music_management;

-- DML: INSERT, UPDATE, and DELETE use parameterized values in the PHP modules.
START TRANSACTION;
INSERT INTO artists (first_name, last_name, country, genre)
VALUES ('Example', NULL, 'Canada', 'Jazz');
SET @demo_artist_id = LAST_INSERT_ID();
UPDATE artists SET country = 'United States' WHERE artist_id = @demo_artist_id;
DELETE FROM artists WHERE artist_id = @demo_artist_id;
COMMIT;

-- DQL: all songs, with their album and artist.
SELECT s.song_name, al.album_name, ar.first_name, ar.last_name
FROM songs AS s
INNER JOIN albums AS al ON al.album_id = s.album_id
INNER JOIN artists AS ar ON ar.artist_id = al.artist_id;

-- LEFT JOIN retains artists even when they have no albums.
SELECT ar.artist_id, ar.first_name, al.album_name
FROM artists AS ar
LEFT JOIN albums AS al ON al.artist_id = ar.artist_id;

-- RIGHT JOIN retains albums even when they have no songs.
SELECT s.song_name, al.album_name
FROM songs AS s
RIGHT JOIN albums AS al ON al.album_id = s.album_id;

-- Aggregate functions, GROUP BY, and HAVING.
SELECT ar.artist_id, ar.first_name, COUNT(DISTINCT al.album_id) AS album_count,
       COUNT(s.song_id) AS song_count, SUM(s.duration) AS total_seconds,
       AVG(s.duration) AS average_seconds, MIN(s.duration) AS shortest_seconds,
       MAX(s.duration) AS longest_seconds
FROM artists AS ar
LEFT JOIN albums AS al ON al.artist_id = ar.artist_id
LEFT JOIN songs AS s ON s.album_id = al.album_id
GROUP BY ar.artist_id, ar.first_name
HAVING COUNT(s.song_id) > 0;

-- Subquery: songs that have at least one play.
SELECT song_name
FROM songs
WHERE song_id IN (SELECT song_id FROM song_play);

-- Nested query: users whose listening exceeds the average number of plays.
SELECT user_id, user_name
FROM users
WHERE user_id IN (
    SELECT user_id
    FROM song_play
    GROUP BY user_id
    HAVING COUNT(*) > (SELECT AVG(play_count) FROM (
        SELECT COUNT(*) AS play_count FROM song_play GROUP BY user_id
    ) AS per_user)
);

-- View: created in database.sql; query it like a table.
SELECT * FROM v_song_catalog ORDER BY artist_name, album_name, song_name;

-- Indexes: created in database.sql on foreign keys and common history filters.
SHOW INDEX FROM song_play;

-- 1NF: each field stores one value; playlist songs live in playlist_songs,
-- not as a comma-separated list.
-- 2NF: playlist_songs has a composite key and no non-key attributes dependent
-- on only one part of that key.
-- 3NF: album details depend on album_id; artist details are stored only in
-- artists, not duplicated in albums or songs.

-- Transaction COMMIT example. It is a no-op if no user/song records exist.
START TRANSACTION;
SET @demo_user_id = (SELECT user_id FROM users ORDER BY user_id LIMIT 1);
INSERT INTO playlist (user_id, playlist_name)
SELECT @demo_user_id, 'Transaction Demo' WHERE @demo_user_id IS NOT NULL;
SET @new_playlist_id = IF(@demo_user_id IS NULL, 0, LAST_INSERT_ID());
INSERT INTO playlist_songs (playlist_id, song_id)
SELECT @new_playlist_id, MIN(song_id) FROM songs
WHERE @new_playlist_id > 0
HAVING MIN(song_id) IS NOT NULL;
COMMIT;
DELETE FROM playlist WHERE playlist_id = @new_playlist_id;

-- Transaction ROLLBACK example; use this instead of COMMIT to undo the demo.
START TRANSACTION;
UPDATE users SET phone_number = '0000000000' WHERE user_id = @demo_user_id;
ROLLBACK;
