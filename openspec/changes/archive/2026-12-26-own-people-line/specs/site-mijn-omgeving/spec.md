## ADDED Requirements

### Requirement: The people block may draw its first person as one line

The `nlOwnPeople` widget MAY take `display: "line"`. It SHALL then draw only
the first person the list field names, as the sentence `sentence` with `{name}`
and `{role}` filled from that person, beside the person's initials, with the
`note` under it. The sentence SHALL go through the page translator, so the
portal's own words give it another language; without a sentence the line SHALL
be the name alone. The heading SHALL stay in the page for screen readers only.
The initials mark SHALL take its shape, size and colours from the portal's
`--nldesign-website-own-people-initials-*` tokens and stay round without them.
Board commonground/PtStart "Je aanspreekpunt" places it in the overview aside.

#### Scenario: the municipality reads its contact in one line

- **GIVEN** a contact of Gemeente Noorderwaard whose client record names Joris Bakker in `portalTeam`
- **WHEN** they open `/mijn` on mijn-commonground
- **THEN** the aside shows JB in a diamond and "Joris Bakker is je aanspreekpunt" with the service hours under it
- @e2e exclude covered by tests/own-people.spec.mjs 'the line display draws the first person in the authored sentence' (node)

#### Scenario: the line reads in English

- **GIVEN** the portal's words (`texts.en`) give "{name} is je aanspreekpunt" as "{name} is your contact"
- **WHEN** the page is in English
- **THEN** the line reads "Joris Bakker is your contact"
- @e2e exclude covered by tests/own-people.spec.mjs 'the line display draws the first person in the authored sentence' (node)
