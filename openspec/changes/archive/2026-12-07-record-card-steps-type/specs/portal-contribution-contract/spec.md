## ADDED Requirements

### Requirement: The steps in a record card take the set's step type
On a record page drawn as cards (`--nldesign-website-record-cards: on`), a step's title SHALL follow
`--nldesign-website-record-step-heading-font-size` and `-font-weight` (16px, 500) in every state, the title and its
date SHALL start `--nldesign-website-record-step-gap` (16px) right of the marker, and the line between markers SHALL
be `--nldesign-website-record-step-line-width` (2px) wide in the set's denhaag connector colours. The date SHALL
stand 32px below the marker's top, 15px at `--nldesign-website-record-step-date-font-weight` (300) and
`-date-line-height` (1.5), in the text colour. A set without record cards SHALL see its steps unchanged.

#### Scenario: Fenna's case steps
- GIVEN the kvk set with `--nldesign-website-record-cards: on`
- WHEN Fenna opens her case
- THEN every step title reads 16px at weight 500, its date starts on the title's left edge 32px under the marker's top at 15px light in the text colour, and the line under a done step is 2px green

#### Scenario: Zuiddrecht's steps are unchanged
- GIVEN the zuiddrecht set, which does not define `--nldesign-website-record-cards`
- WHEN a resident opens a case
- THEN the steps draw exactly as before

### Requirement: A record card's head buttons take the set's head button height
On a record page drawn as cards, a button in the head SHALL be at least `--nldesign-website-record-head-button-min-height`
(44px) tall instead of the account button height. A set without record cards SHALL see its head buttons unchanged.

#### Scenario: Fenna's case head button
- GIVEN the kvk set with record cards and a 48px account button height
- WHEN Fenna opens her case
- THEN 'Vraag stellen' in the head is 44px tall, and the buttons on her overview stay 48px

### Requirement: A record page's columns keep the card gap
On a record page drawn as cards with an aside, the main and aside columns SHALL stand
`--nldesign-website-record-card-gap` (20px) apart, also under a designed header.

#### Scenario: Fenna's case columns
- GIVEN the kvk set with record cards at 1440
- WHEN Fenna opens her case
- THEN the main column is 762.7px and the aside 381.3px wide, 20px apart
