# Proposal: example-site-pages-per-locale

## Why

The demo setups are Dutch first and English second (WORKSPACE-TYPES, 2 Dec 2026). The site
renderer already serves a page in the reader's language when the portal holds the same route
in more than one locale (ContentLocale), but the example-site installer keys a page by its route
alone. A declaration with `/contact` in `nl` and in `en` installs only the first; the second is
counted as "kept". So no example site can ship English pages.

## What changes

- The installer tells a page apart by its route and, when the page names a locale that is not
  the portal's first, by that locale too. A page in the first locale or without a locale keeps
  its bare route as key, so sites installed before still match on a rerun and on remove.
- `mijnoverheid-voorbeeld` (the ministry's citizen portal) ships its seven pages and its five
  menus in English as well; the Dutch menus name locale `nl` so an English reader gets the
  English set.

## Not in this change

- The portal object itself (footer description and colophon, sign-in labels, help) is one row
  and stays Dutch.
