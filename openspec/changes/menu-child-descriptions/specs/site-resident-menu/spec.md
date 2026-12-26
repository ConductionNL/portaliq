## ADDED Requirements

### Requirement: A dropdown item of the resident menu may carry a one-line description
A portal's `residentMenu` MAY declare `descriptions`, keyed by an item name (`app:page`, a section) or by a plain link's in-site route (`/aanvragen`), each a text per language code. The portal SHALL keep only keys that name an item or an in-site route (never `//host`), at most 40 of them, and only language-code keys with a non-empty text. While the menu stands in the header bar, a dropdown item SHALL show its description under its name, in the page language or else that language without its region, and never in another language. An item without a description SHALL draw as before.

#### Scenario: the Tickets flyout describes its children
- **GIVEN** mijn-conduction with descriptions for `pipelinq:organisationRequests` and `/aanvragen` in nl and en
- **WHEN** a signed-in client reading Dutch opens the Tickets dropdown in the header bar
- **THEN** each of the two items shows its Dutch line under its name

#### Scenario: no description in the page language
- **GIVEN** an item described only in `nl`
- **WHEN** the page language is `en`
- **THEN** the item shows only its name

#### Scenario: a key that names no item is dropped
- **GIVEN** `descriptions` with the key `//evil.example`
- **WHEN** the portal projects its resident menu
- **THEN** that key is not in the projected descriptions
