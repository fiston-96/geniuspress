# Backing up, exporting and importing a site

Your data belongs to you. GeniusPress offers two tools, under **System → Backup** (administrators only):

| | Full backup | Export |
|---|---|---|
| Used to | Put **this** site back into a saved state | Move the content to **another** installation |
| Contains | The whole database (accounts, store and settings included), every uploaded file and the store's receipts | Pages, posts, media, theme and public settings |

## Full backups

- **Back up now** creates a backup, kept on the server and never public. Download one from time to time: a copy on the same server does not protect you from that server failing.
- **Automatic backup**: every day or every week, keeping as many recent ones as you choose. On a website hosted by GeniusPress, it runs daily with nothing to set up. It works without cron, thanks to visits to the site; a site with very few visits should use the secret address shown under *Scheduled tasks*.
- **Restore** puts the whole site back into the chosen state. The current state is backed up first, then you need to sign in again. The restore happens in one block: if it fails along the way (power cut, damaged file), the site stays as it was.
- Each backup is **signed** by your site: a backup modified after it was created is rejected. A backup from another site is still accepted.
- On a website hosted by GeniusPress, the number of backups kept is limited (7 automatic, 3 manual), and a backup larger than your plan is not restored.

A full backup contains personal data and private settings: store the file somewhere safe. The `APP_KEY` from the `.env` file is **never** in it: keep it separately. Without it, the provider keys saved in the backup cannot be read on another server, and you need to enter them again.

On the command line: `php artisan geniuspress:backup`, and to restore: `php artisan geniuspress:backup --restore=backup-name.zip`.

## What the export contains

| Included | Not included |
|---|---|
| All pages, in all languages, with their translation links | User accounts and passwords |
| Unpublished drafts | The AI assistant's API key |
| Search engine settings (title and description) | Version history |
| Media (images, PDFs) and their alternative texts | Plugins (to be reinstalled on the new site) |
| Posts, with their categories, tags and featured images | |
| Theme layouts (header, footer, post, archive…) and their display conditions | |
| Site settings: name, tagline, colors, font, languages, menus, blog, organization presentation | |

## From the administration area

**Backup menu** (administrators only):

- **Export the site**: a file named `site-name-date.zip` is downloaded.
- **Import a site**, with two modes:
  - *Add to the current site*: the imported pages and posts are added. An address that is already in use gets a suffix (`accueil-2`), and your home page stays the same. Categories with the same address are reused.
  - *Replace pages with the same address*: for **restoring a backup**. Existing pages are overwritten and the imported home page is used.
  - *Also import the settings* checkbox: name, colors, font and languages of the exported site.

The maximum size of an uploaded file depends on your host (it is shown on the page). For a large site, use the command line.

## Moving a site to a new installation

At the last step of the installation, choose the starting point **"Import a site"** and provide the zip file. The new site takes over all the pages, media and settings, except the name you have just entered.

From the command line:

```bash
php artisan geniuspress:install --import=my-site.zip …
```

## From the command line

```bash
php artisan geniuspress:export                      # into storage/app/private/exports/
php artisan geniuspress:export /backups/site.zip
php artisan geniuspress:import site.zip             # add to the current site
php artisan geniuspress:import site.zip --replace   # restore a backup
php artisan geniuspress:import site.zip --no-settings
```

For an automatic nightly export, add this command to your server's scheduler (cron).

## Security

The import never trusts the contents of the archive:
- only the expected files are read, with no raw extraction and no `../`-style paths;
- media are checked like a normal upload: allowed types, size, and SVG images rewritten without anything executable;
- page content is cleaned just as in the builder: no scripts, no `javascript:` links;
- settings are validated one by one, and an API key found in the archive is ignored;
- links to images are rewritten to point to the new files.

A non-blocking problem (rejected media, unknown language...) is reported under **Things to check** after the import.
