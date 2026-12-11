# Skills Hub

An online skill-assessment website built with Laravel. Students sign up, verify their email, browse categories and skills, and take timed multiple-choice exams. Admins manage the content from a dashboard.

**Live demo:** https://project-demo.alwaysdata.net

It runs on alwaysdata's Free plan with sample data and demo mode on, so sign-up and password recovery are closed and the banner at the top of every page prints the student and the admin account. Sign in with either one and try that side.

> **Laravel 8, local use only.** Laravel 8 no longer receives security fixes, so this version is for local review and development, not public hosting. The setup below runs it on your own machine with synthetic sample data.

## Features

**Students**
- Register, log in, "remember me", forgot/reset password (Laravel Fortify)
- Email verification is required before taking exams
- Browse categories, then skills, then exams (name, description, difficulty, number of questions, duration)
- Take an exam; answers are kept as they are picked, the exam allows the number of attempts its setting says (one by default), and the result shows the score, pass or fail against the exam's passing mark, the time used and a per-question review
- Profile page with submitted exams, scores and time taken
- Contact form to message the admins
- English and Arabic content (language switch)

**Admins and super admins** (under `/dashboard`)
- Manage categories, skills and exams: add, edit, delete, and toggle active/inactive
- Add and edit exam questions
- See students, their scores, and re-open or close an exam for a student
- Read contact messages and reply by email
- Super admin only: create admins, promote admin to super admin, demote, delete

The JSON API (`routes/api.php`) provides catalogue browsing and token-based exam access for verified students. The API does not return answer keys.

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
8. **Start** posts to `/exams/start/{id}`. This creates the attempt row in `exam_user` and forwards to `/exams/questions/{id}`. The questions page requires an open attempt. The server stores the timer, so reloading does not restart it.
9. **Answer** the questions, one radio group per question. Each pick is kept on the server as it is made, so a closed tab or a dropped connection does not cost the attempt, and the picks are drawn back when the page is opened again. The form is still what is graded: nothing is scored until it is submitted.
10. **Leave and come back.** The way out of the questions page is a link that says the timer keeps running and the answers are saved. There is no control that cancels an attempt. Coming back to `/exams/show/{id}` shows the attempt in progress with a **Continue exam** button, and the clock has kept running.
11. **Score.** The percentage is calculated, saved on the attempt row with the minutes taken and the review, and shown on `/exams/result/{id}`: the score as a percentage and as a fraction, pass or fail against the exam's passing mark, the minutes used out of the minutes allowed, the attempt number out of the attempts allowed, and every question with the option picked. The right option shows once no attempt is left. A submitted attempt can only be reopened by an admin.
12. **Profile** at `/profile` lists every exam the student took with its score and time.

### Admin walkthrough

1. **Log in** at `/login` with an admin or super admin account. The menu then shows Dashboard, which goes to `/dashboard`.
2. `/dashboard` itself is a placeholder page; the work happens in the menu items below.
3. **Categories** at `/dashboard/categories`: add a category in a modal (English and Arabic name), edit it, toggle it active or inactive (inactive categories disappear from the menu), delete it.
4. **Skills** at `/dashboard/skills`: the same, plus an image. A skill belongs to a category.
5. **Exams** at `/dashboard/exams`: list, create, edit, delete, toggle active. Creating an exam at `/dashboard/exams/create` asks for English and Arabic name and description, an image, the skill, the number of questions, difficulty (1-5), duration, attempts allowed and the passing mark (60 by default); it then sends you straight to `/dashboard/exams/create-questions/{id}` to add the questions one by one. A new exam is saved **inactive**. Public listings and detail pages require the exam, skill and category to be active. Editing an exam leaves its visibility alone: turning it on and off is the toggle on the list.
6. **Students** at `/dashboard/students`: every user with the student role. "Show scores" at `/dashboard/students/show-scores/{id}` lists that student's exams with score, minutes and status, and has a button to close or re-open each one.
7. **Messages** at `/dashboard/messages`: contact-form submissions. Open one and reply, which emails the address the visitor typed.
8. **Admins** at `/dashboard/admins` (super admin only): create an admin or super admin, promote, demote, delete.

### Where a student gets blocked

- **Unverified email.** Verify the address using the link in the email before opening the profile or taking an exam on the website.
- **Retaking an exam.** An exam allows one attempt unless its **Attempts allowed** setting says otherwise, and the count is enforced when a start comes in. When no attempt is left, the exam page says so and shows no start button; an admin reopens the attempt from the student's scores page. The web app and the API share the same attempt rules. The result page follows the same count: the right option appears only once the student has no attempt left, and an admin reopen hides it again.
- **Wrong role.** A student who opens `/dashboard` is redirected to `/`, and an admin who opens `/profile` or an exam page is redirected to `/`.
- **Running out of time.** The server keeps the attempt clock. When the duration has passed the attempt is closed with no score and the minutes taken are saved, whether the student was on the page or not: opening the exam page settles it. The page then shows one message and no start control. Re-open the exam from the student's scores page to let them try again, or give the exam more than one attempt.

## Tech stack

- PHP 8.2 for the current lock file, Laravel 8, Laravel Fortify, Laravel Sanctum
- MySQL
- Blade views, Laravel Mix (webpack)
- Mailtrap (or any SMTP) for verification and reset emails

## Requirements

- PHP 8.2 with the usual Laravel extensions and `pdo_mysql` in an isolated dev environment. This lock file does not install on PHP 8.1. The application is still on unsupported Laravel 8; this is local test compatibility, not a production recommendation. Enable `pdo_sqlite` for tests.
- Composer
- MySQL 8 (the fresh install was smoke-tested on 8.0.46)
- Node.js and npm, only if you want to change the CSS or JS

