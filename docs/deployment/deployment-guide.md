# Deployment Guide

## Overview

This document covers the deployment process for Digital Cafe Online, a Laravel 12 application.

## Prerequisites

### Server Requirements

| Component | Minimum Version | Recommended |
|-----------|----------------|-------------|
| PHP | 8.3 | 8.3+ |
| Composer | 2.0+ | 2.0+ |
| Node.js | 18.0+ | 18.0+ |
| MySQL | 8.0+ | 8.0+ |
| Redis | 7.0+ | 7.0+ |
| Nginx/Apache | Latest | Latest |

### Required PHP Extensions

- BCMath PHP extension
- Ctype PHP extension
- Fileinfo PHP extension
- JSON PHP extension
- Mbstring PHP extension
- OpenSSL PHP extension
- PDO PHP extension
- Tokenizer PHP extension
- XML PHP extension

## Installation

### 1. Clone Repository

```bash
git clone https://github.com/your-org/servicehub.git
cd servicehub
```

### 2. Install Dependencies

```bash
composer install --optimize-autoloader --no-dev
npm install && npm run build
```

### 3. Environment Configuration

Create `.env` file from `.env.example`:

```bash
cp .env.example .env
```

Edit `.env` with your production values:

```env
APP_NAME="Digital Cafe Online"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://your-domain.com

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=servicehub
DB_USERNAME=servicehub
DB_PASSWORD=your-secure-password

BROADCAST_DRIVER=log
CACHE_DRIVER=redis
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120

MEMCACHED_HOST=127.0.0.1

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your-username
MAIL_PASSWORD=your-password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="hello@example.com"
MAIL_FROM_NAME="${APP_NAME}"

AWS_ACCESS_KEY_ID=
AWS_SECRET_ACCESS_KEY=
AWS_DEFAULT_REGION=us-east-1
AWS_BUCKET=aws-us-east-1
AWS_USE_PATH_STYLE_ENDPOINT=false

PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_HOST=
PUSHER_PORT=443
PUSHER_SCHEME=https
PUSHER_APP_CLUSTER=mt1

VITE_APP_NAME="${APP_NAME}"
VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_HOST="${PUSHER_HOST}"
VITE_PUSHER_PORT="${PUSHER_PORT}"
VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"

CASHREE_CLIENT_ID=your-cashfree-client-id
CASHREE_CLIENT_SECRET=your-cashfree-client-secret
CASHREE_ENVIRONMENT=production
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Run Migrations

```bash
php artisan migrate --force
```

### 6. Run Seeders (Optional)

```bash
php artisan db:seed
```

### 7. Build Frontend Assets

```bash
npm run build
```

### 8. Configure Web Server

#### Nginx Configuration

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/servicehub/public;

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
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILE$realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

#### Apache Configuration

```apache
<VirtualHost *:80>
    ServerName your-domain.com
    DocumentRoot /var/www/servicehub/public

    <Directory /var/www/servicehub/public>
        AllowOverride All
        Require all granted
    </div>

    ErrorLog ${APACHE_LOG_DIR}/servicehub-error.log
    CustomLog ${APACHE_LOG_DIR}/servicehub-access.log combined
</VirtualHost>
```

## Environment Configuration

### Production Environment Variables

| Variable | Description | Example |
|----------|-------------|---------|
| `APP_ENV` | Application environment | `production` |
| `APP_DEBUG` | Debug mode | `false` |
| `APP_URL` | Application URL | `https://your-domain.com` |
| `DB_CONNECTION` | Database connection | `mysql` |
| `DB_HOST` | Database host | `127.0.0.1` |
| `DB_PORT` | Database port | `3306` |
| `DB_DATABASE` | Database name | `servicehub` |
| `DB_USERNAME` | Database username | `servicehub` |
| `DB_PASSWORD` | Database password | `your-password` |
| `CACHE_STORE` | Cache store | `redis` |
| `SESSION_DRIVER` | Session driver | `redis` |
| `QUEUE_CONNECTION` | Queue connection | `redis` |
| `REDIS_HOST` | Redis host | `127.0.0.1` |
| `REDIS_PORT` | Redis port | `6379` |
| `REDIS_PASSWORD` | Redis password | `your-password` |
| `MAIL_MAILER` | Mail driver | `smtp` |
| `MAIL_HOST` | Mail host | `smtp.example.com` |
| `MAIL_PORT` | Mail port | `587` |
| `MAIL_USERNAME` | Mail username | `your-username` |
| `MAIL_PASSWORD` | Mail password | `your-password` |
| `MAIL_ENCRYPTION` | Mail encryption | `tls` |
| `MAIL_FROM_ADDRESS` | Mail from address | `hello@example.com` |
| `MAIL_FROM_NAME` | Mail from name | `Digital Cafe Online` |
| `CASHREE_CLIENT_ID` | Cashfree client ID | `your-client-id` |
| `CASHREE_CLIENT_SECRET` | Cashfree client secret | `your-client-secret` |
| `CASHREE_ENVIRONMENT` | Cashfree environment | `production` |

