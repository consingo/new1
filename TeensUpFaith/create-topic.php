<?php
require_once 'config.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// This is a standalone page for creating topics
// The actual form processing is handled in bible-topics.php
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Bible Topic - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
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
        <div class="card" style="max-width: 700px; margin: 2rem auto;">
            <h2 style="color: var(--primary-color); margin-bottom: 1.5rem; text-align: center;">📝 Share a Bible Topic</h2>
            
            <form method="POST" action="bible-topics.php">
                <input type="hidden" name="create_topic" value="1">
                
                <div class="form-group">
                    <label for="title">Topic Title *</label>
                    <input type="text" id="title" name="title" class="form-control" required 
                           placeholder="e.g., Finding Peace in Difficult Times"
                           autofocus>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" class="form-control">
                            <option value="general">General</option>
                            <option value="faith">Faith</option>
                            <option value="prayer">Prayer</option>
                            <option value="bible-study">Bible Study</option>
                            <option value="testimony">Testimony</option>
                            <option value="encouragement">Encouragement</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="bible_verse">Bible Verse</label>
                        <input type="text" id="bible_verse" name="bible_verse" class="form-control" 
                               placeholder="e.g., Philippians 4:6-7">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="content">Your Thoughts *</label>
                    <textarea id="content" name="content" class="form-control" required rows="8" 
                              placeholder="Share your thoughts on this Bible topic... How does it apply to your life? What questions do you have? What insights has God given you?"></textarea>
                </div>
                
                <div style="display: flex; gap: 1rem; justify-content: center;">
                    <button type="submit" class="btn btn-primary">
                        📝 Share Topic
                    </button>
                    <a href="bible-topics.php" class="btn btn-secondary">
                        Cancel
                    </a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
