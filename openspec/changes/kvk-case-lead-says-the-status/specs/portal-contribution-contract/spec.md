## ADDED Requirements

### Requirement: The Mijn KVK case lead says what the status means
The mijn-kvk portal's head over an open case SHALL end its intro with the case's public status description when
the case carries one, and SHALL read as before when it carries none.

#### Scenario: A registration under assessment
- **GIVEN** case HR-2026-0412 in status Beoordeling, whose public description is "Je opgave is gecontroleerd. We nemen nu een besluit."
- **WHEN** Fenna opens the case in Mijn KVK
- **THEN** the lead reads "Ontvangen op ... Je hoort uiterlijk ... van ons. Je opgave is gecontroleerd. We nemen nu een besluit."

#### Scenario: A status without a public description
- **GIVEN** a case whose status has no public description
- **WHEN** the applicant opens it
- **THEN** the lead reads "Ontvangen op ... Je hoort uiterlijk ... van ons." as before