## Local setup

The Laravel app is at the repository root. While the repository is private, clone from a GitHub account with access.

```bash
git clone https://github.com/Noura-Saad19/skills_hub.git
cd skills_hub
composer install
cp .env.example .env
php artisan key:generate
```

The compiled CSS and JS are already committed in `public/`, so `npm` is not needed to run the site. Install Node only if you change the styles or scripts: `npm install` then `npm run dev`.

Keep `composer.lock` intact for a repeatable install. If the locked dependencies do not support your PHP version, use an isolated compatible runtime, or upgrade the framework and dependencies as a separate change. Do not bypass Composer's platform checks.

Create a dedicated empty local MySQL database (for example `skillshub_local`) and use a database account with access only to that database. Replace the DB and mail placeholders in `.env`:

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=skillshub_local
DB_USERNAME=your_local_db_user
DB_PASSWORD=your_local_db_password

# "log" needs no mail server; "smtp" sends through the host below. Either is fine.
MAIL_MAILER=log
MAIL_FROM_ADDRESS=hello@skillshub.test
```

`MAIL_MAILER` is your choice, not a constraint: `log` writes the message to `storage/logs/laravel.log`, `smtp` sends it through the host and login in this file, and any other transport Laravel supports works the same way. Whichever you pick, use a local catcher or an SMTP sandbox, never a real recipient list.

### Debug mode and local email

`.env.example` ships `APP_DEBUG=true`, so a fresh clone shows the real error instead of a blank 500 page. It also ships `MAIL_MAILER=log`, which is only the zero-setup mailer: it needs no server and writes verification and reset messages to `storage/logs/laravel.log`.

Nothing in the code or the configuration picks a mailer for you. `config/mail.php` reads whichever transport `MAIL_MAILER` names, so `log`, `smtp`, `sendmail` and the rest are equally valid; the only other place a mailer is named is `phpunit.xml`, which uses the `array` transport inside the test run. `log` is the shipped value only because it needs no setup.

`.env` is not tracked, so a copy made earlier keeps its own values and the repository cannot change them. Set `APP_DEBUG=true` in yours. Mail needs nothing from you if your `.env` already points at a catcher or sandbox you can read; to move between the two, change one line: `MAIL_MAILER=log` keeps the message in `storage/logs/laravel.log`, `MAIL_MAILER=smtp` sends it through `MAIL_HOST` and the login below it.

`APP_DEBUG=true` puts stack traces and environment values in the browser. Keep it on your own machine only, and never on a host other people can reach.

Registration used to answer with a 500 and no explanation in two situations, both now fixed:

- The `roles` table had no `student` row because the migrations ran without the seeder. The signup now creates that row.
- The mail server refused the verification email, for example Mailtrap placeholders answering `530 Authentication required`. The account was already saved, so the browser showed a 500 while the row sat in the database and the address could not be registered again. A refused verification email is now written to the log and the signup finishes; fix the mail settings or switch to `log`, then use the resend button on the verification page, which reports a failure in place instead of a 500.

If you keep `log`, read a verification link out of the log with:

```bash
grep -o 'http://127.0.0.1:8000/email/verify/[^ ]*' storage/logs/laravel.log | tail -1
```

### The live exam notice (optional)

When an admin publishes an exam, students who are signed in and have a public page open get a toast with the exam name, and clicking it opens the exam. It stays off until you connect a Pusher app; it is the only feature that needs an outside service.

Add these to `.env`, with the values from the Pusher dashboard's App Keys page:

```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_key
PUSHER_APP_SECRET=your_secret
PUSHER_APP_CLUSTER=eu
```

- Guests and admins are left out: the page only loads the script for a signed-in student, and the channel is private, authorized for the `student` role alone in `routes/channels.php`.
- The notice is queued. With `QUEUE_CONNECTION=sync`, which is the default, it is sent inside the admin's request. With any other queue driver, `php artisan queue:work` has to be running or the notice is never sent.
- `MIX_PUSHER_APP_KEY` and `MIX_PUSHER_APP_CLUSTER` in `.env.example` do nothing here. The page reads the five values above through `config/broadcasting.php`.
- To check it: open `/` in one browser as a student, then publish an exam in another as an admin (Exams, Add New, and submit the questions page). The toast should appear in the student's window, and clicking it should open that exam.

## Configuration options

Every switch below lives in `.env`. That file is not tracked, so the repository cannot change yours and a copy made earlier keeps its own values. After any change in it run:

```bash
php artisan config:clear
```

A cached config file in `bootstrap/cache/` keeps the old values until you do, and the edit appears to do nothing.

### Mail

Three setups. Pick one.

**Keep it in the log.** No server, no account, nothing to configure.

```env
MAIL_MAILER=log
```

Every message is written to `storage/logs/laravel.log`. To read a verification link out of it:

```bash
grep -o 'http://127.0.0.1:8000/email/verify/[^ ]*' storage/logs/laravel.log | tail -1
```

**Catch it in Mailtrap.** Mailtrap is plain SMTP, so the mailer stays `smtp`; there is no `mailtrap` driver in `config/mail.php` and setting one throws "Unsupported mail transport".

```env
MAIL_MAILER=smtp
MAIL_HOST=sandbox.smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_mailtrap_username
MAIL_PASSWORD=your_mailtrap_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=hello@skillshub.test
MAIL_FROM_NAME="${APP_NAME}"
```

Take the username and password from the Mailtrap inbox page, SMTP settings. `MAIL_PORT` and `MAIL_ENCRYPTION` are shown there too; 2525 with tls is what the sandbox uses today.

**Send through a real server.** The same block with the provider's values, for example Gmail on 587 with an app password, or your host's SMTP. `MAIL_FROM_ADDRESS` must be an address the server is allowed to send as.

A refused or misconfigured mailer does not break signup: the account is created, the failure goes to the log, and the verification page offers to send the mail again.

### Broadcasting

**Off.** This is the default and it is silent by design.

```env
BROADCAST_DRIVER=log
```

With `log` the live exam notice does not exist in the browser. `resources/views/web/layout.blade.php` prints the Pusher script tag only when the driver is `pusher` and a key is set, so there is no script tag, no console message and nothing to debug. The event is written to the log instead.

**On, through Pusher.**

```env
BROADCAST_DRIVER=pusher
PUSHER_APP_ID=your_app_id
PUSHER_APP_KEY=your_key
PUSHER_APP_SECRET=your_secret
PUSHER_APP_CLUSTER=mt1
QUEUE_CONNECTION=sync
```

- All five values come from the Pusher dashboard, App Keys.
- `PUSHER_APP_CLUSTER` has to be the cluster the app was created in (`mt1`, `eu`, `ap2`, and so on). The view falls back to `eu` when the line is empty, so a blank cluster against an `mt1` app fails without saying so.
- `QUEUE_CONNECTION=sync` keeps the broadcast inside the admin's request. With any other queue driver the notice is queued and never sent unless a worker runs; see below.
- `MIX_PUSHER_APP_KEY` and `MIX_PUSHER_APP_CLUSTER` do nothing here. The page reads the server-side values through `config/broadcasting.php`.

### Queue

```env
QUEUE_CONNECTION=sync
```

`sync` runs queued work inside the request that triggered it. That is the right choice on a single machine and for XAMPP.

`database` stores jobs in a `jobs` table, which needs:

```bash
php artisan queue:table
php artisan migrate
php artisan queue:work
```

With `database` and no worker running, anything queued stays queued forever: the exam notice is never broadcast, and the admin sees a successful save while nothing reaches the browser. Restart the worker after every deploy, because it keeps the code it started with.

The exam notice is queued because the event implements `ShouldBroadcast`. That is the only thing in this app that depends on the queue setting.

### Other settings that fail quietly

- `APP_URL`. Verification links and the broadcasting auth endpoint are built from it. Set it to the exact address you open, including the folder and `public` if you run under XAMPP (`http://localhost/skills_hub/public`). A wrong value gives links that do not open and a 404 on `/broadcasting/auth`, and the private channel is refused with nothing visible on the page.
- `MAIL_FROM_ADDRESS`. If it is missing, Laravel sends as `hello@example.com`; the mail still leaves and the sender is wrong.
- `SANCTUM_EXPIRATION`. Minutes an API token stays usable. Default 43200, thirty days. Set it to `null` to turn expiry off. Tokens that stop working after a month are this line.
- `DEMO_MODE`. Off unless set to `true`. On, every page carries the demo banner, the two demo accounts are seeded and sign-up is closed.
- `APP_DEBUG`. `true` puts stack traces and environment values in the browser. Keep it true on your own machine and false anywhere other people can reach.
- `SESSION_DRIVER` and `CACHE_DRIVER`. `file` is fine on one server. On more than one, move both to `database` or `redis`, or people are logged out at random when their request lands on the other server.

