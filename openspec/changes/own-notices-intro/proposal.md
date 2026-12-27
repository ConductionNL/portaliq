# The notices card may carry a line under its heading

## Why

Board conduction/PtAccount draws one sentence under the heading of the "Meldingen" card: "Waarover
we je een e-mail of sms sturen. De bel in de kop toont alles, wat je hier ook kiest." The notices
widget (`nlOwnNotices`) has only a heading, so Mijn Conduction's account page cannot say it.
Found while comparing PtAccount with the page (portaliq#5229).

## What changes

- `nlOwnNotices` takes an optional `intro`: one line under the heading, in the portal's own words.
  Without it the card is unchanged.
- Mijn Conduction's Dutch and English account pages set it as the board words it.

## Impact

- `src/site/widgets/nlOwnNotices/` (component and editor field), `lib/Settings/sites/mijn-conduction.json`.
- No register or API change.
