<?php
require_once 'config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// This is a standalone page for uploading testimonies
// The actual form processing is handled in testimonies.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Testimony - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .upload-container {
            max-width: 600px;
            margin: 2rem auto;
        }
        
        .upload-area {
            border: 2px dashed var(--gray-medium);
            border-radius: var(--border-radius);
            padding: 3rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
            background: var(--gray-light);
        }
        
        .upload-area:hover {
            border-color: var(--primary-color);
            background: var(--soft-purple);
        }
        
        .upload-area.dragover {
            border-color: var(--primary-color);
            background: var(--soft-purple);
            transform: scale(1.02);
        }
        
        .upload-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }
        
        .file-info {
            margin-top: 1.5rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            border-left: 4px solid var(--primary-color);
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
                <li><a href="worship.php">Bible Time</a></li>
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
        <div class="upload-container">
            <div class="card">
                <h2 style="color: var(--primary-color); margin-bottom: 1.5rem; text-align: center;">🎥 Share Your Testimony</h2>
                
                <form method="POST" action="testimonies.php" enctype="multipart/form-data">
                    <input type="hidden" name="upload_testimony" value="1">
                    
                    <div class="form-group">
                        <label for="title">Testimony Title *</label>
                        <input type="text" id="title" name="title" class="form-control" required 
                               placeholder="e.g., How God helped me through exams"
                               autofocus>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4" 
                                  placeholder="Share a brief description of your testimony... What did God do in your life?"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="hashtags">Hashtags</label>
                        <input type="text" id="hashtags" name="hashtags" class="form-control" 
                               placeholder="e.g., #MyTestimony #FaithJourney #GodsGrace">
                        <small style="color: var(--text-light);">Separate hashtags with spaces</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Video File (Max 50MB, MP4/WebM, 30 seconds) *</label>
                        <div class="upload-area" onclick="document.getElementById('video').click();">
                            <input type="file" id="video" name="video" accept="video/mp4,video/webm,video/ogg" required style="display: none;">
                            <div class="upload-icon">📹</div>
                            <h3>Click to select video or drag and drop</h3>
                            <p style="color: var(--text-light); margin: 0.5rem 0;">Maximum 30 seconds, 50MB</p>
                            <p style="color: var(--text-light); font-size: 0.875rem;">Supported formats: MP4, WebM, OGG</p>
                        </div>
                        <div id="fileInfo"></div>
                    </div>
                    
                    <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 2rem;">
                        <button type="submit" class="btn btn-primary">
                            🎥 Upload Testimony
                        </button>
                        <a href="testimonies.php" class="btn btn-secondary">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
            
            <!-- Tips for recording -->
            <div class="card" style="background: var(--light-gold); margin-top: 2rem;">
                <h3 style="color: var(--primary-color); margin-bottom: 1rem;">💡 Tips for a Great Testimony</h3>
                <ul style="list-style: none; padding: 0;">
                    <li style="margin-bottom: 0.75rem;">🎯 <strong>Keep it focused:</strong> Share one specific story or experience</li>
                    <li style="margin-bottom: 0.75rem;">⏱️ <strong>Time it well:</strong> Practice to stay under 30 seconds</li>
                    <li style="margin-bottom: 0.75rem;">🎤 <strong>Good lighting:</strong> Record in a well-lit area</li>
                    <li style="margin-bottom: 0.75rem;">🔊 <strong>Clear audio:</strong> Speak clearly and minimize background noise</li>
                    <li style="margin-bottom: 0.75rem;">❤️ <strong>Be authentic:</strong> Share from your heart with honesty</li>
                    <li style="margin-bottom: 0.75rem;">🙏 <strong>Give glory to God:</strong> End with how God worked in your situation</li>
                </ul>
            </div>
        </div>
    </main>

    <script>
        const fileInput = document.getElementById('video');
        const uploadArea = document.querySelector('.upload-area');
        const fileInfo = document.getElementById('fileInfo');
        
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                displayFileInfo(file);
                validateVideo(file);
            }
        });
        
        // Drag and drop handling
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('dragover');
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('dragover');
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                displayFileInfo(files[0]);
                validateVideo(files[0]);
            }
        });
        
        function displayFileInfo(file) {
            fileInfo.innerHTML = `
                <div class="file-info">
                    <strong>📹 Selected File:</strong> ${file.name}<br>
                    <strong>📊 Size:</strong> ${(file.size / 1024 / 1024).toFixed(2)} MB<br>
                    <strong>🎬 Type:</strong> ${file.type}<br>
                    <strong>✅ Status:</strong> Ready to upload
                </div>
            `;
        }
        
        function validateVideo(file) {
            // Check file size (50MB limit)
            if (file.size > 50 * 1024 * 1024) {
                alert('⚠️ File is too large. Maximum size is 50MB.');
                fileInput.value = '';
                fileInfo.innerHTML = '';
                return;
            }
            
            // Check file type
            const allowedTypes = ['video/mp4', 'video/webm', 'video/ogg'];
            if (!allowedTypes.includes(file.type)) {
                alert('⚠️ Invalid file type. Please upload MP4, WebM, or OGG video files.');
                fileInput.value = '';
                fileInfo.innerHTML = '';
                return;
            }
            
            // Check video duration (30 seconds limit)
            const video = document.createElement('video');
            video.preload = 'metadata';
            video.onloadedmetadata = function() {
                window.URL.revokeObjectURL(video.src);
                if (video.duration > 30) {
                    alert('⚠️ Video is too long. Maximum duration is 30 seconds.');
                    fileInput.value = '';
                    fileInfo.innerHTML = '';
                } else {
                    fileInfo.innerHTML = `
                        <div class="file-info">
                            <strong>📹 Selected File:</strong> ${file.name}<br>
                            <strong>📊 Size:</strong> ${(file.size / 1024 / 1024).toFixed(2)} MB<br>
                            <strong>⏱️ Duration:</strong> ${video.duration.toFixed(1)} seconds<br>
                            <strong>🎬 Type:</strong> ${file.type}<br>
                            <strong>✅ Status:</strong> Perfect! Ready to upload
                        </div>
                    `;
                }
            };
            video.src = URL.createObjectURL(file);
        }
        
        // Auto-focus on title field
        document.getElementById('title').focus();
    </script>
</body>
</html>
