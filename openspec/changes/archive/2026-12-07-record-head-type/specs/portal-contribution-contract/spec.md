## ADDED Requirements

### Requirement: A record card's head takes the set's head type
On a record page drawn as cards (`--nldesign-website-record-cards: on`), the head's status badge, title line height,
intro type and titles width SHALL follow the `--nldesign-website-record-head-*` tokens, whose defaults are 13px/500
on 16px with 4px 10px padding, 1.2, 17px/300 at 1.5 and 720px. A set without record cards SHALL see its record head
unchanged.

#### Scenario: Fenna's case head
- GIVEN the kvk set with `--nldesign-website-record-cards: on`
- WHEN Fenna opens her case
- THEN the badge row is 24px tall, the title starts 63px below the card's top and the intro reads 17px light

#### Scenario: Zuiddrecht's record head is unchanged
- GIVEN the zuiddrecht set, which does not define `--nldesign-website-record-cards`
- WHEN a resident opens a case
- THEN the badge, title and intro draw exactly as before
