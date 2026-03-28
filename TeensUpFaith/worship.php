<?php
require_once 'config.php';
require_once 'includes/background-music.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Handle journal entry
$journal_success = '';
$journal_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_journal'])) {
    $title = sanitizeInput($_POST['journal_title']);
    $content = sanitizeInput($_POST['journal_content']);
    $bible_verse = sanitizeInput($_POST['journal_verse']);
    $user_id = getCurrentUserID();
    
    if (!empty($content)) {
        $conn = getDBConnection();
        $sql = "INSERT INTO journal_entries (user_id, title, content, bible_verse) VALUES (?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("isss", $user_id, $title, $content, $bible_verse);
        
        if ($stmt->execute()) {
            $journal_success = 'Journal entry saved successfully!';
        } else {
            $journal_error = 'Error saving journal entry.';
        }
        
        $conn->close();
    } else {
        $journal_error = 'Journal content is required.';
    }
}

// Get worship songs
function getWorshipSongs() {
    $conn = getDBConnection();
    $sql = "SELECT * FROM worship_songs ORDER BY is_default DESC, title ASC";
    $result = $conn->query($sql);
    $songs = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    return $songs;
}

// Get today's devotion
function getTodayDevotion() {
    $conn = getDBConnection();
    
    // Get user's current reading plan or default
    $user_id = getCurrentUserID();
    $sql = "
        SELECT dd.* FROM daily_devotions dd
        JOIN user_progress up ON dd.plan_id = up.plan_id
        WHERE up.user_id = ? AND dd.day_number = up.current_day
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $devotion = $result->fetch_assoc();
    } else {
        // Get first devotion from default plan
        $sql = "SELECT * FROM daily_devotions WHERE plan_id = 1 AND day_number = 1";
        $result = $conn->query($sql);
        $devotion = $result->fetch_assoc();
    }
    
    $conn->close();
    return $devotion;
}

// Get user's journal entries
function getJournalEntries($limit = 5) {
    $conn = getDBConnection();
    $user_id = getCurrentUserID();
    $sql = "SELECT * FROM journal_entries WHERE user_id = ? ORDER BY created_at DESC LIMIT ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $limit);
    $stmt->execute();
    $result = $stmt->get_result();
    $entries = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    return $entries;
}

