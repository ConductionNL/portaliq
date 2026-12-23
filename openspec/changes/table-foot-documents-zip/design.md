# Design: table-foot-documents-zip

## Decisions
- **POST with ids, not a query over the collection.** The table already holds
  the rows after its tab, search and filters; sending their ids keeps the zip
  equal to what the client sees, without a second filter language on the
  server. Each id is proven on its own, so a forged id adds nothing.
- **Reuse the per-row proof and provider.** The zip calls the same
  `proven()` and `CollectionDocumentsInterface::listFor()` / open path as the
  single opening, so a file that cannot be opened alone is never in the zip.
- **Built in memory, bounded.** 100 rows and 50 MB keep one request inside
  PHP's memory and time limits; the account export's mailed-link flow is not
  needed for a year of invoices. A request over the bound answers 413 with
  "Te veel documenten voor een zip; kies een kortere periode." (en: "Too many
  documents for one zip; choose a shorter period.").
- **Names.** `<row title> - <document title>.<ext>`, made safe for a file
  name; a duplicate name gets " (2)", " (3)".
- **Terms.** A document that needs accepted terms before opening
  (`terms`/`acceptTerms`) is left out of the zip; the foot never accepts
  terms on the client's behalf.

## Found while building (23 Dec)
- `CollectionDocuments::bundle()` already answers one zip per row, but only
  through an app-declared `bundle` hook that hands over a ready file; it does
  not pack. The many-row zip packs itself: per proven row, `listFor()` gives
  the entries, each entry's file is read through the same `streamOf()` the
  single `open()` uses, and ZipArchive writes them into a temp file under the
  bounds above. Add it as `CollectionDocuments::packRows()` behind a new
  interface method, so the controller stays a thin proof-and-answer layer.
- Each opened file records its download the way `open()` does
  (`recordDownload`), so the audit trail is the same as opening one by one.

## Open questions
None blocking. Rate limit: the same `AnonRateLimit` as the list (60/60).
