# Design: site-french-and-german

## One rule for a language a module does not carry

Today a module asks "is it English?" and otherwise reads Dutch. With a portal that offers fr and
de that mixes three languages on one French page. The rule becomes: a module reads the page's
language when it carries it, else English. Dutch is read only when the page is Dutch.

`src/shared/readingLanguage.js` holds it:

- `textLanguage(locale, carried = ['nl', 'en'])`: the first two letters of `locale` when
  `carried` holds them, else `en`;
- `formatTag(locale, carried = ['nl', 'en'])`: the BCP 47 tag dates and numbers use for that
  text language (`nl-NL`, `en-GB`, `fr-FR`, `de-DE`), so the month name always matches the
  words around it.

Each module that today writes `locale === 'en' ? 'en-GB' : 'nl-NL'` or picks `strings.en` /
`strings.nl` calls these instead. For nl and en nothing changes.

## French and German catalogues outside the entry

The site entry has a size budget (`scripts/check-site-chunks.js`); `en.json` was removed from
it for 28 KB. `fr.json` and `de.json` sit next to `nl.json` but are loaded with a dynamic
`import()` (one chunk per language) before the shell renders, only when the page language is
fr or de. Until the chunk arrives, or when it fails, the translator reads English.
`tests/site-i18n-bundles.spec.mjs` keeps fr and de key-for-key equal to en.

## Content

Page rows and menus per locale already exist; Mijn Lindenmark adds `fr` and `de` rows for `/`,
the footer menus and the footer's information pages. Pages without a row in fr or de fall back
to the portal's first locale (nl) as today; the change does not alter that fallback.
