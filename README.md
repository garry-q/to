# URL Shortener with Analytics

A lightweight, self-hosted URL shortener with click tracking and admin panel.

## Features

- ✂️ **Custom short links** - Create memorable shortcuts for long URLs
- 📊 **Click analytics** - Track clicks with IP, user agent, referrer, timestamp
- 🔐 **Secure admin panel** - Password-protected with bcrypt hashing
- 🎯 **Auto-suggestion** - Intelligent slug generation when duplicates occur
- 📈 **Real-time stats** - Live click count updates every 5 seconds
- 🎨 **Modern UI** - Clean, responsive interface
- 💾 **SQLite database** - No complex setup required

## Installation

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd to
   ```

2. **Set up web server**
   - Apache: `.htaccess` is already configured
   - Nginx: Configure rewrite rules to redirect all requests to `index.php`

3. **Set permissions**
   ```bash
   chmod 666 clicks.db  # Allow web server to write
   ```

4. **Access admin panel**
   - Navigate to `http://your-domain/to/admin.php`
   - Default password: `admin`
   - **⚠️ Change it immediately!**

## Usage

### Creating Short Links

1. Login to admin panel
2. Enter desired slug and target URL
3. If slug is taken, system suggests alternatives
4. Click "Add Link"

### Accessing Short Links

```
http://your-domain/to/{slug}
```

### Analytics

Admin panel displays for each link:
- Total clicks
- Creation date
- Sortable by any column

Click on individual link records to see detailed statistics.

## Database Schema

### `links` table
- `slug` - Short link identifier (unique)
- `target` - Destination URL
- `created_at` - Link creation timestamp

### `clicks` table
- `slug` - Related short link
- `target` - Destination URL (denormalized for history)
- `ts` - Click timestamp
- `ip`, `user_agent`, `referer` - Request details
- `method`, `host`, `request_uri` - HTTP metadata

### `admin` table
- `password` - bcrypt hashed admin password

## Security

- ✅ Passwords stored as bcrypt hashes
- ✅ Session-based authentication
- ✅ SQL injection protection (prepared statements)
- ✅ XSS protection (htmlspecialchars)
- ⚠️ **Change default password immediately**
- ⚠️ **Keep `clicks.db` private** (contains IPs and analytics)

## File Structure

```
.
├── admin.php      # Admin panel
├── index.php      # Short link redirector
├── db.php         # Database connection
├── init.sql       # Database schema
├── favicon.svg    # Application icon
├── .htaccess      # Apache rewrite rules
└── clicks.db      # SQLite database (auto-created)
```

## Requirements

- PHP 7.4+
- PDO SQLite extension
- Apache with mod_rewrite OR Nginx

## Configuration

### Change Base Path

If not using `/to/` as base path, update in:
- `index.php` - line with `str_replace('/to/', ...)`
- `.htaccess` - RewriteBase directive

### Timezone

Default: `Europe/Tallinn`
Change in `index.php` and `db.php` if needed.

## License

MIT License - Feel free to use and modify!

## Contributing

Pull requests welcome! Please maintain code style and test thoroughly.
