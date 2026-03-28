# TeensUp Faith

A faith-based social platform for teenagers to connect, share, and grow spiritually.

## Tech Stack

- **Backend**: PHP 8.2 with built-in development server
- **Database**: MariaDB 10.11 (MySQL-compatible)
- **Frontend**: HTML5, CSS3, Vanilla JavaScript (no build step needed)
- **Architecture**: Traditional PHP multi-page application

## Project Structure

- `TeensUpFaith/` - Main application directory
  - `config.php` - Database config and helper functions
  - `index.php` - Home/activity feed
  - `login.php` / `register.php` - Authentication
  - `profile.php` - User profiles
  - `bible-topics.php` / `create-topic.php` - Bible discussion feature
  - `testimonies.php` / `upload-testimony.php` - Video testimonies
  - `prayer-circle.php` - Prayer requests
  - `worship.php` / `background-music.php` - Worship & Bible Time mode
  - `file-sync.php` - File sharing
  - `style.css` - Global stylesheet
  - `database.sql` - MySQL schema (18 tables)
  - `uploads/` - User-generated content (videos, avatars, music)
  - `includes/` - Shared PHP components

## Database

- **Engine**: MariaDB 10.11 via unix socket at `/home/runner/mysql-run/mysql.sock`
- **Database name**: `teensup_faith`
- **User**: root (no password, skip-grant-tables for dev)
- **Data directory**: `/home/runner/mysql-data`
- **Config**: `/home/runner/my.cnf`

## Running the App

The `start.sh` script handles startup:
1. Starts MariaDB server
2. Initializes system tables if needed
3. Creates `teensup_faith` database and loads schema
4. Starts PHP built-in server on `0.0.0.0:5000`

## Key Features

- Community activity feed
- Bible topic discussions with reactions
- Video testimony uploads (reels-style)
- Prayer circle with anonymous requests
- Bible Time mode with worship music and journaling
- File sharing community

## Notes

- MariaDB runs with `--skip-grant-tables` for development (no authentication)
- PHP server serves from `TeensUpFaith/` directory
- Upload files go to `TeensUpFaith/uploads/` (videos, avatars, music)
