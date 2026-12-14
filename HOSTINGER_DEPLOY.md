# Deploying P.K. Construction DO & Khata on Hostinger (Shared / Web Hosting)

This project is pre-built for Hostinger Shared/Web Hosting (`public_html` File Manager ZIP upload).

## Prerequisites in Hostinger hPanel

1. **PHP Version (`8.3` or `8.4`)**:
   - Go to **hPanel → Websites → Manage → Advanced → PHP Configuration**.
   - Select **PHP 8.3** or **PHP 8.4** (Laravel 13 requires PHP 8.3+).
   - Under **PHP Extensions**, ensure these are enabled: `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, `gd`, `zip`.
2. **MySQL Database**:
   - Go to **hPanel → Databases → Management**.
   - Create a new MySQL database and user (e.g., `u123456789_pk_construction` and `u123456789_pk_user`) and copy the password.
3. **SSL Certificate**:
   - Go to **hPanel → Security → SSL** and verify SSL is installed and active for your domain, and enable **Force HTTPS**.

---

## Step 1: Upload & Extract the ZIP in File Manager

1. Open **hPanel → Files → File Manager**.
2. Open your domain's `public_html/` folder.
   - Remove any default placeholder file (like `default.php`).
3. Upload `pk-construction-hostinger.zip` into `public_html/`.
4. Right-click `pk-construction-hostinger.zip` → **Extract** directly into `public_html/` (so `artisan`, `app/`, `public/`, `vendor/`, `.htaccess`, etc. sit inside `public_html/`).
5. Delete `pk-construction-hostinger.zip` after extraction.

> **Security Note:** The included root `.htaccess` automatically routes requests to `public/` and blocks direct web access to `.env`, `storage/`, `vendor/`, `app/`, `config/`, `database/`, and `artisan`. After deployment, verify in your browser that `https://yourdomain.com/.env` returns **403 Forbidden**.

---

## Step 2: Configure `.env`

1. In `public_html/`, copy or rename `.env.production.example` to `.env`.
2. Edit `.env` and fill in your Hostinger details:
   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://yourdomain.com

   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=u123456789_pk_construction
   DB_USERNAME=u123456789_pk_user
   DB_PASSWORD=your_database_password

   SESSION_SECURE_COOKIE=true
   QUEUE_CONNECTION=sync
   ```
   *(If you are testing before SSL is enabled, temporarily set `SESSION_SECURE_COOKIE=false` and `APP_URL=http://yourdomain.com`.)*
3. Set `APP_KEY`:
   - If you have **SSH Access** (Step 3), run `php artisan key:generate`.
   - If you do **not** have SSH Access, generate a 32-byte base64 key in a local terminal (`php -r "echo 'base64:'.base64_encode(random_bytes(32)).PHP_EOL;"`) and paste it into `APP_KEY=base64:...`.

---

## Step 3: Verify Folder Permissions

In File Manager (or SSH), ensure these directories are writable (`755` or `775`):
- `storage/` (and all subdirectories: `storage/app`, `storage/fonts`, `storage/framework`, `storage/logs`)
- `bootstrap/cache/`

---

## Step 4: Initialize the Database & Caches

### Option A: Using SSH (Recommended — available on Hostinger Premium / Business / Cloud)

Enable SSH in **hPanel → Advanced → SSH Access**, connect, and run:

```bash
cd ~/domains/yourdomain.com/public_html

# Generate APP_KEY (if not already set in .env)
php artisan key:generate --force

# Run database migrations
php artisan migrate --force

# Seed roles, permissions, settings, rates, expense categories & Admin account
php artisan pk:install

# Optimize Laravel caches for production
php artisan optimize
```

### Option B: Without SSH (Using Hostinger Cron Jobs)

If your plan does not include SSH, go to **hPanel → Advanced → Cron Jobs → Custom** and run each command once (or chain them in one temporary cron job set to run every minute, then delete it immediately after it finishes):

```bash
/usr/bin/php /home/u123456789/domains/yourdomain.com/public_html/artisan migrate --force && /usr/bin/php /home/u123456789/domains/yourdomain.com/public_html/artisan pk:install && /usr/bin/php /home/u123456789/domains/yourdomain.com/public_html/artisan optimize
```

*(Replace `u123456789` and `yourdomain.com` with your actual Hostinger path shown in File Manager / Cron Jobs.)*

---

## Step 5: First Login & Security

- Open `https://yourdomain.com`.
- Default Admin credentials created by `pk:install`:
  - **Username:** `admin`
  - **Password:** `Admin@12345` *(you will be prompted to change this password on first login)*
- Verify `https://yourdomain.com/.env` returns **403 Forbidden** (not readable).
- Test creating/downloading a PDF receipt to confirm `storage/fonts/` and `public/fonts/NotoSansDevanagari.ttf` render Devanagari text cleanly.

---

## Step 6: Automated Nightly Backups (Optional)

To run Laravel's scheduled database backup (`01:00` cleanup, `01:30` IST DB backup in `routes/console.php`), add this Cron Job in **hPanel → Advanced → Cron Jobs**:

- **Schedule:** Every minute (`* * * * *`)
- **Command:**
  ```bash
  /usr/bin/php /home/u123456789/domains/yourdomain.com/public_html/artisan schedule:run >> /dev/null 2>&1
  ```

> **Note on Shared Hosting Backups:** `spatie/laravel-backup` uses `mysqldump` for database dumps. Most Hostinger plans include `mysqldump` in PATH; if the in-app **Take Backup Now** button reports that `mysqldump` is missing, use Hostinger's built-in **hPanel → Files → Backups** or **phpMyAdmin → Export** for database backups.

---

## Updating Later

Whenever you upload updated code:
1. Never overwrite your server's `.env` or `storage/app/` (which holds uploaded expense attachments and vehicle documents).
2. Run via SSH (or one-time Cron):
   ```bash
   php artisan migrate --force
   php artisan optimize:clear
   php artisan optimize
   ```