### When the Pusher notice does not appear

Check these in order.

1. `BROADCAST_DRIVER` is still `log` in `.env`. This is the usual cause, and it produces no error anywhere.
2. The config cache is stale. Run `php artisan config:clear` and reload.
3. The cluster does not match the Pusher app. Open the browser console: Pusher reports the failed connection there, and `APP_DEBUG=true` makes it log to the console.
4. `APP_URL` is wrong, so `/broadcasting/auth` answers 404 and the private subscription is refused. The console shows the failed auth request.
5. Nobody is listening as a student. The script is printed only for a signed-in user whose role is `student`; guests and admins get no script and cannot receive the notice.
6. The exam was not published through the questions page. `ExamAddedEvent` is dispatched in `AdminExamController::createQuestions()` after the exam is set active, so saving the exam form alone, editing an existing exam or toggling it on the list sends nothing.
7. The queue is not running. If `QUEUE_CONNECTION` is not `sync`, start `php artisan queue:work`.

To check it end to end: open the site in one browser signed in as a student, then in another browser signed in as an admin publish an exam through Exams, Add New, and submit the questions page. The toast appears in the student's window and clicking it opens that exam.

## Database and sample data

Run these from the repository root, against the dedicated local database, in this order:

1. `php artisan migrate` creates the tables.
2. `php artisan db:seed --class=LocalDemoSeeder` adds the sample data.
3. `php artisan serve --host=127.0.0.1` starts the site.
4. Open http://127.0.0.1:8000.

The seeder adds the three role rows (`student`, `admin`, `superadmin`), the contact settings, and one sample bilingual quiz: one category, one skill, one exam with three questions. It creates no user accounts at all, so an empty `users` table after seeding is expected. It runs only with `APP_ENV=local`, sends no mail, and can be rerun without duplicating its own records.

The rows themselves live in `Database\Seeders\DemoSeeder`, so the local fixtures and the demo command below cannot drift apart.

### Demo mode

A deployment can run as a demo of the site: a banner on every page says so, and one command fills it with the sample content. Both are off unless `DEMO_MODE` is on, so a normal installation behaves exactly as it did before the flag existed.

1. Set `DEMO_MODE=true` in the environment.
2. Run `php artisan skills-hub:demo-seed`.

The command refuses to run while demo mode is off, and it writes the same content as the local fixtures. It is safe to run more than once: a second run leaves one copy of everything.

