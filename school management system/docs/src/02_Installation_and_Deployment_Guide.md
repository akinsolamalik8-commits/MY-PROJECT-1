# 1. Before you start

This guide explains how to install the **University Management System** on a computer or a web server. Pick **one** of the paths in Chapter 3 – you do not need to follow them all.

## 1.1 What you need

| Item | Minimum | Notes |
|---|---|---|
| PHP | **8.1 or newer** | 8.2 / 8.3 recommended |
| PHP extensions | `pdo_mysql`, `mbstring`, `json`, `gd`, `fileinfo` | All are enabled by default in XAMPP |
| Database | **MySQL 5.7+** or **MariaDB 10.3+** | InnoDB engine, utf8mb4 |
| Web server | Apache 2.4 (or Nginx + PHP-FPM) | The built-in PHP server also works for demos |
| Browser | Current Chrome, Edge, Firefox, Safari | Phone and tablet browsers are supported |

No Composer, Node.js, npm or build step is required. The project is plain PHP + JavaScript files: copy them to a server and they run.

## 1.2 What is inside the download

| File / folder | Purpose |
|---|---|
| `index.html` | The staff application (opens the sign-in page) |
| `api/` | The PHP back end (routes, controllers, security, database access) |
| `assets/` | CSS, JavaScript, icons |
| `project-page.html` | The whole front end in one file (works only inside this folder, next to `api/`) |
| `offline-demo.html` | Offline demonstration with invented data (no PHP or MySQL needed) |
| `database/01_schema.sql` | Creates the 12 empty tables **(required)** |
| `database/02_base_data.sql` | Settings, 12 faculties and 23 departments of the case-study university and the administrator account and the first administrator **(required)** |
| `database/03_demo_data.sql` | invented students, staff, courses, course registrations, results and school fees **(optional – demo only)** |
| `tools/check_install.php` | Command-line installation checker |
| `tests/` | Automated test-suite |
| `docs/` | These manuals (PDF) and their sources |

## 1.3 The three SQL files – order matters

1. `01_schema.sql` – always first.
2. `02_base_data.sql` – always second.
3. `03_demo_data.sql` – only if you want sample records for a demonstration, a viva or training. **Never import it on a live system.**

!!! warning "Passwords"
    Every demo account uses the password `Campus@2026`. If you import **only** files 1 and 2, the single `admin` account exists and is forced to choose a new password at first sign-in.

---

# 2. Quick-start (5 minutes, Windows + XAMPP)

If you only want to see the system running on your own laptop:

1. Install **XAMPP** (PHP 8.1 or newer) from apachefriends.org. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Unzip the project and copy the folder `ui-university-management-system` into `C:\xampp\htdocs\`.
3. Open **http://localhost/phpmyadmin** → *New* → create a database named `university_db` with collation `utf8mb4_unicode_ci`.
4. Select `university_db` → *Import* → import, one by one and in order: `01_schema.sql`, `02_base_data.sql`, `03_demo_data.sql`.
5. In `api\config\` copy `config.local.sample.php` to `config.local.php` (XAMPP defaults – user `root`, empty password – already match).
6. Open **http://localhost/ui-university-management-system/** and sign in as `registrar` / `Campus@2026`.

The full, explained version of these steps follows.

---

# 3. Installation paths

## 3.1 Path A – Windows with XAMPP (recommended for school demos)

### Step 1 – Install XAMPP
Download XAMPP for Windows (choose a build with PHP 8.1 or newer) and install it with the defaults. Open the **XAMPP Control Panel** and click **Start** next to **Apache** and **MySQL**. Both should turn green.

!!! tip "Apache will not start?"
    Another program (often Skype, IIS or another web server) is using port 80. Close it, or in the Control Panel click *Config → Service and Port Settings* and change Apache’s port to 8080. You then browse to `http://localhost:8080/...`.

### Step 2 – Copy the project
Unzip the download. Copy the whole folder **ui-university-management-system** to:

```
C:\xampp\htdocs\ui-university-management-system
```

### Step 3 – Create the database
1. Browse to `http://localhost/phpmyadmin`.
2. Click **New** (left side).
3. Database name: `university_db`. Collation: `utf8mb4_unicode_ci`. Click **Create**.

