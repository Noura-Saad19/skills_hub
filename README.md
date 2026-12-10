# Skills Hub

An online skill-assessment website built with Laravel. Students sign up, verify their email, browse categories and skills, and take timed multiple-choice exams. Admins manage the content from a dashboard.

> **Local development only.** Do not expose this revision on the internet. Laravel 8 is out of security support, and the release blockers are listed below.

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
2. **Verify the email.** Registration sends Laravel's verification mail; the link points at `/email/verify/{id}/{hash}`. Until it is clicked the app sends the student to `/email/verify`, and the exam pages refuse to open. With Mailtrap configured, the mail shows up in the Mailtrap inbox.
3. **Log in** at `/login`; "remember me" works, and `/forgot-password` mails a reset link.
4. **Home** at `/` is a static landing page. Everything else is reached from the top menu.
5. **Pick a category** from the menu's Categories dropdown, which lists only active categories, at `/categories/show/{id}`. That page lists the category's skills.
6. **Pick a skill** at `/skills/show/{id}`. That page lists the skill's exams.
7. **Open an exam** at `/exams/show/{id}`: description, skill, number of questions, duration in minutes, difficulty as stars, and a **Start exam** button.
8. **Start** posts to `/exams/start/{id}`. This creates the attempt row in `exam_user` and forwards to `/exams/questions/{id}`. The questions page requires an open attempt and the timer in the current session.
9. **Answer** the questions, one radio group per question, then submit the form to `/exams/submit/{id}`.
10. **Score.** The percentage is calculated, saved on the attempt row with the minutes taken, and shown back on `/exams/show/{id}` as "You finished exam successfully with score X %". The Start button is gone from then on.
11. **Profile** at `/profile` lists every exam the student took with its score and time.

### Admin walkthrough

1. **Log in** at `/login` with an admin or super admin account. The menu then shows Dashboard, which goes to `/dashboard`.
2. `/dashboard` itself is a placeholder page; the work happens in the menu items below.
3. **Categories** at `/dashboard/categories`: add a category in a modal (English and Arabic name), edit it, toggle it active or inactive (inactive categories disappear from the menu), delete it.
4. **Skills** at `/dashboard/skills`: the same, plus an image. A skill belongs to a category.
5. **Exams** at `/dashboard/exams`: list, create, edit, delete, toggle active. Creating an exam at `/dashboard/exams/create` asks for English and Arabic name and description, an image, the skill, the number of questions, difficulty (1-5) and duration; it then sends you straight to `/dashboard/exams/create-questions/{id}` to add the questions one by one. A new exam is saved **inactive**. This flag is not enforced on every public page and should not be used to keep content private.
6. **Students** at `/dashboard/students`: every user with the student role. "Show scores" at `/dashboard/students/show-scores/{id}` lists that student's exams with score, minutes and status, and has a button to close or re-open each one.
7. **Messages** at `/dashboard/messages`: contact-form submissions. Open one and reply, which emails the address the visitor typed.
8. **Admins** at `/dashboard/admins` (super admin only): create an admin or super admin, promote, demote, delete.

### Where a student gets blocked

- **Unverified email.** Verify the address using the link in the email before opening the profile or taking an exam on the website.
- **Retaking an exam.** A closed attempt prevents a restart. An admin can reopen it from the student's scores page. This workflow is separate from the API, which does not yet enforce the same rules.
- **Wrong role.** A student who opens `/dashboard` is redirected to `/`, and an admin who opens `/profile` or an exam page is redirected to `/`.
- **Running out of time.** The server keeps the attempt clock. If a student submits after the exam duration has passed, the attempt is closed with no score and the minutes taken are saved. Re-open the exam from the student's scores page to let them try again.

## Tech stack

- PHP `^7.3 | ^8.0`, Laravel `^8.75`, Laravel Fortify, Laravel Sanctum
- MySQL
- Blade views, Laravel Mix (webpack)
- Mailtrap (or any SMTP) for verification and reset emails

