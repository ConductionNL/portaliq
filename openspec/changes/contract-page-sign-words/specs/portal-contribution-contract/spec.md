## MODIFIED Requirements

### Requirement: A contract page words its head and facts as the board

#### Scenario: The head says the contract waits for you
@e2e exclude covered by tests/contract-page-board.spec.mjs the test on the awaiting contract's head (node --test)

- **GIVEN** a contract whose signature status is awaiting
- **WHEN** its page opens
- **THEN** the head badge reads "Wacht op je handtekening" ("Waiting for your signature")

#### Scenario: In het kort reads as words
@e2e exclude covered by tests/contract-page-board.spec.mjs the test on "In het kort" wording the terms (node --test)

- **GIVEN** a contract with a term, response time, availability, price and payment term
- **WHEN** "In het kort" shows
- **THEN** the term is one "Looptijd" row and the values carry their units
