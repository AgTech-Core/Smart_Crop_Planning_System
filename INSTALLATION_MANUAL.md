# Smart Crop Planning System — Installation Manual

**System Name:** Smart Crop Planning System (SmartCrop)
**Version:** 1.0
**Platform:** PHP / MySQL Web Application
**Last Updated:** May 2026

---

## Table of Contents

1. [System Overview](#1-system-overview)
2. [Prerequisites](#2-prerequisites)
3. [Installation Steps](#3-installation-steps)
   - 3.1 Install XAMPP
   - 3.2 Deploy Project Files
   - 3.3 Install PHP Dependencies (Composer)
   - 3.4 Create the Database
   - 3.5 Import the SQL Schema
   - 3.6 Configure the Application
   - 3.7 Verify PHP Extensions
4. [First-Time Setup](#4-first-time-setup)
   - 4.1 Create an Admin Account
   - 4.2 Populate Crop Data
   - 4.3 Register a Farmer Account
5. [Accessing the System](#5-accessing-the-system)
6. [Directory Structure Reference](#6-directory-structure-reference)
7. [Database Schema Reference](#7-database-schema-reference)
8. [External Services Configuration](#8-external-services-configuration)
   - 8.1 Google reCAPTCHA
   - 8.2 SMTP Email (Gmail)
   - 8.3 Open-Meteo Weather API
9. [Troubleshooting](#9-troubleshooting)
10. [Deployment to Live Hosting](#10-deployment-to-live-hosting)

---

## 1. System Overview

The **Smart Crop Planning System** is a web-based agricultural decision-support tool designed for Filipino farmers. It provides:

- **Personalized crop recommendations** based on soil type, water source, weather conditions, and planting season
- **Real-time weather data** via the Open-Meteo API
- **Market price tracking** for local crops
- **Planting calendar** with best/possible month indicators
- **Farmer report generation** (printable PDF-style reports)
- **Admin dashboard** for managing crops, prices, calendars, and farmers
- **Email-based password reset** via SMTP (Gmail)
- **Excel import** for bulk crop data (via PhpSpreadsheet)
- **Google reCAPTCHA v2** on all login/registration forms

**Technology Stack:**

| Component       | Technology                          |
|-----------------|-------------------------------------|
| Backend         | PHP 8.1+ (procedural)              |
| Database        | MySQL / MariaDB 10.4+              |
| Web Server      | Apache (via XAMPP)                  |
| Frontend        | HTML5, CSS3, Vanilla JavaScript     |
| Email           | PHPMailer 7.x (SMTP/Gmail)         |
| Excel Parsing   | PhpSpreadsheet 5.7                  |
| Weather API     | Open-Meteo (free, no key required)  |
| CAPTCHA         | Google reCAPTCHA v2                 |
| Fonts           | Google Fonts (DM Sans, DM Serif Display, Outfit, Inter, Poppins) |

---

## 2. Prerequisites

Before installing, ensure your machine has the following software:

### Required Software

| Software     | Minimum Version | Download Link                          |
|--------------|-----------------|----------------------------------------|
| **XAMPP**    | 8.2.x           | https://www.apachefriends.org/download.html |
| **Composer** | 2.x             | https://getcomposer.org/download/      |
| **Web Browser** | Any modern browser | Chrome, Firefox, or Edge recommended |

### Required PHP Extensions

The following PHP extensions must be enabled in your `php.ini` file. XAMPP enables most of these by default:

| Extension      | Purpose                                    |
|----------------|--------------------------------------------|
| `mysqli`       | MySQL database connectivity                |
| `mbstring`     | Multi-byte string handling                 |
| `gd`           | Image processing (PhpSpreadsheet)          |
| `zip`          | ZIP archive support (PhpSpreadsheet)       |
| `zlib`         | Compression (PhpSpreadsheet)               |
| `xml`          | XML parsing (PhpSpreadsheet)               |
| `xmlreader`    | XML reading (PhpSpreadsheet)               |
| `xmlwriter`    | XML writing (PhpSpreadsheet)               |
| `simplexml`    | Simple XML parsing                         |
| `dom`          | DOM document handling                      |
| `fileinfo`     | File type detection                        |
| `iconv`        | Character encoding conversion              |
| `ctype`        | Character type checking                    |
| `filter`       | Data filtering/validation                  |
| `openssl`      | Secure SMTP email connections              |

> [!IMPORTANT]
> If any extension is missing, open `C:\xampp\php\php.ini`, search for the extension name (e.g., `;extension=gd`), and remove the semicolon (`;`) to enable it. Then restart Apache.

---

## 3. Installation Steps

### 3.1 — Install XAMPP

1. Download XAMPP from https://www.apachefriends.org/download.html
2. Run the installer and follow the on-screen prompts
3. **Install to the default directory:** `C:\xampp`
4. When installation completes, open the **XAMPP Control Panel**
5. **Start** the following services:
   - ✅ **Apache** — Click "Start" (should show green)
   - ✅ **MySQL** — Click "Start" (should show green)

> [!TIP]
> If Apache fails to start on port 80, another service (e.g., Skype, IIS) may be using the port. Either stop the conflicting service or change Apache's port in `C:\xampp\apache\conf\httpd.conf` by editing `Listen 80` to `Listen 8080`.

---

### 3.2 — Deploy Project Files

1. Locate the project folder: `Smart_Crop_Planning_System`
2. **Copy the entire folder** into the XAMPP web root directory:

```
C:\xampp\htdocs\Smart_Crop_Planning_System
```

3. Verify the folder structure looks like this:

```
C:\xampp\htdocs\Smart_Crop_Planning_System\
├── admin\
├── api\
├── assets\
│   ├── css\
│   ├── images\
│   └── js\
├── database\
│   └── smartcrop_db.sql
├── farmer\
├── includes\
├── loginForm\
├── vendor\
├── composer.json
├── composer.lock
├── config.php
└── index.php
```

> [!NOTE]
> If the `vendor` folder is already included in the project, you may skip Step 3.3 (Composer install). However, running Composer ensures all dependencies are correctly resolved.

---

### 3.3 — Install PHP Dependencies (Composer)

The system uses two PHP libraries managed by Composer:

| Library                     | Version | Purpose                          |
|-----------------------------|---------|----------------------------------|
| `phpmailer/phpmailer`       | ^7.0    | SMTP email for password resets   |
| `phpoffice/phpspreadsheet`  | ^5.7    | Excel file import for crop data  |

**Steps:**

1. **Install Composer** (if not already installed):
   - Download from https://getcomposer.org/download/
   - Run the installer — it will auto-detect your PHP installation at `C:\xampp\php\php.exe`

2. **Open a terminal** (Command Prompt or PowerShell)

3. **Navigate to the project directory:**

```powershell
cd C:\xampp\htdocs\Smart_Crop_Planning_System
```

4. **Run Composer install:**

```powershell
composer install
```

This reads `composer.json` and `composer.lock`, then downloads all dependencies into the `vendor/` folder.

5. **Verify** the `vendor/autoload.php` file exists:

```
C:\xampp\htdocs\Smart_Crop_Planning_System\vendor\autoload.php
```

> [!WARNING]
> If `composer install` fails with extension errors, ensure the required PHP extensions are enabled (see Section 2). You may need to edit `C:\xampp\php\php.ini` and restart Apache.

---

### 3.4 — Create the Database

1. Open your web browser and go to **phpMyAdmin**:

```
http://localhost/phpmyadmin
```

2. Click the **"Databases"** tab at the top
3. In the **"Create database"** field, enter:

```
smartcrop_db
```

4. Set the collation to: **`utf8mb4_general_ci`**
5. Click **"Create"**

---

### 3.5 — Import the SQL Schema

1. In phpMyAdmin, select the **`smartcrop_db`** database from the left sidebar
2. Click the **"Import"** tab
3. Click **"Choose File"** and select:

```
C:\xampp\htdocs\Smart_Crop_Planning_System\database\smartcrop_db.sql
```

4. Leave all default settings and click **"Go"**
5. You should see a success message. The following **9 tables** will be created:

| Table                      | Description                                   |
|----------------------------|-----------------------------------------------|
| `admins`                   | Admin user accounts                           |
| `users`                    | Farmer user accounts and farm profiles        |
| `crops`                    | Crop catalog (name, season, temp range, etc.) |
| `crop_soil_requirements`   | Which soil types each crop supports           |
| `crop_water_requirements`  | Which water sources each crop supports        |
| `crop_planting_months`     | Best/possible planting months per crop        |
| `crop_history`             | Log of recommendations generated per farmer   |
| `soil_types`               | Lookup table (6 soil types pre-loaded)        |
| `water_sources`            | Lookup table (6 water sources pre-loaded)     |

> [!NOTE]
> The `soil_types` and `water_sources` tables come **pre-populated** with the following data:
>
> **Soil Types:** clay, sandy, loamy, silty, peaty, chalky
>
> **Water Sources:** irrigation, rainfed, well, river, reservoir, canal

---

### 3.6 — Configure the Application

Open the configuration file in a text editor:

```
C:\xampp\htdocs\Smart_Crop_Planning_System\config.php
```

Review and update the following settings:

```php
<?php
// ── Database Settings ──
define('DB_HOST', 'localhost');       // Keep as-is for local XAMPP
define('DB_NAME', 'smartcrop_db');    // Must match the database you created
define('DB_USER', 'root');           // Default XAMPP MySQL user
define('DB_PASS', '');               // Default XAMPP has no password

// ── System Settings ──
define('SYSTEM_NAME', 'SmartCrop');
define('BASE_URL', 'http://localhost/Smart_Crop_Planning_System');

// ── Email Settings (SMTP) ──
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USER', 'your_email@gmail.com');       // ← Change this
define('SMTP_PASS', 'your_app_password_here');      // ← Change this
define('SMTP_PORT', 587);
define('SMTP_FROM', 'your_email@gmail.com');        // ← Change this
define('SMTP_FROM_NAME', 'Smart Crop Planning System');
?>
```

> [!IMPORTANT]
> **For the SMTP email to work**, you must use a Gmail **App Password**, not your regular Gmail password. See Section 8.2 for instructions on generating an App Password.

> [!TIP]
> For local development/testing, the password reset feature will not work without valid SMTP credentials. All other system features will function normally without email configuration.

---

### 3.7 — Verify PHP Extensions

1. Open your browser and navigate to:

```
http://localhost/Smart_Crop_Planning_System/info.php
```

2. This displays the full PHP configuration page
3. Use **Ctrl+F** to search for each required extension: `mysqli`, `gd`, `mbstring`, `zip`, `openssl`
4. If any extension is missing:
   - Open `C:\xampp\php\php.ini`
   - Find the line with the extension name (e.g., `;extension=gd`)
   - Remove the leading semicolon `;`
   - Save the file
   - **Restart Apache** from the XAMPP Control Panel

---

## 4. First-Time Setup

### 4.1 — Create an Admin Account

1. Open your browser and navigate to:

```
http://localhost/Smart_Crop_Planning_System/admin/adminRegister.php
```

2. Fill in the registration form:
   - **Admin Name** — Your admin username (3–30 characters)
   - **Email** — A valid email address
   - **Password** — Minimum 8 characters, must contain at least one letter and one number

3. Click **"Register"**
4. You will be redirected to the Admin Login page

> [!NOTE]
> The admin portal is completely separate from the farmer portal. Admin accounts are stored in the `admins` table, while farmer accounts are stored in the `users` table.

---

### 4.2 — Populate Crop Data

After logging in as Admin, you need to add crops to the system:

1. Navigate to **Manage Crops** from the admin sidebar
2. Add crops one by one using the form, or **import via Excel**:
   - Click the Excel import button
   - Upload an `.xlsx` file with crop data

For each crop, you will define:
- **Crop Name** (e.g., Rice, Yellow Corn)
- **Season** — `wet`, `dry`, or `both`
- **Temperature Range** — Ideal min/max temperature in °C
- **Rain Tolerant** — Yes/No
- **Soil Types** — Which soils the crop supports
- **Water Sources** — Which water sources the crop supports
- **Price per KG** — Current market price
- **Planting Notes** — Optional growing tips

3. Navigate to **Manage Calendar** to set planting months (best/possible) for each crop
4. Navigate to **Manage Prices** to update market prices

> [!TIP]
> The recommendation engine requires at least one crop with matching soil, water, and planting month data to produce results. Populate all three data points for each crop.

---

### 4.3 — Register a Farmer Account

1. Navigate to:

```
http://localhost/Smart_Crop_Planning_System/loginForm/register.php
```

2. Fill in the registration form with a username, email, and password
3. Complete the reCAPTCHA challenge
4. After registration, log in at:

```
http://localhost/Smart_Crop_Planning_System/loginForm/login.php
```

5. **Complete your Farmer Profile** by clicking your avatar in the top-right corner:
   - Location (municipality in Bukidnon)
   - Land area (hectares)
   - Soil type
   - Water source
   - Current/past/failed crops
   - Budget range
   - Farming experience

> [!IMPORTANT]
> The crop recommendation engine **requires** a completed farmer profile (at minimum: soil type and water source) to generate results. Without these, the dashboard will show a prompt to complete the profile.

---

## 5. Accessing the System

Once installation is complete, access the system at these URLs:

| Page                  | URL                                                                  |
|-----------------------|----------------------------------------------------------------------|
| **Landing Page**      | `http://localhost/Smart_Crop_Planning_System/`                       |
| **Farmer Login**      | `http://localhost/Smart_Crop_Planning_System/loginForm/login.php`    |
| **Farmer Register**   | `http://localhost/Smart_Crop_Planning_System/loginForm/register.php` |
| **Farmer Dashboard**  | `http://localhost/Smart_Crop_Planning_System/farmer/dashboard.php`   |
| **Admin Login**       | `http://localhost/Smart_Crop_Planning_System/admin/adminLogin.php`   |
| **Admin Register**    | `http://localhost/Smart_Crop_Planning_System/admin/adminRegister.php`|
| **Admin Dashboard**   | `http://localhost/Smart_Crop_Planning_System/admin/dashboard.php`    |

### Farmer Portal Features

| Feature               | URL Path                      |
|-----------------------|-------------------------------|
| Dashboard             | `/farmer/dashboard.php`       |
| Crop Recommendations  | `/farmer/recommendations.php` |
| Planting Calendar     | `/farmer/planting_calendar.php` |
| Market Prices         | `/farmer/market_prices.php`   |
| Farm Profile          | `/farmer/profile.php`         |
| Generate Report       | `/farmer/report.php`          |

### Admin Portal Features

| Feature               | URL Path                       |
|-----------------------|--------------------------------|
| Dashboard             | `/admin/dashboard.php`         |
| Manage Crops          | `/admin/manage_crops.php`      |
| Manage Calendar       | `/admin/manage_calendar.php`   |
| Manage Prices         | `/admin/manage_prices.php`     |
| Manage Farmers        | `/admin/manage_farmers.php`    |

---

## 6. Directory Structure Reference

```
Smart_Crop_Planning_System/
│
├── admin/                          # Admin portal pages
│   ├── adminLogin.php              # Admin login (separate from farmer)
│   ├── adminLogout.php             # Admin session termination
│   ├── adminRegister.php           # Admin account registration
│   ├── dashboard.php               # Admin dashboard overview
│   ├── manage_crops.php            # CRUD for crops + Excel import
│   ├── manage_calendar.php         # Planting month management
│   ├── manage_prices.php           # Market price management
│   ├── manage_farmers.php          # View/search farmer accounts
│   ├── farmers_print.php           # Print all farmers report
│   └── farmer_print_individual.php # Print individual farmer report
│
├── api/                            # Internal API endpoints
│   ├── get_weather.php             # Open-Meteo weather fetcher
│   └── crop_recommend.php          # Crop recommendation API
│
├── assets/                         # Static frontend assets
│   ├── css/
│   │   ├── style.css               # Global/shared styles
│   │   ├── admin.css               # Admin panel styles
│   │   ├── farmer.css              # Farmer panel styles
│   │   └── indexStyle.css          # Landing page styles
│   ├── images/                     # Crop images and UI assets
│   │   ├── rice.png, corn_yellow.png, etc.
│   │   ├── farm.png                # Login/hero background
│   │   └── indexbg.png             # Landing page background
│   └── js/
│       ├── main.js                 # Landing page scripts
│       └── dashboard.js            # Dashboard interactivity
│
├── database/
│   └── smartcrop_db.sql            # Full database schema + seed data
│
├── farmer/                         # Farmer portal pages
│   ├── dashboard.php               # Farmer dashboard (weather + recs)
│   ├── recommendations.php         # Detailed crop recommendations
│   ├── planting_calendar.php       # Visual planting calendar
│   ├── market_prices.php           # Current market prices
│   ├── profile.php                 # Farmer profile editor
│   └── report.php                  # Printable farm report
│
├── includes/                       # Shared PHP components
│   ├── header.php                  # HTML head, topbar, sidebar loader
│   ├── footer.php                  # Footer and closing tags
│   ├── db_connect.php              # MySQLi database connection
│   ├── adminSideBar.php            # Admin navigation sidebar
│   ├── farmerSideBar.php           # Farmer navigation sidebar
│   ├── farmer_profile_modal.php    # Profile popup modal
│   ├── recommendation_logic.php    # Core recommendation engine
│   ├── validate.php                # Input sanitization/validation
│   └── excel_helper.php            # Excel file parser
│
├── loginForm/                      # Authentication pages
│   ├── login.php                   # Farmer login
│   ├── register.php                # Farmer registration
│   ├── logout.php                  # Session termination
│   ├── forgotPassword.php          # Password reset request
│   ├── verifyCode.php              # 6-digit code verification
│   └── resetPassword.php           # New password form
│
├── vendor/                         # Composer dependencies (auto-generated)
├── composer.json                   # Dependency manifest
├── composer.lock                   # Locked dependency versions
├── config.php                      # Application configuration
├── index.php                       # Landing page
└── info.php                        # PHP info (for debugging)
```

---

## 7. Database Schema Reference

### Entity Relationship Diagram

```mermaid
erDiagram
    admins {
        int admin_id PK
        varchar admin_name
        varchar email UK
        varchar password
        timestamp created_at
        varchar reset_code
    }

    users {
        int user_id PK
        varchar user_name
        varchar email UK
        varchar password
        varchar location
        decimal land_area_hectares
        varchar soil_type
        varchar water_source
        varchar current_crops
        varchar past_crops
        varchar failed_crops
        enum budget_range
        int farming_experience_years
        enum priority
    }

    crops {
        int crop_id PK
        varchar crop_name
        enum season
        text description
        decimal ideal_temp_min
        decimal ideal_temp_max
        tinyint rain_tolerant
        varchar image
        decimal price_per_kg
        text planting_notes
    }

    crop_soil_requirements {
        int crop_id FK
        varchar soil_type
    }

    crop_water_requirements {
        int crop_id FK
        varchar water_source
    }

    crop_planting_months {
        int id PK
        int crop_id FK
        tinyint month_at
        enum month_type
    }

    crop_history {
        int history_id PK
        int farmer_id FK
        int crop_id FK
        timestamp date_generated
        varchar match_soil
        varchar match_water
        enum match_weather
        varchar match_season
    }

    soil_types {
        int id PK
        varchar type_name UK
    }

    water_sources {
        int id PK
        varchar source_name UK
    }

    crops ||--o{ crop_soil_requirements : "has"
    crops ||--o{ crop_water_requirements : "has"
    crops ||--o{ crop_planting_months : "has"
    crops ||--o{ crop_history : "recommended in"
    users ||--o{ crop_history : "receives"
```

---

## 8. External Services Configuration

### 8.1 — Google reCAPTCHA v2

The system uses **Google reCAPTCHA v2** ("I'm not a robot") on all login and registration forms.

**For localhost (development):**
The system automatically uses Google's official test keys — no configuration needed. CAPTCHAs will always pass.

**For live/production deployment:**
1. Go to https://www.google.com/recaptcha/admin
2. Register a new site:
   - **Label:** SmartCrop
   - **Type:** reCAPTCHA v2 → "I'm not a robot"
   - **Domains:** your-domain.com
3. Copy your **Site Key** and **Secret Key**
4. Update these files with your keys:
   - `loginForm/login.php` (lines 68–70 and 23–26)
   - `loginForm/register.php`
   - `admin/adminLogin.php` (lines 67–70 and 24–26)
   - `admin/adminRegister.php`

### 8.2 — SMTP Email (Gmail App Password)

The password reset feature uses Gmail SMTP via PHPMailer.

**To generate a Gmail App Password:**

1. Go to https://myaccount.google.com/security
2. Enable **2-Step Verification** if not already enabled
3. Go to https://myaccount.google.com/apppasswords
4. Select **"Mail"** and **"Windows Computer"**
5. Click **"Generate"**
6. Copy the 16-character app password (e.g., `abcd efgh ijkl mnop`)
7. Update `config.php`:

```php
define('SMTP_USER', 'your_email@gmail.com');
define('SMTP_PASS', 'abcdefghijklmnop');  // No spaces
define('SMTP_FROM', 'your_email@gmail.com');
```

### 8.3 — Open-Meteo Weather API

The system uses the **Open-Meteo API** for real-time weather data. This API is:
- ✅ **Free** for non-commercial use
- ✅ **No API key required**
- ✅ **No registration needed**

The weather API is configured in `config.php`:
```php
define('WEATHER_API_URL', 'https://api.open-meteo.com/v1/forecast');
```

The system also uses the **Open-Meteo Geocoding API** to convert location names (e.g., "Malaybalay") to latitude/longitude coordinates. The default fallback coordinates are set to **Malaybalay, Bukidnon** (lat: 8.1575, lon: 125.1282).

> [!NOTE]
> The weather API requires an active **internet connection**. If the API is unreachable, the system gracefully falls back to a "no data" state — all other features continue to work.

---

## 9. Troubleshooting

### Apache won't start

| Cause | Solution |
|-------|----------|
| Port 80 is in use | Stop Skype/IIS, or change port to 8080 in `httpd.conf` |
| Missing `vcredist` | Install Visual C++ Redistributable from Microsoft |

### MySQL won't start

| Cause | Solution |
|-------|----------|
| Port 3306 in use | Stop other MySQL services or change port |
| Corrupted data | Delete `C:\xampp\mysql\data\aria_log*` files, restart |

### Blank page / No output

| Cause | Solution |
|-------|----------|
| PHP errors hidden | Add `error_reporting(E_ALL); ini_set('display_errors', 1);` to the top of the page |
| Missing `vendor/` | Run `composer install` in the project directory |
| Wrong DB credentials | Verify `config.php` has correct `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` |

### "No crops recommended"

| Cause | Solution |
|-------|----------|
| Empty crops table | Admin must add crops via Manage Crops |
| No planting months set | Admin must set months via Manage Calendar |
| Profile incomplete | Farmer must set soil type and water source in their profile |
| No soil/water match | Ensure crops have soil and water requirements that match the farmer's profile |

### reCAPTCHA not showing

| Cause | Solution |
|-------|----------|
| No internet | reCAPTCHA requires internet access |
| Wrong keys | Ensure site key matches domain (test keys for localhost, live keys for production) |

### Password reset email not sending

| Cause | Solution |
|-------|----------|
| Wrong SMTP password | Use a Gmail App Password, not your regular password |
| 2FA not enabled | Gmail requires 2-Step Verification for App Passwords |
| Firewall blocking | Ensure port 587 (TLS) is not blocked |
| `openssl` extension disabled | Enable `extension=openssl` in `php.ini` |

---

## 10. Deployment to Live Hosting

When deploying to a live web hosting environment:

### Pre-Deployment Checklist

- [ ] Update `config.php`:
  - Set `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` to match your hosting provider's MySQL credentials
  - Update `BASE_URL` to your live domain (e.g., `https://yourdomain.com`)
  - Set valid SMTP credentials
- [ ] Update reCAPTCHA keys in all login/register files to **live keys** (not test keys)
- [ ] Delete development files:
  - `info.php` (exposes server configuration)
  - `bypass_admin.php` (security risk — bypasses authentication)
  - `vendor_backup/` folder (unnecessary duplicate)
- [ ] Ensure the hosting provider supports PHP 8.1+ and all required extensions
- [ ] Import `smartcrop_db.sql` via the hosting provider's phpMyAdmin
- [ ] Upload all project files via FTP or the hosting file manager
- [ ] Run `composer install` on the server, or upload the `vendor/` folder directly
- [ ] Test all features on the live URL

> [!CAUTION]
> **Security:** Always delete `bypass_admin.php` and `info.php` before going live. The bypass file allows unauthenticated admin access, and `info.php` exposes sensitive server details.

---

*This manual was prepared for the Smart Crop Planning System by AgTech Core.*
