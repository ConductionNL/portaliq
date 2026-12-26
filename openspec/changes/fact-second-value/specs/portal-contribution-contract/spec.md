## ADDED Requirements

### Requirement: A fact may add a second value

A fact of the own-facts widget MAY declare `and`, naming a `field`, optional
words before and after it (`prefix`, `suffix`, per language in `prefixes` and
`suffixes`) and an optional `from` (`{app, collection}`). When the fact draws a
value and the second value is not empty, the portal SHALL write the second
value after the fact's own, behind a comma. With `from` the second value SHALL
be read from the newest of the visitor's own rows of that collection, without
it from the fact's own row. An empty second value SHALL add nothing, and a
fact without its own value SHALL draw nothing.

#### Scenario: The package and its licences

- **GIVEN** a contract with the package "Gemeente" and a subscription of the same client with 420 contracted seats
- **AND** the fact Pakket declares `and` with field `contractedSeats` from shillinq `subscriptions` and suffix "licenties" ("licences" in English)
- **WHEN** the "Contract en facturen" card is drawn on a Dutch page and on an English page
- **THEN** it reads "Gemeente, 420 licenties" and "Gemeente, 420 licences"

@e2e exclude covered by `node --test tests/fact-second-value.spec.mjs`

#### Scenario: No seats known

- **GIVEN** the same fact and no subscription, or one without contracted seats
- **WHEN** the card is drawn
- **THEN** it reads "Gemeente"

@e2e exclude covered by `node --test tests/fact-second-value.spec.mjs`