With the flag on, three more things change, and nothing else about auth does:

- **Sign-up and password recovery are closed.** `/register`, `/api/register`, `/forgot-password` and `/reset-password` answer 404, and the register and "forgot password" links are gone. Recovery goes with sign-up because a demo sends no mail: with `MAIL_MAILER=log` the reset link would land in the log and the page would promise a message nobody receives. Login stays open, because a visitor needs it.
- **Two accounts exist**, both already verified: a student at `student@skillshub.test` with the password `student123`, and an admin at `admin@skillshub.test` with `admin123`. The banner on every page prints both, in the page's language, so anyone opening the link can sign in on either side. Change them with `DEMO_STUDENT_EMAIL`, `DEMO_STUDENT_PASSWORD`, `DEMO_ADMIN_EMAIL` and `DEMO_ADMIN_PASSWORD`, which `config/demo.php` reads in one place so the banner and the seeder cannot drift apart.
- **The demo exam allows ten attempts** instead of one, so a visitor does not use it up for the next person.

The passwords are printed on a public page on purpose. That is why the flag also has to be off before the site holds anything real.

### Resetting a demo

A demo is open to strangers, so after a while it holds their attempts, their messages and their uploads, and the two accounts may have had their passwords changed. One command puts it back:

```bash
php artisan skills-hub:demo-reset
```

It empties the content, attempt and message tables, seeds the sample content again, restores both accounts with their passwords and roles, and deletes the pictures a visitor uploaded. Only files the uploader wrote are deleted, which it names with a UUID (`app/Services/RasterUpload.php`); the pictures the repository ships under `public/uploads` are named by hand and stay, including `exams/`, `skills/` and `demo/`. Code, `.env` and migrations are not touched, so it can run from cron. It refuses to run while demo mode is off.


The demo pictures are two files committed under `public/uploads/demo`. They are the only pictures the demo uses, so a host that keeps `public/uploads` on a volume, or that throws the filesystem away between deploys, still shows them. Nothing in the demo depends on an image uploaded through the dashboard.

`DEMO_MODE` is read through `config/demo.php`, and a cached config keeps the old value until `php artisan config:clear` or a redeploy. Turn the flag off before handing the site to real users: the banner goes away and the command stops seeding.

### Keeping the demo clean

The reset empties `users`, so anyone signed in when it runs is signed out, and it closes an attempt that is in progress. Once a day, early, is the right cadence. On alwaysdata that is one scheduled task:

```
cd $HOME/skills-hub && php artisan skills-hub:demo-reset >> $HOME/demo-reset.log 2>&1
```

Run it at 04:00 daily and read `demo-reset.log` if a reset ever fails. The same command works from cron on any host, as long as the working directory is the project and PHP is on the path the scheduler uses.

### Accounts you need

- **Student:** register at http://127.0.0.1:8000/register and verify the email before taking a quiz. Mailtrap delivers the link if you fill in the mail settings in `.env`; if you'd rather skip that, set `MAIL_MAILER=log` and read the link from `storage/logs/laravel.log`.
- **Admin:** run `php artisan skills-hub:local-admin`, choose `admin`, then enter the name, email and password. It creates a verified admin.
- **Super admin:** run the same command, choose `superadmin`, then enter the name, email and password. It creates a verified super admin, the only kind of account that can open http://127.0.0.1:8000/dashboard/admins.

The command needs the seeder run first, because the role rows have to exist. It sends no mail and sets no shared password.

Keep the local database dedicated to this app. Do not run `migrate:fresh` on a database that holds data you want to keep; it drops every table. Use the migrations and seeder, not the old `skillshub.sql` export: if you have an older clone, do not import or share that export. The server's document root must remain `public/`, never the repository root.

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

## Row actions without a page reload

Deleting a row, or switching it active or inactive, used to be an ordinary form
post: the browser sent the form, the server redirected back, and the whole list
was queried again from its first page. On five rows that is invisible; on a few
hundred it is a wasted round trip and a lost place in the list.

The delete and toggle buttons on categories, skills and exams now carry
`data-row-action`, and `public/js/row-actions.js` sends them with `fetch`. The
row is taken out of the table on a delete, and its status cell is rewritten on a
toggle, so the list keeps its page, its search and its order. The answer, or the
reason it was refused, appears in a toast at the corner of the screen.

The controllers answer JSON only when the request asks for it
(`$request->expectsJson()`): a delete returns `{ok, message}`, a toggle returns
`{ok, message, active}`. An exam whose questions do not add up cannot go live,
and that now says so instead of doing nothing silently. The forms keep their
method and action, so with JavaScript off the same buttons still post and
redirect as before.

`tests/Feature/RowActionsAjaxTest.php` covers the JSON delete and toggle, the
refused exam toggle, a category delete, the plain post that still redirects, and
that each list carries the hooks the script looks for.

## The exam attempt

A student has one row in `exam_user` per exam, and it holds the attempt that is
running or the one that ended last. `App\Services\ExamAttempts` owns every move
on it: starting, grading, expiring, and the admin's close and reopen.

### Answers are kept as they are picked

An answer used to live only in the browser until the form was submitted, so a
closed tab, a dropped connection or a flat battery lost the whole attempt.

Each radio group carries `data-exam-answer`, and `public/js/exam-autosave.js`
posts every pick to `/exams/answer/{id}` as a small background request. The
server stores it in `exam_answers`, one row per question of the attempt. The
questions page draws the kept answers back as checked radios, so a student who
comes back finds their work where they left it.

