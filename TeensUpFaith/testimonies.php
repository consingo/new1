<?php
require_once 'config.php';
require_once 'includes/background-music.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$success = '';
$error = '';

// Handle video upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_testimony'])) {
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $hashtags = sanitizeInput($_POST['hashtags']);
    $user_id = getCurrentUserID();
    
    if (empty($title)) {
        $error = 'Title is required.';
    } elseif (!isset($_FILES['video']) || $_FILES['video']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please select a video file to upload.';
    } else {
        $video_file = $_FILES['video'];
        $file_size = $video_file['size'];
        $file_type = $video_file['type'];
        
        // Validate file
        if ($file_size > MAX_VIDEO_SIZE) {
            $error = 'Video file is too large. Maximum size is 50MB.';
        } elseif (!in_array($file_type, ['video/mp4', 'video/webm', 'video/ogg'])) {
            $error = 'Invalid file type. Please upload MP4, WebM, or OGG video files.';
        } else {
            // Create upload directory if it doesn't exist
            $upload_dir = 'uploads/videos/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $filename = uniqid() . '_' . time() . '.mp4';
            $filepath = $upload_dir . $filename;
            
            // Move uploaded file
            if (move_uploaded_file($video_file['tmp_name'], $filepath)) {
                $conn = getDBConnection();
                $video_url = $filepath;
                
                $sql = "INSERT INTO testimony_videos (user_id, title, video_url, description, hashtags) VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("issss", $user_id, $title, $video_url, $description, $hashtags);
                
                if ($stmt->execute()) {
                    $success = 'Testimony video uploaded successfully!';
                    $_POST = [];
                } else {
                    $error = 'Error saving video information.';
                    // Clean up uploaded file on error
                    unlink($filepath);
                }
                
                $conn->close();
            } else {
                $error = 'Error uploading video file.';
            }
        }
    }
}

// Handle video reactions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_video_reaction'])) {
    $video_id = intval($_POST['video_id']);
    $reaction_type = sanitizeInput($_POST['reaction_type']);
    $user_id = getCurrentUserID();
    
    $conn = getDBConnection();
    
    // Check if reaction already exists
    $check_sql = "SELECT id FROM video_reactions WHERE video_id = ? AND user_id = ? AND reaction_type = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("iis", $video_id, $user_id, $reaction_type);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Remove reaction
        $delete_sql = "DELETE FROM video_reactions WHERE video_id = ? AND user_id = ? AND reaction_type = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("iis", $video_id, $user_id, $reaction_type);
        $delete_stmt->execute();
    } else {
        // Add reaction
        $insert_sql = "INSERT INTO video_reactions (video_id, user_id, reaction_type) VALUES (?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("iis", $video_id, $user_id, $reaction_type);
        $insert_stmt->execute();
    }
    
    $conn->close();
    
    header("Location: testimonies.php#video-$video_id");
    exit();
}

// Get testimony videos
function getTestimonyVideos() {
    $conn = getDBConnection();
    $current_user_id = getCurrentUserID();
    
    $sql = "
        SELECT tv.*, u.username, u.full_name,
               (SELECT COUNT(*) FROM video_reactions WHERE video_id = tv.id AND reaction_type = 'like') as like_count,
               (SELECT COUNT(*) FROM video_reactions WHERE video_id = tv.id AND reaction_type = 'encourage') as encourage_count,
               (SELECT COUNT(*) FROM video_reactions WHERE video_id = tv.id AND user_id = ? AND reaction_type = 'like') as user_liked,
               (SELECT COUNT(*) FROM video_reactions WHERE video_id = tv.id AND user_id = ? AND reaction_type = 'encourage') as user_encouraged
        FROM testimony_videos tv
        JOIN users u ON tv.user_id = u.id
        ORDER BY tv.created_at DESC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $current_user_id, $current_user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $videos = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    
    return $videos;
}