### Step 4 – Import the SQL files
1. Click `university_db` in the left list.
2. Open the **Import** tab → *Choose file* → select `database\01_schema.sql` → **Import** (button at the bottom). Wait for the green “Import has been successfully finished”.
3. Repeat with `02_base_data.sql`.
4. Repeat with `03_demo_data.sql` (demo / training only).

### Step 5 – Tell the system how to reach the database
Inside `api\config\` make a copy of `config.local.sample.php` and name it exactly `config.local.php`. For a default XAMPP the sample already works:

```php
<?php
return [
    'debug'     => false,
    'demo_mode' => true,        // shows the demo-account buttons on the sign-in page
    'db' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'university_db',
        'user' => 'root',
        'pass' => '',           // XAMPP has an empty root password by default
    ],
];
```

### Step 6 – Run the installation checker (optional but helpful)
Open **Command Prompt** in the project folder and run:

```
C:\xampp\php\php.exe tools\check_install.php
```

Every line should say `[ OK ]`. If a line says `[FAIL]`, the message under it tells you what to fix.

### Step 7 – Open the system
Browse to **http://localhost/ui-university-management-system/** and sign in.

## 3.2 Path B – Ubuntu / Debian Linux (Apache + MySQL)

```bash
# 1. Install the software
sudo apt update
sudo apt install apache2 mysql-server php php-mysql php-gd php-mbstring php-xml unzip

# 2. Create the database and a dedicated database user (change the password!)
sudo mysql <<'SQL'
CREATE DATABASE university_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'university_user'@'localhost' IDENTIFIED BY 'ChangeThisStrongPassword1';
GRANT ALL PRIVILEGES ON university_db.* TO 'university_user'@'localhost';
FLUSH PRIVILEGES;
SQL

# 3. Copy the project and set permissions
sudo unzip ui-university-management-system.zip -d /var/www/html/
sudo chown -R www-data:www-data /var/www/html/ui-university-management-system

# 4. Import the SQL files (in this order)
cd /var/www/html/ui-university-management-system/database
mysql -u university_user -p university_db < 01_schema.sql
mysql -u university_user -p university_db < 02_base_data.sql
mysql -u university_user -p university_db < 03_demo_data.sql      # demo only

# 5. Configure the connection
cd ../api/config
sudo cp config.local.sample.php config.local.php
sudo nano config.local.php        # enter university_user / your password / university_db

# 6. Allow the .htaccess files and check
sudo a2enmod headers expires rewrite
sudo systemctl restart apache2
php /var/www/html/ui-university-management-system/tools/check_install.php
```

Then browse to `http://YOUR-SERVER/ui-university-management-system/`. For Apache to honour the `.htaccess` files, the site’s `<Directory>` block needs `AllowOverride All` (or at least `AllowOverride Limit Options FileInfo Indexes`).

## 3.3 Path C – Shared hosting with cPanel

1. **Create the database.** cPanel → *MySQL® Databases* → create a database (for example `university`), create a user with a strong password, and **add the user to the database with ALL PRIVILEGES**. cPanel adds a prefix, so the real names look like `cpuser_university` and `cpuser_universityuser`. Write them down.
2. **Choose PHP 8.1+.** cPanel → *MultiPHP Manager* (or *Select PHP Version*) → set PHP 8.1 or newer for the domain; make sure `gd`, `mbstring`, `pdo_mysql` and `fileinfo` are ticked.
3. **Upload the files.** *File Manager* → `public_html` (or a sub-folder such as `public_html/university`) → *Upload* the ZIP → right-click → *Extract*.
4. **Import the SQL.** cPanel → *phpMyAdmin* → select your database → *Import* → files 01, 02 (and 03 for demo only).
5. **Configure.** In File Manager open `api/config`, copy `config.local.sample.php` to `config.local.php`, *Edit*, and enter the real database name, user and password. On most hosts the host name stays `localhost`.
6. **Enable HTTPS.** cPanel → *SSL/TLS Status* → run **AutoSSL**. Then browse to `https://your-domain/university/`.

## 3.4 Path D – Quick demo with the built-in PHP server

For a developer who already has PHP and MySQL:

```bash
cd ui-university-management-system
php -S localhost:8080
```

