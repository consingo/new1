# TeensUp Faith - Christian Youth Social App

A faith-based social platform designed for teenagers to connect, share, and grow spiritually in a modern, engaging way.

## 🌟 Features

### 📖 Bible Topics Hub
- Share biblical insights and discussions
- Comment and engage in faith conversations
- "Reflect" and "Amen" reactions
- Daily verse prompts and reflections

### 🎥 30-Second Testimonies
- Short-form video testimonies similar to reels
- Vertical video format optimized for mobile
- Hashtags for discoverability (#MyTestimony #FaithJourney)
- Like and encourage features

### 🙏 Prayer Circle
- Share prayer requests with the community
- Support others through prayer
- Anonymous posting option available
- Daily prayer reminders

### ⏰ Worship & Bible Time Mode
- Dedicated quiet-time feature with worship music
- Built-in Bible reading plans
- Journaling for personal reflections
- Timer for focused devotion sessions

### 👤 Personalized Experience
- Customizable worship playlists
- Save favorite scriptures and prayers
- Personal profiles with faith journey stats
- Safe, moderated community environment

## 🛠️ Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL/MariaDB
- **Frontend**: HTML5, CSS3, JavaScript
- **Features**: File uploads, responsive design, user authentication

## 📋 Requirements

- PHP 7.4 or higher
- MySQL/MariaDB database
- Web server (Apache/Nginx)
- File upload permissions enabled
- SSL certificate recommended

## 🚀 Installation

### 1. Database Setup

1. Create a new database:
```sql
CREATE DATABASE teensup_faith;
```

2. Import the database schema:
```bash
mysql -u username -p teensup_faith < database.sql
```

### 2. Configuration

1. Update database credentials in `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'teensup_faith');
```

2. Set the application URL:
```php
define('APP_URL', 'http://your-domain.com/teensup-faith');
```

### 3. File Permissions

Create and set permissions for upload directories:
```bash
mkdir -p uploads/videos uploads/avatars uploads/music
chmod 755 uploads
chmod 755 uploads/videos
chmod 755 uploads/avatars
chmod 755 uploads/music
```

### 4. Web Server Configuration

#### Apache (.htaccess)
```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^(.*)$ index.php [L]
```

#### Nginx
```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}
```

## 📁 Project Structure

```
TeensUpFaith/
├── config.php              # Configuration and database connection
├── database.sql            # Database schema and sample data
├── index.php               # Home page with activity feed
├── login.php               # User login
├── register.php            # User registration
├── profile.php             # User profile and settings
├── bible-topics.php        # Bible topics discussion hub
├── testimonies.php         # Video testimony uploads
├── prayer-circle.php       # Prayer requests and support
├── worship.php             # Worship mode and journaling
├── style.css               # Main stylesheet
├── uploads/                # User uploads directory
│   ├── videos/            # Testimony videos
│   ├── avatars/           # Profile pictures
│   └── music/             # Worship songs
└── README.md              # This file
```

## 🎨 Design Features

- **Modern UI**: Clean, youth-friendly interface with smooth animations
- **Responsive Design**: Works perfectly on mobile, tablet, and desktop
- **Color Scheme**: Warm, calming colors (golds, blues, purples)
- **Accessibility**: Semantic HTML, ARIA labels, keyboard navigation
- **Performance**: Optimized images, lazy loading, minified assets

## 🔒 Security Features

- **Password Hashing**: Secure password storage using PHP's password_hash()
- **Input Sanitization**: All user inputs are sanitized and validated
- **SQL Injection Protection**: Prepared statements for all database queries
- **File Upload Security**: File type and size validation
- **Session Management**: Secure session handling
- **XSS Protection**: Output escaping and Content Security Policy

## 🤝 Community Guidelines

The app enforces a safe, positive environment:

- ✅ Faith-based content only
- ✅ Kind and respectful interactions
- ✅ No bullying or negative behavior
- ✅ Content moderation system
- ✅ Reporting tools for inappropriate content

## 📱 Mobile Experience

- Touch-friendly interface
- Optimized video playback
- Easy content creation
- Quick navigation
- Offline journaling capability

## 🎵 Worship Music

The app includes the default worship song "Mwari aripo" and supports:
- Multiple worship songs
- Custom playlists
- Background playback during Bible time
- Volume control

## 📊 User Analytics

Track your spiritual journey with:
- Posts and topics shared
- Testimonies uploaded
- Prayer requests made
- Prayers supported by others
- Journal entries written
- Daily devotion progress

## 🔄 Future Enhancements

- Push notifications for prayer requests
- Live video prayer sessions
- Bible study groups
- Achievement badges for engagement
- Integration with Bible APIs
- Multi-language support

## 🐛 Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in config.php
   - Ensure database server is running
   - Verify database exists

2. **File Upload Issues**
   - Check upload directory permissions
   - Verify PHP upload limits in php.ini
   - Ensure sufficient disk space

3. **Session Issues**
   - Check PHP session path permissions
   - Verify session.save_path in php.ini
   - Clear browser cookies

### Debug Mode

To enable debug mode, add to config.php:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

## 📄 License

This project is open source and available under the MIT License.

## 🙏 Contributing

We welcome contributions! Please:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📞 Support

For support or questions:

- Create an issue in the repository
- Email: support@teensupfaith.com
- Join our Discord community

---

**Tagline**: "Connect. Share. Grow in Faith." ✝️

Built with ❤️ for the next generation of Christian leaders.
