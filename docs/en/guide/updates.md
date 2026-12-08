# Updating GeniusPress

## In one click

For a site installed from the zip package, with a host or on your computer.

1. Open **System → Updates** (administrators). GeniusPress also looks for a new version every day and tells you in the bell.
2. Read what's new, then click **Update**.
3. Keep the page open for a few minutes. Visitors see a waiting page during the installation, often for less than a minute.

GeniusPress downloads the version, checks its signature, backs up your site, replaces its files, then upgrades the database.

| Kept | Replaced |
|---|---|
| Pages, posts, products, sales, settings, accounts | GeniusPress's code |
| Uploaded files, backups | The widgets and templates provided |
| The `.env` file, `.htaccess` files, SQLite database | The sample plugin provided |
| Your plugins, files you added to `public/` | |

Do not edit GeniusPress's own files: your changes would be replaced. Write [a plugin](../developers/plugins.md) instead.

## If something goes wrong

- **The new version does not start, or the database cannot be upgraded**: the previous version is put back by itself.
- **You closed the page or lost the connection**: if the update did not succeed, the previous version comes back by itself after a few minutes, at the next visit.
- **A problem shows up later**: the “Before update” backup is under **System → Backup**.

## When the button does not appear

| Case | What to do |
|---|---|
| Docker | `docker compose pull`, then `docker compose up -d` |
| Git repository | `git pull`, `composer install --no-dev`, `npm ci && npm run build`, `php artisan migrate --force` |
| The server refuses to replace the files | Update by hand, below |
| PHP `zip` extension missing | Enable it with your host |

A site hosted by GeniusPress is updated by us: this screen is not shown there.

## By hand

1. Make a backup under **System → Backup** and download it.
2. Unzip the new package on your computer.
3. Upload its files over those of the site, **except** `storage/`, `.env` and the `.htaccess` files.
4. Delete the `.php` files in the `bootstrap/cache/` folder.
5. Run `php artisan migrate --force`. Without a command line, restore the backup you have just made: restoring also upgrades the database.

To stop looking for new versions, add `GP_UPDATES=false` to the `.env` file.
