# Getting started

This guide starts from a freshly [installed](../installation.md) site and goes all the way to opening it.

## The admin area

Open `/admin` after your site's address and sign in. The menu on the left is grouped by use:

| Group | What you do there |
|---|---|
| Content | Pages, posts, media, messages received, comments |
| Shop | Till, sales, products, stock… (if the shop is enabled, see [Running your shop](shop.md)) |
| Design | Site templates, theme (header, footer…), appearance |
| Marketing | Statistics, newsletter, redirects |
| System | Plugins, backup, updates, users, settings |

Everyone only sees what their role allows.

## Starting from a template

**Design → Templates** offers complete sites, sorted by industry. You can visit each one before installing it. Installing adds its pages, photos and theme; you then replace the texts with your own.

You can also start from an empty page, or ask the AI assistant for a first version (see [Building your pages](building-pages.md)).

## Setting the site's identity

- **System → Settings**: name, tagline, logo, colors, fonts, style of headings, links and buttons, languages, **time zone**, search engines, address that receives form messages. A color changed here changes everywhere it is used. The time zone (suggested from your device, or from your country on a hosted site) sets the time of sales, the days of reports and scheduled publishing.
- **Settings → E-mails**: server that sends the site's e-mails (form messages, forgotten passwords, newsletter, orders). On a site you installed yourself, nothing goes out until it is set up: enter the SMTP settings of your domain's mailbox, then click *Test*. The password is encrypted and never shown again.
- **Design → Appearance**: menus (each link's address is chosen from the site's pages, or typed for an external link), site icon, simple header and footer.
- **Design → Theme**: header and footer built in the builder, post layout, page not found, popups.

## Preparing out of sight

Under **Settings → Maintenance mode**, tick *Show “Coming soon” to visitors*: while signed in, you see the site normally. During preparation, also untick *Allow search engines to index the site*.

## Working as a team

**System → Users**: each person receives an invitation by e-mail and chooses their own password.

| Role | Rights |
|---|---|
| Administrator | The whole site: content, theme, settings, users, backups |
| Editor | All pages, all posts, categories and media |
| Author | Their own posts and media |

A shop role (manager, cashier, stock keeper, accountant) can be added.

## Before opening

1. Read the site again on a phone.
2. Send yourself a message with the contact form: it should arrive in **Messages** and in your mailbox (if not, see **Settings → E-mails**).
3. Fill in the title and description of each page (**SEO settings** in the builder).
4. Make a first [backup](backup.md) and choose an automatic backup.

## Statistics and cookies

**Marketing → Statistics** shows the site's audience (page views, visitors, most viewed pages, sources, devices) over 7, 30 or 90 days. It is measured without cookies or personal data: no banner is needed. Your own visits, while signed in, and robots are not counted.

You can add Google Analytics (its `G-…` ID) or another tracking code (advertising pixel…). These tools set cookies: a consent banner then appears by itself, and they only load after "Accept". Enter your privacy page; a link to `#cookies`, in the footer for example, lets visitors change their mind.

## Redirects

When a live page or post changes address, the old address automatically leads to the new one (301 redirect): links already shared keep working. **Marketing → Redirects** lists them and lets you add more (addresses from an old site, a printed link…).
5. Turn maintenance mode off and allow indexing.