The requests go one at a time: two saves for the same question in flight
together can land in either order, and the older choice would then be the one
kept. Anything still waiting when the page is hidden or unloaded is sent with
`sendBeacon`, which survives the navigation that `fetch` does not. A dropped
connection is retried three times before the page says the answer was not saved.

What this deliberately does not do: it does not grade. The score still comes
from the submitted form, so an answer saved and then changed scores the change.
The kept answers are deleted when the attempt is graded, when it runs out of
time, and when an admin reopens it, because none of those attempts can use them
again.

### Leaving the page

The questions page used to carry a button labelled cancel that ran
`history.back()`. It looked like it ended the attempt and it did nothing at all:
no request reached the server, the attempt stayed open, and the clock kept
running. The student could believe the attempt was over and find out later that
it had expired.

What is there now is a link to the exam page, with the warning printed on the
page, in the student's language, that leaving does not cancel the attempt, the
timer keeps running and the answers are saved. A confirm dialog asks before the
link is followed, and with JavaScript off the link still leaves the page.
Nothing on the page looks like cancelling an attempt, because nothing on the
page cancels one.

### How many attempts an exam allows

`exams.attempts_allowed` defaults to 1, which is the rule the app already had.
The exam form sets it (1 to 10), and it is enforced in `ExamAttempts::start()`:
a student with no attempt left is sent back to the exam page instead of into a
second one. The count lives in `exam_user.attempts_used` and goes up each time
an attempt begins.

The admin stays the only one who ends or reopens an attempt:

- **Close** sets `admin_closed` and the row goes to `closed`. That is a hold, not
  a spent attempt: a start is refused whatever the allowance is.
- **Reopen** puts the row back to `opened` with no start time, clears the score
  and the kept answers, and sets the count one below the allowance, so the
  student gets exactly one more attempt and then needs the admin again.

### The passing mark

`exams.passing_score` is the percentage a score has to reach to pass. It
defaults to 60 and the exam form sets it when the exam is added (0 to 100), so
one exam can pass at 60 and the next at 80. The result page and the profile's
Result column read it, and the API returns it as `passing_score`. A form that
arrives without the field keeps the value the exam already has.

### Editing an exam keeps it in the catalogue

`AdminExamController::update()` wrote `active = 0` on every save, so an
administrator who only corrected a name switched the exam off: it left the
public catalogue and the students taking it lost the exam page. The correct
behaviour is the one the rest of the dashboard follows: the form owns the exam's
own fields, and visibility belongs to the toggle on the exams list. The write is
gone, and `AdminExamEditVisibilityTest` holds a live exam staying live, an
inactive one staying inactive, and the passing mark the form sets.

### What the exam page says

The exam page used to decide the start button from the raw status of the row. An
attempt that had run out of time still said `opened`, so the page showed a
message saying the session had ended next to a start button, and pressing the
button produced a second message refusing it.

`ExamAttempts::page()` now settles the state before the page draws anything: an
attempt whose clock is gone is closed on that read, and the page shows one
message for the real state, with a start button only when pressing it leads
somewhere. A running attempt gets **Continue exam** instead of **Start exam**. The
wording never invites a restart the app will refuse: the line about asking an
administrator appears only when the button does not.

## Database tables

`roles`, `users` (with `role_id`), `cats` (categories), `skills`, `exams` (with `attempts_allowed` and `passing_score`), `questions`, `exam_user` (score, time, status, the stored review, `attempts_used` and `admin_closed` per student and exam), `exam_answers` (the answers kept while an attempt runs), `messages`, `settings`, plus Laravel's `password_resets`, `failed_jobs`, `personal_access_tokens`.

Category, skill and exam names and descriptions are stored as JSON with `en` and `ar` keys.

## Uploaded images

Category, skill and exam pictures are files in `public/uploads`, with only the generated name kept in the `img` column. `App\Services\RasterUpload` owns both directions: `store()` writes a new file under a random name and takes the extension from the image type rather than from the name the browser sent, and `delete()` removes one.

Deleting a skill or an exam removes its picture, and replacing one removes the file it replaced. That is worth saying because it did not happen before: the old code asked about `'uploads/'.$name`, a path relative to the project root instead of `public/`, so the check never found the file and every replaced or deleted image stayed on disk. Exam deletion had the block commented out altogether, so an exam's picture outlived the exam.

Two behaviours to keep in mind when touching this: a name whose file is already gone is not an error, since the row can outlive its file, and the stored value is treated as a name rather than a path, so a row cannot reach outside `public/uploads`.

Deleting a picture is permanent. There is no trash folder and no restore.

### The image field says what was picked

A plain file input keeps its "choose file" text after a pick, so a chosen file
looks exactly like no file at all. The field is one Blade component,
`resources/views/components/image-input.blade.php`, with its behaviour in
`public/js/image-input.js` and its styles in `public/css/image-input.css`: the
chosen file's name replaces the label text, an image is shown as a thumbnail
straight away from a blob URL, a control clears the choice and goes back to the
saved picture, and a polite status line announces the change. A file that is not
an image gets a visible error instead of a broken thumbnail. An edit dialog opens
showing the picture already stored, and the skill list passes the row's picture
to it through `ImageInput.setSaved()`.

The component is used by the add and the edit dialog on the skill list and by the
exam add and edit pages, so the four fields behave the same in both languages and
at any width. `ImageInputFeedbackTest` holds the markup: the status line, the
clear control, the thumbnail of the stored picture on an edit page, and the
sentences coming from the lang files.

## When a save is refused

A refusal has to be visible, or it reads as "nothing happened". Every dashboard
list that saves inside a dialog follows two rules:

- A rejected create comes back with the dialog it belongs to opened again and the
  reason inside it. The page marks that dialog with `data-open-on-load`, and
  `public/admin/js/skills-hub.js` also opens any dialog holding an error alert, so
  a page that forgets the attribute still shows the message and moves focus to it.
