# Proposal: details-cards-from-the-portal

## Why

Board zuidwaard/PtAccount ends Mijn gegevens with a card "Je gegevens en privacy": rows that open what a customer can ask about their data ("Vraag om verwijdering", "Wie wat ziet"), each with a muted line, and a closing line "Wat we bewaren en hoelang staat in de privacyverklaring. Vragen? Mail privacy@…". No app owns these words: they are the company's own, so the portal declares them.

## What Changes

- The portal gains `detailsCards` (portal 0.63.0, register 0.170.0): at most 3 cards of a heading, at most 6 rows (title, muted line, optional in-site route), a closing line that may carry one link inline at `{link}`, and `translations` per language.
- `PortalShell` projects them (`PortalDetailsCards`): a card without a heading, a row without a title and a route that is not an in-site path are left out.
- My details draws them at the end of the page, in the page language; a row with a route opens that page.
- Mijn Zuidwaard declares the board's card, nl and en.

## Not in this change

The board's first row, "Download alles wat we over je hebben" (one zip by e-mail within an hour), and the "Alles downloaden" button above it need an export of a customer's data across apps. That does not exist, so the row is not declared: a row must not promise what nothing does.
