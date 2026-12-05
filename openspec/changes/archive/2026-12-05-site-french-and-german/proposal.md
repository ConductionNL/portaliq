# Proposal: site-french-and-german

## Why

Board frankendesk/PtHeader draws a language switch NL · EN · FR · DE, and frankendesk/PtFooter
lists Nederlands, English, Français and Deutsch. Mijn Lindenmark (example-site-mijn-lindenmark,
archived 5 Dec 2026) offers nl and en only; its proposal left French and German as a follow-up.

The content side already copes with any language a portal declares: the language switch lists
the portal's `locales`, a page row carries its own `locale`, and a page without a row in the
chosen language falls back to the portal's first locale. The site's own words do not:

- the shared catalogue (`src/shared/i18n`) has `nl` only, and English is the key;
- about 28 site modules keep their own `{ nl, en }` tables and choose `en` only for English,
  so a French reader gets Dutch from them, next to English from the catalogue;
- about 30 places format dates and numbers as `en-GB` for English and `nl-NL` for anything
  else, so a French page shows Dutch month names.

## What changes

- A language a site module does not carry reads English, never Dutch, in its words and in its
  dates and numbers, through one helper (generic).
- The shared catalogue gains French and German, loaded as their own chunk only when the page
  is in that language, so a Dutch or English visitor downloads nothing extra (generic).
- The modules on the signed-out pages (header, footer, start page, sign-in card, service
  search, link lists) gain French and German.
- Mijn Lindenmark declares nl, en, fr and de, with its start page, menus and footer pages in
  French and German.

## Not in this change

- French and German for the signed-in pages; they read English until a later change.
- Mail and notices in French or German (they follow the portal's first locale).
