## ADDED Requirements

### Requirement: The strip card on the overview links to its bookings (REQ-CSP-011)

When mijn-conduction's overview shows a strip card, the card MUST end with a link "Bekijk alle boekingen" ("See all bookings" in English) to the Strippenkaarten folder (`/documenten/strippenkaarten`), where the client finds the bookings. Board: conduction/PtHome ("Bekijk alle boekingen").

#### Scenario: A client with a strip card
@e2e exclude covered by the node spec tests/mijn-conduction-site-links.spec.mjs 'the strip card on the overview links to all bookings, as board conduction/PtHome draws it' (the configured link and its page); nlOwnBalance draws a configured link, as tests/e2e/mijn-support-hours-this-month.spec.ts checks for the support hours card
- GIVEN a client of Gemeente Zuiddrecht with strip card SK-2026-B
- WHEN Fatima opens the overview in Dutch or in English
- THEN the Strippenkaart block ends with "Bekijk alle boekingen" or "See all bookings", and the link opens the Strippenkaarten folder
