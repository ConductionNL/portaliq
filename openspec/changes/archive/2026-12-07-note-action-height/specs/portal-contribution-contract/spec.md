## ADDED Requirements

### Requirement: A note's button in a record card keeps the note's height
On a record page drawn as cards (`--nldesign-website-record-cards: on`), a note's action button SHALL take
`--nldesign-website-note-action-min-height` (default 40px) as its height, above the account button height. Outside
record cards a note's button SHALL draw as before.

#### Scenario: Fenna's "Behandeld door" card
- GIVEN the kvk set (record cards on, account buttons 48px)
- WHEN Fenna opens HR-2026-0412
- THEN the "Behandeld door" card's 'Vraag stellen' button is 40px tall
- AND the head's 'Vraag stellen' stays 44px

#### Scenario: Another portal is unchanged
- GIVEN the zuiddrecht set, which does not opt in to record cards
- THEN its buttons keep their height
