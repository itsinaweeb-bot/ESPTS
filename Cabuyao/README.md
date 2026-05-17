# Training Management System

A comprehensive Laravel-based training management system designed for organizations to manage employee training programs, track progress, and generate certificates.

## 📘 User Manual

### Purpose of the Manual
This manual provides clear guidance on how to use the Training Management System effectively. It is intended to help users understand key workflows, perform their assigned tasks, and use core features consistently and correctly.

### Intended Users
This manual is intended for the following user groups:
- **HR Admins** who manage the full system configuration and access
- **HR Coordinators** who manage training and users within assigned departments
- **Employees** who complete assigned training modules, exams, and view certificates
- **System Administrators / IT Support** who maintain deployment, access, and technical operations

### Scope and System Overview
The Training Management System is a web-based platform that centralizes organizational learning and compliance processes. The system supports:
- User and role management across multiple departments
- Creation and assignment of trainings, modules, and assessments
- Progress monitoring and performance tracking for enrolled users
- Certificate issuance for completed training programs
- Audit logging and analytics for operational and management reporting

The scope of this manual covers standard user operations, role-based capabilities, and core functional flows in day-to-day usage.

### Terminologies Used
- **Training Program**: A structured learning package composed of modules and assessments.
- **Module**: A single lesson or content unit within a training program.
- **Assessment / Exam**: A test used to evaluate understanding of training content.
- **Certificate**: A generated proof of successful training completion.
- **HR Admin**: A role with full platform-wide administrative access.
- **HR Coordinator**: A role with access limited to assigned department(s).
- **Employee**: An end user assigned trainings and assessments.
- **Department**: An organizational unit used to group users and trainings.
- **Role-Based Access Control (RBAC)**: Security model that restricts features based on user role.
- **Activity Log**: A recorded history of significant user and system actions.

## 🚀 Features

- **User Management**: HR Admin, HR Coordinator, and Employee roles
- **Department Management**: Organize users and trainings by departments
- **Training Creation**: Create trainings with modules, materials, and exams
- **Progress Tracking**: Monitor training completion and exam scores
- **Certificate Generation**: Automatic certificate creation for completed trainings
- **Analytics Dashboard**: Department-specific analytics and reporting
- **Activity Logging**: Comprehensive audit trail of all system activities
- **Role-based Access Control**: Secure access based on user roles and department assignments

## 📋 System Requirements

### Server Requirements
- **PHP**: 8.1 or higher
- **Composer**: Latest version
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **Database**: MySQL 8.0+ or MariaDB 10.3+
- **Memory**: Minimum 512MB RAM (1GB+ recommended)
- **Storage**: Minimum 1GB free space (5GB+ recommended for file uploads)

### PHP Extensions
- BCMath PHP Extension
- Ctype PHP Extension
- cURL PHP Extension
- DOM PHP Extension
- Fileinfo PHP Extension
- JSON PHP Extension
- Mbstring PHP Extension
- OpenSSL PHP Extension
- PCRE PHP Extension
- PDO PHP Extension
- Tokenizer PHP Extension
- XML PHP Extension

### Development Environment
- **Node.js**: 16.x or higher (for asset compilation)
- **NPM**: 8.x or higher

## 🛠️ Installation Guide

### Step 1: Clone the Repository
```bash
git clone <repository-url>
cd cabuyao
```

### Step 2: Install PHP Dependencies
```bash
composer install
```

### Step 3: Install Node.js Dependencies
```bash
npm install
```

### Step 4: Environment Configuration
```bash
cp .env.example .env
```

Edit the `.env` file with your database and application settings:

```env
APP_NAME="Training Management System"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cabuyaodb
DB_USERNAME=your_username
DB_PASSWORD=your_password

MAIL_MAILER=smtp
MAIL_HOST=your_smtp_host
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@yourdomain.com
MAIL_FROM_NAME="${APP_NAME}"
```

### Step 5: Generate Application Key
```bash
php artisan key:generate
```

### Step 6: Database Setup
```bash
# Create database (run this in your MySQL client)
CREATE DATABASE cabuyaodb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

# Run migrations
php artisan migrate

# Seed initial data (optional)
php artisan db:seed
```