## Deployment Process

### 1. Prepare Server

```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install PHP 8.3
sudo apt install php8.3 php8.3-fpm php8.3-mysql php8.3-xml php8.3-mbstring php8.3-curl php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd

# Install Composer
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php
php -r "unlink('composer-setup.php');"
sudo mv composer.phar /usr/local/bin/composer

# Install Node.js
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs

# Install MySQL
sudo apt install mysql-server

# Install Redis
sudo apt install redis-server
```

### 2. Clone Repository

```bash
cd /var/www
git clone https://github.com/your-org/servicehub.git
cd servicehub
```

### 3. Install PHP Dependencies

```bash
composer install --optimize-autoloader --no-dev
```

### 4. Install Node.js Dependencies

```bash
npm install
npm run build
```

### 5. Create Environment File

```bash
cp .env.example .env
nano .env
```

### 6. Generate Application Key

```bash
php artisan key:generate
```

### 7. Run Migrations

```bash
php artisan migrate --force
```

### 8. Configure Web Server

Configure Nginx or Apache as shown above.

### 9. Start Queue Worker

```bash
php artisan queue:work --daemon
```

### 10. Set Up Cron Jobs

```bash
* * * * * cd /var/www/servicehub && php artisan schedule:run >> /dev/null 2>&1
```

### 11. Set Up Log Rotation

```bash
# /etc/logrotate.d/servicehub
/var/www/servicehub/storage/logs/*.log {
    daily
    missingok
    rotate 7
    compress
    delaycompress
    notifempty
    create 0640 www-data www-data
    sharedscripts
    postrotate
        php artisan optimize:clear > /dev/null 2>&1 || true
    endscript
}
```

## Security Checklist

- [ ] `.env` file not publicly accessible
- [ ] `APP_DEBUG=false` in production
- [ ] HTTPS enabled
- [ ] Database credentials secured
- [ ] Mail credentials secured
- [ ] Cashfree credentials secured
- [] File permissions correct
- [ ] Firewall configured
- [ ] SSL certificate installed
- [ ] Security headers configured
- [ ] Rate limiting configured
- [ ] Backup strategy configured

## Monitoring

### Log Locations

- Laravel logs: `storage/logs/laravel.log`
- Web server logs: `/var/log/nginx/` or `/var/log/apache2/`
- PHP-FPM logs: `/var/log/php-fpm.log`
- Queue worker logs: `storage/logs/queue.log`

### Health Check

Create a health check endpoint:

```php
// routes/api.php
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});
```

## Backup Strategy

### Database Backup

```bash
# Daily database backup
mysqldump -u servicehub -p servicehub > /backups/servicehub-$(date +%Y%m%d).sql
```

### File Backup

```bash
# Daily file backup
tar -czf /backups/servicehub-files-$(date +%Y%m%d).tar.gz /var/www/servicehub/storage
```

### Backup Retention

- Daily backups: 7 days
- Weekly backups: 4 weeks
- Monthly backups: 3 months

## Scaling Considerations

### Horizontal Scaling

- Use load balancer for multiple web servers
- Shared database for multiple web servers
- Shared Redis for cache and sessions
- Shared file storage for user uploads

### Vertical Scaling

- Increase server resources (CPU, RAM)
- Optimize database queries
- Add caching layer
- Use CDN for static assets

## Troubleshooting

### Common Issues

1. **Permission Denied on Storage**
   ```bash
   sudo chown -R www-data:www-data /var/www/servicehub/storage
   sudo chmod -R 775 /var/www/servicehub/storage
   ```

2. **Permission Denied on Bootstrap Cache**
   ```bash
   sudo chown -R www-data:www-data /var/www/servicehub/bootstrap/cache
   sudo chmod -R 775 /var/www/servicehub/bootstrap/cache
   ```

3. **Database Connection Error**
   - Check database credentials in `.env`
   - Check database server is running
   - Check firewall settings

4. **Queue Worker Not Running**
   ```bash
   php artisan queue:work --daemon
   # Or use supervisor
   sudo supervisorctl restart servicehub-worker:*
   ```

5. **Mail Not Sending**
   - Check mail credentials in `.env`
   - Check mail server configuration
   - Check firewall settings for mail port

## Support

For deployment issues, contact the development team or create an issue in the repository.
