# portal-my-cases Delta: session-party-reaches-the-case-app

## ADDED Requirements

### Requirement: A company session lists the cases filed for its company

An eHerkenning session that carries its company's KVK number SHALL also list, from every case collection that declares a party field (`mandateField`), the cases whose party is that company (`kvk:<number>` or the bare number), each once. Any other session SHALL list its own cases only, and a branch session its branch's cases only.

#### Scenario: A colleague's case of the same company is listed
@e2e exclude covered by PortalCaseListReaderTest
- **GIVEN** two employees of KVK 12345678, and a case the first filed with `portalParty` "kvk:12345678"
- **WHEN** the second signs in with eHerkenning for that company and opens Mijn zaken
- **THEN** the case is on the list

#### Scenario: A resident reads no company's cases
@e2e exclude covered by PortalCaseListReaderTest
- **GIVEN** a resident signed in with DigiD
- **WHEN** they open Mijn zaken
- **THEN** no collection is read by party
