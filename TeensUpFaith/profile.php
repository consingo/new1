<?php
require_once 'config.php';
require_once 'includes/background-music.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = getCurrentUserID();
$success = '';
$error = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = sanitizeInput($_POST['full_name']);
    $bio = sanitizeInput($_POST['bio']);
    
    $conn = getDBConnection();
    
    // Handle profile image upload
    $profile_image = null;
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
        $image_file = $_FILES['profile_image'];
        $file_size = $image_file['size'];
        $file_type = $image_file['type'];
        
        if ($file_size > MAX_IMAGE_SIZE) {
            $error = 'Image file is too large. Maximum size is 5MB.';
        } elseif (!in_array($file_type, ['image/jpeg', 'image/png', 'image/gif'])) {
            $error = 'Invalid image type. Please upload JPEG, PNG, or GIF files.';
        } else {
            $upload_dir = 'uploads/avatars/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $filename = uniqid() . '_' . time() . '.jpg';
            $filepath = $upload_dir . $filename;
            
            if (move_uploaded_file($image_file['tmp_name'], $filepath)) {
                $profile_image = $filepath;
                
                // Delete old profile image if exists
                $sql = "SELECT profile_image FROM users WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("i", $user_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $user = $result->fetch_assoc();
                
                if ($user['profile_image'] && file_exists($user['profile_image'])) {
                    unlink($user['profile_image']);
                }
            }
        }
    }
    
    if (empty($error)) {
        if ($profile_image) {
            $sql = "UPDATE users SET full_name = ?, bio = ?, profile_image = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $full_name, $bio, $profile_image, $user_id);
        } else {
            $sql = "UPDATE users SET full_name = ?, bio = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssi", $full_name, $bio, $user_id);
        }
        
        if ($stmt->execute()) {
            $success = 'Profile updated successfully!';
            $_SESSION['full_name'] = $full_name;
        } else {
            $error = 'Error updating profile.';
        }
    }
    
    $conn->close();
}

// Get user data
function getUserData($user_id) {
    $conn = getDBConnection();
    $sql = "SELECT * FROM users WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $conn->close();
    return $user;
}

// Get user statistics
function getUserStats($user_id) {
    $conn = getDBConnection();
    
    $stats = [];
    
    // Bible topics count
    $sql = "SELECT COUNT(*) as count FROM bible_topics WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['topics'] = $result->fetch_assoc()['count'];
    
    // Testimony videos count
    $sql = "SELECT COUNT(*) as count FROM testimony_videos WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['videos'] = $result->fetch_assoc()['count'];
    
    // Prayer requests count
    $sql = "SELECT COUNT(*) as count FROM prayer_requests WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['prayers'] = $result->fetch_assoc()['count'];
    
    // Journal entries count
    $sql = "SELECT COUNT(*) as count FROM journal_entries WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['journal_entries'] = $result->fetch_assoc()['count'];
    
    // Prayer support given
    $sql = "SELECT COUNT(*) as count FROM prayer_support WHERE user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $stats['prayers_supported'] = $result->fetch_assoc()['count'];
    
    $conn->close();
    return $stats;
}

// Get user's recent activity
function getUserActivity($user_id) {
    $conn = getDBConnection();
    $activity = [];
    
    // Recent bible topics
    $sql = "SELECT 'topic' as type, title, created_at FROM bible_topics WHERE user_id = ? ORDER BY created_at DESC LIMIT 3";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $activity[] = $row;
    }
    
    // Recent testimony videos
    $sql = "SELECT 'video' as type, title, created_at FROM testimony_videos WHERE user_id = ? ORDER BY created_at DESC LIMIT 3";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $activity[] = $row;
    }
    
    // Recent prayer requests
    $sql = "SELECT 'prayer' as type, title, created_at FROM prayer_requests WHERE user_id = ? ORDER BY created_at DESC LIMIT 3";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $activity[] = $row;
    }
    
    $conn->close();
    
    // Sort by date
    usort($activity, function($a, $b) {
        return strtotime($b['created_at']) - strtotime($a['created_at']);
    });
    
    return array_slice($activity, 0, 5);
}

