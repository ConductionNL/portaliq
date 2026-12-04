# portal-contribution-contract Delta: session-party-reaches-the-case-app

## ADDED Requirements

### Requirement: A create action may name the field that holds the session's party

A create action MAY declare `partyField`, a plain property name. When it does, the portal SHALL write the party the session files for into that field, over any value the client sent: `kvk:<8 digits>` for an eHerkenning session that carries its company's KVK number, else `subject:<subjectRef>`. A create without a session SHALL NOT write the field, and a value that is not a plain property name SHALL stamp nothing.

#### Scenario: A company files as its company
@e2e exclude covered by SessionPartyFieldTest
- **GIVEN** dossiq's case create declares `partyField: portalParty`
- **WHEN** an employee of KVK 12345678 signed in with eHerkenning files a case
- **THEN** the case's `portalParty` is "kvk:12345678"

#### Scenario: A resident files as themselves
@e2e exclude covered by SessionPartyFieldTest
- **GIVEN** the same action
- **WHEN** a resident signed in with DigiD files a case
- **THEN** the case's `portalParty` is "subject:" followed by their subject reference

#### Scenario: The client cannot choose the party
@e2e exclude covered by SessionPartyFieldTest
- **GIVEN** the same action
- **WHEN** the client sends its own `portalParty` "kvk:99999999"
- **THEN** the stored value is the session's party
