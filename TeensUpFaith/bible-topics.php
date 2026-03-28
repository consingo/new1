<?php
require_once 'config.php';
require_once 'includes/background-music.php';

// Redirect if not logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

// Handle new topic submission
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_topic'])) {
    $title = sanitizeInput($_POST['title']);
    $content = sanitizeInput($_POST['content']);
    $bible_verse = sanitizeInput($_POST['bible_verse']);
    $category = sanitizeInput($_POST['category']);
    
    if (empty($title) || empty($content)) {
        $error = 'Title and content are required.';
    } else {
        $conn = getDBConnection();
        $user_id = getCurrentUserID();
        
        $sql = "INSERT INTO bible_topics (user_id, title, content, bible_verse, category) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("issss", $user_id, $title, $content, $bible_verse, $category);
        
        if ($stmt->execute()) {
            $success = 'Bible topic shared successfully!';
            // Clear form
            $_POST = [];
        } else {
            $error = 'Error sharing topic. Please try again.';
        }
        
        $conn->close();
    }
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_comment'])) {
    $topic_id = intval($_POST['topic_id']);
    $comment = sanitizeInput($_POST['comment']);
    $user_id = getCurrentUserID();
    
    if (!empty($comment)) {
        $conn = getDBConnection();
        $sql = "INSERT INTO topic_comments (topic_id, user_id, comment) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $topic_id, $user_id, $comment);
        $stmt->execute();
        $conn->close();
    }
    
    // Redirect to avoid form resubmission
    header("Location: bible-topics.php#topic-$topic_id");
    exit();
}

// Handle reactions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_reaction'])) {
    $topic_id = intval($_POST['topic_id']);
    $reaction_type = sanitizeInput($_POST['reaction_type']);
    $user_id = getCurrentUserID();
    
    $conn = getDBConnection();
    
    // Check if reaction already exists
    $check_sql = "SELECT id FROM topic_reactions WHERE topic_id = ? AND user_id = ? AND reaction_type = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("iis", $topic_id, $user_id, $reaction_type);
    $check_stmt->execute();
    $result = $check_stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Remove reaction
        $delete_sql = "DELETE FROM topic_reactions WHERE topic_id = ? AND user_id = ? AND reaction_type = ?";
        $delete_stmt = $conn->prepare($delete_sql);
        $delete_stmt->bind_param("iis", $topic_id, $user_id, $reaction_type);
        $delete_stmt->execute();
    } else {
        // Add reaction
        $insert_sql = "INSERT INTO topic_reactions (topic_id, user_id, reaction_type) VALUES (?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("iis", $topic_id, $user_id, $reaction_type);
        $insert_stmt->execute();
    }
    
    $conn->close();
    
    // Redirect to avoid form resubmission
    header("Location: bible-topics.php#topic-$topic_id");
    exit();
}

// Get all topics with user info and reaction counts
function getTopics() {
    $conn = getDBConnection();
    $sql = "
        SELECT bt.*, u.username, u.full_name,
               (SELECT COUNT(*) FROM topic_reactions WHERE topic_id = bt.id AND reaction_type = 'reflect') as reflect_count,
               (SELECT COUNT(*) FROM topic_reactions WHERE topic_id = bt.id AND reaction_type = 'amen') as amen_count,
               (SELECT COUNT(*) FROM topic_comments WHERE topic_id = bt.id) as comment_count,
               (SELECT COUNT(*) FROM topic_reactions WHERE topic_id = bt.id AND user_id = ? AND reaction_type = 'reflect') as user_reflected,
               (SELECT COUNT(*) FROM topic_reactions WHERE topic_id = bt.id AND user_id = ? AND reaction_type = 'amen') as user_amen
        FROM bible_topics bt
        JOIN users u ON bt.user_id = u.id
        ORDER BY bt.created_at DESC
    ";
    
    $user_id = getCurrentUserID();
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $topics = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    
    return $topics;
}

// Get comments for a topic
function getComments($topic_id) {
    $conn = getDBConnection();
    $sql = "
        SELECT tc.*, u.username, u.full_name
        FROM topic_comments tc
        JOIN users u ON tc.user_id = u.id
        WHERE tc.topic_id = ?
        ORDER BY tc.created_at ASC
    ";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $topic_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $comments = $result->fetch_all(MYSQLI_ASSOC);
    $conn->close();
    
    return $comments;
}

