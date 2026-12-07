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

## How it works

Skills Hub is a catalogue: categories hold skills, skills hold exams, and a student takes an exam once and keeps the result. Three roles: a **student** who registers on the site and takes exams, an **admin** who manages the catalogue, the students and the messages from `/dashboard`, and a **super admin**, an admin who can also create and manage other admins. Category, skill and exam names and descriptions are stored in English and Arabic, and the menu's `EN` / `ع` link switches the language (`/lang/set/en` or `/lang/set/ar`).

### Student walkthrough

1. **Sign up** at `/register` (name, email, password). Every registration gets the `student` role (`App\Actions\Fortify\CreateNewUser`).
2. **Verify the email.** Registration sends Laravel's verification mail; the link points at `/email/verify/{id}/{hash}`. Until it is clicked the app sends the student to `/email/verify`, and the exam pages refuse to open. With Mailtrap configured, the mail shows up in the Mailtrap inbox. The demo student account is already verified.
3. **Log in** at `/login`; "remember me" works, and `/forgot-password` mails a reset link.
4. **Home** at `/` is a static landing page. Everything else is reached from the top menu.
5. **Pick a category** from the menu's Categories dropdown, which lists only active categories, at `/categories/show/{id}`. That page lists the category's skills.
6. **Pick a skill** at `/skills/show/{id}`. That page lists the skill's exams.
7. **Open an exam** at `/exams/show/{id}`: description, skill, number of questions, duration in minutes, difficulty as stars, and a **Start exam** button.
8. **Start** posts to `/exams/start/{id}`. This creates the attempt row in `exam_user` and forwards to `/exams/questions/{id}`. That page only opens when the student arrived through the start step in the same session.
9. **Answer** the questions, one radio group per question, then submit the form to `/exams/submit/{id}`.
10. **Score.** The percentage is calculated, saved on the attempt row with the minutes taken, and shown back on `/exams/show/{id}` as "You finished exam successfully with score X %". The Start button is gone from then on.
11. **Profile** at `/profile` lists every exam the student took with its score and time.

### Admin walkthrough

1. **Log in** at `/login` with an admin or super admin account. The menu then shows Dashboard, which goes to `/dashboard`.
2. `/dashboard` itself is a placeholder page; the work happens in the menu items below.
3. **Categories** at `/dashboard/categories`: add a category in a modal (English and Arabic name), edit it, toggle it active or inactive (inactive categories disappear from the menu), delete it.
4. **Skills** at `/dashboard/skills`: the same, plus an image. A skill belongs to a category.
5. **Exams** at `/dashboard/exams`: list, create, edit, delete, toggle active. Creating an exam at `/dashboard/exams/create` asks for English and Arabic name and description, an image, the skill, the number of questions, difficulty (1-5) and duration; it then sends you straight to `/dashboard/exams/create-questions/{id}` to add the questions one by one. A new exam is saved **inactive**, so students only see it after you toggle it.
6. **Students** at `/dashboard/students`: every user with the student role. "Show scores" at `/dashboard/students/show-scores/{id}` lists that student's exams with score, minutes and status, and has a button to close or re-open each one.
7. **Messages** at `/dashboard/messages`: contact-form submissions. Open one and reply, which emails the address the visitor typed.
8. **Admins** at `/dashboard/admins` (super admin only): create an admin or super admin, promote, demote, delete.

### Where a student gets blocked

- **Unverified email.** `/exams/questions/{id}`, `/profile`, `/exams/start/{id}` and `/exams/submit/{id}` all sit behind the `verified` middleware, so the student is sent to `/email/verify`. Unblock: click the link in the verification mail, or set `email_verified_at` on that user row (the demo accounts already have it).
- **Retaking a submitted exam.** The attempt row in `exam_user` is created with status `closed`, and `/exams/show/{id}` hides the Start button once the row exists; posting to `/exams/start/{id}` anyway redirects home (`CanEnterExam`). Unblock: the admin opens `/dashboard/students/show-scores/{id}` and clicks the open button for that exam, which sets the row to `opened` and brings the Start button back. The old score stays until the student submits again.
- **Wrong role.** A student who opens `/dashboard` is redirected to `/`, and an admin who opens `/profile` or an exam page is redirected to `/`.
- **Finishing too fast.** `ExamController@submit` sets the score to 0 when the student submits in less time than the exam's duration (`if ($timeMins < $exam->duration_mins) { $score = 0; }`), so a quick correct run shows 0%. That is a bug in the code, not something the admin can undo; re-open the exam and let the clock run past the duration to see a real score.

## Tech stack

- PHP `^7.3 | ^8.0`, Laravel `^8.75`, Laravel Fortify, Laravel Sanctum
- MySQL
- Blade views, Laravel Mix (webpack)
- Mailtrap (or any SMTP) for verification and reset emails

## Requirements

- PHP 7.4, 8.0 or 8.1 with the usual Laravel extensions (Laravel 8 supports 7.3 up to 8.1; see the note under Setup if your PHP is 8.2)
- Composer
- MySQL (or MariaDB)
- Node.js and npm, only if you want to change the CSS or JS

## Setup

The Laravel app is in the `skill_hub` folder.

```bash
git clone https://github.com/Noura-Saad19/skills_hub.git
cd skills_hub/skill_hub
composer install
cp .env.example .env
php artisan key:generate
```

The compiled CSS and JS are already committed in `public/`, so `npm` is not needed to run the site. Install Node only if you change the styles or scripts: `npm install` then `npm run dev`.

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