Open `http://localhost:8080`. This server is for demonstrations only – never use it on the internet. The `.htaccess` protections do **not** apply to it, so do not expose it to other people on your network.

## 3.5 Nginx

Nginx ignores `.htaccess`, so add these rules to the `server { }` block to keep private folders private:

```nginx
location ~ ^/ui-university-management-system/(database|tests|tools|docs/src|api/config|api/core|api/controllers)/ {
    deny all;
}
location ~ \.(sql|sqlite|md)$ { deny all; }
location ~ /\.git { deny all; }
```

Pass `.php` files to PHP-FPM in the usual way (`fastcgi_pass unix:/run/php/php8.2-fpm.sock;`).

---

# 4. Configuration reference

All settings live in `api/config/config.php` (defaults, committed to GitHub) and are overridden by `api/config/config.local.php` (your secrets, **never** committed – it is listed in `.gitignore`).

| Setting | Default | Meaning |
|---|---|---|
| `debug` | `false` | `true` shows technical error details. Use only while developing. |
| `demo_mode` | `true` | Shows the “demo accounts” box on the sign-in page. **Set to `false` on a live system.** |
| `timezone` | `Africa/Lagos` | PHP time zone used for all dates and audit times. |
| `db.host / port / name / user / pass` | see sample | MySQL connection details. |
| `session.idle_timeout` | `7200` | Seconds of inactivity before automatic sign-out. |
| `security.max_failed_attempts` | `5` | Wrong passwords before an account is locked. |
| `security.lock_minutes` | `15` | How long the lock lasts. |
| `security.min_password_length` | `8` | Minimum password length. |

Organisation name, support e-mail and business limits are changed **inside the application**: *Settings* page (administrator only).

---

# 5. First-run checklist

After the first successful sign-in:

- [ ] Sign in as `admin` and **change the password** (the system insists on it if only files 01 + 02 were imported).
- [ ] *Settings* → check the organisation name and limits.
- [ ] *Users* → create the real staff accounts; give each person the **lowest role** that lets them do their job.
- [ ] If you imported demo data for training, **disable or reset** the demo accounts (`supervisor`, `registrar`, `registrar2`, `verifier`, `auditor`) before real use. Better: start the live system from a fresh database without `03_demo_data.sql`.
- [ ] Set `'demo_mode' => false` in `config.local.php`.
- [ ] Open the site over **HTTPS** only.

---

# 6. Going live – production hardening

| # | Action | Why |
|---|---|---|
| 1 | Use **HTTPS** everywhere | Passwords and personal data must not travel in clear text. UMS automatically marks the session cookie `Secure` when HTTPS is used. |
| 2 | Create a **dedicated database user** with rights only on `university_db` | Never run the application as MySQL `root`. |
| 3 | Set `debug` to `false`, `demo_mode` to `false` | Hides technical details and demo hints. |
| 4 | Keep `database/`, `tests/`, `tools/` and `api/config/` **unreachable from the web** | The shipped `.htaccess` files do this on Apache. On Nginx use the rules in 3.5. Even better: delete `tests/` and `tools/` from the live server. |
| 5 | Turn PHP `display_errors` **Off** in `php.ini` | Visitors must never see stack traces. |
| 6 | **Back up** the database every day (see Chapter 7) | The register is the single source of truth. |
| 7 | Keep PHP and MySQL **updated** | Security patches. |
| 8 | Review the **Audit log** regularly | Detects misuse (for example many failed sign-ins). |
| 9 | Restrict who can reach the staff application (VPN or IP allow-list) if possible | Defence in depth. |

!!! note "What this project is, and is not"
    UMS is a complete, working **school / pilot-grade system**. A national deployment would additionally need certified biometric hardware and matching (AFIS), formal security certification, legal data-protection compliance, high-availability infrastructure and an independent penetration test. These are listed as future work in the Project Report.

---

# 7. Backup and restore

**Backup** (run daily, for example from a scheduled task or cron job):

```bash
mysqldump -u university_user -p --single-transaction --routines university_db > university_db_backup_$(date +%F).sql
```

**Restore** into an empty database:

```bash
mysql -u university_user -p university_db < university_db_backup_2026-11-21.sql
```

On Windows/XAMPP use phpMyAdmin → *Export* (Quick, SQL) and *Import*. Store backups on a **different** machine or cloud drive. Photographs are stored inside the database, so one SQL backup contains everything.