## Requirements

- PHP 8.2 with the usual Laravel extensions in an isolated dev environment. This lock file does not install on PHP 8.1. The application is still on unsupported Laravel 8; this is local test compatibility, not a production recommendation. Enable `pdo_sqlite` for tests.
- Composer
- MySQL (or MariaDB)
- Node.js and npm, only if you want to change the CSS or JS

## Local setup

The Laravel app is in the `skill_hub` folder.

```bash
git clone https://github.com/Noura-Saad19/skills_hub.git
cd skills_hub/skill_hub
composer install
cp .env.example .env
php artisan key:generate
```

The compiled CSS and JS are already committed in `public/`, so `npm` is not needed to run the site. Install Node only if you change the styles or scripts: `npm install` then `npm run dev`.

Keep `composer.lock` intact for a repeatable install. If the locked dependencies do not support your PHP version, use an isolated compatible runtime, or upgrade the framework and dependencies as a separate change. Do not bypass Composer's platform checks.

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

Use a local mail catcher or an SMTP sandbox for verification and reset emails. Do not use a real recipient list.

## Database and sample data

Apply migrations to the new local database:

```bash
php artisan migrate
```

Migrations create the schema, not the sample content. The web app expects the role records and site settings to exist; catalogue pages also need sample categories, skills, exams, and questions. The current seeders create fixed-credential accounts. If you need the existing sample data for local review, use a separate, empty, disposable database with no real data, and keep the app bound to loopback. Do not run `db:seed` against a persistent database. `migrate:fresh` drops all tables in the selected database.

Do not import `skillshub.sql`. It is a sensitive database export, not test or demo data.

## Run

```bash
php artisan serve --host=127.0.0.1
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
| `/dashboard/categories`, `/dashboard/skills`, `/dashboard/exams`, `/dashboard/students`, `/dashboard/messages` | admin, super admin | Management pages |
| `/dashboard/admins` | super admin | Manage admins |

## Database tables

`roles`, `users` (with `role_id`), `cats` (categories), `skills`, `exams`, `questions`, `exam_user` (score, time, status per student and exam), `messages`, `settings`, plus Laravel's `password_resets`, `failed_jobs`, `personal_access_tokens`.

Category, skill and exam names and descriptions are stored as JSON with `en` and `ar` keys.

## Tests

The test configuration selects SQLite in memory. Use a separate checkout or runtime with no production database credentials, make sure configuration is not cached, and run from `skill_hub` with `pdo_sqlite` enabled:

```bash
php vendor/bin/phpunit
```

What is covered:

- **Feature**: access control (guest, student, admin and super admin boundaries, unverified email, API guest rejection), the contact form (stores a message, rejects bad input, rate limit), language switching, and the category search.
- **Unit**: the Arabic/English name normalisation used by the category search.

All fixtures are synthetic and do not use the SQL export or real accounts.

## Security notes

- Do not import `skillshub.sql` anywhere. It may contain account data and password hashes. It is tracked in the repository and its history; removing the file in one commit will not remove earlier copies.
- Seeders create accounts with fixed credentials. Use them on a throwaway local database only, and never run `php artisan db:seed` against a database that holds anything you care about.
- The project is on Laravel 8, which no longer gets security fixes. Run it locally for learning and review. Upgrade the framework before hosting it for other people.
- Keep `APP_DEBUG=false` outside isolated local troubleshooting.
- Several admin actions (delete, toggle, promote, demote, open and close an exam) are plain links that change data on a GET request. Use non-GET mutations with CSRF protection before exposing the dashboard.
- The API exam flow needs the same authorization and attempt rules as the web flow and must keep the answer key server-side. Public detail pages also need consistent active-state checks.
- Uploaded images are stored under `public/uploads`; only JPG, PNG, GIF and WEBP are accepted.

## Deployment status

Public deployment is outside the scope of this revision. Keep the app local until the release blockers above are fixed and the release is reviewed and tested.
