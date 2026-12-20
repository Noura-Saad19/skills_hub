# Rolling back a deploy

The live install is a git checkout plus a `composer install`, so a rollback is a
checkout of the previous commit and the same install again. No release tarball
is kept: the git history holds every release, and a second copy on the server
only competes for the disk quota the three demos share.

```sh
cd ~/skills-hub
git log --oneline -5                 # find the commit to go back to
git checkout <sha>
rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
composer install --no-dev --optimize-autoloader --no-interaction
php artisan config:clear && php artisan view:clear && php artisan route:clear
```

Two things to know before running it:

- **Migrations do not roll back with the code.** If the deploy you are undoing
  added a migration, the old code runs against the new schema. Check
  `php artisan migrate:status` and decide separately.
- **Uploaded pictures live outside git.** They are under `public/uploads`, so a
  checkout leaves them alone. A rollback of the code does not touch the demo's
  content either; `php artisan skills-hub:demo-reset` is what puts that back, and
  it records a fresh copy of the demo for the cleanup that follows.

The site is served at `https://project-demo.alwaysdata.net/skills-hub/`, and
`APP_URL` must keep that path or every generated asset URL points at the account
root, which no longer answers.
