## ADDED Requirements

### Requirement: A portal may word its own cards at the end of My details

A portal MAY declare `detailsCards`, at most 3 cards. A card has a `title`, at most 6 `rows` of a
`title`, a muted `meta` line and an optional in-site `route`, a closing `text` and one `link`
(`label`, in-site `route`) that stands inline where the text says `{link}`, after the text without
the placeholder. `translations` gives the heading, the rows by position, the text and the link's
`label` per language code; a translated row keeps the route of the row at its position. The shell
MUST leave out a card without a heading, a row without a title and a route that is not an in-site
path. My details MUST draw the cards after every other section, in the page's language falling back
to the card's own words; a row with a route MUST open that page, a row without one opens nothing.

#### Scenario: board zuidwaard/PtAccount, Je gegevens en privacy
- **GIVEN** Mijn Zuidwaard declares the card "Je gegevens en privacy" with the rows "Vraag om verwijdering" (to `/contact`) and "Wie wat ziet" (to `/privacy`) and the text "Wat we bewaren en hoelang staat in de {link}. Vragen? Mail privacy@zuidwaard.example." with the link "privacyverklaring" to `/privacy`
- **WHEN** Wilma opens Mijn gegevens in Dutch
- **THEN** the page ends with that card, its two rows each opening their page, and the closing line with "privacyverklaring" as a link
- **AND** in English she reads "Your data and privacy", "Who sees what" and "privacy statement"
- @e2e exclude pinned by `tests/registered-details.spec.mjs` and `PortalDetailsCardsTest`; live check in the change's tasks
