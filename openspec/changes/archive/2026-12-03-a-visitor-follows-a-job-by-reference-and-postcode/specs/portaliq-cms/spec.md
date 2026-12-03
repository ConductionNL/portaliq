## ADDED Requirements

### Requirement: A visitor may look up one record by its reference and a postcode

Portaliq MUST offer `GET /api/content/lookup` to a visitor who is not signed in, on a portal
whose content is public. It MUST ask the named app's provider `lookupByReference` only for a
well-formed reference (letters, digits and dashes, 3 to 40 characters) and a Dutch postcode, and
MUST return only the title, facts and sections of the answer. Every miss (bad input, an app
without the method, a failing app, no match) MUST answer the same 404, MUST count toward the
brute-force throttle, and no answer MAY be cached.

#### Scenario: The right number and postcode
- GIVEN planninq answers ZI-2026-0917 at postcode 2999DA
- WHEN a visitor asks for `ZI-2026-0917` and `2999 da`
- THEN the answer holds the project's title, facts and steps, and no documents or actions

#### Scenario: The right number with another postcode
- GIVEN the same project
- WHEN a visitor asks for `ZI-2026-0917` and `2999 DB`
- THEN the answer is 404, the same as for a number that does not exist

### Requirement: The page a lookup form opens may show the app's answer

Site widget `nlLookupAnswer` MUST read the reference and the postcode from the page address
(fields `reference` and `postcode`, or the names the author sets), ask the lookup endpoint in the
page language, and show the title, the facts and the sections; with nothing to ask it MUST ask
for both values, and with no match it MUST say nothing was found.

#### Scenario: Mijn Zuidwaard, "Stand bekijken"
- GIVEN the Mijn Zuidwaard start page with the lookup block
- WHEN a visitor enters ZI-2026-0917 and 2999 DA and presses "Stand bekijken"
- THEN `/stand-van-je-klus` shows "Warmtepomp Dijkweg 14", where it stands, the next appointment and the engineer
