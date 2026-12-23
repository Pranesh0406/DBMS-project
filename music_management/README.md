# Music Management System

A Core PHP (PDO) and MySQL mini project for managing artists, albums, songs, users, playlists, and listening history. The supplied ER diagram was not present in the workspace; the schema follows the entities and relationships in the project brief. `users.password_hash` and `users.created_at` are included to support secure authentication and registration.

## Run with XAMPP

1. Copy the `music_management` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin/`, choose **Import**, select `music_management\database.sql`, and run the import. The SQL creates the `music_management` database, tables, indexes, foreign keys, and `v_song_catalog` view.
4. If your local MySQL credentials differ from the XAMPP defaults, edit `config\db.php` or set `MUSIC_DB_HOST`, `MUSIC_DB_NAME`, `MUSIC_DB_USER`, and `MUSIC_DB_PASSWORD`.
5. Visit `http://localhost/music_management/`. Create an account and sign in.

The application has no prefilled/demo records. Register users and add artists, albums, and songs before trying playlist and play-history forms. The play-history page records a listening event; it does not stream audio because the schema/catalog has no audio-file attribute.

## Modules

- Dashboard with live counts and recent activity
- Artist, album, song, and user create/read/update/delete modules with search
- Playlists with multiple song selection and add/remove actions
- Play recording, recent history, per-user history, and most-played rankings
- Prepared statements, password hashing, server/client validation, CSRF tokens, sessions, and escaped output

## RDBMS coursework queries

`queries.sql` contains annotated DDL/DML/DQL, joins, aggregates, `GROUP BY`/`HAVING`, subqueries, view usage, index inspection, normalization notes, and transaction examples. Run sections as needed after importing the schema; the examples do not add persistent seed records.

`database.sql` uses InnoDB. Deleting an artist cascades to its albums and songs; deleting songs or playlists also removes their dependent playlist links and play-history rows. Deleting a user cascades to that user's playlists and play history.
