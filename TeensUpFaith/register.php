<?php
require_once 'config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitizeInput($_POST['username']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = sanitizeInput($_POST['full_name']);
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($full_name)) {
        $error = 'Please fill in all required fields.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $conn = getDBConnection();
        
        // Check if username or email already exists
        $check_sql = "SELECT id FROM users WHERE username = ? OR email = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("ss", $username, $email);
        $check_stmt->execute();
        $result = $check_stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Username or email already exists.';
        } else {
            // Create new user
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $insert_sql = "INSERT INTO users (username, email, password_hash, full_name) VALUES (?, ?, ?, ?)";
            $insert_stmt = $conn->prepare($insert_sql);
            $insert_stmt->bind_param("ssss", $username, $email, $password_hash, $full_name);
            
            if ($insert_stmt->execute()) {
                $_SESSION['user_id'] = $conn->insert_id;
                $_SESSION['username'] = $username;
                $_SESSION['full_name'] = $full_name;
                $success = 'Account created successfully! Redirecting to home...';
                
                // Redirect after 2 seconds
                header('refresh:2;url=index.php');
                exit();
            } else {
                $error = 'Error creating account. Please try again.';
            }
        }
        
        $conn->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join TeensUp Faith - Register</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <nav>
            <a href="index.php" class="logo">TeensUp Faith</a>
            <ul class="nav-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="login.php">Sign In</a></li>
            </ul>
        </nav>
    </header>

    <main class="container">
        <div class="card" style="max-width: 500px; margin: 2rem auto;">
            <h2 style="text-align: center; color: var(--primary-color); margin-bottom: 2rem;">Join Our Faith Community</h2>
            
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
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" required 
                           value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" class="form-control" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                           pattern="[a-zA-Z0-9_]{3,20}"
                           title="Username should be 3-20 characters and contain only letters, numbers, and underscores">
                </div>
                
                <div class="form-group">
                    <label for="email">Email Address *</label>
                    <input type="email" id="email" name="email" class="form-control" required 
                           value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-control" required 
                           minlength="6"
                           title="Password must be at least 6 characters long">
                </div>
                
                <div class="form-group">
                    <label for="confirm_password">Confirm Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                        <input type="checkbox" id="terms" required style="width: auto;">
                        <span>I agree to the <a href="#" style="color: var(--primary-color);">Terms of Service</a> and <a href="#" style="color: var(--primary-color);">Community Guidelines</a></span>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary" style="width: 100%; margin-bottom: 1rem;">
                    Create Account
                </button>
                
                <div style="text-align: center; color: var(--text-light);">
                    Already have an account? <a href="login.php" style="color: var(--primary-color); text-decoration: none;">Sign In</a>
                </div>
            </form>
        </div>
        
        <!-- Community Guidelines Preview -->
        <div class="card" style="max-width: 500px; margin: 2rem auto;">
            <h3 style="color: var(--primary-color); margin-bottom: 1rem;">Our Community Promise</h3>
            <ul style="list-style: none; padding: 0;">
                <li style="margin-bottom: 0.75rem;">✝️ <strong>Faith-Based:</strong> All content centered on Christian values</li>
                <li style="margin-bottom: 0.75rem;">💬 <strong>Respectful:</strong> Kind and encouraging interactions only</li>
                <li style="margin-bottom: 0.75rem;">🛡️ <strong>Safe:</strong> Moderated environment for teens</li>
                <li style="margin-bottom: 0.75rem;">🌱 <strong>Growth-Oriented:</strong> Focus on spiritual development</li>
                <li style="margin-bottom: 0.75rem;">🤝 <strong>Supportive:</strong> Build each other up in faith</li>
            </ul>
        </div>
    </main>

    <script>
        // Password confirmation validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
        
        // Username validation
        document.getElementById('username').addEventListener('input', function() {
            const username = this.value;
            const feedback = document.createElement('small');
            feedback.style.color = 'var(--text-light)';
            feedback.style.fontSize = '0.875rem';
            feedback.style.marginTop = '0.25rem';
            feedback.style.display = 'block';
            
            // Remove existing feedback
            const existing = this.parentNode.querySelector('small');
            if (existing) existing.remove();
            
            if (username.length > 0 && username.length < 3) {
                feedback.textContent = 'Username must be at least 3 characters';
                feedback.style.color = '#DC2626';
                this.parentNode.appendChild(feedback);
            } else if (username.length >= 3 && !/^[a-zA-Z0-9_]+$/.test(username)) {
                feedback.textContent = 'Only letters, numbers, and underscores allowed';
                feedback.style.color = '#DC2626';
                this.parentNode.appendChild(feedback);
            } else if (username.length >= 3) {
                feedback.textContent = '✓ Username available';
                feedback.style.color = '#059669';
                this.parentNode.appendChild(feedback);
            }
        });
    </script>
</body>
</html>