- A delete that fails says why. The database's own reason is appended to the
  message (`admin.deleteReason`) and the exception is reported, instead of the
  generic "can't delete this row" that told nobody anything.

Names are not unique: the migrations put no unique index on a skill, category or
exam name, and the controllers do not add a rule, so the same name can exist
twice and can be created again after a delete. A database built from an older
export may still carry a unique index; when it does, the refusal is caught
(`QueryException`) and shown in the page's language rather than answering 500.

`DashboardRejectionTest` holds all of it: a rejected create reopening the dialog,
the dialog staying shut when nothing was rejected, create then delete then create
the same name again, a duplicate refused by a unique index reported instead of a
500, a failed delete naming its reason, and a successful delete still reporting
success.

## Contact replies

An admin answering a message from `/dashboard/messages` types a title and a body. The title is the subject line of the email that goes out, and it also sits at the top of the message. It used to reach the body only, so every reply left with the default subject, which is the one line most mail clients show in a list.
### Unread messages

A contact message is unread until an admin opens it. The Messages entry in the sidebar carries a count of them, with no badge at all when there are none, and the list marks each unread row with a "New" label. Opening a message sets `messages.read_at`, which is what both the badge and the label read.

In demo mode `skills-hub:demo-reset` empties `messages`, so the badge counts what visitors sent since the last reset and starts empty again after one.

## Result pages, search and waiting states

Three rules are the same everywhere in the app, so no page can drift away from
them.

### What a result page shows

A finished attempt opens from the profile's "View result" column; the link only
appears once the attempt is closed and scored. The page shows the score as a
percentage and as the fraction behind it, pass or fail against the exam's own
passing mark, the minutes used out of the minutes allowed, the attempt number out
of the attempts allowed, and every question marked Correct, Wrong or Not
answered with the option the student chose.

The clock and the attempt are printed as sentences (`الوقت: 3 من 10 دقائق`,
`المحاولة 1 من 2`) rather than a fraction with a label under it. The minute word
follows the number the way Arabic needs it, through `trans_choice`: 1 دقيقة,
2 دقيقتين, 3 to 10 دقائق, 11 and more دقيقة. One and two carry the number in the
word itself, so no numeral is printed with them: the page says «0 من دقيقتين»,
not «0 من 2 دقيقتين», and the profile cell says «دقيقتان». The profile's time cell carries the
same unit for its own number, and the count labels under the score cards agree
with their number too (1 إجابة صحيحة, 2 إجابات صحيحة).

The right option appears only when the student has no attempt left, and an admin
reopening the attempt hides it again. It is dropped on the server before the
page is built, so the markup of a student who can still retake the exam never
carries it: a page holding the answer key can be shown to whoever sits the exam
next. `ExamResultAnswerKeyTest` holds both halves, and `ExamResultReviewTest`
holds the numbers the page prints.

### The result is stored with the attempt

The score, the time and the review used to reach the result page through the
session, so a second visit lost the per-question review and fell back to a score
and a time. `ExamAttempts::grade()` now writes the graded document to
`exam_user.review` in the same transaction that closes the attempt: the counts
and one item per question carrying the title, the chosen text, the verdict and
the right option as it read at grading time.

`ExamAttempts::review()` reads that document back, so the result page is the
same on every visit and after any deploy. The `exam_user.review_id` column the
session era used is left in place and read by nothing: dropping a column on
SQLite needs `doctrine/dbal`, which the app does not ship. The document is read item by item, so
its shape is checked before the page uses it: a row that cannot be read is
dropped whole and the page shows the numbers without a review instead of
answering with a 500. `ExamResultReviewTest` covers a new session, a row that
cannot be read, and the numbers the page prints.

### One search control

Every search box is the same component,
`resources/views/components/search.blade.php`: the magnifier inside the field on
the side the text starts from, the same height and radius, and a button that
sends it. The public pages use it for the category and skill searches, and the button
sends those. The category sidebar uses the same field with the same magnifier,
but no button: it filters the list as you type, and a button on something that
needs no press only invites one. What it carries instead is a clear button,
shown once there is something to clear. The admin panel has no search boxes, so
there was nothing to convert there.

That filter works in the browser because the sidebar lists every active
category, with no pagination, so nothing it should find is missing from the
page. Two things keep it cheap: the sidebar selects only the id and the name,
and the skill count beside each one comes from `withCount`, so the page runs the
same number of queries whether there are two categories or two hundred. It
stops being the right choice if that list is ever paginated, or if it grows past
a few thousand rows, where the page itself is the cost; at that point the filter
belongs on the server with a query of its own.

### Search that does not go through says so

The category and skill searches fetch the page again and swap in only the results
block. That script used to be written out inline on both pages, in two copies
that could drift apart; it is now `public/web/js/search-ajax.js`, and a results
block joins it with `data-search-ajax` plus the ids of its form, input, button and
notice.

A search that fails used to leave the page exactly as it was, which reads as
"nothing matched" when it really means "the request never landed". A dropped
connection, an error status, or a page that comes back without the results block
now fills a notice above the results: `role="status"` with `aria-live="polite"`,
so it is announced and not only shown, and it is cleared as soon as a search
succeeds. A request dropped because a newer one started is not a failure and says
nothing.

### A waiting state on every save and search

