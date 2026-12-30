# registered-details Specification

## Purpose
A signed-in resident sees what the base registration holds about them, and a
business user sees what the KvK holds about their company. Both can ask the
organisation to correct it. Requested by the portaliq parity matrix rows
`cmp-id-brp`, `cmp-id-company`, `cmp-id-residents-at-address` and
`cmp-id-correct`.

## Requirements

### Requirement: A resident sees their own BRP record (REQ-IRD-001)

The portal SHALL show a signed-in resident the name, date of birth and address
the BRP holds for them, read through OpenRegister's person lookup at the moment
they open the section. The identifier SHALL come from the caller's own
`portalAccount` and never from the request. The portal SHALL NOT store the
record and SHALL NOT send the whole BSN or the raw lookup answer to the browser. It MAY send
the BSN masked to its last four digits (`****3021`), so the resident recognises their own
number (Ruben, 5 Dec 2026, board rijkshuisstijl/PtOverview 'Uw gegevens'); a portal note shows
it with `{bsn}`.

#### Scenario: A resident signed in with DigiD sees their details
@e2e exclude The CI instance configures no brp-haalcentraal source; tests/Unit/Service/Identity/PortalRegisteredDetailsServiceTest.php::testADigidAccountWithAValidBsnSeesItsPersonRecordAndNeverTheBsn maps a real HaalCentraal person through OpenRegister's real BrpPersonProvider class, and tests/registered-details.spec.mjs renders it.
- **GIVEN** a resident signed in with DigiD whose account holds a valid BSN as identity reference
- **WHEN** they open "My details" in the portal
- **THEN** they see their name, date of birth and address as the BRP holds them

#### Scenario: Uw gegevens shows the BSN masked
- **GIVEN** a resident signed in with DigiD whose BSN ends in 3021, on a portal whose overview note reads `BSN | {bsn}`
- **WHEN** they open their overview
- **THEN** the note reads "BSN ****3021"
- **AND** no answer the browser receives holds the whole BSN
- @e2e exclude covered by tests/block-notes.spec.mjs 'an overview note fills {bsn} with the masked BSN and drops the line without one' (node), RegisteredDetailsShapeTest::testTheBsnShowsOnlyItsLastFourDigits and PortalRegisteredDetailsServiceTest::testADigidAccountWithAValidBsnSeesItsPersonRecordAndNeverTheBsn (phpunit)

#### Scenario: A request for someone else's details is not possible
- **GIVEN** a signed-in resident
- **WHEN** they call `GET /portal/api/identity/registered-details` with another person's BSN as a parameter
- **THEN** the parameter is ignored and only their own record is returned

#### Scenario: An account without a BSN shows why nothing is there
@e2e exclude covered by tests/Unit/Service/Identity/PortalRegisteredDetailsServiceTest.php::testAPseudonymIsNotLookedUpAndSaysWhy (phpunit): no container lookup is made and the answer says no_registration_identifier

- **GIVEN** a resident whose broker supplied a pseudonym instead of a BSN
- **WHEN** they open "My details"
- **THEN** they read "Bij deze manier van inloggen kan het portaal geen geregistreerde gegevens tonen." (board MyAccountWithoutDigid), and no lookup is made

### Requirement: A business user sees their company's KvK record (REQ-IRD-002)

The portal SHALL show a business user signed in with eHerkenning the trade
name, KvK number, legal form and registered branches the KvK holds for the
KvK number on their account, read through OpenRegister's company lookup.

#### Scenario: A business user sees the company record
@e2e exclude The CI instance configures no kvk source; tests/Unit/Service/Identity/PortalRegisteredDetailsServiceTest.php::testAnEherkenningAccountSeesItsCompanyWithEveryBranch maps real KvK Zoeken rows through OpenRegister's real KvkProvider class, and tests/registered-details.spec.mjs renders them.
- **GIVEN** a business user signed in with eHerkenning for KvK number 12345678
- **WHEN** they open "My details"
- **THEN** they see the trade name, legal form and branches the KvK holds for 12345678

### Requirement: An unavailable source says so (REQ-IRD-003)

When the lookup source is missing, unconfigured or down, the portal SHALL show
that the details cannot be shown right now, and SHALL NOT show an empty record
as if the registration held nothing. The log line SHALL name the cause and
SHALL NOT contain the identifier. When the way in carries no registration
identifier at all and other apps' sections fill the page, the page SHALL say
nothing about registered details, since there is no record to miss; a source
that fails SHALL still say so.

#### Scenario: The BRP source is down
@e2e exclude covered by tests/Unit/Service/Identity/PortalRegisteredDetailsServiceTest.php::testAnUnavailableSourceSaysSoAndTheLogNeverHoldsTheBsn (phpunit): the answer says source_unavailable and the log holds the cause without the BSN

