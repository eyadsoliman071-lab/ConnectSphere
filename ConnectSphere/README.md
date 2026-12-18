# ConnectSphere — Social Networking Web Application

A lightweight PHP + MySQL social networking project for XAMPP. Includes account registration/login, profiles, friend requests, posts with optional images and privacy, comments, one reaction per user per post, newsfeed, and interest groups (bonus).

## Requirements
- XAMPP (Apache + MySQL/MariaDB)
- PHP 8.0+ recommended (PDO, Fileinfo enabled)
- Modern browser

## Installation
1. Extract the `ConnectSphere` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Import `database.sql` (it creates the `connectsphere` database and sample data).
5. Check `config.php`. Default XAMPP credentials are `root` with an empty password. Update `DB_PASS` if yours differs.
6. Open `http://localhost/ConnectSphere/`.

## Demo accounts
All demo accounts use password: `password`
- maya@example.com
- omar@example.com
- nour@example.com
- adam@example.com

You can also register your own account.

## Features
- Secure password hashing with `password_hash()` and verification with `password_verify()`.
- PDO prepared statements for database operations.
- Session-based login and CSRF tokens on POST forms.
- Profile editing and image uploads (4 MB limit; JPG/PNG/GIF/WEBP).
- Search users and send/accept/decline friend requests.
- Public and Friends Only posts, image attachments, comments, and Like/Love/Insightful reactions.
- Newsfeed with chronological ordering and live reaction/comment counts.
- Interest groups, join/leave, Admin/Member roles, and group-only posts/feed.
- MySQL primary keys, foreign keys, unique constraints, checks, and delete rules.

## Important notes / limitations
- This is a student-project starter implementation, not a production social network.
- The app uses the `groups_table` name because `GROUPS` can be reserved/ambiguous in SQL contexts.
- The creator of a group is its initial Admin. Admin transfer and group deletion UI are not included.
- Friend request pair uniqueness is enforced for the same direction in SQL; the PHP workflow checks both directions to prevent duplicate/reverse requests.
- For a production deployment, add rate limiting, email verification, stronger upload scanning, pagination, moderation/reporting, and HTTPS.
- The SQL demo password hashes are seeded for the password `password`; verify this works on your PHP build. New registrations use the current PHP password hashing implementation.
- Do not upload `config.php` with real credentials to a public repository.

## Suggested demo flow
1. Log in as Maya.
2. Open Find people and view Omar / Nour.
3. Check Friends to accept Nour's incoming request (log in as Nour to send it first if needed).
4. Publish a Public post and a Friends Only post.
5. Log in as Omar to see friend-only content and react/comment.
6. Open Groups, join AI & Technology, and publish a group post.
7. Show the database tables and run the report queries in `reports.sql`.

## Main files
- `index.php` — page routing, forms, actions, and views
- `config.php` — database connection
- `includes/functions.php` — helper functions, auth, CSRF, uploads
- `database.sql` — schema and sample seed data
- `reports.sql` — sample academic/reporting queries
- `docs/` — business rules, schema summary, ERD, technical report template
