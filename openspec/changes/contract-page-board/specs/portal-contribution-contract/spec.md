## ADDED Requirements

### Requirement: A fact may name the state of each item of a list

A fact of the own-facts widget that draws a list MAY declare `itemState`, the field of each item that
holds its state. The portal SHALL write that state after the item's other value, in the words of the
fact's `valueLabels`, and as it is stored when the fact gives no words for it. An item without a label
or without any value SHALL draw no row.

#### Scenario: Each signer's state
@e2e exclude covered by tests/contract-page-board.spec.mjs "each signer is a row with the words of their state" (node --test, check:contract-page-board)

- **GIVEN** a contract with signers Jan de Vries (signed) and Ruben van der Linde (waiting)
- **AND** a fact with `itemLabel` name, `itemState` state and words signed "Getekend", waiting "Wacht op handtekening"
- **WHEN** the facts are drawn on a Dutch page
- **THEN** the rows read "Jan de Vries  Getekend" and "Ruben van der Linde  Wacht op handtekening"

#### Scenario: A state without words
@e2e exclude covered by tests/contract-page-board.spec.mjs "a state without words is written as it is" (node --test)

- **GIVEN** the same fact without `valueLabels`
- **WHEN** the facts are drawn
- **THEN** each row shows the state as stored

### Requirement: The contract page follows board PtContractSign

Mijn Conduction SHALL open a contract with a head (trail Documenten, Contracten and the contract
number; the status; who prepared it and when) and a block "In het kort" with the term, response time,
availability, price per month and payment term in that order, in Dutch and English, every value read
from the contract's own data.

#### Scenario: The head of a contract
@e2e exclude covered by tests/contract-page-board.spec.mjs "the contract head names its trail and its moment" (node --test); the signed-in render needs pipelinq#5709 on the stack

- **GIVEN** a contract CG-2026-0042 prepared by a named employee
- **WHEN** a signed-in customer opens it
- **THEN** the trail reads Documenten / Contracten / CG-2026-0042 and the intro names the employee and the day

#### Scenario: In het kort
@e2e exclude covered by tests/contract-page-board.spec.mjs the test on "In het kort" listing the terms in the board order, in both languages (node --test)

- **GIVEN** a contract with response time, availability, price and payment term
- **WHEN** the customer opens it
- **THEN** "In het kort" lists the term, response time, availability, price per month and payment term in that order

### Requirement: A note filled from the open record may draw live widgets of that record

A side-column note filled from the open record (`fromRecord`) MAY name live widgets. The portal SHALL
draw it only while a record is open. An own-facts widget in it that sets `ofOpenRecord` SHALL read the
open record's row; without that flag a widget keeps reading the first row, as before.

#### Scenario: Who signs on an open contract
@e2e exclude covered by tests/contract-page-board.spec.mjs the test on "Wie tekent" drawing its facts widget beside an open contract (node --test)

- **GIVEN** the note "Wie tekent" with an own-facts widget over the contract's signers
- **WHEN** a customer opens a contract
- **THEN** the side column lists that contract's signers with their state

#### Scenario: No contract open
@e2e exclude covered by tests/contract-page-board.spec.mjs the test on "Wie tekent" drawing nothing while no contract is open (node --test)

- **GIVEN** the contracts list with no contract open
- **WHEN** the page is drawn
- **THEN** the note "Wie tekent" is not drawn
