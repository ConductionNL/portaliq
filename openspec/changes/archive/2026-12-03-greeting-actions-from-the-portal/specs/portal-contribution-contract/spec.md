## ADDED Requirements

### Requirement: A portal may place buttons beside the greeting (REQ-GA-001)

A portal MAY name `greetingActions`, at most two entries of a `label`, an in-site `route` (one
leading slash) and optionally `labels` keyed by language. When the greeting block has no action of
its own, it SHALL draw these buttons beside the greeting: the first as the primary action, a second
as the secondary one, each with the label of the page language when `labels` has one. An entry
without a label or with another route SHALL NOT be drawn.

#### Scenario: The ministry overview
- **GIVEN** portal `mijnoverheid-voorbeeld` with "Iets aanvragen of melden" → `/woo-verzoek-indienen` and "Uw gegevens bekijken" → `/mijn/details`
- **WHEN** Esther van Dam opens /mijn
- **THEN** beside the greeting stand "Iets aanvragen of melden" as the primary button and "Uw gegevens bekijken" as the secondary one

#### Scenario: In English
- **GIVEN** the first entry carries `labels.en` "Request or report something"
- **WHEN** the page is in English
- **THEN** the primary button reads "Request or report something"

#### Scenario: The block's own action wins
- **GIVEN** a greeting block with a `label` and a page of its own
- **THEN** that action is drawn and the portal's buttons are not

#### Scenario: A portal without buttons
- **GIVEN** a portal without `greetingActions`
- **THEN** the greeting is drawn as before
