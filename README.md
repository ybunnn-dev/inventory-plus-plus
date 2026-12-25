# Inventory Plus Plus

A Laravel application development setup guide for Windows 11 using XAMPP, Composer, Node.js, NPM, and Git.

## 1. Prerequisites

Install the following tools before setting up the project:

| Tool | Purpose |
|---|---|
| Git | Clone the repository |
| XAMPP | PHP and MySQL |
| Composer | PHP dependency management |
| Node.js (LTS) | JavaScript runtime |
| NPM | Frontend dependency management |
| VS Code | Code editor |

### PHP Requirements

Use a PHP version supported by the project's Composer dependencies.

For the current `composer.lock`, PHP 8.4 is recommended.

Check your PHP version:

```powershell
php -v
```

Check Composer:

```powershell
composer -V
```

Check Node.js and NPM:

```powershell
node -v
npm -v
```

## 2. Configure PHP Extensions

Open your XAMPP PHP configuration:

```text
C:\xampp\php\php.ini
```

Make sure these extensions are enabled:

```ini
extension=curl
extension=fileinfo
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=zip
```

Remove the semicolon (`;`) if an extension is commented out.

Save the file.

Verify ZIP is enabled:

```powershell
php -m | findstr zip
```

Expected output:

```text
zip
```

## 3. Clone the Repository

Open PowerShell or the VS Code terminal.

Navigate to your development directory:

```powershell
cd C:\Users\User\Projects
```

Clone the repository:

```powershell
git clone YOUR_REPOSITORY_URL
```

Enter the project directory:

```powershell
cd inventory-plus-plus
```

## 4. Install PHP Dependencies

Install the packages specified in `composer.lock`:

```powershell
composer install
```

**Important:** Use `composer install`, not `composer update`, to preserve the project's locked dependency versions.

## 5. Configure Environment Variables

Create your local environment file:

```powershell
Copy-Item .env.example .env
```

Open `.env` and configure:

```env
APP_NAME="Inventory Plus Plus"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventory_plus_plus
DB_USERNAME=root
DB_PASSWORD=
```

Adjust the database credentials according to your local XAMPP configuration.

## 6. Generate Application Key

Run:

```powershell
php artisan key:generate
```

This generates the application's encryption key in your local `.env` file.

## 7. Create the MySQL Database

1. Open XAMPP Control Panel.
2. Start Apache (if you need phpMyAdmin).
3. Start MySQL.
4. Open phpMyAdmin:

   http://localhost/phpmyadmin

5. Click **New**.
6. Create a database named:

```text
inventory_plus_plus
```

Make sure the database name matches `DB_DATABASE` in your `.env`.

## 8. Install Frontend Dependencies

Install the Node.js packages:

```powershell
npm install
```

Build the frontend assets:

```powershell
npm run build
```

For frontend development, you can use `npm run dev` later.

## 9. Run Database Migrations

Run Laravel migrations:

```powershell
php artisan migrate
```

If everything is configured correctly, Laravel will create the required database tables.

To check migration status:

```powershell
php artisan migrate:status
```

## Setup Complete!

Your local Laravel project should now have:

- PHP dependencies installed.
- Environment variables configured.
- Application key generated.
- MySQL database connected.
- Frontend dependencies installed.
- Database migrations executed.

## Troubleshooting

### Composer cannot find vendor/autoload.php

Run:

```powershell
composer install
```

### ZIP extension is missing

Enable this in `C:\xampp\php\php.ini`:

```ini
extension=zip
```

Restart your terminal and try again.

### PHP version incompatibility

Check:

```powershell
php -v
```

Use a PHP version compatible with the project's `composer.lock`.

### Database connection error

Check that:

- XAMPP MySQL is running.
- Database name matches `.env`.
- Database username and password are correct.
- MySQL port is correct.

### NPM command is blocked in PowerShell

If PowerShell reports that `npm.ps1` cannot be loaded, run:

```powershell
npm.cmd install
```

Or configure your PowerShell execution policy appropriately.

---

**Note:** Never commit your `.env` file, `vendor/` directory, or `node_modules/` directory to GitHub. Keep your local credentials and configuration private.