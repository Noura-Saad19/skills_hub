# Skills Hub

An online skill-assessment website built with Laravel. Students sign up, verify their email, browse categories and skills, and take timed multiple-choice exams. Admins manage the content from a dashboard.

## Demo video

https://drive.google.com/file/d/1Cj_cCgU1vFqDF60GmRIs34TD4uds0Pjr/view?usp=sharing

## Features

**Students**
- Register, log in, "remember me", forgot/reset password (Laravel Fortify)
- Email verification is required before taking exams
- Browse categories, then skills, then exams (name, description, difficulty, number of questions, duration)
- Take an exam once; the score is shown after submitting
- Profile page with submitted exams, scores and time taken
- Contact form to message the admins
- English and Arabic content (language switch)

**Admins and super admins** (under `/dashboard`)
- Manage categories, skills and exams: add, edit, delete, and toggle active/inactive
- Add and edit exam questions
- See students, their scores, and re-open or close an exam for a student
- Read contact messages and reply by email
- Super admin only: create admins, promote admin to super admin, demote, delete

There is also a small JSON API (`routes/api.php`) with Sanctum token auth: categories, skills, exams, register, and exam start/submit.

## Tech stack

- PHP `^7.3 | ^8.0`, Laravel `^8.75`, Laravel Fortify, Laravel Sanctum
- MySQL
- Blade views, Laravel Mix (webpack)
- Mailtrap (or any SMTP) for verification and reset emails

## Requirements

- PHP 7.3+ or 8.x with the usual Laravel extensions
- Composer
- MySQL (or MariaDB)
- Node.js and npm (to compile assets)

## Setup

The Laravel app is in the `skill_hub` folder.

```bash
git clone https://github.com/Noura-Saad19/skills_hub.git
cd skills_hub/skill_hub
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database (for example `skillshub`), then edit `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skillshub
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_FROM_ADDRESS=hello@skillshub.test
```

Verification and reset emails are sent through the mail settings, so a free Mailtrap inbox is the easiest way to read them locally. The demo accounts below are already verified, so you can log in without email.

## Database and demo data

```bash
php artisan migrate --seed
```

To reset everything: `php artisan migrate:fresh --seed`.

The seeders create:
- The roles `superadmin`, `admin`, `student`
- Site contact settings
- 5 categories, each with 8 skills, each with 2 exams of 15 questions. This is random Faker text, so it is only useful for trying the pages.
- One super admin (below)
- If `DemoSeeder` is registered: a verified admin, a verified student, and a small real exam, "PHP Basics" (5 questions)

An alternative is importing the included dump `skillshub.sql` (phpMyAdmin export, September 2022) into an empty database instead of migrating.

### Demo logins

| Role | Email | Password |
|---|---|---|
| Super admin | mourad@admin.com | 123456789 |
| Admin | admin@demo.com | password |
| Student | student@demo.com | password |

Change these before putting the app anywhere public.

## Run

```bash
npm run dev
php artisan serve
```

Open http://127.0.0.1:8000. The admin dashboard is at http://127.0.0.1:8000/dashboard.

## Main pages

| URL | Who | Page |
|---|---|---|
| `/` | everyone | Home |
| `/categories/show/{id}` | everyone | Skills in a category |
| `/skills/show/{id}` | everyone | Exams of a skill |
| `/exams/show/{id}` | everyone | Exam details and start button |
| `/exams/questions/{id}` | verified student | Exam questions |
| `/profile` | verified student | Submitted exams and scores |
| `/contact` | everyone | Contact form |
| `/dashboard` | admin, super admin | Dashboard home |
| `/dashboard/categories`, `/skills`, `/exams`, `/students`, `/messages` | admin, super admin | Management pages |
| `/dashboard/admins` | super admin | Manage admins |

## Database tables

`roles`, `users` (with `role_id`), `cats` (categories), `skills`, `exams`, `questions`, `exam_user` (score, time, status per student and exam), `messages`, `settings`, plus Laravel's `password_resets`, `failed_jobs`, `personal_access_tokens`.

Category, skill and exam names and descriptions are stored as JSON with `en` and `ar` keys.

## Tests

Only the default Laravel example tests exist (`php artisan test`).