- **GIVEN** the OpenConnector source `brp-haalcentraal` is not reachable
- **WHEN** a resident opens "My details"
- **THEN** they read "Uw gegevens uit de basisregistratie kunnen nu niet worden getoond." (board MyDetails) and the log holds the cause without the BSN

#### Scenario: A customer portal's e-mail sign-in has no registration to miss
- **GIVEN** Mijn Zuidwaard, where Wilma Brands signs in with an e-mail link that carries no BSN or KvK number, and other apps add her installations, access notes and billing to Mijn gegevens
- **WHEN** she opens Mijn gegevens
- **THEN** no line says the portal cannot show registered details, as board zuidwaard/PtAccount; her sections follow the heading and its sentence
- @e2e exclude covered by tests/registered-details.spec.mjs 'My details leaves the no-identifier line out when other apps fill the page' (node) and PortalRegisteredDetailsServiceTest::testGenericAndDevAccountsHaveNoRegistrationIdentifier (phpunit)

### Requirement: A resident can ask for a correction (REQ-IRD-004)

Where the portal administrator has bound a correction form to the portal, the
section SHALL offer "Report an error in these details", opening that intake
form. Where an address investigation form is bound, the address block SHALL
offer "Something wrong at this address?". An unbound link SHALL NOT render.

#### Scenario: A bound correction form is offered
- **GIVEN** a portal whose `registeredDetails.correctionFormBinding` names a published form binding
- **WHEN** a resident opens "My details"
- **THEN** they see "Report an error in these details", and following it opens that form
- @e2e exclude covered by tests/registered-details.spec.mjs 'site: a bound correction form is a link, and an unbound one is not there' (node)

#### Scenario: No binding, no link
@e2e exclude covered by tests/registered-details.spec.mjs 'site: a bound correction form is a link, and an unbound one is not there' (an unbound portal renders no link).
@e2e exclude Same reason; tests/Unit/Service/Identity/PortalRegisteredDetailsLinksTest.php::testAnUnboundOrUnpublishedFormGivesNoLink and tests/registered-details.spec.mjs cover it.
- **GIVEN** a portal with no correction form bound
- **WHEN** a resident opens "My details"
- **THEN** no correction link is shown

### Requirement: A resident sees how many people live at their address (REQ-IRD-005)

When OpenRegister can count the people registered at the resident's address
object, the address block SHALL show that number and no names. When it cannot,
the block SHALL say the number is not available.

#### Scenario: The count is shown without names
@e2e exclude Blocked on the openregister count by address object (task T07); tests/registered-details.spec.mjs renders a given count as a number with no names.
- **GIVEN** openregister answers a count of 3 for the resident's address object
- **WHEN** the resident opens "My details"
- **THEN** they see that 3 people are registered at their address, and no name of any of them

### Requirement: A resident starts an address investigation from their details (REQ-IRD-006)

When the portal names a published form for address investigations, the address block SHALL offer "Something wrong at this address?", which opens that form with the address filled in. Without such a form the link SHALL not show.

#### Scenario: A resident reports a wrong count
- **GIVEN** a portal with a published address investigation form, and a resident whose address shows 5 registered people
- **WHEN** the resident chooses "Something wrong at this address?"
- **THEN** the address investigation form opens with their address filled in
- @e2e exclude partly covered by tests/registered-details.spec.mjs 'site: a bound correction form is a link, and an unbound one is not there' (node): the card links "Something wrong at this address?" to the bound form's address only when a form is bound; the form opening with the address filled in is not driven

#### Scenario: No form configured
@e2e exclude covered by tests/registered-details.spec.mjs 'site: a bound correction form is a link, and an unbound one is not there' (no investigation form, no link).
- **WHEN** the portal names no address investigation form
- **THEN** the address block shows no "Something wrong at this address?" link

### Requirement: My details may show the record the account is linked to

When the signed-in account carries no registration identifier but its claims link it to a register
object (`objectRegister`, `objectSchema`, `objectId`), the registered-details answer SHALL be that
object's data with `kind: record`, read from the account and never from the request. A portal that
sets `detailsRecord` SHALL draw it with that layout: the line above the title, the title, the
sentence, the organisation button, the buttons, and the main and side sections, each text filled
from the record's paths. A row, list item or section whose placeholders are all empty MUST be left
out. A portal without `detailsRecord`, and an account with a BSN or KvK number, MUST see My details
as before.

The record's data SHALL carry `_updated`, the moment it last changed: the entity's own updated moment, else the
`updated` (then `created`) moment of its `@self` metadata, given as a date or a parsable text. Without any, the
record MUST carry no `_updated` and the line above the title is left out. A card made only of notes SHALL draw a
rule under its heading, as between its notes.

#### Scenario: Fenna opens Mijn gegevens
- **WHEN** Fenna's account is linked to Bakkerij De Gouden Korst's company record and the kvk site sets `detailsRecord`
- **THEN** the title reads "Bakkerij De Gouden Korst", the cards Onderneming, Vestiging, Activiteiten and Eigenaar en bevoegdheid fill the main column and Contactgegevens, Andere registers, Wat je hier niet wijzigt and Wie gebruikt deze gegevens the side column, and the line above the title says when the record last changed
- @e2e exclude covered by tests/details-from-linked-record.spec.mjs 'the kvk site draws Fenna's company as board kvk/PtCompany' (node)

