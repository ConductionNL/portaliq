## Why

The Zuiddrecht demo site shows news from September and October 2026 and two notices that name fixed dates ("zaterdag 10 oktober", "maandag 12 oktober"). A visitor in December sees a closure that is long past.

## What changes

- News items of an example site may carry `{{date:N}}` and `{{datetime:N HH:MM}}` placeholders, counted in days from the day the site is read, in Amsterdam time. The catalogue resolves them when it hands out the declaration.
- Zuiddrecht's four news items are dated 21, 14, 7 and 3 days back.
- The two notices that named a weekday and date now say only the weekday, so they stay true for the days they are shown.

## Out of scope

The second acceptance criterion of the story (one notice style, a full-width bar as on board portaliq/Home) is not part of this change.

## Impact

`ExampleSiteCatalogue::byId()` returns resolved news. Other example-set fragments already use OpenRegister's own placeholders and are not touched.
