## ADDED Requirements

### Requirement: A dropdown of the resident menu may close with a counted line
A portal's `residentMenu` MAY declare `summaries`, keyed by the name (`app:page`) of an item that has a count under `residentMenu.badges`, each with `texts` (a text per language code) and optional `counts` (named counts, each a `where` over the item's counted rows). The portal SHALL keep only keys that name an item, at most 10 of them, texts under language codes, and at most 5 named counts; the name `count` is reserved for the item's own counted rows. While the menu stands in the header bar, a dropdown SHALL end with the line of its first summarised item that has counted rows, in the page language, with `{count}` and each named count filled from the rows the badge counts. A dropdown with no summarised item with counted rows SHALL draw no line.

#### Scenario: the Tickets flyout closes with its count
- **GIVEN** mijn-conduction summarising `pipelinq:organisationRequests` as "{count} open, {waiting} wachten op jou", with waiting the rows in status `awaiting_customer`
- **WHEN** a signed-in client reading Dutch with three open tickets, one awaiting the customer, opens the Tickets dropdown in the header bar
- **THEN** the dropdown ends with the line "3 open, 1 wachten op jou"

#### Scenario: nothing counted, no line
- **GIVEN** the same summary
- **WHEN** the client has no counted tickets
- **THEN** the Tickets dropdown draws no counted line

#### Scenario: a summary of something that is not an item is dropped
- **GIVEN** `summaries` with a key that is not an `app:page` name, or a named count called `count`
- **WHEN** the portal projects its resident menu
- **THEN** that key or that named count is not in the projected summaries
