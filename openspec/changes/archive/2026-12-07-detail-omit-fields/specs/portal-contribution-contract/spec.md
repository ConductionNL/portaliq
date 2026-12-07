## ADDED Requirements

### Requirement: A portal may leave fields out of a detail block
A portal's `blockLayout` entry for a `detail` block MAY carry `omit`, a list of at most 20 field names. The site SHALL
NOT draw those fields in that block. Names that are not field names, and repeats, SHALL be dropped; on another block
type `omit` SHALL be dropped. A detail block without `omit` SHALL show every field, as before.

#### Scenario: The team reads once on Fenna's case page
- GIVEN mijn-kvk's case page detail entry with `omit: ['assignedGroupPublicName']`
- AND the case's team has a public name
- WHEN Fenna opens HR-2026-0412
- THEN "Wat KVK heeft vastgelegd" has no "Behandeld door" pair
- AND the side note "Behandeld door" names the team under the handler

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose layout sets no `omit`
- WHEN a resident opens a case
- THEN the detail block shows every field, as before
