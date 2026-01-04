# College Student Email Verification System

A secure, PHP-based email verification system designed for cPanel environments.

## Features
- **Admin Dashboard**: Real-time stats, non-verified student list, and recent activity.
- **Student Management**: 
  - Bulk CSV Import (Auto-queue disabled by default for safety).
  - **Bulk Actions**: "Send to Pending" (send to those who haven't received/opened) and "Resend All".
  - **Activity Logs**: View detailed logs for each student (creation, email sent, email opened, verified).
  - Status tracking (Pending, Sent, Failed, Verified).
- **Email System**:
  - Queued Email Sending (SMTP) with PHPMailer.
  - Email Verification via unique token.
  - **Open Tracking**: Detects when students open the email.
  - **Bounce Handling**: Auto-detects bounced emails via IMAP.
- **Security**: CSRF protection, Password Hashing, Session security.

## Installation

### 1. Database Setup
1. Create a new MySQL database and user in cPanel.
2. Import `db.sql` into the database via phpMyAdmin.

### 2. File Upload
1. Upload all files to your `public_html` or a subdirectory (e.g., `public_html/verifier`).
2. Ensure the `cron/` folder is not publicly accessible if possible, or rely on the `.htaccess` protection.

### 3. Configuration
1. Rename `config.ini.example` to `config.ini` (if not using Environment variables).
2. Edit `config.ini` or `.env` and enter your database credentials and site URL.
   ```ini
   [database]
   host = localhost
   dbname = your_db_name
   username = your_db_user
   password = your_db_pass

   [app]
   url = https://yourdomain.com/verifier
   ```

### 4. Dependencies (Composer)
This project uses PHPMailer. You must install dependencies.
- **Option A (SSH/Terminal):** Run `composer install` in the project root.
- **Option B (No SSH):** Upload the `vendor/` folder from a local machine where you ran `composer install`.

### 5. Cron Job Setup
To process the email queue and handle bounces, set up cron jobs in cPanel.

**Email Worker (Sends emails):**
- **Command:** `/usr/local/bin/php /home/username/public_html/verifier/cron/worker.php`
- **Frequency:** Every minute (`* * * * *`).

**Bounce Handler (Checks for failed deliveries):**
- **Command:** `/usr/local/bin/php /home/username/public_html/verifier/cron/bounce_handler.php`
- **Frequency:** Every 5 or 10 minutes (`*/10 * * * *`).

*Note: Adjust the path to PHP and the file path according to your hosting environment.*

### 6. Admin Login
- URL: `https://yourdomain.com/verifier/admin/login.php`
- Default Credentials:
  - Username: `admin`
  - Password: `admin123`
- **Important:** Change your password immediately in Settings.

## Usage
1. **Configure SMTP**: Go to **Settings** and enter your SMTP details.
2. **Import Students**: Go to **Students**, click **Import CSV**.
   - *Note:* Importing does NOT automatically send emails.
3. **Send Emails**: 
   - Use **"Send to Pending"** to queue emails for new students.
   - Use **"Resend All"** to mass-email everyone.
4. **Monitor**: Check the Dashboard for progress, verified counts, and errors.
5. **Debug**: Click the document icon next to any student to view their specific activity logs.

## CSV Format
No header required.
```csv
John Doe,john@example.com
Jane Smith,jane@university.edu
```
