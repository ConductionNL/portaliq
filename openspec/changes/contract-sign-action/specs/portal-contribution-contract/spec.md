## ADDED Requirements

### Requirement: An action may require a client role (REQ-CSA-001)

An endpoint action MAY declare `clientRole`. The only role the portal knows is `administrator`. When an
action declares it, the row-scoped forward SHALL return 403, before it reads the row and without any
outbound request, unless the signed-in person's own portal account belongs to a client organisation and
holds that role there. The role SHALL be read from the account, never from the request body or the
session token. A declared role other than `administrator` SHALL hold for nobody. The non-row action
route SHALL NOT forward an action that declares `clientRole`.

#### Scenario: An administrator may invoke the action
@e2e exclude Server-side rule; pinned by ActionClientRoleTest and PortalRowActionControllerTest

- **GIVEN** an endpoint row action with `clientRole: administrator` and a customer whose account is administrator of their client organisation
- **WHEN** they invoke it on a row of their own organisation
- **THEN** the role check passes and the row is proven as for any row action

#### Scenario: Not allowed to sign
@e2e exclude Refusal at the server seam; pinned by PortalRowActionControllerTest with a reader and forwarder that must not be called

- **GIVEN** a signed-in customer whose account is a member, not an administrator, of the organisation
- **WHEN** they try to sign or refuse a contract
- **THEN** the portal answers 403, reads no row and forwards nothing

#### Scenario: A role-gated action never takes the non-row route
@e2e exclude Refusal at the server seam; pinned by ContributionControllerRequiredFieldsTest

- **GIVEN** an endpoint action with `clientRole: administrator`
- **WHEN** it is posted to the non-row action route
- **THEN** the portal answers 403 and makes no outbound request

### Requirement: A customer signs or refuses a contract on its page (REQ-CSA-002)

Mijn Conduction SHALL show an "Ondertekenen" block on a contract that waits for the signature of the
signed-in organisation, as board conduction/PtContractSign draws it, with a line naming the organisation
the customer signs for. Signing SHALL need the confirmation "Ik heb dit document gelezen en ik onderteken
het" and a name; pipelinq SHALL record the signature with that name and today's date on the contract's
signer list. Refusing SHALL need a reason; pipelinq SHALL record the refusal with the reason on the
contract, where Conduction sees it.

#### Scenario: Signing
@e2e exclude Needs a signed-in client stack with pipelinq's contract actions; the receiver is pinned by pipelinq's unit tests

- **GIVEN** a contract that waits for the signature of the signed-in organisation, and a customer who administers the portal for that organisation
- **WHEN** they tick "Ik heb dit document gelezen en ik onderteken het", fill in their name and choose "Onderteken"
- **THEN** the contract records their signature with their name and today's date, "Wie tekent" shows them as signed, and the contracts list no longer shows the waiting banner for it

#### Scenario: Signing needs the confirmation and a name
@e2e exclude Required fields are refused by RequiredFieldsGuard before the forward, and again by pipelinq's receiver (422)

- **GIVEN** the same contract
- **WHEN** "Onderteken" is chosen without the confirmation or without a name
- **THEN** nothing is recorded and the form says what is missing

#### Scenario: Refusing
@e2e exclude Needs a signed-in client stack with pipelinq's contract actions; the receiver is pinned by pipelinq's unit tests

- **GIVEN** the same contract
- **WHEN** the customer chooses "Weiger met deze reden" with a reason
- **THEN** the contract records the refusal with the reason, and Conduction can see it

#### Scenario: A contract of another organisation
@e2e exclude Refusal at the server seam; the row proof (404) is pinned by PortalRowActionControllerTest, the owner check by pipelinq's receiver test

- **GIVEN** an administrator of one organisation and a contract of another organisation
- **WHEN** they try to sign or refuse it
- **THEN** the portal answers 404 and records nothing

#### Scenario: The form matches the board
@e2e exclude Visual comparison at 1440 and 390 px against board conduction/PtContractSign, recorded with screenshots in the story's progress comment

- **GIVEN** board conduction/PtContractSign (and its Phone board)
- **WHEN** the contract page is opened at 1440 and at 390 px, in Dutch and in English
- **THEN** the "Ondertekenen" block matches the board, with the line naming the organisation the customer signs for

### Requirement: A record's action card may offer a second action (REQ-CSA-003)

A collection's `detailAction` MAY declare `secondary`: a row action id, a button text and an optional
line, none with places. The portal SHALL draw it under the card's button as the line and a quiet button
that runs that row action as a table row's button does, only when the action resolves among the
collection's row actions and the record offers it. A malformed `secondary` SHALL be dropped and the card
SHALL stay.

#### Scenario: Liever niet tekenen
@e2e exclude Normaliser and render contract; pinned by CollectionDetailActionKeyTest and tests/detail-card-action.spec.mjs

- **GIVEN** a contract card for `signContract` with `secondary` `refuseContract`, line "Liever niet tekenen?" and button "Weiger met deze reden"
- **WHEN** a contract that awaits signature is opened
- **THEN** under "Onderteken" the card shows "Liever niet tekenen?" and the button "Weiger met deze reden", which opens the refuse form

#### Scenario: A second action that does not resolve
@e2e exclude Normaliser contract; pinned by CollectionDetailActionKeyTest and tests/detail-card-action.spec.mjs

- **GIVEN** a `secondary` naming an action the collection does not offer, or one whose button has places
- **WHEN** the manifest is normalised and the card drawn
- **THEN** the card shows without the second action

### Requirement: A record's action card line may name the record's fields (REQ-CSA-004)

A `detailAction`'s `textTemplate` MAY name fields the collection projects, in the places a note's text
uses. The portal SHALL fill them from the open record. A line that names a field the collection does not
project SHALL be dropped and the card SHALL stay.

#### Scenario: The organisation the customer signs for
@e2e exclude Normaliser and render contract; pinned by CollectionDetailActionKeyTest and tests/detail-card-action.spec.mjs

- **GIVEN** a contract card whose line reads "Je tekent namens {clientName}." and a collection that projects `clientName`
- **WHEN** a contract of Gemeente Zuiddrecht is opened
- **THEN** the line reads "Je tekent namens Gemeente Zuiddrecht."

### Requirement: A record's action card has words per language (REQ-CSA-005)

A `detailAction` MAY carry `labels`, a map from a language code (`en`, `de`, `nl-BE`) to that language's
words for the card: `label`, `textTemplate`, `buttonTemplate` and a `secondary` with `label` and `button`.
Each part SHALL meet the rule of the same part in the main words (a line and a button text may name
projected fields; a heading and the second action's words have no places). A part that fails is dropped
alone, a language with no valid part is dropped, and at most eight languages are kept. The portal SHALL
show the words of the page language (the full code, else its language part) and fall back to the main
words for any part that language did not write.

#### Scenario: The card in English
@e2e exclude Normaliser and render of a contribution; pinned by CollectionDetailActionKeyTest::testTheCardKeepsItsWordsPerLanguage and tests/detail-card-words.spec.mjs

- **GIVEN** a contract card whose main words are Dutch and whose `labels.en` says "Sign" and "You sign for {clientName}."
- **WHEN** an English reader opens a contract of Gemeente Zuiddrecht
- **THEN** the card reads "Sign" and "You sign for Gemeente Zuiddrecht."
- **AND** a Dutch reader still sees "Ondertekenen" and "Je tekent namens Gemeente Zuiddrecht."
