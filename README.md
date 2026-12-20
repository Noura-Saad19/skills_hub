# Skills Hub

An online skill-assessment site. Students register, verify their email, browse categories and skills, and take timed multiple-choice exams. Admins manage the catalogue, the questions and the contact messages from a dashboard. The interface is bilingual, Arabic and English, with the Arabic in Modern Standard Arabic and a full right-to-left layout.

**Live demo:** https://project-demo.alwaysdata.net/skills-hub/

Sign-up and password recovery are closed on the demo, and the banner on every page prints both accounts:

- student: `student@skillshub.test` / `student123`
- admin: `admin@skillshub.test` / `admin123`

## What it looks like

![The homepage](docs/screenshots/home.png)

*The homepage of the live demo. The banner across the top says the samples are
samples and counts down to the next cleanup.*

![The skills list in the dashboard](docs/screenshots/skills-admin.png)

*The skills list in the admin dashboard, with the search box, the bilingual
names and the picture each skill carries.*

## Features

- Registration with email verification, login, and password reset.
- Catalogue of categories and skills, with search and a category filter. Every search box carries a clear button inside the field once there is something to clear: on a public search it clears the box and asks again with no term, so everything comes back; on a dashboard list it reloads the whole list.
- Timed exams with saved answers and [exam attempt rules](#exam-attempts-and-retakes) that admins can set per exam.
- Result page with score, pass mark, time taken and a per-question review.
- Admin dashboard for categories, skills, exams and questions, with image uploads and a breadcrumb back to the dashboard on every page.
- Contact messages with an email reply and an unread count in the sidebar, read as a conversation: the subject, whether it has been answered, and both sides as bubbles.
- Site settings in the dashboard: the site's name, its logo, its tab icon and its primary colour.
- A notification bell for students and admins, with a count, a panel that opens in place and real-time delivery through Pusher.
- A JSON API with Sanctum tokens the user can list and revoke.
- A phone drawer that fits its content, with its own head and close control, and a notifications panel that becomes a sheet across the screen on a phone.
- Arabic and English throughout, switchable per visitor.

## Notifications

A bell sits in the public header and in the dashboard's top bar, with the number of notices the reader has not opened. Clicking it opens the newest six in place, each with an icon, a line and a relative time; an unopened one is marked at its edge. **Mark all as read** clears the count, and **Show all notifications** goes to the full list.

In the public header the bell ends the row behind a thin rule, with room on both sides, so it reads as its own control rather than as one more word in the menu; the rule and the room follow the reading direction, so the header mirrors correctly in Arabic. The public theme underlines every link in its navigation on hover and on focus, and the bell is a link in that menu, so it is exempted from that underline: the bell's own highlight is the round background it takes when it is pressed. On a phone the menu collapses into the button, and the bell stands beside that button with a gap of its own rather than inside the drawer, so a notice is never behind a menu.

The number is drawn only when there is one. A hidden badge is still painted by any rule that gives it a box, which is how an empty orange stub once appeared beside the bell; the page now renders the badge only for a reader with something unread, and the script adds it when a notice arrives and removes it when the last one is read.

Both files the bell needs, `css/notifications.css` and `js/notification-menu.js`, are linked with their own modification time in the URL. A deploy that changes one of them therefore reaches the browser on the next page load instead of being paired with a copy the reader already had.

What is written, and to whom:

| Reader | Notice | Written when |
| --- | --- | --- |
| Student | New exam, new skill, new category | The admin's form created the row |
| Student | The support team answered your message | An admin replied to a message sent while signed in |
| Student | An exam was reopened for you | An admin opened that exam again for them |
| Student | Your attempt was graded after the time ran out | The attempt's clock expired and it was graded from the saved answers |
| Admin | New message from a visitor | The contact form stored the message |
| Admin | A message is still unanswered | `php artisan skills-hub:notify-unanswered` found one a day old and untouched |
| Admin | A student submitted an exam | A student handed it in, with the student, the exam and the grade |
| Admin | An exam closed on time | An attempt was closed by its own clock, with the grade |
| Admin | A new student registered | The sign-up form created the account |

A student is not told about a grade when they hand the exam in: the result page says it the moment they submit, so a notice would be noise. Only the attempt that closed while they were away is worth one.

Every notice is a row in `notifications` that belongs to one reader, and every page, panel and endpoint reads the signed-in reader's own relation, so one student cannot open another's notice even by guessing its id. Nothing is written before the thing it describes has happened.

**Real time.** With `BROADCAST_DRIVER=pusher` and the four `PUSHER_*` values set, the panel updates the moment a notice is written. Without them the panel still refreshes while it is open and when it is reopened, and nothing else changes.

**The unanswered reminder.** A contact message that nobody answers becomes worth chasing by growing old, and nothing happens at that moment to react to, so the site looks on a clock: `php artisan skills-hub:notify-unanswered` finds the messages that have waited longer than the threshold with no reply, tells every admin once, and marks each message as reminded. A second run says nothing new, and a message answered before the run is left alone.

The threshold is 24 hours by default, set by `REMINDER_UNANSWERED_HOURS`. A day, because a contact message is not urgent the way a chat is, and a reminder that arrives an hour after a message trains an admin to ignore the next one. A single run can be tried by hand with `--hours=2`.

The command is on the scheduler every ten minutes, which is the cadence the demo host keeps. On a host that runs `php artisan schedule:run` every minute, nothing else is needed. On a host that calls commands directly, one line per cadence:

```
*/10 * * * * cd ~/skills_hub && php artisan skills-hub:notify-unanswered
0    * * * * cd ~/skills_hub && php artisan skills-hub:demo-clean
```

The demo seeds no contact messages, and a message a visitor writes is removed by the cleanup within the hour, so nothing there grows old enough to be reminded about: the reminder is exercised by a test or by seeding an old message locally, not by waiting on the demo.

## On a phone

The public header collapses into a menu button, and the navigation becomes a sheet: the site's mark and the control that closes it on one line at the top, the links as full-width rows with the current page marked in the brand colour, the categories opening as an indented list inside the sheet rather than as a floating box, and the language switch pinned to the foot instead of trailing the links with empty space under it. The sheet is as wide as the screen allows (86% of it, up to 340px), it scrolls if the list ever outgrows the screen, and it comes in from the reading edge, so Arabic opens it from the left. While it is open the page behind it is dimmed, cannot be scrolled and cannot be tapped; the backdrop, the sheet's own close control and the Escape key all close it. The dim layer lives inside the header, under the sheet, because the header carries a z-index of its own and anything placed outside it paints over the sheet rather than under it. The bell is not in the sheet: it stands beside the menu button in the header, where a notice is one tap away.

The bell's panel is a sheet on a phone too: the screen's width less a 12px margin on both sides, placed under the header, inside the viewport with no clipping, and the page behind it held still while it is open. On a wide screen it stays a 366px card anchored under the bell. The panel is moved into the body the first time it opens, so the script finds it by the id its button points at; a lookup inside the menu found nothing after the move and left a panel that opened once and never closed.

## Site settings

**Dashboard → Site settings** holds what the site calls itself and how it looks. Every page reads that one row, so a change appears everywhere at once.

| Setting | Where it shows |
| --- | --- |
| Site name | The browser tab, the header, the footer and the emails the site sends. |
| Primary colour | Buttons, links and highlights. It is written as one `--brand` CSS variable, so the public stylesheet reads it instead of naming the orange. |
| Logo | The public header, and the dashboard's own brand block. PNG, JPG, WEBP or SVG up to 1 MB; a wide picture works best. |
| Tab icon | The browser tab and the home-screen icon. A square PNG or ICO up to 512 KB. |
| Email, phone, social links | The footer and the contact page. With the phone empty, the contact page prints the email alone rather than a placeholder number. |

The page is two forms, one for the site's own details and one for the contact details, and each has its own **Save**. A save carries only its own section: the other section's fields are neither validated nor written, so a wrong address in the contact details never stands in the way of the site's name, and the logo and tab icon are only ever sent by the form that owns them. The answer comes back in the section that was saved, and the section's own button shows it is saving. Both forms work without JavaScript: each is an ordinary submit that returns to the page with its own message.

A blank or unreadable value falls back to what the site shipped with, so a half-saved or restored database still draws a site. Both dashboard roles can open the page; a student cannot, and gets the same 404 as every other dashboard page.

## Exam attempts and retakes

An attempt is one timed sitting for one student on one exam. Selecting **Start exam** uses an attempt. Leaving the page and returning continues that same attempt, and the timer keeps running. If the timer runs out, the exam grades the answers saved so far.

Each exam allows one attempt by default. An admin can set **Attempts allowed** to anywhere from 1 to 10 when creating or editing an exam under **Dashboard → Exams**. **Block self-service retakes after a pass** is on by default. It keeps a passing result from being replaced by an unnecessary retake and stops students from repeating an exam they have already passed. If the admin turns it off, students can use any attempts they still have after passing.

If something went wrong, an admin can grant one more try, even after a pass. Go to **Dashboard → Students**, open that student's scores, and use the unlock button next to the exam.

The public demo uses one shared student account. Its sample exam allows 10 attempts and leaves the after-pass restriction off so the next visitor can still try it. The scheduled command is `php artisan skills-hub:demo-clean`, once an hour; set `DEMO_RESET_MINUTES` to match the host's schedule, and see [The demo](#the-demo) for what a cleanup does and does not touch. A visitor's own attempt is a row the cleanup removes, so while somebody is sitting an exam the cleanup waits for the next run rather than deleting the attempt under them.

## Stack

PHP 8.3 or newer, Laravel 13 (Fortify for auth, Sanctum for API tokens), MySQL 8, Blade, Bootstrap 4, Laravel Mix.

## Running it locally

You need PHP 8.3 or newer with `pdo_mysql` and `pdo_sqlite`, Composer, and MySQL 8. Node and npm are only for changing the CSS or JS; the compiled assets are committed in `public/`.

1. Clone, install the PHP dependencies and create the environment file:

   ```bash
   git clone https://github.com/Noura-Saad19/skills_hub.git
   cd skills_hub
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

2. Create an empty MySQL database for the app, for example `skillshub_local`, and set it in `.env` along with a user that can reach it:

   ```env
   DB_DATABASE=skillshub_local
   DB_USERNAME=your_local_db_user
   DB_PASSWORD=your_local_db_password
   APP_URL=http://127.0.0.1:8000
   ```

3. Build the schema, add the sample content and create your own admin account:

   ```bash
   php artisan migrate
   php artisan db:seed --class=LocalDemoSeeder
   php artisan skills-hub:local-admin
   ```

4. Serve it and open http://127.0.0.1:8000. The dashboard is at `/dashboard`.

   ```bash
   php artisan serve
   ```

Mail is `log` in `.env.example`, so verification and reset links are written to `storage/logs/laravel.log` rather than sent. Read the newest one with `grep -o 'http://127.0.0.1:8000/email/verify[^ "<]*' storage/logs/laravel.log | tail -1`.

Notifications are written to the database and, when Pusher is configured, pushed to the reader's open pages. Nothing else is needed to run them locally: without Pusher the bell still shows them.

Run the tests with `vendor/bin/phpunit`. The suite uses in-memory SQLite and never touches your MySQL database.

## Configuration

Every value below lives in `.env`. After changing one, run `php artisan config:clear`, or a cached config keeps the old value.

| Key | What it does |
| --- | --- |
| `APP_URL` | The address you open the site at. Verification links and the broadcasting auth endpoint are built from it. |
| `DB_*` | MySQL connection: host, port, database, user, password. |
| `MAIL_MAILER` | `log` writes messages to `storage/logs/laravel.log`; `smtp` sends them through `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`. Mailtrap is `smtp`. |
| `MAIL_FROM_ADDRESS` | The sender on every message. |
| `BROADCAST_DRIVER` | `log` writes the live exam notice to the log and prints no browser script; `pusher` sends it to signed-in students and needs the five `PUSHER_APP_*` values, with the cluster matching the Pusher app. |
| `QUEUE_CONNECTION` | `sync` runs queued work inside the request; `database` needs `php artisan queue:work`, or the exam notice is never sent. |
| `SANCTUM_EXPIRATION` | Minutes an API token stays valid. Default 43200, thirty days; `null` turns expiry off. |
| `DEMO_MODE` | `true` closes sign-up and password recovery, creates two demo accounts and offers them as one-click sign-in on the login page. Off by default. |
| `DEMO_STUDENT_EMAIL`, `DEMO_STUDENT_PASSWORD`, `DEMO_ADMIN_EMAIL`, `DEMO_ADMIN_PASSWORD` | The accounts the demo login offers and the seeder creates. |
| `DEMO_RESET_MINUTES` | The cleanup interval shown in the demo, in minutes. This setting does not schedule the command. Set the host to run `php artisan skills-hub:demo-clean` at the same interval. Default 60. |
| `APP_DEBUG` | `true` shows stack traces in the browser. On locally, off on any host others can reach. |

### The demo

A demo installation is put right by two commands, and they are not the same tool.

`php artisan skills-hub:demo-clean` is the one the host runs, once an hour. It removes the rows that are not in a recorded copy of the demo, writes the copy back over the rows a visitor changed, and deletes the pictures a visitor uploaded. Nobody is signed out and no id changes, so a page a visitor has open still works and "3 days ago" stays "3 days ago". It refuses to run unless `DEMO_MODE` is on and unless a copy has been recorded, and it stands aside for one run while a visitor is still sitting an exam, so nobody loses an attempt to the clock.

`php artisan skills-hub:demo-baseline` records that copy: one row per row, with its contents, for every table a visitor can write to. Run it once on a demo that looks the way it should. `--fresh` replaces a copy that is already there, which is what to do after deliberately changing the demo's content.

`php artisan skills-hub:demo-reset` is the manual recovery path for a demo that has drifted badly. It empties the content, the attempts, the messages and their answers, and the accounts, seeds the sample content again, deletes uploaded pictures, and records a fresh copy as its last step, so the cleanup that follows it has something true to compare against. The answers go with the messages they belong to, and any answer whose message is already gone is removed too, so an answer can never turn up on a message written later.

Both refuse to run unless `DEMO_MODE` is on. The exam page and the banner say how often the cleanup runs.

> **Content added to the live demo by hand is removed by the next cleanup.** That includes a category, a skill or an exam an admin created through the dashboard: to the cleanup it is a visitor's row. If the demo is meant to keep something new, add it to the seeder and deploy, or add it and then run `php artisan skills-hub:demo-baseline --fresh` on the server.

The app is on Laravel 13 and `composer audit` reports no advisories. It is still a demo built for a portfolio and code review: before it holds real accounts or real exam results, change the demo accounts' passwords, turn `DEMO_MODE` off and give it a real mail transport.

How the exam flow, the pages, the uploads and the API tokens actually work is in [docs/implementation-notes.md](docs/implementation-notes.md).

A deploy goes back the same way it came: the live install is a git checkout plus a `composer install`, and each deploy leaves one tarball of the tree it replaced, so [docs/rolling-back.md](docs/rolling-back.md) is the whole procedure.

## Demo accounts (DEMO_MODE)

With `DEMO_MODE=true` the login page carries a **Demo accounts** box that signs you in as a seeded demo account with one click, no password to type. There are two: a student and an admin.

The demo banner links to sign-in without showing account credentials. The demo login only ever accepts the seeded demo accounts. They are listed in `config/demo.php` and created by `skills-hub:demo-seed`; the role comes from the button you press, and the account comes from that config, so no form input can choose an email and anything else answers 404.

The password and app-access controls are hidden on a demo account and refused by the server, because one visitor changing the password would lock everyone else out of the shared student login. The cleanup puts the demo passwords back either way: the account rows are part of the recorded copy, so a change to one is written back over on the next run.

Before the site is used for real, change the demo accounts' passwords and set `DEMO_MODE=false`. With the flag off the demo route answers 404, the box and the banner disappear, and sign-up and password recovery stop being closed.