$user = getUserData($user_id);
$stats = getUserStats($user_id);
$activity = getUserActivity($user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        
        .profile-info {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            font-weight: bold;
            color: var(--primary-color);
            position: relative;
            overflow: hidden;
        }
        
        .profile-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .profile-details h2 {
            margin: 0 0 0.5rem 0;
            font-size: 2rem;
        }
        
        .profile-details p {
            margin: 0.25rem 0;
            opacity: 0.9;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            text-align: center;
            box-shadow: var(--shadow-md);
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-light);
            font-size: 0.875rem;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 8px;
            margin-bottom: 0.75rem;
            box-shadow: var(--shadow-sm);
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        
        .activity-icon.topic { background: var(--light-gold); }
        .activity-icon.video { background: var(--soft-blue); }
        .activity-icon.prayer { background: var(--soft-purple); }
        
        .activity-details h4 {
            margin: 0 0 0.25rem 0;
            color: var(--text-dark);
        }
        
        .activity-details span {
            color: var(--text-light);
            font-size: 0.875rem;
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
                <li><a href="profile.php" class="active">Profile</a></li>
            </ul>
            <div class="user-menu">
                <a href="profile.php" class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?>
                </a>
            </div>
        </nav>
    </header>

    <main class="container">
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="profile-info">
                <div class="profile-avatar">
                    <?php if (!empty($user['profile_image'])): ?>
                        <img src="<?php echo htmlspecialchars($user['profile_image']); ?>" alt="Profile">
                    <?php else: ?>
                        <?php echo strtoupper(substr($user['username'], 0, 2)); ?>
                    <?php endif; ?>
                </div>
                <div class="profile-details">
                    <h2><?php echo htmlspecialchars($user['full_name']); ?></h2>
                    <p>@<?php echo htmlspecialchars($user['username']); ?></p>
                    <p>📧 <?php echo htmlspecialchars($user['email']); ?></p>
                    <p>📅 Joined <?php echo formatDate($user['date_joined']); ?></p>
                    <?php if (!empty($user['bio'])): ?>
                        <p style="margin-top: 1rem; font-style: italic;">"<?php echo htmlspecialchars($user['bio']); ?>"</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="card">
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">📊 My Faith Journey Stats</h3>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['topics']; ?></div>
                    <div class="stat-label">Bible Topics</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['videos']; ?></div>
                    <div class="stat-label">Testimonies</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['prayers']; ?></div>
                    <div class="stat-label">Prayer Requests</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['journal_entries']; ?></div>
                    <div class="stat-label">Journal Entries</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['prayers_supported']; ?></div>
                    <div class="stat-label">Prayers Supported</div>
                </div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
            <!-- Edit Profile -->
            <div class="card">
                <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">✏️ Edit Profile</h3>
                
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
                    <input type="hidden" name="update_profile" value="1">
                    
                    <div class="form-group">
                        <label for="full_name">Full Name</label>
                        <input type="text" id="full_name" name="full_name" class="form-control" 
                               value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="bio">Bio</label>
                        <textarea id="bio" name="bio" class="form-control" rows="4" 
                                  placeholder="Tell us about yourself and your faith journey..."><?php echo htmlspecialchars($user['bio'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="profile_image">Profile Picture</label>
                        <input type="file" id="profile_image" name="profile_image" accept="image/jpeg,image/png,image/gif" class="form-control">
                        <small style="color: var(--text-light);">JPEG, PNG, or GIF - Max 5MB</small>
                    </div>
                    
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        💾 Update Profile
                    </button>
                </form>
            </div>

            <!-- Recent Activity -->
            <div class="card">
                <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">🕐 Recent Activity</h3>
                
                <?php if (empty($activity)): ?>
                    <p style="color: var(--text-light); text-align: center; padding: 2rem;">
                        No activity yet. Start sharing your faith journey!
                    </p>
                <?php else: ?>
                    <?php foreach ($activity as $item): ?>
                        <div class="activity-item">
                            <div class="activity-icon <?php echo $item['type']; ?>">
                                <?php
                                $icons = [
                                    'topic' => '📝',
                                    'video' => '🎥',
                                    'prayer' => '🙏'
                                ];
                                echo $icons[$item['type']] ?? '📄';
                                ?>
                            </div>
                            <div class="activity-details">
                                <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                <span><?php echo timeAgo($item['created_at']); ?></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card" style="margin-top: 2rem;">
            <h3 style="color: var(--primary-color); margin-bottom: 1.5rem;">🚀 Quick Actions</h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                <a href="create-topic.php" class="btn btn-primary">📝 Share Topic</a>
                <a href="upload-testimony.php" class="btn btn-secondary">🎥 Share Testimony</a>
                <a href="prayer-circle.php" class="btn btn-accent">🙏 Prayer Request</a>
                <a href="worship.php" class="btn btn-outline">📖 Bible Time</a>
            </div>
        </div>
    </main>

    <script>
        // Profile image preview
        document.getElementById('profile_image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // You could show a preview here if desired
                    console.log('Image selected:', file.name);
                };
                reader.readAsDataURL(file);
            }
        });
        
        // Auto-save bio (optional enhancement)
        let bioTimeout;
        document.getElementById('bio').addEventListener('input', function() {
            clearTimeout(bioTimeout);
            bioTimeout = setTimeout(() => {
                console.log('Auto-saving bio...');
                // Here you could implement auto-save functionality
            }, 2000);
        });
    </script>
</body>
</html>
