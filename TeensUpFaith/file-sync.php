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

// Handle file upload for sharing
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_shared_file'])) {
    $title = sanitizeInput($_POST['file_title']);
    $description = sanitizeInput($_POST['file_description']);
    $file_type = sanitizeInput($_POST['file_type']);
    $is_public = isset($_POST['is_public']) ? 1 : 0;
    $user_id = getCurrentUserID();
    
    if (empty($title) || empty($file_type)) {
        $error = 'Title and file type are required.';
    } elseif (!isset($_FILES['shared_file']) || $_FILES['shared_file']['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please select a file to upload.';
    } else {
        $file = $_FILES['shared_file'];
        $file_size = $file['size'];
        $file_type_actual = $file['type'];
        $file_name = $file['name'];
        
        // Validate file based on type
        $max_size = ($file_type === 'video') ? 50 * 1024 * 1024 : 10 * 1024 * 1024; // 50MB for video, 10MB for others
        
        if ($file_size > $max_size) {
            $error = 'File is too large. Maximum size is ' . ($max_size / 1024 / 1024) . 'MB.';
        } else {
            // Create appropriate directory
            $upload_dir = "uploads/shared/{$file_type}s/";
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
            $filename = uniqid() . '_' . time() . '.' . $file_extension;
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $conn = getDBConnection();
                
                // Insert into shared files table
                $sql = "INSERT INTO shared_files (user_id, title, description, file_path, file_type, original_name, file_size, is_public) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("issssisi", $user_id, $title, $description, $filepath, $file_type, $file_name, $file_size, $is_public);
                
                if ($stmt->execute()) {
                    $success = 'File shared successfully!';
                    $_POST = [];
                } else {
                    $error = 'Error sharing file.';
                    unlink($filepath);
                }
                
                $conn->close();
            } else {
                $error = 'Error uploading file.';
            }
        }
    }
}

// Get shared files
function getSharedFiles($user_id = null) {
    $conn = getDBConnection();
    
    if ($user_id) {
        // Get user's own files
        $sql = "SELECT sf.*, u.username, u.full_name FROM shared_files sf JOIN users u ON sf.user_id = u.id WHERE sf.user_id = ? ORDER BY sf.created_at DESC";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
    } else {
        // Get all public files
        $sql = "SELECT sf.*, u.username, u.full_name FROM shared_files sf JOIN users u ON sf.user_id = u.id WHERE sf.is_public = 1 ORDER BY sf.created_at DESC";
        $stmt = $conn->prepare($sql);
    }
    
    $stmt->execute();
    $result = $stmt->get_result();
    $files = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    
    return $files;
}

