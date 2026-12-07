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

- PHP 7.4, 8.0 or 8.1 with the usual Laravel extensions (Laravel 8 supports 7.3 up to 8.1; see the note under Setup if your PHP is 8.2)
- Composer
- MySQL (or MariaDB)
- Node.js and npm, only if you change the CSS or JS (the compiled files are already in `public/`)

## Setup

The Laravel app is in the `skill_hub` folder.

```bash
git clone https://github.com/Noura-Saad19/skills_hub.git
cd skills_hub/skill_hub
composer install
cp .env.example .env
php artisan key:generate
```

The compiled CSS and JS are already committed in `public/`, so you do not need Node or `npm install` to run the site. You only need them if you change the styles or scripts; see Run below.

If `composer install` fails on PHP 8.2 or newer with messages about `nette/schema`, `nette/utils` or `phpspec/prophecy` requiring PHP below 8.2, delete `composer.lock` and run `composer install` again. Without the lock file Composer picks versions that fit your PHP. If the install succeeds, commit the new `composer.lock`. Laravel 8 itself is not supported on 8.2, so PHP 8.1 is the safer choice.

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

Use a **new, empty database** for this. Do not run `php artisan migrate:fresh --seed` on a database that holds anything else: it does not only rebuild this app's tables, it drops **every table in the database configured in `.env`**. `migrate --seed` on an empty database is all you need.

The seeders create:
- The roles `superadmin`, `admin`, `student`
- Site contact settings
- 5 categories, each with 8 skills, each with 2 exams of 15 questions. This is random Faker text, so it is only useful for trying the pages.
- One super admin (below)
- If `DemoSeeder` is registered: the super admin above marked as verified, a verified admin, a verified student, and a small real exam, "PHP Basics" (5 questions)

The repo also contains `skillshub.sql`, a phpMyAdmin export of the author's database from September 2022. Do not import it as demo data: it carries real accounts with password hashes and 2022 user data. The seeders above are the way to get a working site; the dump is only an archive.

### Demo logins

| Role | Name | Email | Password |
|---|---|---|---|
| Super admin | Demo super admin | demo@admin.com | 123456789 |
| Admin | Demo Admin | admin@demo.com | password |
| Student | Demo Student | student@demo.com | password |

Change these before putting the app anywhere public.

## Run

```bash
php artisan serve
```

If you changed the CSS or JS, run `npm install` and then `npm run dev` in a second terminal before `php artisan serve`; that rebuilds the files in `public/`.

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
