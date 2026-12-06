# Proposal: organisation-card-note-facts

## Why
Board kvk/PtHome closes "Je organisatie" with "Ingeschreven op 3 december 2026"; the live card says a fixed "Gegevens uit het Handelsregister." (compdiff: structure `title meta / meta / number / meta / deadline` vs without the dated line).

## What changes
- The organisation card's `note` (and `notes`) may name the company's facts as `{fact}` placeholders, with `|date`, filled from the session's `organisationFacts` the way `detailsRecord` fills its texts (`filledFrom`). A note whose every placeholder is empty is left out. A note without placeholders reads as before.
- mijn-kvk: note "Ingeschreven op {registeredOn|date}" (en "Registered on {registeredOn|date}"); the kvk seed gives Fenna's account a `registeredOn` claim.

## Impact
portaliq greeting.js (organisationCardFor), mijn-kvk.json, node spec. Stacked on details-from-linked-record (filledFrom).