---

# 8. Moving between computers

To copy a working system to another computer: (1) export the database as in Chapter 7, (2) copy the project folder (without `config.local.php`, which holds machine-specific secrets), (3) import the SQL on the new machine, (4) create a new `config.local.php`. Updating the code later never touches the database – replace the files and refresh the browser.

---

# 9. Checking that everything works

## 9.1 Installation checker
`php tools/check_install.php` verifies PHP, extensions, database connection and tables.

## 9.2 Automated test-suite
The project contains **162 automated API checks** sign-in security, role permissions, faculties, departments and courses, matric numbers, school fees, course registration rules, the unit-load limit, the results workflow (lecturer enters, head of department approves), GPA and class of degree, reports, user administration and settings. To run them on a computer that has PHP:

```bash
php tests/run_tests.php
```

This builds a temporary copy of the database, starts a temporary server, runs the tests and cleans up. It does not touch your real MySQL database. It should end with **ALL 96 TESTS PASSED**.

To run the same tests against your **real MySQL installation** (use a *demo* database only – the tests create sample records), start the site and run:

```bash
php tests/api_test.php http://localhost/ui-university-management-system
```

---

# 10. Troubleshooting

| Symptom | Likely cause | Fix |
|---|---|---|
| Blank white page or “The system could not start” | Database not set up or wrong credentials | Run `php tools/check_install.php`; re-check `config.local.php`; confirm the SQL files were imported. |
| “The database is unavailable or not set up correctly” | MySQL stopped, wrong password or missing tables | Start MySQL; verify user/password/database name; import `01_schema.sql` then `02_base_data.sql`. |
| Sign-in says “Invalid username or password” for `admin` | Wrong password, or the 5-attempt lock is active | Use `Campus@2026` (first time). Wait 15 minutes, or ask an administrator to *Unlock* the account. |
| “Your session has expired or the request was blocked” (HTTP 419) | Page was open for a very long time, or cookies are blocked | Refresh the page (F5) and sign in again. Allow cookies for the site. |
| Photos do not appear | `gd` PHP extension disabled | Enable `extension=gd` in `php.ini`, restart Apache. |
| “Use camera” does nothing | Browsers allow the camera only on `https://` or `localhost` | Use HTTPS, or use *Upload photo*. |
| Import fails with “MySQL server has gone away” / file too large | PHP upload or `max_allowed_packet` limit | In `php.ini` raise `upload_max_filesize` and `post_max_size`; in MySQL raise `max_allowed_packet` to 32M. Or import via the command line. |
| Import error “Unknown collation” on old MySQL | MySQL older than 5.7 | Upgrade to MySQL 5.7+ / MariaDB 10.3+. |
| Pages look unstyled | Folder copied to the wrong place or wrong URL | The URL must include the folder name, e.g. `/ui-university-management-system/`. |
| Pretty URLs / “404 Not Found” for the API | Wrong base folder | The API is called as `api/index.php?r=/…` – no rewrite rules are needed. |
| QR code opens the wrong address | The site was opened using a different host name than the public one | Open the site by its final public URL before printing cards. |
| Folders like `database/` are downloadable | `.htaccess` not honoured | Set `AllowOverride All`, or add the Nginx rules from 3.5. |

---

# 11. Uninstalling

Delete the project folder and drop the database (`DROP DATABASE university_db;`). Nothing else is installed on the machine.

---

# 12. New to MySQL and VS Code? Start here

This guide is written for people who already know how to install a web application. If you are a student doing this for the first time, use the companion **MySQL & VS Code Workbook (manual 07)**. It shows with screenshots-in-words how to:

- install XAMPP and VS Code and which extensions to add;
- create the database with **phpMyAdmin**, the **MySQL command line**, **MySQL Workbench** or **VS Code (SQLTools)**;
- connect the project, run the checker and the tests;
- practise 30 SQL queries on the project’s own tables;
- fix the 10 most common error messages.

For the presentation to your HOD and supervisors read the **Defence & Presentation Guide (manual 06)**.

!!! tip "Order to read the manuals"
    07 MySQL & VS Code Workbook → 02 this guide → 04 User Manual → 06 Defence Guide