`public/js/form-busy.js` is loaded by both layouts and owns that state in one
place, with its few rules in `public/css/form-busy.css`. On submit the form's
buttons are disabled and a spinner appears, so the save is visibly happening and
a second click cannot send it twice; a button that already holds the theme's
waiting label switches to that instead. The wait is announced as well: the form
carries `aria-busy`, a polite status line inside it holds the waiting text from
`data-msg-busy` on the page, and focus moves there when the button that had it is
the one being disabled, then back again on release. The state is undone when the
request actually ends: a validation error comes back as a fresh page, a back or
forward cache restore re-runs the page, and a form that runs its own request
calls `FormBusy.stop(form)`. A connection that drops releases it too, so a failed
send can be retried instead of leaving a dead button. The timer is only a last
resort for a request that never returns, and sits at two minutes for that reason.
The spinner stops turning, rather than turning more slowly, under
`prefers-reduced-motion`. A form that does no work
at all opts out with `data-busy="off"`. Nothing here registers an unload
handler, which would keep Firefox and Safari from caching the page at all.

A save started from a dialog holds that dialog open. While the request is in
flight the close and cancel controls are disabled, and Esc and a backdrop click
are blocked, so the save cannot land on a page she had already left. All of it
comes back when the request ends, fails, or reaches the two-minute release timer,
so a request that never returns cannot trap her in a dialog with no way out. A
dialog with nothing being submitted closes exactly as it did before.

A full-page form has the same problem in a different shape: its back link stays
live while the save is on its way, so the save lands on a page she has already
left. A control marked `data-busy-block` (the back link on the admin, exam and
message forms) is refused while any form on the page is in flight: it takes the
`is-busy-blocked` class, `aria-disabled="true"`, loses its tab stop, and a click
does nothing. All of it is restored with the rest of the state.
`ModalBusyGuardTest` holds the guard in the shipped script, since a browser is the
only place the rest of it can be seen.

### Required markers follow the validation rules

A field the request requires carries the red asterisk and the browser's
`required` attribute, and no optional field carries one. `RequiredFieldMarkerTest`
reads the rules out of the controller method and the fields out of the rendered
page, form by form, so the edit dialogs inside the list pages are covered too.

## Tests

The test configuration selects SQLite in memory. Use a separate checkout or runtime with no production database credentials, make sure configuration is not cached, and run from the repository root with `pdo_sqlite` enabled:

```bash
php vendor/bin/phpunit
```

What is covered:

- **Feature**: access control (guest, student, admin and super admin boundaries, unverified email, API guest rejection), a page a role may not open answering 404 while guests still go to the login page, registration and the resend button surviving a missing student role and a mail server that refuses the verification email, the admin pages loading when a role row is missing, the contact form (stores a message, rejects bad input, rate limit), language switching, category search, the image files behind skills and exams being removed from disk when the row is deleted or the picture replaced, an admin reply carrying the typed title as its subject, the local seeder (repeatability, no created accounts, and non-local refusal), and a result page still opening when the stored review of an attempt cannot be read.
- **Dashboard refusals**: a rejected create reopening its dialog with the reason, create then delete then create the same name, a duplicate refused by a unique index reported instead of a 500, and a failed delete naming its reason.
- **Image field**: the add and edit dialogs carrying the chosen-file status line, the clear control, the stored picture on an edit page, and the sentences in both languages.
- **The exam attempt**: an answer kept as it is picked and drawn back on the next visit, a question of another exam refused, an answer refused once the attempt is over, the kept answers dropped when the attempt is graded or reopened, the attempt count enforced on start and reset by the admin's reopen, an attempt the admin closed staying closed, and the exam page showing one message with no control it cannot honour.
- **The result**: the score as a fraction and a percentage, pass or fail against the exam's own passing mark on the result page and on the profile row, the minutes used out of the minutes allowed, the attempt number, the review surviving a new session, an unreadable stored review falling back to the numbers, and the answer key absent while an attempt remains and back after the last one, including after an admin reopen.
- **The exam form**: the passing mark set on the exam, defaulting to 60, refused outside 0 to 100, kept when a form omits it, and returned by the API; and editing an exam leaving its visibility alone.
- **Unit**: the Arabic/English name normalisation used by the category search.

All fixtures are synthetic and do not use the SQL export or real accounts.

## API tokens and account access

### A token has a date

An API token used to work until someone deleted it, which is a long life for
something that travels in a header and sits on a phone. Tokens now expire thirty
days after they are issued (`config/sanctum.php`, overridable with
`SANCTUM_EXPIRATION` in minutes; set it to `null` to turn expiry off entirely).
After that the token stops authenticating and the client has to sign in again.

Expiry needs a way to get a new token, so the API has a login of its own:
`POST /api/login` with `email` and `password` answers `{"token": "..."}`, limited
to ten attempts a minute per address. A wrong password and an address with no
account answer the same way, so the endpoint cannot be used to find out who has
an account here, and the password hash is checked in both cases so the two take
the same time.

### Cutting every token off at once

Both profile pages (the student's and the admin's) carry an *App access* card
that says how many tokens the account holds and a **Revoke all tokens** button,
which asks for confirmation and then deletes every token for the signed-in
account (`app/Http/Controllers/Web/ApiTokenController.php`, route
`POST /profile/tokens/revoke`). It answers with how many were revoked, or says
there were none.

It revokes API tokens only. Browser sessions on this install are files rather
than rows, so there is nothing to delete for them: the browser you are using
stays signed in, and so do other browsers. The card says so in both languages
instead of implying more.

### A role is never taken from request input

`role_id` is no longer in `User::$fillable`. It decides whether an account is a
student, an admin or a super admin, so it must not be reachable from a form: with
it fillable, one `User::create($request->all())` anywhere would let whoever sends
the request promote themselves by adding a field. Every path that sets a role now
attaches it on purpose through the relation,
`$user->role()->associate($role)->save()`: sign-up and the API sign-up through
`CreateNewUser`, and the admin create, promote and demote paths in
`AdminController`. `RoleAssignmentTest` posts a `role_id` on both sign-up paths
and on the admin create form and proves it is ignored, and checks that each real
assignment still lands.