$videos = getTestimonyVideos();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Testimonies - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .upload-section {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        
        .video-upload-form {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 1.5rem;
            border-radius: 8px;
        }
        
        .video-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        @media (max-width: 768px) {
            .video-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .video-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
        }
        
        .video-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }
        
        .video-thumbnail {
            width: 100%;
            height: 200px;
            background: #000;
            position: relative;
            overflow: hidden;
        }
        
        .video-thumbnail video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .video-info {
            padding: 1.5rem;
        }
        
        .video-title {
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .video-description {
            color: var(--text-dark);
            line-height: 1.5;
            margin-bottom: 1rem;
        }
        
        .video-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .video-author {
            color: var(--text-light);
            font-size: 0.875rem;
        }
        
        .video-time {
            color: var(--text-light);
            font-size: 0.875rem;
        }
        
        .video-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .video-actions form {
            display: inline;
        }
        
        .hashtag-list {
            margin-top: 0.5rem;
        }
        
        .hashtag {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.875rem;
            margin-right: 0.5rem;
        }
        
        .hashtag:hover {
            text-decoration: underline;
        }
        
        .upload-area {
            border: 2px dashed rgba(255, 255, 255, 0.5);
            border-radius: 8px;
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .upload-area:hover {
            border-color: white;
            background: rgba(255, 255, 255, 0.1);
        }
        
        .upload-area.dragover {
            border-color: white;
            background: rgba(255, 255, 255, 0.2);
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
                <li><a href="testimonies.php" class="active">Testimonies</a></li>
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
        <!-- Page Header -->
        <div class="card" style="background: linear-gradient(135deg, #667eea, #764ba2); color: white; text-align: center;">
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">🎥 30-Second Testimonies</h1>
            <p style="font-size: 1.1rem;">Share your faith journey and inspire others with your story</p>
        </div>

        <!-- Upload Section -->
        <div class="upload-section">
            <h2 style="text-align: center; margin-bottom: 1.5rem;">Share Your Testimony</h2>
            
            <?php if ($error): ?>
                <div style="background: rgba(255, 255, 255, 0.2); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div style="background: rgba(255, 255, 255, 0.2); color: white; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data" class="video-upload-form">
                <input type="hidden" name="upload_testimony" value="1">
                
                <div class="form-group">
                    <label for="title">Testimony Title *</label>
                    <input type="text" id="title" name="title" class="form-control" required 
                           placeholder="e.g., How God helped me through exams"
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" class="form-control" rows="4" 
                              placeholder="Share a brief description of your testimony..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="hashtags">Hashtags</label>
                    <input type="text" id="hashtags" name="hashtags" class="form-control" 
                           placeholder="e.g., #MyTestimony #FaithJourney #GodsGrace"
                           value="<?php echo isset($_POST['hashtags']) ? htmlspecialchars($_POST['hashtags']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label>Video File (Max 50MB, MP4/WebM) *</label>
                    <div class="upload-area" onclick="document.getElementById('video').click();">
                        <input type="file" id="video" name="video" accept="video/mp4,video/webm,video/ogg" required style="display: none;">
                        <div style="font-size: 2rem; margin-bottom: 1rem;">📹</div>
                        <p>Click to select video or drag and drop</p>
                        <p style="font-size: 0.875rem; opacity: 0.8;">Maximum 30 seconds, 50MB</p>
                    </div>
                    <div id="fileInfo" style="margin-top: 1rem; text-align: center;"></div>
                </div>
                
                <button type="submit" class="btn btn-accent" style="width: 100%;">
                    🎥 Upload Testimony
                </button>
            </form>
        </div>

        <!-- Testimonies Grid -->
        <div class="testimonies-section">
            <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">Inspiring Testimonies</h2>
            
            <?php if (empty($videos)): ?>
                <div class="card" style="text-align: center; padding: 3rem;">
                    <h3 style="color: var(--text-light); margin-bottom: 1rem;">No testimonies yet</h3>
                    <p style="color: var(--text-light);">Be the first to share your faith journey!</p>
                </div>
            <?php else: ?>
                <div class="video-grid">
                    <?php foreach ($videos as $video): ?>
                        <div class="video-card fade-in" id="video-<?php echo $video['id']; ?>">
                            <div class="video-thumbnail">
                                <video controls poster="">
                                    <source src="<?php echo htmlspecialchars($video['video_url']); ?>" type="video/mp4">
                                    Your browser does not support the video tag.
                                </video>
                            </div>
                            
                            <div class="video-info">
                                <h3 class="video-title"><?php echo htmlspecialchars($video['title']); ?></h3>
                                
                                <?php if (!empty($video['description'])): ?>
                                    <div class="video-description">
                                        <?php echo nl2br(htmlspecialchars(substr($video['description'], 0, 150))); ?>
                                        <?php if (strlen($video['description']) > 150): ?>
                                            <span style="color: var(--primary-color);">...more</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                
                                <?php if (!empty($video['hashtags'])): ?>
                                    <div class="hashtag-list">
                                        <?php 
                                        $hashtags = explode(' ', $video['hashtags']);
                                        foreach ($hashtags as $hashtag):
                                            if (!empty($hashtag) && strpos($hashtag, '#') === 0):
                                        ?>
                                            <a href="#" class="hashtag"><?php echo htmlspecialchars($hashtag); ?></a>
                                        <?php 
                                            endif;
                                        endforeach; 
                                        ?>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="video-meta">
                                    <span class="video-author">
                                        <?php echo htmlspecialchars($video['full_name']); ?>
                                    </span>
                                    <span class="video-time">
                                        <?php echo timeAgo($video['created_at']); ?>
                                    </span>
                                </div>
                                
                                <div class="video-actions">
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="toggle_video_reaction" value="1">
                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                        <input type="hidden" name="reaction_type" value="like">
                                        <button type="submit" class="reaction-btn <?php echo $video['user_liked'] ? 'active' : ''; ?>">
                                            ❤️ <?php echo $video['like_count']; ?>
                                        </button>
                                    </form>
                                    
                                    <form method="POST" action="" style="display: inline;">
                                        <input type="hidden" name="toggle_video_reaction" value="1">
                                        <input type="hidden" name="video_id" value="<?php echo $video['id']; ?>">
                                        <input type="hidden" name="reaction_type" value="encourage">
                                        <button type="submit" class="reaction-btn <?php echo $video['user_encouraged'] ? 'active' : ''; ?>">
                                            💪 <?php echo $video['encourage_count']; ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // File upload handling
        const fileInput = document.getElementById('video');
        const uploadArea = document.querySelector('.upload-area');
        const fileInfo = document.getElementById('fileInfo');
        
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                fileInfo.innerHTML = `
                    <div style="background: rgba(255, 255, 255, 0.2); padding: 1rem; border-radius: 8px;">
                        <strong>Selected:</strong> ${file.name}<br>
                        <strong>Size:</strong> ${(file.size / 1024 / 1024).toFixed(2)} MB<br>
                        <strong>Type:</strong> ${file.type}
                    </div>
                `;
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
                fileInput.dispatchEvent(new Event('change'));
            }
        });
        
        // Video validation
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Check file size (50MB limit)
                if (file.size > 50 * 1024 * 1024) {
                    alert('File is too large. Maximum size is 50MB.');
                    this.value = '';
                    fileInfo.innerHTML = '';
                    return;
                }
                
                // Check file type
                const allowedTypes = ['video/mp4', 'video/webm', 'video/ogg'];
                if (!allowedTypes.includes(file.type)) {
                    alert('Invalid file type. Please upload MP4, WebM, or OGG video files.');
                    this.value = '';
                    fileInfo.innerHTML = '';
                    return;
                }
                
                // Check video duration (30 seconds limit)
                const video = document.createElement('video');
                video.preload = 'metadata';
                video.onloadedmetadata = function() {
                    window.URL.revokeObjectURL(video.src);
                    if (video.duration > 30) {
                        alert('Video is too long. Maximum duration is 30 seconds.');
                        fileInput.value = '';
                        fileInfo.innerHTML = '';
                    }
                };
                video.src = URL.createObjectURL(file);
            }
        });
        
        // Auto-focus on title field
        document.getElementById('title').focus();
    </script>
</body>
</html>