#### Scenario: A field the record does not hold
- **WHEN** the record has no website
- **THEN** the Contactgegevens card leaves the Website row out
- @e2e exclude covered by tests/details-from-linked-record.spec.mjs 'a section leaves out its empty rows, and an empty section is left out' (node)

#### Scenario: An account with a KvK number
- **WHEN** an eHerkenning account with a KvK number opens My details
- **THEN** it sees the KvK record as before
- @e2e exclude covered by PortalRegisteredDetailsServiceTest::testAnEherkenningAccountSeesItsCompanyWithEveryBranch (phpunit)

#### Scenario: A record from a magic table
- **WHEN** the linked record's entity has no updated moment but its `@self` says `updated: 2026-12-06T09:14:00+00:00`
- **THEN** the line above the title reads "Handelsregister · bijgewerkt vandaag, 09.14 uur" on that day
- @e2e exclude covered by LinkedRecordTest::testWithoutItsOwnMomentTheRecordTakesTheOneItsSelfNames (phpunit) and tests/details-from-linked-record.spec.mjs 'the kvk site draws Fenna's company as board kvk/PtCompany' (node)

#### Scenario: A card of notes
- **WHEN** the side column shows "Andere registers" with three notes
- **THEN** a rule runs under the heading and between the notes, 12px above and below each

#### Scenario: The set gives badges and the organisation button their own ink
- **WHEN** the set defines `--nldesign-website-account-task-badge-success-background`/`-color` and
  `--nldesign-website-account-greeting-organisation-color`
- **THEN** a done badge ("Nevenactiviteit") takes that background and ink, and the organisation button under the title
  takes that ink; a set without them keeps today's success tint and inherited ink

#### Scenario: A notice on a card takes the set's warning ground
- **WHEN** the kvk set names the waiting badge's ground (`--nldesign-website-account-task-badge-warning-background`, #fff3e0) and no `--nldesign-website-record-notice-background`
- **THEN** the Vestiging card's pending-change notice is drawn on #fff3e0, as board kvk/PtCompany; a set without either keeps the mixed warning tint

### Requirement: A resident's own record may be drawn as the record page (REQ-IRD-007)
A portal whose `detailsRecord` sets `person: true` MUST draw a resident's own BRP record with the same cards,
columns and buttons as a linked record (board frankendesk/PtMyData). Read for the resident themselves (never for
an employee filling a form in), the person record MUST carry their current partner and living children as
OpenRegister's family lookup minimises them (name, relation, birth year; never a BSN, a full birth date or an
address) and the contact details of their own portal account (the preferred confirmed e-mail address and
telephone number, and the message language). A row MAY end in a muted line naming its source (`meta`) or in a
link (`link`); a list MAY keep only the items whose paths hold given values (`where`); a head button MAY ask for
the export of everything (`do: exportAll`) and MAY take the danger tone. Values MAY be read as an age from a birth
year (`|age`), a language name (`|language`), a masked number with dots (`|masked`) and a Dutch postcode
with its space (`|postcode`). `columns: even` draws two equal columns.

#### Scenario: Noor opens Mijn gegevens on Mijn Lindenmark
- **WHEN** Noor Lindqvist (DigiD, BSN ending in 731, the mock BRP source) opens Mijn gegevens
- **THEN** the card "Wat wij van u weten" reads Naam, Geboortedatum, Persoonsnummer "•••• 3731", Adres
  "Kastanjehof 4, 1017 KH Lindenstad" and Gezin "Ava Lindqvist, dochter (12)", each ending in "bevolkingsregister",
  then E-mail "noor@voorbeeld.example" ending in "wijzig"; the side card "Machtigingen" says she acts for Ava;
  the head offers "Exporteren als bestand", "Verbetering vragen" and a red "Verwijdering vragen"
- @e2e exclude covered by tests/details-own-person-record.spec.mjs 'Mijn Lindenmark draws Noor after board frankendesk/PtMyData' and 'the head asks for the export, links, and draws a danger button' (node)

#### Scenario: An empty contact row is left out
- **WHEN** the account has no confirmed telephone number and no message language
- **THEN** the Telefoon and Taal rows are left out
- @e2e exclude covered by tests/details-own-person-record.spec.mjs 'an account without a telephone number and a language draws neither row' (node)

#### Scenario: Nothing extra for an employee
- **WHEN** an employee looks a resident up by BSN to fill a form in
- **THEN** the answer carries no family and no contact details
- @e2e exclude covered by PortalRegisteredDetailsServiceTest::testAnEmployeeLooksUpABsnAndAKvkNumberDirectly (phpunit)