Worth knowing for anyone changing this later: `role_id` is a required foreign
key, so removing it from `$fillable` without touching the code that sets it does
not quietly create role-less accounts, it makes every sign-up fail at the insert.
The code and the model have to change together.

## Local use only

The repository uses Laravel 8, which no longer receives security fixes. Running the local tests does not make it suitable for public hosting. Use the synthetic seeder rather than any earlier copy of `skillshub.sql`; the export is not part of the current tree and earlier copies are sensitive.

## Security

### What the app sends with every page

Every page carries `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options:
nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` and
`X-Permitted-Cross-Domain-Policies: none`, set in
`app/Http/Middleware/SecurityHeaders.php`. The first one matters most for the
dashboard: without it another site can load a dashboard page in a frame and walk
a signed-in admin into clicking a button they cannot see. There is no
Content-Security-Policy yet, and that is deliberate: this app carries inline
scripts and inline styles, so a policy written around them would either allow
everything or break the pages. It needs its own pass.

The JSON API does not carry these headers. It answers data, not pages, and the
framing and file-type headers protect a document a browser renders.

### Sign-up and password reset are rate limited

The login post was already limited to five attempts a minute per email and
address. Sign-up and password reset were not, which meant a script could create
accounts and send a verification email to any address it named, as fast as it
could ask.
`app/Http/Middleware/ThrottleAuthentication.php` limits sign-up to thirty an hour
and both password-reset posts to five a minute, per address. The limits are loose
on purpose: a class behind one connection must still be able to register. A
blocked attempt comes back as a rejected form with a translated message, not a
bare 429 page, because the person hitting it is on a form.

### One password rule

The password rules used to be written out at each place that sets a password,
and they had drifted. Admin creation in `app/Http/Controllers/Admin/AdminController.php`
and the `skills-hub:local-admin` command asked for 12 characters. The profile
password change in `app/Http/Controllers/Admin/AdminProfileController.php` and
the Fortify screens (registration, password reset, the Fortify profile update)
accepted 8, because they used `Laravel\Fortify\Rules\Password` with its default
length. The same application therefore told two people two different things
about the same password, depending on which form they were on.

The rules now live in one place, `app/Support/PasswordRules.php`: required,
string, 8 to 72 characters, confirmed. Admin creation, the console command, the
admin profile password change, the student profile password change
(`app/Http/Controllers/Web/ProfileController.php`) and the Fortify trait
(`app/Actions/Fortify/PasswordValidationRules.php`, which registration and
password reset both go through) all call `PasswordRules::rules()`, so the
minimum cannot drift again. 8 is the floor the site owner chose; the console
command reads the number from the same constant instead of repeating it.

`tests/Feature/PasswordRuleConsistencyTest.php` walks each entry point with a
7 character password and with an 8 character one: every one of them rejects the
short password, and every one accepts the long one. `resources/lang/en/validation.php`
now names the field the way the Arabic file already did, so a rejection reads
"The password must be at least 8 characters." and «يجب أن يكون طول نص كلمة السر
على الأقل 8 حرفاً.», rather than talking about an unnamed field.

### What a mail carries

Two things were wrong in the mails the app sends. The sender name was the
framework default, because `config/mail.php` fell back to `Example` and
`.env.example` pointed `MAIL_FROM_NAME` at `APP_NAME`, which was `Laravel`. Every
mail, the contact reply, the verification mail and the reset mail, arrived from
"Laravel". `config/mail.php` now takes the name from `config('app.name')`, the
app name defaults to `Skills Hub` in `config/app.php`, and `.env.example` sets
`APP_NAME` to the site's name, so one value decides what every mail says.

The contact reply's subject is the admin's own title, which is often Arabic. The
subject leaves as an RFC 2047 encoded word, and the body as quoted-printable
UTF-8 with the charset declared, so a client decodes both back to Arabic.
`tests/Feature/MailHeadersTest.php` asserts that an Arabic title becomes an
encoded word that decodes back to the same string, that it is encoded once and
not twice, and that the contact reply, the verification mail and the reset mail
all name the site as sender. A sender name that is still `Laravel` or `Example`
fails the test.

### Uploads

An uploaded image is accepted only as a real raster image, and its name is thrown
away: `app/Services/RasterUpload.php` reads the detected type, allows jpeg, png,
gif and webp, and writes a UUID plus that type's extension into `public/uploads`.
A file whose content is not one of those never reaches the disk, whatever it is
called. `public/uploads/.htaccess` additionally refuses to run anything
program-shaped in that folder and keeps it unlistable, which is a second lock on
the same door and only applies where the server reads `.htaccess`.

### What is deliberately not fixed

- **The framework is out of support.** `laravel/framework` is 8.83.29, the last
  release of a branch whose security support ended in January 2023. Against the
  advisory database it is affected by 28 known issues with no fix available in
  that branch, and the only remedy is an upgrade to a maintained major version.
  That is a project, not a patch, and it changes more than a security pass should.
- **`APP_DEBUG=true` in `.env.example`.** It is set that way so a fresh clone
  shows real errors while developing, and the file says next to it never to leave
  it on for a public host. Flipping the example would move the trap rather than
  remove it.
- **Language switching is a GET.** `/lang/set/{lang}` stores a locale in the
  session, so a link can change it. The value is checked against a short list, so
  nothing else can come of it; changing it to a POST would mean a form on every
  page that carries the switch.
