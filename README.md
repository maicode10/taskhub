# TaskHub – Centralized Task Management System

A task management system for MEDJ Print Shop (1 owner, 4 staff).
Built with PHP (Laravel) and MySQL for IT311 Information Assurance and Security, Section IT3R2.

## Requirements
- PHP 8.4 or newer (the locked packages need it)
- Composer
- MySQL (for example from XAMPP) and phpMyAdmin
- Git

## Installation
1. Download the project: `git clone https://github.com/maicode10/taskhub.git`
2. Start **MySQL** (for example in the XAMPP Control Panel).
3. Open phpMyAdmin (http://localhost/phpmyadmin) and create an empty database named `taskhub`.
4. Open a terminal in the project folder and run:

       composer install
       copy .env.example .env
       php artisan key:generate

5. Open `.env` and set these lines (use `DB_PORT=3307` if that is your MySQL port):

       APP_DEBUG=false
       APP_TIMEZONE=Asia/Manila
       SESSION_LIFETIME=15
       DB_CONNECTION=mysql
       DB_HOST=127.0.0.1
       DB_PORT=3306
       DB_DATABASE=taskhub
       DB_USERNAME=root
       DB_PASSWORD=
       MYSQL_BIN_PATH=C:/xampp/mysql/bin

6. Create the tables and the test accounts:

       php artisan migrate:fresh --seed

7. Start the system and open http://127.0.0.1:8000

       php artisan serve

## Test accounts (fake data only)
| Role  | Email               | Password  |
|-------|---------------------|-----------|
| Admin | admin@taskhub.test  | Admin@123 |
| Staff | mai@taskhub.test    | Staff@123 |
| Staff | juve@taskhub.test   | Staff@123 |
| Staff | eric@taskhub.test   | Staff@123 |
| Staff | dani@taskhub.test   | Staff@123 |

## Security features
- Login with bcrypt password hashing, password rules, and lockout after 5 wrong tries (15 minutes)
- Session timeout after 15 minutes of no activity
- Admin and Staff roles with page restrictions (403 for staff on admin pages)
- Audit log and intrusion alert (admin only)
- Input validation and SQL injection protection (Eloquent, prepared statements)
- AES encryption of task remarks and staff status notes
- Backup and restore (admin only)
- CSRF tokens on every form, friendly error pages

## Backup and restore
Log in as Admin, open **Backup and Restore** on the dashboard.
- **Create Backup Now** saves a `.sql` file in `storage/app/private/backups`.
- **Download** saves a copy you can keep on a flash drive.
- **Restore** brings back an old copy. The system first saves the current data, then replaces it.

**Important:** task remarks are encrypted with the key in `.env` (`APP_KEY`). Keep a safe copy of `.env`.
Without the same key, restored remarks cannot be read.

## Notes
- Do not commit `.env` or backup files, they contain private data.
