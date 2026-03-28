<?php
require_once 'config.php';

// Get background music tracks
function getBackgroundMusic() {
    $conn = getDBConnection();
    $sql = "SELECT * FROM background_music ORDER BY is_default DESC, title ASC";
    $result = $conn->query($sql);
    $tracks = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    return $tracks;
}

// Get default background track
function getDefaultBackgroundTrack() {
    $conn = getDBConnection();
    $sql = "SELECT * FROM background_music WHERE is_default = TRUE LIMIT 1";
    $result = $conn->query($sql);
    $track = $result->fetch_assoc();
    $conn->close();
    return $track;
}

$tracks = getBackgroundMusic();
$default_track = getDefaultBackgroundTrack();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Background Music - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .music-player-container {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            padding: 1rem;
            z-index: 1000;
            max-width: 300px;
            transition: all 0.3s ease;
        }
        
        .music-player-container.minimized {
            padding: 0.5rem;
            max-width: 60px;
        }
        
        .music-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .music-title {
            font-weight: bold;
            color: var(--primary-color);
            font-size: 0.9rem;
        }
        
        .minimized .music-title {
            display: none;
        }
        
        .music-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .music-btn {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            padding: 0.25rem;
            border-radius: 4px;
            transition: var(--transition);
        }
        
        .music-btn:hover {
            background: var(--gray-light);
        }
        
        .volume-control {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .volume-slider {
            width: 100px;
            height: 4px;
            -webkit-appearance: none;
            appearance: none;
            background: var(--gray-medium);
            border-radius: 2px;
            outline: none;
        }
        
        .volume-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 12px;
            height: 12px;
            background: var(--primary-color);
            border-radius: 50%;
            cursor: pointer;
        }
        
        .minimized .volume-control {
            display: none;
        }
        
        .track-list {
            max-height: 200px;
            overflow-y: auto;
            margin-top: 1rem;
            border-top: 1px solid var(--gray-medium);
            padding-top: 0.5rem;
        }
        
        .minimized .track-list {
            display: none;
        }
        
        .track-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem;
            border-radius: 6px;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .track-item:hover {
            background: var(--gray-light);
        }
        
        .track-item.active {
            background: var(--soft-purple);
            color: var(--primary-color);
        }
        
        .track-info {
            flex: 1;
        }
        
        .track-title {
            font-weight: 500;
            font-size: 0.85rem;
        }
        
        .track-artist {
            font-size: 0.75rem;
            color: var(--text-light);
        }
        
        .track-mood {
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 12px;
            background: var(--gray-light);
            color: var(--text-light);
        }
        
        .floating-music-icon {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
            transition: var(--transition);
            z-index: 999;
        }
        
        .floating-music-icon:hover {
            transform: scale(1.1);
            background: var(--secondary-color);
        }
        
        .floating-music-icon.hidden {
            display: none;
        }
        
        @keyframes pulse {
            0% { transform: scale(1); }
            50% { transform: scale(1.05); }
            100% { transform: scale(1); }
        }
        
        .playing .floating-music-icon {
            animation: pulse 2s infinite;
        }
        
        /* Mood colors */
        .mood-peaceful { background: #DBEAFE; color: #1E40AF; }
        .mood-uplifting { background: #FEF3C7; color: #D97706; }
        .mood-reflective { background: #EDE9FE; color: #6B46C1; }
        .mood-worshipful { background: #FEE2E2; color: #DC2626; }
    </style>
</head>
<body>
    <!-- Background Music Player -->
    <div class="floating-music-icon" id="musicIcon" onclick="toggleMusicPlayer()">
        🎵
    </div>
    
    <div class="music-player-container minimized" id="musicPlayer">
        <div class="music-header">
            <div class="music-title" id="currentTrackTitle">Peaceful Instrumental</div>
            <button class="music-btn" onclick="toggleMusicPlayer()">✕</button>
        </div>
        
        <div class="music-controls">
            <button class="music-btn" onclick="previousTrack()">⏮️</button>
            <button class="music-btn" id="playPauseBtn" onclick="togglePlayPause()">▶️</button>
            <button class="music-btn" onclick="nextTrack()">⏭️</button>
            <button class="music-btn" onclick="toggleMute()" id="muteBtn">🔊</button>
        </div>
        
        <div class="volume-control">
            <span>🔊</span>
            <input type="range" class="volume-slider" id="volumeSlider" min="0" max="100" value="30">
            <span id="volumeValue">30%</span>
        </div>
        
        <?php if (!empty($tracks)): ?>
        <div class="track-list">
            <?php foreach ($tracks as $track): ?>
                <div class="track-item <?php echo $track['is_default'] ? 'active' : ''; ?>" 
                     onclick="selectTrack('<?php echo htmlspecialchars($track['file_url']); ?>', '<?php echo htmlspecialchars($track['title']); ?>', this)">
                    <div class="track-info">
                        <div class="track-title"><?php echo htmlspecialchars($track['title']); ?></div>
                        <div class="track-artist"><?php echo htmlspecialchars($track['artist'] ?? 'Unknown'); ?></div>
                    </div>
                    <div class="track-mood mood-<?php echo $track['mood']; ?>">
                        <?php echo ucfirst($track['mood']); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Hidden Audio Element -->
    <audio id="backgroundAudio" loop>
        <?php if ($default_track): ?>
            <source src="<?php echo htmlspecialchars($default_track['file_url']); ?>" type="audio/mpeg">
        <?php endif; ?>
    </audio>

    <script>
        let audioPlayer = document.getElementById('backgroundAudio');
        let musicPlayer = document.getElementById('musicPlayer');
        let musicIcon = document.getElementById('musicIcon');
        let playPauseBtn = document.getElementById('playPauseBtn');
        let volumeSlider = document.getElementById('volumeSlider');
        let volumeValue = document.getElementById('volumeValue');
        let muteBtn = document.getElementById('muteBtn');
        let currentTrackTitle = document.getElementById('currentTrackTitle');
        
        let isPlaying = false;
        let isMuted = false;
        let previousVolume = 30;
        
        // Initialize
        window.addEventListener('load', function() {
            audioPlayer.volume = 0.3;
            
            // Auto-play background music if enabled
            <?php if ($default_track && $default_track['auto_play']): ?>
                audioPlayer.play().then(() => {
                    isPlaying = true;
                    playPauseBtn.textContent = '⏸️';
                    document.body.classList.add('playing');
                }).catch(error => {
                    console.log('Auto-play prevented by browser');
                });
            <?php endif; ?>
        });
        
        // Toggle music player visibility
        function toggleMusicPlayer() {
            musicPlayer.classList.toggle('minimized');
            musicIcon.classList.toggle('hidden');
        }
        
        // Toggle play/pause
        function togglePlayPause() {
            if (isPlaying) {
                audioPlayer.pause();
                playPauseBtn.textContent = '▶️';
                document.body.classList.remove('playing');
            } else {
                audioPlayer.play().then(() => {
                    playPauseBtn.textContent = '⏸️';
                    document.body.classList.add('playing');
                }).catch(error => {
                    console.log('Play failed:', error);
                });
            }
            isPlaying = !isPlaying;
        }
        
        // Volume control
        volumeSlider.addEventListener('input', function() {
            const volume = this.value / 100;
            audioPlayer.volume = volume;
            volumeValue.textContent = this.value + '%';
            
            if (volume > 0 && isMuted) {
                isMuted = false;
                muteBtn.textContent = '🔊';
            }
        });
        
        // Mute/Unmute
        function toggleMute() {
            if (isMuted) {
                audioPlayer.volume = previousVolume / 100;
                volumeSlider.value = previousVolume;
                volumeValue.textContent = previousVolume + '%';
                muteBtn.textContent = '🔊';
            } else {
                previousVolume = volumeSlider.value;
                audioPlayer.volume = 0;
                volumeSlider.value = 0;
                volumeValue.textContent = '0%';
                muteBtn.textContent = '🔇';
            }
            isMuted = !isMuted;
        }
        
        // Track selection
        function selectTrack(fileUrl, title, element) {
            // Update active state
            document.querySelectorAll('.track-item').forEach(item => {
                item.classList.remove('active');
            });
            element.classList.add('active');
            
            // Update audio source
            audioPlayer.src = fileUrl;
            currentTrackTitle.textContent = title;
            
            // Auto-play if was playing
            if (isPlaying) {
                audioPlayer.play();
            }
        }
        
        // Previous/Next track (simplified - cycles through available tracks)
        function previousTrack() {
            const tracks = document.querySelectorAll('.track-item');
            const activeTrack = document.querySelector('.track-item.active');
            const currentIndex = Array.from(tracks).indexOf(activeTrack);
            const prevIndex = currentIndex > 0 ? currentIndex - 1 : tracks.length - 1;
            
            if (tracks[prevIndex]) {
                tracks[prevIndex].click();
            }
        }
        
        function nextTrack() {
            const tracks = document.querySelectorAll('.track-item');
            const activeTrack = document.querySelector('.track-item.active');
            const currentIndex = Array.from(tracks).indexOf(activeTrack);
            const nextIndex = currentIndex < tracks.length - 1 ? currentIndex + 1 : 0;
            
            if (tracks[nextIndex]) {
                tracks[nextIndex].click();
            }
        }
        
        // Handle when user plays other audio/video on the page
        document.addEventListener('play', function(e) {
            if (e.target !== audioPlayer && e.target.tagName === 'AUDIO' || e.target.tagName === 'VIDEO') {
                // Pause background music when other media plays
                if (isPlaying) {
                    audioPlayer.pause();
                    playPauseBtn.textContent = '▶️';
                    isPlaying = false;
                    document.body.classList.remove('playing');
                }
            }
        }, true);
        
        // Auto-resume background music when other media ends
        document.addEventListener('ended', function(e) {
            if (e.target !== audioPlayer && (e.target.tagName === 'AUDIO' || e.target.tagName === 'VIDEO')) {
                // Wait a moment then resume background music if it was playing
                setTimeout(() => {
                    if (!isPlaying) {
                        audioPlayer.play().then(() => {
                            isPlaying = true;
                            playPauseBtn.textContent = '⏸️';
                            document.body.classList.add('playing');
                        }).catch(error => {
                            console.log('Resume failed:', error);
                        });
                    }
                }, 1000);
            }
        }, true);
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            if (e.ctrlKey || e.metaKey) {
                switch(e.key) {
                    case ' ':
                        e.preventDefault();
                        togglePlayPause();
                        break;
                    case 'ArrowUp':
                        e.preventDefault();
                        volumeSlider.value = Math.min(100, parseInt(volumeSlider.value) + 5);
                        volumeSlider.dispatchEvent(new Event('input'));
                        break;
                    case 'ArrowDown':
                        e.preventDefault();
                        volumeSlider.value = Math.max(0, parseInt(volumeSlider.value) - 5);
                        volumeSlider.dispatchEvent(new Event('input'));
                        break;
                }
            }
        });
    </script>
</body>
</html>
