# Job Portal — Core PHP + MySQL

A full-featured job portal built with **plain PHP (PDO)** and **MySQL** — no framework — so every line is easy to explain in an interview.

## Features

- **Three roles**: Candidate, Employer, Admin — each with their own dashboard
- **Auth**: registration, login, logout, bcrypt password hashing, session-based access control, CSRF protection on every form
- **Candidates**: build a profile, upload a resume, browse/search/filter jobs, apply, track application status
- **Employers**: post jobs (go live only after admin approval), edit/delete listings, view applicants, update application status (Applied → Shortlisted → Rejected/Hired)
- **Admin**: approve/reject job postings, block/unblock/delete users, dashboard with site-wide stats
- **Search & pagination** on the public job listing page
- **Secure file uploads** for resumes (MIME-type check, size limit, randomized filenames, `.htaccess` blocking script execution in the uploads folder)

## Tech Stack

- PHP 8+ (no framework — pure procedural + PDO)
- MySQL / MariaDB
- Vanilla HTML/CSS (no JS framework)

## Setup Instructions

1. **Create the database**
   ```bash
   mysql -u root -p < database.sql
   ```
   This creates the `job_portal` database, all tables, and a default admin account.

2. **Configure DB credentials**
   Edit `config/db.php` and set your MySQL username/password if different from the defaults (`root` / empty password).

3. **Set the upload folder permissions**
   ```bash
   chmod -R 755 uploads/
   ```

4. **Run with PHP's built-in server** (for local testing)
   ```bash
   php -S localhost:8000
   ```
   Then visit `http://localhost:8000`

   Or deploy to any Apache/Nginx server with PHP 8+ and mod_rewrite (point the document root at this folder).

5. **Log in as admin**
   - Email: `admin@jobportal.com`
   - Password: `Admin@123`

   Change this password immediately in a real deployment.

## Folder Structure

```
job-portal/
├── config/db.php          # PDO database connection
├── includes/
│   ├── functions.php      # auth, sanitization, CSRF, file upload helpers
│   ├── header.php
│   └── footer.php
├── candidate/              # candidate-only pages (role-guarded)
├── employer/                # employer-only pages
├── admin/                  # admin-only pages
├── uploads/resumes/        # uploaded resume files
├── assets/css/style.css
├── database.sql
├── index.php               # public job listings (search + filter + pagination)
├── register.php / login.php / logout.php
```