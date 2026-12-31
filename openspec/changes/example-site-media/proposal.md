# The Zuiddrecht example site shows a rights-free photo with each news item

## Why
The four Zuiddrecht news items showed a grey "Foto: ..." placeholder, so the demo site did not look
like a real municipal website.

## What changes
- Four CC0 photos from Wikimedia Commons ship in `lib/Settings/sites/zuiddrecht-media/`, with their
  source, author and licence in `SOURCES.md`.
- A site declaration may carry a `media` list. The installer creates a media item per entry, attaches
  its `file` from the site's media folder, and turns each news item's `photoKeys` (media titles) into
  `photoRefs` of `media:<id>`, the only form the news reader accepts.
- The media schema gains a `description` for the source line (schema version 0.3.0, register 0.282.0).

## Out of scope
Other example sites, and a media library upload for editors.