$my_files = getSharedFiles(getCurrentUserID());
$public_files = getSharedFiles();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>File Sharing - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .file-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-top: 1.5rem;
        }
        
        .file-card {
            background: white;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow-md);
            transition: var(--transition);
        }
        
        .file-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }
        
        .file-preview {
            height: 200px;
            background: var(--gray-light);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            position: relative;
            overflow: hidden;
        }
        
        .file-preview img,
        .file-preview video {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .file-preview.audio {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }
        
        .file-info {
            padding: 1rem;
        }
        
        .file-title {
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .file-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            color: var(--text-light);
        }
        
        .file-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }
        
        .upload-area {
            border: 2px dashed var(--gray-medium);
            border-radius: var(--border-radius);
            padding: 2rem;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .upload-area:hover {
            border-color: var(--primary-color);
            background: var(--gray-light);
        }
        
        .tabs {
            display: flex;
            border-bottom: 2px solid var(--gray-medium);
            margin-bottom: 1.5rem;
        }
        
        .tab {
            padding: 1rem 1.5rem;
            background: none;
            border: none;
            color: var(--text-light);
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            border-bottom: 3px solid transparent;
        }
        
        .tab:hover,
        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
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
                <li><a href="file-sync.php" class="active">File Sharing</a></li>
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
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">📁 File Sharing Hub</h1>
            <p style="font-size: 1.1rem;">Share pictures, videos, and audio with the faith community</p>
        </div>

        <!-- Upload Section -->
        <div class="card">
            <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">📤 Share a File</h2>
            
            <?php if ($error): ?>
                <div style="background: #FEE2E2; color: #DC2626; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div style="background: #D1FAE5; color: #059669; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="upload_shared_file" value="1">
                
                <div class="form-group">
                    <label for="file_title">File Title *</label>
                    <input type="text" id="file_title" name="file_title" class="form-control" required 
                           placeholder="e.g., Worship Night Photos"
                           value="<?php echo isset($_POST['file_title']) ? htmlspecialchars($_POST['file_title']) : ''; ?>">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="file_type">File Type *</label>
                        <select id="file_type" name="file_type" class="form-control" required>
                            <option value="">Select type...</option>
                            <option value="image" <?php echo (isset($_POST['file_type']) && $_POST['file_type'] === 'image') ? 'selected' : ''; ?>>📷 Picture/Image</option>
                            <option value="video" <?php echo (isset($_POST['file_type']) && $_POST['file_type'] === 'video') ? 'selected' : ''; ?>>🎥 Video</option>
                            <option value="audio" <?php echo (isset($_POST['file_type']) && $_POST['file_type'] === 'audio') ? 'selected' : ''; ?>>🎵 Audio/Music</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; margin-top: 2rem;">
                            <input type="checkbox" id="is_public" name="is_public" style="width: auto;"
                                   <?php echo isset($_POST['is_public']) ? 'checked' : ''; ?>>
                            <span>Make public (everyone can see)</span>
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="file_description">Description</label>
                    <textarea id="file_description" name="file_description" class="form-control" rows="3" 
                              placeholder="Describe what you're sharing..."><?php echo isset($_POST['file_description']) ? htmlspecialchars($_POST['file_description']) : ''; ?></textarea>
                </div>
                
                <div class="form-group">
                    <label>Select File *</label>
                    <div class="upload-area" onclick="document.getElementById('shared_file').click();">
                        <input type="file" id="shared_file" name="shared_file" style="display: none;" required>
                        <div style="font-size: 2rem; margin-bottom: 0.5rem;">📁</div>
                        <p>Click to select file or drag and drop</p>
                        <p style="font-size: 0.875rem; color: var(--text-light);">Max 10MB (50MB for videos)</p>
                    </div>
                    <div id="fileInfo" style="margin-top: 1rem;"></div>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    📤 Share File
                </button>
            </form>
        </div>

        <!-- File Browser -->
        <div class="card">
            <div class="tabs">
                <button class="tab active" onclick="showTab('my-files')">My Files</button>
                <button class="tab" onclick="showTab('public-files')">Public Files</button>
            </div>

            <!-- My Files Tab -->
            <div class="tab-content active" id="my-files-tab">
                <h3 style="color: var(--primary-color); margin-bottom: 1rem;">My Shared Files</h3>
                
                <?php if (empty($my_files)): ?>
                    <p style="color: var(--text-light); text-align: center; padding: 2rem;">You haven't shared any files yet.</p>
                <?php else: ?>
                    <div class="file-grid">
                        <?php foreach ($my_files as $file): ?>
                            <div class="file-card">
                                <div class="file-preview">
                                    <?php if ($file['file_type'] === 'image'): ?>
                                        <img src="<?php echo htmlspecialchars($file['file_path']); ?>" alt="<?php echo htmlspecialchars($file['title']); ?>">
                                    <?php elseif ($file['file_type'] === 'video'): ?>
                                        <video controls>
                                            <source src="<?php echo htmlspecialchars($file['file_path']); ?>" type="video/mp4">
                                        </video>
                                    <?php elseif ($file['file_type'] === 'audio'): ?>
                                        <div class="audio-preview">
                                            <div>🎵</div>
                                            <audio controls style="width: 100%; margin-top: 1rem;">
                                                <source src="<?php echo htmlspecialchars($file['file_path']); ?>" type="audio/mpeg">
                                            </audio>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="file-info">
                                    <div class="file-title"><?php echo htmlspecialchars($file['title']); ?></div>
                                    
                                    <?php if (!empty($file['description'])): ?>
                                        <p style="color: var(--text-dark); margin-bottom: 0.5rem;"><?php echo htmlspecialchars(substr($file['description'], 0, 100)); ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="file-meta">
                                        <span><?php echo strtoupper($file['file_type']); ?></span>
                                        <span><?php echo date('M j, Y', strtotime($file['created_at'])); ?></span>
                                    </div>
                                    
                                    <div class="file-actions">
                                        <a href="<?php echo htmlspecialchars($file['file_path']); ?>" download class="btn btn-sm btn-outline">⬇️ Download</a>
                                        <button class="btn btn-sm btn-secondary">🗑️ Delete</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Public Files Tab -->
            <div class="tab-content" id="public-files-tab">
                <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Public Files from Community</h3>
                
                <?php if (empty($public_files)): ?>
                    <p style="color: var(--text-light); text-align: center; padding: 2rem;">No public files shared yet.</p>
                <?php else: ?>
                    <div class="file-grid">
                        <?php foreach ($public_files as $file): ?>
                            <div class="file-card">
                                <div class="file-preview">
                                    <?php if ($file['file_type'] === 'image'): ?>
                                        <img src="<?php echo htmlspecialchars($file['file_path']); ?>" alt="<?php echo htmlspecialchars($file['title']); ?>">
                                    <?php elseif ($file['file_type'] === 'video'): ?>
                                        <video controls>
                                            <source src="<?php echo htmlspecialchars($file['file_path']); ?>" type="video/mp4">
                                        </video>
                                    <?php elseif ($file['file_type'] === 'audio'): ?>
                                        <div class="audio-preview">
                                            <div>🎵</div>
                                            <audio controls style="width: 100%; margin-top: 1rem;">
                                                <source src="<?php echo htmlspecialchars($file['file_path']); ?>" type="audio/mpeg">
                                            </audio>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="file-info">
                                    <div class="file-title"><?php echo htmlspecialchars($file['title']); ?></div>
                                    
                                    <?php if (!empty($file['description'])): ?>
                                        <p style="color: var(--text-dark); margin-bottom: 0.5rem;"><?php echo htmlspecialchars(substr($file['description'], 0, 100)); ?></p>
                                    <?php endif; ?>
                                    
                                    <div class="file-meta">
                                        <span>Shared by <?php echo htmlspecialchars($file['full_name']); ?></span>
                                        <span><?php echo date('M j, Y', strtotime($file['created_at'])); ?></span>
                                    </div>
                                    
                                    <div class="file-actions">
                                        <a href="<?php echo htmlspecialchars($file['file_path']); ?>" download class="btn btn-sm btn-outline">⬇️ Download</a>
                                        <button class="btn btn-sm btn-accent">❤️ Like</button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script>
        // Tab functionality
        function showTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Remove active class from all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Show selected tab content
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Add active class to clicked tab
            event.target.classList.add('active');
        }
        
        // File upload handling
        const fileInput = document.getElementById('shared_file');
        const uploadArea = document.querySelector('.upload-area');
        const fileInfo = document.getElementById('fileInfo');
        
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                displayFileInfo(file);
            }
        });
        
        // Drag and drop
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.style.borderColor = 'var(--primary-color)';
            this.style.background = 'var(--gray-light)';
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.style.borderColor = '';
            this.style.background = '';
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.style.borderColor = '';
            this.style.background = '';
            
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                displayFileInfo(files[0]);
            }
        });
        
        function displayFileInfo(file) {
            const size = (file.size / 1024 / 1024).toFixed(2);
            fileInfo.innerHTML = `
                <div style="background: var(--gray-light); padding: 1rem; border-radius: 8px;">
                    <strong>📁 Selected:</strong> ${file.name}<br>
                    <strong>📊 Size:</strong> ${size} MB<br>
                    <strong>🎬 Type:</strong> ${file.type}
                </div>
            `;
        }
    </script>
</body>
</html>
