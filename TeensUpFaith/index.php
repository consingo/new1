<?php
require_once 'config.php';
require_once 'includes/background-music.php';

// Get recent content for home feed
function getRecentContent() {
    $conn = getDBConnection();
    
    // Get recent bible topics
    $topics = $conn->query("
        SELECT bt.*, u.username, u.full_name,
               (SELECT COUNT(*) FROM topic_reactions WHERE topic_id = bt.id) as reaction_count,
               (SELECT COUNT(*) FROM topic_comments WHERE topic_id = bt.id) as comment_count
        FROM bible_topics bt
        JOIN users u ON bt.user_id = u.id
        ORDER BY bt.created_at DESC
        LIMIT 5
    ");
    
    // Get recent testimony videos
    $videos = $conn->query("
        SELECT tv.*, u.username, u.full_name,
               (SELECT COUNT(*) FROM video_reactions WHERE video_id = tv.id) as reaction_count
        FROM testimony_videos tv
        JOIN users u ON tv.user_id = u.id
        ORDER BY tv.created_at DESC
        LIMIT 3
    ");
    
    // Get recent prayer requests
    $prayers = $conn->query("
        SELECT pr.*, u.username, u.full_name,
               (SELECT COUNT(*) FROM prayer_support WHERE prayer_request_id = pr.id) as support_count
        FROM prayer_requests pr
        LEFT JOIN users u ON pr.user_id = u.id
        ORDER BY pr.created_at DESC
        LIMIT 3
    ");
    
    $conn->close();
    
    return [
        'topics' => $topics->fetch_all(MYSQLI_ASSOC),
        'videos' => $videos->fetch_all(MYSQLI_ASSOC),
        'prayers' => $prayers->fetch_all(MYSQLI_ASSOC)
    ];
}

$content = getRecentContent();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TeensUp Faith - Connect. Share. Grow in Faith.</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">TeensUp Faith</a>
            
            <ul class="nav-links" id="navLinks">
                <li><a href="index.php" class="active">Home</a></li>
                <li><a href="bible-topics.php">Bible Topics</a></li>
                <li><a href="testimonies.php">Testimonies</a></li>
                <li><a href="prayer-circle.php">Prayer Circle</a></li>
                <li><a href="worship.php">Bible Time</a></li>
                <li><a href="profile.php">Profile</a></li>
                <li><a href="file-sync.php">File Sharing</a></li>
            </ul>
            
            <div class="user-menu">
                <?php if (isLoggedIn()): ?>
                    <a href="profile.php" class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 2)); ?>
                    </a>
                <?php else: ?>
                    <a href="login.php" class="btn btn-primary btn-sm">Sign In</a>
                <?php endif; ?>
            </div>
            
            <button class="mobile-menu-toggle" id="mobileMenuToggle">☰</button>
        </nav>
    </header>

    <main class="container">
        <!-- Hero Section -->
        <section class="hero-section">
            <div class="card" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); color: white; text-align: center;">
                <h1 style="font-size: 2.5rem; margin-bottom: 1rem;">Welcome to TeensUp Faith</h1>
                <p style="font-size: 1.2rem; margin-bottom: 2rem;">Connect. Share. Grow in Faith.</p>
                <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                    <?php if (!isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-outline" style="border-color: white; color: white;">Join Community</a>
                        <a href="login.php" class="btn btn-accent">Sign In</a>
                    <?php else: ?>
                        <a href="bible-topics.php" class="btn btn-outline" style="border-color: white; color: white;">Explore Topics</a>
                        <a href="worship.php" class="btn btn-accent">Start Bible Time</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Quick Actions -->
        <?php if (isLoggedIn()): ?>
        <section class="quick-actions">
            <div class="card">
                <h3 style="margin-bottom: 1rem; color: var(--primary-color);">Quick Actions</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 1rem;">
                    <a href="create-topic.php" class="btn btn-primary">📝 Share Topic</a>
                    <a href="upload-testimony.php" class="btn btn-secondary">🎥 Share Testimony</a>
                    <a href="prayer-circle.php" class="btn btn-accent">🙏 Prayer Request</a>
                    <a href="worship.php" class="btn btn-outline">📖 Bible Time</a>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Recent Content Feed -->
        <section class="content-feed">
            <div class="tabs">
                <button class="tab active" onclick="showTab('recent')">Recent Activity</button>
                <button class="tab" onclick="showTab('topics')">Bible Topics</button>
                <button class="tab" onclick="showTab('testimonies')">Testimonies</button>
                <button class="tab" onclick="showTab('prayers')">Prayer Requests</button>
            </div>

            <!-- Recent Activity Tab -->
            <div class="tab-content active" id="recent-tab">
                <?php if (empty($content['topics']) && empty($content['videos']) && empty($content['prayers'])): ?>
                    <div class="card" style="text-align: center; padding: 3rem;">
                        <h3 style="color: var(--text-light); margin-bottom: 1rem;">No content yet</h3>
                        <p style="color: var(--text-light);">Be the first to share and inspire our community!</p>
                        <?php if (!isLoggedIn()): ?>
                            <a href="register.php" class="btn btn-primary" style="margin-top: 1rem;">Get Started</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php 
                    // Mix all content and sort by date
                    $all_content = [];
                    foreach ($content['topics'] as $item) {
                        $item['type'] = 'topic';
                        $all_content[] = $item;
                    }
                    foreach ($content['videos'] as $item) {
                        $item['type'] = 'video';
                        $all_content[] = $item;
                    }
                    foreach ($content['prayers'] as $item) {
                        $item['type'] = 'prayer';
                        $all_content[] = $item;
                    }
                    
                    usort($all_content, function($a, $b) {
                        return strtotime($b['created_at']) - strtotime($a['created_at']);
                    });
                    
                    foreach ($all_content as $item):
                        if ($item['type'] === 'topic'): ?>
                            <article class="post fade-in">
                                <div class="post-header">
                                    <div class="post-avatar"><?php echo strtoupper(substr($item['username'], 0, 2)); ?></div>
                                    <div class="post-info">
                                        <h4><?php echo htmlspecialchars($item['full_name']); ?></h4>
                                        <span class="post-time"><?php echo timeAgo($item['created_at']); ?></span>
                                    </div>
                                </div>
                                <div class="post-content">
                                    <h3 class="post-title"><?php echo htmlspecialchars($item['title']); ?></h3>
                                    <div class="post-text"><?php echo nl2br(htmlspecialchars($item['content'])); ?></div>
                                    <?php if (!empty($item['bible_verse'])): ?>
                                        <div class="bible-verse">
                                            📖 <?php echo htmlspecialchars($item['bible_verse']); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="post-actions">
                                    <button class="reaction-btn">
                                        🤔 Reflect (<span><?php echo $item['reaction_count']; ?></span>)
                                    </button>
                                    <button class="reaction-btn">
                                        🙏 Amen (<span><?php echo $item['comment_count']; ?></span>)
                                    </button>
                                    <a href="bible-topics.php#topic-<?php echo $item['id']; ?>" class="btn btn-sm btn-outline">View Discussion</a>
                                </div>
                            </article>
                        <?php elseif ($item['type'] === 'video'): ?>
                            <article class="post fade-in">
                                <div class="post-header">
                                    <div class="post-avatar"><?php echo strtoupper(substr($item['username'], 0, 2)); ?></div>
                                    <div class="post-info">
                                        <h4><?php echo htmlspecialchars($item['full_name']); ?></h4>
                                        <span class="post-time"><?php echo timeAgo($item['created_at']); ?></span>
                                    </div>
                                </div>
                                <div class="post-content">
                                    <h3 class="post-title">🎥 <?php echo htmlspecialchars($item['title']); ?></h3>
                                    <div class="video-container">
                                        <video class="video-player" controls>
                                            <source src="<?php echo htmlspecialchars($item['video_url']); ?>" type="video/mp4">
                                            Your browser does not support the video tag.
                                        </video>
                                    </div>
                                    <?php if (!empty($item['description'])): ?>
                                        <div class="post-text" style="margin-top: 1rem;"><?php echo nl2br(htmlspecialchars($item['description'])); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="post-actions">
                                    <button class="reaction-btn">
                                        ❤️ Like (<span><?php echo $item['reaction_count']; ?></span>)
                                    </button>
                                    <a href="testimonies.php#video-<?php echo $item['id']; ?>" class="btn btn-sm btn-outline">View Testimony</a>
                                </div>
                            </article>
                        <?php elseif ($item['type'] === 'prayer'): ?>
                            <article class="post fade-in">
                                <div class="post-content">
                                    <h3 class="post-title">🙏 Prayer Request</h3>
                                    <div class="prayer-request <?php echo $item['is_anonymous'] ? 'anonymous' : ''; ?>">
                                        <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                        <p><?php echo nl2br(htmlspecialchars($item['request'])); ?></p>
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 1rem;">
                                            <span class="prayer-count">🙏 <?php echo $item['support_count']; ?> prayers</span>
                                            <?php if ($item['is_anonymous']): ?>
                                                <span style="color: var(--text-light); font-style: italic;">Anonymous</span>
                                            <?php else: ?>
                                                <span style="color: var(--text-light);">From <?php echo htmlspecialchars($item['full_name']); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="post-actions">
                                    <button class="reaction-btn">
                                        🙏 Pray for them
                                    </button>
                                    <a href="prayer-circle.php#prayer-<?php echo $item['id']; ?>" class="btn btn-sm btn-outline">View Prayer</a>
                                </div>
                            </article>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Bible Topics Tab -->
            <div class="tab-content" id="topics-tab">
                <div class="card">
                    <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Recent Bible Topics</h3>
                    <?php if (empty($content['topics'])): ?>
                        <p style="color: var(--text-light);">No topics shared yet.</p>
                    <?php else: ?>
                        <?php foreach ($content['topics'] as $topic): ?>
                            <div style="border-bottom: 1px solid var(--gray-medium); padding-bottom: 1rem; margin-bottom: 1rem;">
                                <h4><a href="bible-topics.php#topic-<?php echo $topic['id']; ?>" style="color: var(--primary-color); text-decoration: none;"><?php echo htmlspecialchars($topic['title']); ?></a></h4>
                                <p style="color: var(--text-light); margin: 0.5rem 0;">By <?php echo htmlspecialchars($topic['full_name']); ?> • <?php echo timeAgo($topic['created_at']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Testimonies Tab -->
            <div class="tab-content" id="testimonies-tab">
                <div class="card">
                    <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Recent Testimonies</h3>
                    <?php if (empty($content['videos'])): ?>
                        <p style="color: var(--text-light);">No testimonies shared yet.</p>
                    <?php else: ?>
                        <?php foreach ($content['videos'] as $video): ?>
                            <div style="border-bottom: 1px solid var(--gray-medium); padding-bottom: 1rem; margin-bottom: 1rem;">
                                <h4><a href="testimonies.php#video-<?php echo $video['id']; ?>" style="color: var(--primary-color); text-decoration: none;">🎥 <?php echo htmlspecialchars($video['title']); ?></a></h4>
                                <p style="color: var(--text-light); margin: 0.5rem 0;">By <?php echo htmlspecialchars($video['full_name']); ?> • <?php echo timeAgo($video['created_at']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Prayer Requests Tab -->
            <div class="tab-content" id="prayers-tab">
                <div class="card">
                    <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Prayer Requests</h3>
                    <?php if (empty($content['prayers'])): ?>
                        <p style="color: var(--text-light);">No prayer requests yet.</p>
                    <?php else: ?>
                        <?php foreach ($content['prayers'] as $prayer): ?>
                            <div style="border-bottom: 1px solid var(--gray-medium); padding-bottom: 1rem; margin-bottom: 1rem;">
                                <h4><a href="prayer-circle.php#prayer-<?php echo $prayer['id']; ?>" style="color: var(--primary-color); text-decoration: none;">🙏 <?php echo htmlspecialchars($prayer['title']); ?></a></h4>
                                <p style="color: var(--text-light); margin: 0.5rem 0;">
                                    <?php echo $prayer['is_anonymous'] ? 'Anonymous' : htmlspecialchars($prayer['full_name']); ?> • 
                                    <?php echo timeAgo($prayer['created_at']); ?> • 
                                    <?php echo $prayer['support_count']; ?> prayers
                                </p>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </main>

    <script>
        // Mobile menu toggle
        document.getElementById('mobileMenuToggle').addEventListener('click', function() {
            document.getElementById('navLinks').classList.toggle('active');
        });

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

        // Reaction buttons
        document.querySelectorAll('.reaction-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                this.classList.toggle('active');
                // Here you would typically send an AJAX request to the server
            });
        });
    </script>
</body>
</html>