$songs = getWorshipSongs();
$devotion = getTodayDevotion();
$journal_entries = getJournalEntries();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bible Time & Worship - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .worship-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .worship-container {
                grid-template-columns: 1fr;
            }
        }
        
        .timer-display {
            font-size: 3rem;
            font-weight: bold;
            text-align: center;
            color: var(--primary-color);
            margin: 1rem 0;
        }
        
        .music-player {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            text-align: center;
        }
        
        .song-title {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .audio-controls {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        
        .journal-section {
            background: var(--gray-light);
            padding: 1.5rem;
            border-radius: var(--border-radius);
        }
        
        .journal-entry {
            background: white;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 0.75rem;
            border-left: 4px solid var(--primary-color);
        }
        
        .bible-time-mode {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            text-align: center;
            padding: 3rem 2rem;
            border-radius: var(--border-radius);
            min-height: 500px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
    </style>
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">TeensUp Faith</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="bible-topics.php">Bible Topics</a></li>
                <li><a href="testimonies.php">Testimonies</a></li>
                <li><a href="prayer-circle.php">Prayer Circle</a></li>
                <li><a href="worship.php" class="active">Bible Time</a></li>
                <li><a href="profile.php">Profile</a></li>
            </ul>
            <div class="user-menu">
                <a href="profile.php" class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?>
                </a>
            </div>
        </nav>
    </header>

    <main class="container">
        <!-- Page Header -->
        <div class="card" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; text-align: center;">
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">🙏 Bible Time & Worship</h1>
            <p style="font-size: 1.1rem;">Your personal quiet time with God - worship, study, and reflect</p>
        </div>

        <!-- Bible Time Mode -->
        <div class="bible-time-mode">
            <h2 style="font-size: 2.5rem; margin-bottom: 1rem;">✝️ Enter Bible Time</h2>
            <p style="font-size: 1.2rem; margin-bottom: 2rem;">Focus your heart and mind on God's presence</p>
            
            <div class="timer-display" id="bibleTimer">15:00</div>
            
            <div style="display: flex; gap: 1rem; justify-content: center; margin-bottom: 2rem;">
                <button class="btn btn-outline" style="border-color: white; color: white;" onclick="startBibleTime()">
                    ▶️ Start Session
                </button>
                <button class="btn btn-outline" style="border-color: white; color: white;" onclick="pauseBibleTime()">
                    ⏸️ Pause
                </button>
                <button class="btn btn-outline" style="border-color: white; color: white;" onclick="resetBibleTime()">
                    🔄 Reset
                </button>
            </div>
            
            <div style="display: flex; gap: 1rem; flex-wrap: wrap; justify-content: center;">
                <button class="btn btn-accent" onclick="setTimer(10)">10 min</button>
                <button class="btn btn-accent" onclick="setTimer(15)">15 min</button>
                <button class="btn btn-accent" onclick="setTimer(30)">30 min</button>
                <button class="btn btn-accent" onclick="setTimer(60)">60 min</button>
            </div>
        </div>

        <!-- Worship and Devotion Container -->
        <div class="worship-container">
            <!-- Worship Music -->
            <div class="card">
                <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">🎵 Worship Music</h2>
                
                <div class="music-player">
                    <div class="song-title" id="currentSongTitle">Mwari aripo</div>
                    <div style="margin-bottom: 1rem;">Default Worship Song</div>
                    
                    <audio id="worshipAudio" controls style="width: 100%; margin-bottom: 1rem;">
                        <source src="uploads/music/mwari_aripo.mp3" type="audio/mpeg">
                        Your browser does not support the audio element.
                    </audio>
                    
                    <div class="audio-controls">
                        <button class="btn btn-outline" style="border-color: white; color: white;" onclick="playMusic()">
                            ▶️ Play
                        </button>
                        <button class="btn btn-outline" style="border-color: white; color: white;" onclick="pauseMusic()">
                            ⏸️ Pause
                        </button>
                    </div>
                </div>
                
                <!-- Song Selection -->
                <div style="margin-top: 1.5rem;">
                    <h3 style="color: var(--primary-color); margin-bottom: 1rem;">🎶 Your Playlist</h3>

                    <!-- Device file picker -->
                    <input type="file" id="deviceFilePicker" accept="audio/*" multiple style="display:none;" onchange="addDeviceSongs(this)">
                    <button class="btn btn-primary" onclick="document.getElementById('deviceFilePicker').click()" style="width:100%; margin-bottom: 1rem;">
                        📂 Add Songs from My Device
                    </button>

                    <!-- Playlist -->
                    <div id="playlistContainer" style="max-height: 220px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; background:#f9fafb;">
                        <div id="playlistEmpty" style="padding: 1rem; text-align: center; color: var(--text-light); font-size: 0.9rem;">
                            No songs added yet. Pick music from your device above.
                        </div>
                        <ul id="playlistItems" style="list-style:none; margin:0; padding:0;"></ul>
                    </div>

                    <div style="display:flex; gap:0.5rem; margin-top:0.75rem; justify-content:center;">
                        <button class="btn btn-outline" onclick="playPrevSong()" style="flex:1;">⏮ Prev</button>
                        <button class="btn btn-outline" onclick="playNextSong()" style="flex:1;">Next ⏭</button>
                        <button class="btn btn-outline" onclick="clearPlaylist()" style="flex:1; color:#dc2626; border-color:#dc2626;">🗑 Clear</button>
                    </div>
                </div>
            </div>

            <!-- Daily Devotion -->
            <div class="card">
                <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">📖 Today's Devotion</h2>
                
                <?php if ($devotion): ?>
                    <div style="background: var(--light-gold); padding: 1.5rem; border-radius: 8px; margin-bottom: 1rem;">
                        <h3 style="color: var(--primary-color); margin-bottom: 0.5rem;">
                            Day <?php echo $devotion['day_number']; ?>: <?php echo htmlspecialchars($devotion['title']); ?>
                        </h3>
                        
                        <?php if (!empty($devotion['scripture'])): ?>
                            <div class="bible-verse" style="margin: 1rem 0;">
                                📖 <?php echo htmlspecialchars($devotion['scripture']); ?>
                            </div>
                        <?php endif; ?>
                        
                        <div style="line-height: 1.6; margin-bottom: 1rem;">
                            <?php echo nl2br(htmlspecialchars($devotion['content'])); ?>
                        </div>
                        
                        <?php if (!empty($devotion['reflection_question'])): ?>
                            <div style="background: white; padding: 1rem; border-radius: 6px; margin-top: 1rem;">
                                <strong>💭 Reflection:</strong> <?php echo htmlspecialchars($devotion['reflection_question']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <button class="btn btn-primary" onclick="markComplete()">
                        ✓ Mark as Complete
                    </button>
                <?php else: ?>
                    <p style="color: var(--text-light);">No devotion available for today.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Journal Section -->
        <div class="card">
            <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">📝 Reflection Journal</h2>
            
            <?php if ($journal_error): ?>
                <div style="background: #FEE2E2; color: #DC2626; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?php echo $journal_error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($journal_success): ?>
                <div style="background: #D1FAE5; color: #059669; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?php echo $journal_success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <input type="hidden" name="save_journal" value="1">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1rem;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="journal_title">Entry Title</label>
                        <input type="text" id="journal_title" name="journal_title" class="form-control" 
                               placeholder="What's on your heart today?">
                    </div>
                    
                    <div class="form-group" style="margin-bottom: 0;">
                        <label for="journal_verse">Bible Verse</label>
                        <input type="text" id="journal_verse" name="journal_verse" class="form-control" 
                               placeholder="e.g., Psalm 23:1">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="journal_content">Your Reflection *</label>
                    <textarea id="journal_content" name="journal_content" class="form-control" required rows="6" 
                              placeholder="Write your thoughts, prayers, and reflections here... How did God speak to you today?"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    💾 Save Entry
                </button>
            </form>
        </div>

        <!-- Recent Journal Entries -->
        <?php if (!empty($journal_entries)): ?>
        <div class="card">
            <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Recent Journal Entries</h3>
            
            <?php foreach ($journal_entries as $entry): ?>
                <div class="journal-entry">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <h4 style="margin: 0; color: var(--primary-color);">
                            <?php echo !empty($entry['title']) ? htmlspecialchars($entry['title']) : 'Untitled Entry'; ?>
                        </h4>
                        <span style="color: var(--text-light); font-size: 0.875rem;">
                            <?php echo formatDate($entry['created_at']); ?>
                        </span>
                    </div>
                    
                    <?php if (!empty($entry['bible_verse'])): ?>
                        <div style="color: var(--text-light); font-size: 0.875rem; margin-bottom: 0.5rem;">
                            📖 <?php echo htmlspecialchars($entry['bible_verse']); ?>
                        </div>
                    <?php endif; ?>
                    
                    <div style="line-height: 1.5;">
                        <?php echo nl2br(htmlspecialchars(substr($entry['content'], 0, 200))); ?>
                        <?php if (strlen($entry['content']) > 200): ?>
                            <a href="#" style="color: var(--primary-color);">...read more</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </main>

    <script>
        let timerInterval;
        let totalSeconds = 900; // 15 minutes default
        let isPaused = false;

        // Bible Timer Functions
        function startBibleTime() {
            if (!isPaused) {
                totalSeconds = parseInt(document.getElementById('bibleTimer').textContent.split(':')[0]) * 60;
            }
            isPaused = false;
            
            timerInterval = setInterval(() => {
                if (totalSeconds > 0) {
                    totalSeconds--;
                    updateTimerDisplay();
                } else {
                    clearInterval(timerInterval);
                    alert('Bible Time completed! Take a moment to thank God for this time together.');
                }
            }, 1000);
        }

        function pauseBibleTime() {
            isPaused = true;
            clearInterval(timerInterval);
        }

        function resetBibleTime() {
            clearInterval(timerInterval);
            totalSeconds = 900;
            isPaused = false;
            updateTimerDisplay();
        }

        function setTimer(minutes) {
            clearInterval(timerInterval);
            totalSeconds = minutes * 60;
            isPaused = false;
            updateTimerDisplay();
        }

        function updateTimerDisplay() {
            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;
            document.getElementById('bibleTimer').textContent = 
                `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        }

        // ── Playlist state ──────────────────────────────────────────
        let playlist = [];      // { title, artist, url (object URL or server path) }
        let currentIndex = -1;

        // Pre-load server songs
        const serverSongs = <?php echo json_encode(array_map(fn($s) => [
            'title'  => $s['title'],
            'artist' => $s['artist'],
            'url'    => $s['file_url']
        ], $songs)); ?>;

        document.addEventListener('DOMContentLoaded', function () {
            if (serverSongs.length > 0) {
                playlist = serverSongs.map(s => ({ title: s.title, artist: s.artist, url: s.url }));
                renderPlaylist();
                loadSong(0);
            }
        });

        // ── Device file picker ──────────────────────────────────────
        function addDeviceSongs(input) {
            const files = Array.from(input.files);
            files.forEach(file => {
                const url = URL.createObjectURL(file);
                const name = file.name.replace(/\.[^/.]+$/, ''); // strip extension
                playlist.push({ title: name, artist: 'My Device', url });
            });
            // Reset file input so the same file can be re-added later if needed
            input.value = '';
            renderPlaylist();
            if (currentIndex === -1 && playlist.length > 0) {
                loadSong(0);
            }
        }

        function renderPlaylist() {
            const ul = document.getElementById('playlistItems');
            const empty = document.getElementById('playlistEmpty');
            ul.innerHTML = '';
            empty.style.display = playlist.length === 0 ? 'block' : 'none';

            playlist.forEach((song, i) => {
                const li = document.createElement('li');
                li.style.cssText = `
                    display:flex; align-items:center; gap:0.5rem;
                    padding: 0.6rem 0.75rem;
                    border-bottom: 1px solid #e5e7eb;
                    cursor: pointer;
                    background: ${i === currentIndex ? 'var(--primary-color)' : 'transparent'};
                    color: ${i === currentIndex ? 'white' : 'inherit'};
                    transition: background 0.2s;
                `;
                li.innerHTML = `
                    <span style="font-size:1rem;">${i === currentIndex ? '▶️' : '🎵'}</span>
                    <span style="flex:1; font-size:0.875rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                        ${escHtml(song.title)}
                    </span>
                    <button onclick="removeSong(event,${i})" style="background:none;border:none;cursor:pointer;opacity:0.6;font-size:0.75rem;padding:2px 4px;" title="Remove">✕</button>
                `;
                li.addEventListener('click', () => loadSong(i));
                ul.appendChild(li);
            });
        }

        function loadSong(index) {
            if (index < 0 || index >= playlist.length) return;
            currentIndex = index;
            const song = playlist[index];
            const audio = document.getElementById('worshipAudio');
            const title = document.getElementById('currentSongTitle');
            audio.src = song.url;
            title.textContent = song.title;
            audio.load();
            audio.play().catch(() => {});
            renderPlaylist();
        }

        function playNextSong() {
            if (playlist.length === 0) return;
            loadSong((currentIndex + 1) % playlist.length);
        }

        function playPrevSong() {
            if (playlist.length === 0) return;
            loadSong((currentIndex - 1 + playlist.length) % playlist.length);
        }

        function removeSong(event, index) {
            event.stopPropagation();
            URL.revokeObjectURL(playlist[index].url);
            playlist.splice(index, 1);
            if (currentIndex === index) {
                currentIndex = -1;
                const audio = document.getElementById('worshipAudio');
                audio.pause();
                audio.src = '';
                document.getElementById('currentSongTitle').textContent = 'No song selected';
            } else if (currentIndex > index) {
                currentIndex--;
            }
            renderPlaylist();
        }

        function clearPlaylist() {
            playlist.forEach(s => URL.revokeObjectURL(s.url));
            playlist = [];
            currentIndex = -1;
            const audio = document.getElementById('worshipAudio');
            audio.pause();
            audio.src = '';
            document.getElementById('currentSongTitle').textContent = 'No song selected';
            renderPlaylist();
        }

        // Auto-advance to next song when one ends
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('worshipAudio').addEventListener('ended', playNextSong);
        });

        function escHtml(str) {
            return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }

        // ── Basic music controls ─────────────────────────────────────
        function playMusic() {
            const audio = document.getElementById('worshipAudio');
            if (audio.src) audio.play();
        }

        function pauseMusic() {
            document.getElementById('worshipAudio').pause();
        }

        // Mark devotion as complete
        function markComplete() {
            // Here you would typically send an AJAX request to update progress
            alert('Devotion marked as complete! Great job spending time with God today.');
        }

        // Auto-play default music when page loads
        window.addEventListener('load', function() {
            const audio = document.getElementById('worshipAudio');
            audio.volume = 0.3; // Set lower volume for background worship
            
            // Initialize background music integration
            initializeBackgroundMusic();
        });
        
        // Background music integration
        function initializeBackgroundMusic() {
            // Listen for background music events
            document.addEventListener('backgroundMusicPlaying', function() {
                // Pause worship audio when background music is playing
                const worshipAudio = document.getElementById('worshipAudio');
                if (!worshipAudio.paused) {
                    worshipAudio.pause();
                    // Show notification that background music took over
                    showNotification('🎵 Background music is now playing');
                }
            });
            
            document.addEventListener('backgroundMusicPaused', function() {
                // Optionally resume worship audio when background music pauses
                // This is commented out to avoid auto-playing without user consent
                // const worshipAudio = document.getElementById('worshipAudio');
                // worshipAudio.play().catch(e => console.log('Auto-play prevented'));
            });
        }
        
        
        // Notification system
        function showNotification(message) {
            const notification = document.createElement('div');
            notification.className = 'toast';
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: var(--primary-color);
                color: white;
                padding: 1rem 1.5rem;
                border-radius: 8px;
                box-shadow: var(--shadow-lg);
                z-index: 3000;
                transform: translateX(100%);
                transition: transform 0.3s ease;
            `;
            
            document.body.appendChild(notification);
            
            // Animate in
            setTimeout(() => {
                notification.style.transform = 'translateX(0)';
            }, 100);
            
            // Remove after 3 seconds
            setTimeout(() => {
                notification.style.transform = 'translateX(100%)';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }
    </script>
</body>
</html>