### Step 7: Storage Setup
```bash
# Create storage link
php artisan storage:link

# Set proper permissions
chmod -R 755 storage
chmod -R 755 bootstrap/cache
```

### Step 8: Compile Assets
```bash
# For development
npm run dev

# For production
npm run build
```

### Step 9: Create Admin User
```bash
php artisan tinker
```

In the tinker console:
```php
use App\Models\User;
use Illuminate\Support\Facades\Hash;

User::create([
    'name' => 'Admin User',
    'email' => 'admin@example.com',
    'password' => Hash::make('password'),
    'role' => 'hr_admin',
    'department_id' => 1,
    'is_approved' => true,
    'approved_by' => 1,
    'approved_at' => now(),
]);
```

## 🚀 Running the Application

### Development Mode
```bash
# Start Laravel development server
php artisan serve

# The application will be available at http://localhost:8000
```

### Production Mode

#### Using Apache
1. Configure your Apache virtual host to point to the `public` directory
2. Ensure mod_rewrite is enabled
3. Set proper file permissions

#### Using Nginx
```nginx
server {
    listen 80;
    server_name yourdomain.com;
    root /path/to/cabuyao/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

## 👥 Default User Roles

### HR Admin
- Full system access
- Can manage all departments, users, and trainings
- Can view analytics for all departments
- Can approve/reject departments and users

### HR Coordinator
- Department-scoped access
- Can only manage users and trainings within assigned departments
- Can view analytics for assigned departments only
- Cannot create HR Admin users

### Employee
- Can view assigned trainings only
- Can take training modules and exams
- Can view their own certificates

## 📁 Project Structure

```
cabuyao/
├── app/
│   ├── Http/Controllers/     # Application controllers
│   ├── Models/              # Eloquent models
│   ├── Traits/              # Reusable traits
│   └── ...
├── database/
│   ├── migrations/          # Database migrations
│   └── seeders/            # Database seeders
├── resources/
│   ├── views/              # Blade templates
│   └── assets/             # CSS, JS, images
├── routes/
│   ├── web.php             # Web routes
│   └── auth.php            # Authentication routes
├── storage/
│   ├── app/                # File uploads
│   └── logs/               # Application logs
└── public/                 # Web-accessible files
```

## 🔧 Configuration

### File Upload Limits
Update your PHP configuration for file uploads:
```ini
upload_max_filesize = 50M
post_max_size = 50M
max_execution_time = 300
```

### Database Configuration
For production, ensure your database has:
- Proper indexing on frequently queried columns
- Regular backups configured
- Connection pooling if needed

## 🔒 Security Considerations

1. **Environment Variables**: Never commit `.env` files
2. **File Permissions**: Set proper permissions on storage and cache directories
3. **HTTPS**: Use SSL certificates in production
4. **Database Security**: Use strong passwords and limit database access
5. **Regular Updates**: Keep Laravel and dependencies updated

## 📊 Maintenance

### Regular Tasks
```bash
# Clear application cache
php artisan cache:clear

# Clear configuration cache
php artisan config:clear

# Clear route cache
php artisan route:clear

# Clear view cache
php artisan view:clear

# Optimize for production
php artisan optimize
```

### Database Maintenance
```bash
# Run pending migrations
php artisan migrate

# Check migration status
php artisan migrate:status

# Rollback last migration (if needed)
php artisan migrate:rollback
```

## 🐛 Troubleshooting

### Common Issues

1. **Permission Errors**
   ```bash
   sudo chown -R www-data:www-data storage bootstrap/cache
   sudo chmod -R 775 storage bootstrap/cache
   ```

2. **Database Connection Issues**
   - Check database credentials in `.env`
   - Ensure database server is running
   - Verify database exists

3. **File Upload Issues**
   - Check PHP upload limits
   - Verify storage directory permissions
   - Ensure `storage:link` is created

4. **Asset Compilation Issues**
   ```bash
   npm install
   npm run dev
   ```

## 📞 Support

For technical support or questions:
- Check the Laravel documentation: https://laravel.com/docs
- Review application logs in `storage/logs/`
- Check server error logs

## 📄 License

This project is proprietary software. All rights reserved.

---

**Note**: This system is designed for internal use within organizations. Ensure proper security measures are in place before deploying to production.