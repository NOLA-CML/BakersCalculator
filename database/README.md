# Database Setup Instructions

This directory contains the SQL scripts needed to set up the cooking recipe calculator database from scratch.

## Files

- `setup_database.sql` - Complete database schema and sample data
- `schema.sql` - Database structure only (tables, indexes, views)
- `README.md` - This file

## Quick Setup

### Option 1: Complete Setup (Recommended)
```bash
# Create the database first
mysql -u root -p -e "CREATE DATABASE cooking; GRANT ALL PRIVILEGES ON cooking.* TO 'cooking'@'localhost' IDENTIFIED BY 'your_password_here'; FLUSH PRIVILEGES;"

# Run the complete setup script
mysql -u cooking -p cooking < setup_database.sql
```

### Option 2: Manual Steps
1. Create database and user:
```sql
CREATE DATABASE cooking;
CREATE USER 'cooking'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON cooking.* TO 'cooking'@'localhost';
FLUSH PRIVILEGES;
USE cooking;
```

2. Run the setup script:
```bash
mysql -u cooking -p cooking < setup_database.sql
```

## Configuration

After setting up the database, update the configuration file:

**File:** `config/config.php`
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'cooking');
define('DB_USER', 'cooking');
define('DB_PASS', 'your_password_here');
```

## What Gets Created

### Tables
- **recipes** - Recipe names, descriptions, and directions
- **ingredients** - Recipe ingredients with baker's percentages and versioning
- **recipe_audit_log** - Change tracking and version history
- **editor_sessions** - Authentication session management

### Sample Data
- 5 starter recipes with proper baker's percentages:
  - Basic White Bread
  - Pizza Dough  
  - Sourdough Bread
  - Enriched Dough
  - Whole Wheat Bread

### Views
- **recipe_summary** - Easy recipe browsing with ingredient counts

## Default Admin Access

The default admin password is `admin123`. **Change this immediately** after first login!

1. Go to `/admin/edit_recipe.php`
2. Login with password: `admin123`
3. Click "Change Password" to set a secure password

## Database Schema Overview

```
recipes (id, name, description, directions, created_at)
    └── ingredients (recipe_id, ingredient_name, baker_percentage, version, is_active, ...)
    └── recipe_audit_log (recipe_id, action, old_version, new_version, ...)

editor_sessions (session_id, editor_id, expires_at, ...)
```

## Backup and Migration

To backup your data for migration:
```bash
mysqldump -u cooking -p cooking > backup_$(date +%Y%m%d).sql
```

To restore:
```bash
mysql -u cooking -p cooking < backup_20240813.sql
```

## Troubleshooting

**Connection Issues:**
- Verify database credentials in `config/config.php`
- Ensure MySQL/MariaDB is running
- Check user permissions

**Permission Errors:**
- Ensure web server user can read all PHP files
- Check file ownership: `chown -R www-data:www-data /path/to/cooking/`

**Missing Tables:**
- Re-run `setup_database.sql`
- Check for SQL errors in MySQL error log