$topics = getTopics();
$categories = ['general', 'faith', 'prayer', 'bible-study', 'testimony', 'encouragement'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bible Topics Hub - TeensUp Faith</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">TeensUp Faith</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="bible-topics.php" class="active">Bible Topics</a></li>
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
        <!-- Page Header -->
        <div class="card" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; text-align: center;">
            <h1 style="font-size: 2rem; margin-bottom: 0.5rem;">📖 Bible Topics Hub</h1>
            <p style="font-size: 1.1rem;">Share biblical insights, ask questions, and grow together in faith</p>
        </div>

        <!-- Create New Topic -->
        <div class="card">
            <h2 style="color: var(--primary-color); margin-bottom: 1rem;">Share a Bible Topic</h2>
            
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
            
            <form method="POST" action="">
                <input type="hidden" name="create_topic" value="1">
                
                <div class="form-group">
                    <label for="title">Topic Title *</label>
                    <input type="text" id="title" name="title" class="form-control" required 
                           placeholder="e.g., Finding Peace in Difficult Times"
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category" class="form-control">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat; ?>" <?php echo (isset($_POST['category']) && $_POST['category'] === $cat) ? 'selected' : ''; ?>>
                                    <?php echo ucfirst(str_replace('-', ' ', $cat)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="bible_verse">Bible Verse</label>
                        <input type="text" id="bible_verse" name="bible_verse" class="form-control" 
                               placeholder="e.g., Philippians 4:6-7"
                               value="<?php echo isset($_POST['bible_verse']) ? htmlspecialchars($_POST['bible_verse']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="content">Your Thoughts *</label>
                    <textarea id="content" name="content" class="form-control" required rows="6" 
                              placeholder="Share your thoughts on this Bible topic... How does it apply to your life? What questions do you have?"><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    📝 Share Topic
                </button>
            </form>
        </div>

        <!-- Topics Feed -->
        <div class="topics-feed">
            <h2 style="color: var(--primary-color); margin-bottom: 1.5rem;">Recent Discussions</h2>
            
            <?php if (empty($topics)): ?>
                <div class="card" style="text-align: center; padding: 3rem;">
                    <h3 style="color: var(--text-light); margin-bottom: 1rem;">No topics yet</h3>
                    <p style="color: var(--text-light);">Be the first to start a discussion!</p>
                </div>
            <?php else: ?>
                <?php foreach ($topics as $topic): ?>
                    <article class="post fade-in" id="topic-<?php echo $topic['id']; ?>">
                        <div class="post-header">
                            <div class="post-avatar"><?php echo strtoupper(substr($topic['username'], 0, 2)); ?></div>
                            <div class="post-info">
                                <h4><?php echo htmlspecialchars($topic['full_name']); ?></h4>
                                <span class="post-time"><?php echo timeAgo($topic['created_at']); ?> • <?php echo ucfirst($topic['category']); ?></span>
                            </div>
                        </div>
                        
                        <div class="post-content">
                            <h3 class="post-title"><?php echo htmlspecialchars($topic['title']); ?></h3>
                            <div class="post-text"><?php echo nl2br(htmlspecialchars($topic['content'])); ?></div>
                            
                            <?php if (!empty($topic['bible_verse'])): ?>
                                <div class="bible-verse">
                                    📖 <?php echo htmlspecialchars($topic['bible_verse']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="post-actions">
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="toggle_reaction" value="1">
                                <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                                <input type="hidden" name="reaction_type" value="reflect">
                                <button type="submit" class="reaction-btn <?php echo $topic['user_reflected'] ? 'active' : ''; ?>">
                                    🤔 Reflect (<span><?php echo $topic['reflect_count']; ?></span>)
                                </button>
                            </form>
                            
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="toggle_reaction" value="1">
                                <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                                <input type="hidden" name="reaction_type" value="amen">
                                <button type="submit" class="reaction-btn <?php echo $topic['user_amen'] ? 'active' : ''; ?>">
                                    🙏 Amen (<span><?php echo $topic['amen_count']; ?></span>)
                                </button>
                            </form>
                            
                            <button class="reaction-btn" onclick="toggleComments(<?php echo $topic['id']; ?>)">
                                💬 Comments (<span><?php echo $topic['comment_count']; ?></span>)
                            </button>
                        </div>
                        
                        <!-- Comments Section -->
                        <div class="comments-section" id="comments-<?php echo $topic['id']; ?>" style="display: none;">
                            <?php 
                            $comments = getComments($topic['id']);
                            foreach ($comments as $comment): 
                            ?>
                                <div class="comment">
                                    <div class="comment-header">
                                        <div class="comment-avatar"><?php echo strtoupper(substr($comment['username'], 0, 2)); ?></div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($comment['full_name']); ?></strong>
                                            <span style="color: var(--text-light); font-size: 0.875rem; margin-left: 0.5rem;">
                                                <?php echo timeAgo($comment['created_at']); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div style="margin-top: 0.5rem;"><?php echo nl2br(htmlspecialchars($comment['comment'])); ?></div>
                                </div>
                            <?php endforeach; ?>
                            
                            <!-- Add Comment Form -->
                            <form method="POST" action="" style="margin-top: 1rem;">
                                <input type="hidden" name="add_comment" value="1">
                                <input type="hidden" name="topic_id" value="<?php echo $topic['id']; ?>">
                                <div style="display: flex; gap: 0.5rem;">
                                    <input type="text" name="comment" class="form-control" placeholder="Add a comment..." required>
                                    <button type="submit" class="btn btn-primary btn-sm">Post</button>
                                </div>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>

    <script>
        // Toggle comments section
        function toggleComments(topicId) {
            const commentsSection = document.getElementById('comments-' + topicId);
            commentsSection.style.display = commentsSection.style.display === 'none' ? 'block' : 'none';
        }
        
        // Auto-focus on title field
        document.getElementById('title').focus();
        
        // Character counter for content (optional enhancement)
        const contentField = document.getElementById('content');
        const maxLength = 1000;
        
        contentField.addEventListener('input', function() {
            const remaining = maxLength - this.value.length;
            if (remaining < 100) {
                this.style.borderColor = '#F59E0B';
            } else {
                this.style.borderColor = '';
            }
        });
    </script>
</body>
</html>
