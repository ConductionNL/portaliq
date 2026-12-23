## ADDED Requirements

### Requirement: A person at several clients links through the organisation they chose (REQ-CSW-001)

When the contact persons of more than one client carry a client account's verified e-mail address, the client link SHALL link the account through the contact of the client the person chose, and SHALL link it through the first of those clients by client id while the person has chosen none or chose a client they are no longer a contact of. Exactly one such contact SHALL link as before, and no such contact SHALL remove the client claims.

#### Scenario: A person at two clients reads the first until they choose
@e2e exclude covered by ClientContactLinkTest::testAPersonAtTwoClientsLinksThroughTheChosenOne (phpunit): no choice links client-a, a choice of client-b links client-b, a choice of a stranger links client-a

- **GIVEN** a verified account whose address is on a contact of `client-a` and on a contact of `client-b`
- **WHEN** the person signs in without having chosen an organisation
- **THEN** the client claims name `client-a` and its contact
- **AND** once the person chose `client-b`, the claims name `client-b` and its contact

### Requirement: A person at several clients switches the organisation they read (REQ-CSW-002)

The portal SHALL list the organisations a client account's person is a contact of, each with its name and whether the account reads it now. Choosing one SHALL store the choice and restamp the client claims from that organisation's contact. A choice of a client whose contact persons do not carry the account's verified address SHALL be refused without writing anything.

#### Scenario: The person lists and switches their organisations
@e2e exclude covered by ClientOrganisationSwitchTest::testOrganisationsListsEveryClientOfThePersonWithItsName and testChoosingAClientStoresTheChoiceAndRestampsTheClaims (phpunit)

- **GIVEN** a verified account whose address is on contacts of `client-a` (read now) and `client-b`
- **WHEN** the person lists their organisations and chooses `client-b`
- **THEN** the list names both, `client-a` as the one read now
- **AND** the choice is stored and the client claims name `client-b`

#### Scenario: A client the person is no contact of is refused
@e2e exclude covered by ClientOrganisationSwitchTest::testAClientThePersonIsNoContactOfIsRefusedAndNothingIsWritten (phpunit)

- **GIVEN** a verified account whose address is on contacts of `client-a` and `client-b` only
- **WHEN** the person chooses `client-x`, or an unverified account chooses `client-b`
- **THEN** the choice is refused and no claim is written
