-- TeensUp Faith Database Schema

CREATE DATABASE IF NOT EXISTS teensup_faith;
USE teensup_faith;

-- Users Table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    bio TEXT,
    profile_image VARCHAR(255),
    date_joined DATETIME DEFAULT CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE,
    last_login DATETIME
);

-- Bible Topics Posts
CREATE TABLE bible_topics (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    content TEXT NOT NULL,
    bible_verse VARCHAR(100),
    category VARCHAR(50) DEFAULT 'general',
    image_url VARCHAR(255),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Comments for Bible Topics
CREATE TABLE topic_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (topic_id) REFERENCES bible_topics(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Reactions for Bible Topics
CREATE TABLE topic_reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    topic_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction_type ENUM('reflect', 'amen') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_reaction (topic_id, user_id, reaction_type),
    FOREIGN KEY (topic_id) REFERENCES bible_topics(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Testimony Videos
CREATE TABLE testimony_videos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    video_url VARCHAR(255) NOT NULL,
    thumbnail_url VARCHAR(255),
    description TEXT,
    hashtags TEXT,
    views INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Video Reactions
CREATE TABLE video_reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    video_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction_type ENUM('like', 'encourage') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_video_reaction (video_id, user_id, reaction_type),
    FOREIGN KEY (video_id) REFERENCES testimony_videos(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Prayer Requests
CREATE TABLE prayer_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    title VARCHAR(200) NOT NULL,
    request TEXT NOT NULL,
    is_anonymous BOOLEAN DEFAULT FALSE,
    prayer_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Prayer Support
CREATE TABLE prayer_support (
    id INT AUTO_INCREMENT PRIMARY KEY,
    prayer_request_id INT NOT NULL,
    user_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_prayer_support (prayer_request_id, user_id),
    FOREIGN KEY (prayer_request_id) REFERENCES prayer_requests(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Worship Songs
CREATE TABLE worship_songs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    artist VARCHAR(100) NOT NULL,
    file_url VARCHAR(255) NOT NULL,
    duration INT, -- in seconds
    is_default BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- User Playlists
CREATE TABLE user_playlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Playlist Songs
CREATE TABLE playlist_songs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    playlist_id INT NOT NULL,
    song_id INT NOT NULL,
    position INT NOT NULL,
    FOREIGN KEY (playlist_id) REFERENCES user_playlists(id) ON DELETE CASCADE,
    FOREIGN KEY (song_id) REFERENCES worship_songs(id) ON DELETE CASCADE
);

-- Bible Reading Plans
CREATE TABLE reading_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    duration_days INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Daily Devotions
CREATE TABLE daily_devotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_id INT NOT NULL,
    day_number INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    scripture VARCHAR(100),
    content TEXT NOT NULL,
    reflection_question TEXT,
    FOREIGN KEY (plan_id) REFERENCES reading_plans(id) ON DELETE CASCADE
);

-- User Progress
CREATE TABLE user_progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_id INT NOT NULL,
    current_day INT DEFAULT 1,
    started_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    last_completed DATETIME,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_id) REFERENCES reading_plans(id) ON DELETE CASCADE
);

-- Journal Entries
CREATE TABLE journal_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200),
    content TEXT NOT NULL,
    bible_verse VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Shared Files for Community
CREATE TABLE shared_files (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    file_path VARCHAR(255) NOT NULL,
    file_type ENUM('image', 'video', 'audio') NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size INT NOT NULL,
    is_public BOOLEAN DEFAULT FALSE,
    download_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- File Reactions
CREATE TABLE file_reactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    file_id INT NOT NULL,
    user_id INT NOT NULL,
    reaction_type ENUM('like', 'love', 'blessed') NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_file_reaction (file_id, user_id, reaction_type),
    FOREIGN KEY (file_id) REFERENCES shared_files(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Background Instrumental Tracks
CREATE TABLE background_music (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    artist VARCHAR(100),
    file_url VARCHAR(255) NOT NULL,
    duration INT, -- in seconds
    mood ENUM('peaceful', 'uplifting', 'reflective', 'worshipful') DEFAULT 'peaceful',
    is_default BOOLEAN DEFAULT FALSE,
    auto_play BOOLEAN DEFAULT FALSE,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Prayer Sessions
CREATE TABLE IF NOT EXISTS prayer_sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    host_user_id INT NOT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('open','active','closed') DEFAULT 'open',
    started_at DATETIME,
    ended_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (host_user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS prayer_session_participants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id INT NOT NULL,
    user_id INT NOT NULL,
    joined_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_participant (session_id, user_id),
    FOREIGN KEY (session_id) REFERENCES prayer_sessions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert Default Worship Song
INSERT INTO worship_songs (title, artist, file_url, is_default) VALUES 
('Mwari aripo', 'Default Worship Song', 'uploads/music/mwari_aripo.mp3.m4a', TRUE);

-- Insert Default Background Instrumental
INSERT INTO background_music (title, artist, file_url, mood, is_default, auto_play) VALUES 
('Peaceful Instrumental', 'Background Music', 'uploads/music/peaceful_instrumental.mp3', 'peaceful', TRUE, TRUE);

-- Insert Sample Reading Plan
INSERT INTO reading_plans (title, description, duration_days) VALUES 
('30-Day Teen Faith Journey', 'A daily guide to strengthen your faith and relationship with God', 30);

-- Insert Sample Devotions
INSERT INTO daily_devotions (plan_id, day_number, title, scripture, content, reflection_question) VALUES 
(1, 1, 'Finding Your Identity in Christ', 'Ephesians 2:10', 'You are God\'s masterpiece, created with purpose and love. Today, remember that your worth comes from being a child of God, not from what others think of you.', 'How does knowing you\'re God\'s masterpiece change how you see yourself?'),
(1, 2, 'Strength in Weakness', '2 Corinthians 12:9', 'God\'s power is made perfect in our weakness. When you feel inadequate, remember that God can use your struggles for His glory.', 'What area of weakness do you need to surrender to God today?'),
(1, 3, 'Walking by Faith', '2 Corinthians 5:7', 'Faith is trusting God even when you can\'t see the whole picture. Take that step of faith today, knowing God is with you.', 'What step of faith is God calling you to take this week?');
