## ADDED Requirements

### Requirement: A person at several clients links through the organisation they chose (REQ-CSW-001)

When the contact persons of more than one client carry a client account's verified e-mail address, the client link SHALL link the account through the contact of the client the person chose; without such a choice (none, or one of a client they are no longer a contact of) it SHALL keep the client the account already reads while the person is still a contact of it, and only then SHALL it take the first of those clients by client id. A client that adds the person's address to one of its contacts SHALL NOT move an existing link. Exactly one such contact SHALL link as before, and no such contact SHALL remove the client claims.

#### Scenario: A person at two clients reads the first until they choose
@e2e exclude covered by ClientContactLinkTest::testAPersonAtTwoClientsLinksThroughTheChosenOne (phpunit): no choice links client-a, a choice of client-b links client-b, a choice of a stranger links client-a

- **GIVEN** a verified account whose address is on a contact of `client-a` and on a contact of `client-b`
- **WHEN** the person signs in without having chosen an organisation
- **THEN** the client claims name `client-a` and its contact
- **AND** once the person chose `client-b`, the claims name `client-b` and its contact

#### Scenario: A second client adding the address does not move an existing link
@e2e exclude covered by ClientContactLinkTest::testAPersonAtTwoClientsLinksThroughTheChosenOne (phpunit): data rows 'no choice: the existing link to b is kept' and 'the choice wins over the existing link'

- **GIVEN** a verified account that reads `client-b` and has chosen no organisation
- **WHEN** `client-a`, whose id sorts first, adds a contact with the same address
- **THEN** the next sign-in still links the account to `client-b`

### Requirement: A person at several clients switches the organisation they read (REQ-CSW-002)

The portal SHALL list the organisations a client account's person is a contact of, each with its name and whether the account reads it now. Choosing one SHALL store the choice and restamp the client claims from that organisation's contact. A choice of a client whose contact persons do not carry the account's verified address SHALL be refused (403) without writing anything; a choice that cannot be stored SHALL answer a server error (500), not a refusal.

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
