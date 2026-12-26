## ADDED Requirements

### Requirement: The people block may take the portal's own marks and sizes

The `nlOwnPeople` widget SHALL read the size, weight and letter spacing of its
heading, the block size of the initials mark, the colours of the first person's
mark, the sizes of name, role and action, and a rule and a small mark before
the line under the list from the portal's `--nldesign-website-own-people-*`
tokens. Without those tokens it SHALL look as it did: the theme's level-2
heading, a square or round mark in one colour for every person, and a plain
muted line. Board conduction/PtHome "Je team bij Conduction" sets them.

#### Scenario: the client sees their team as the board draws it

- **GIVEN** a contact of a Conduction client whose organisation names Noor de Vries, Fenna Smit and Conduction support in `portalTeam`
- **WHEN** they open `/mijn` on mijn-conduction
- **THEN** the aside card heads "Je team bij Conduction" at 16px bold, NV stands in a cobalt hexagon and FS and CS in light ones, and the service hours sit under a rule after a small green hexagon
- @e2e exclude covered by tests/own-people.spec.mjs 'mijn-conduction draws its team as board conduction/PtHome draws it' (node)

#### Scenario: another portal keeps the plain block

- **GIVEN** a portal that sets none of the new tokens
- **WHEN** a visitor opens its people block
- **THEN** the heading, the marks and the line look as before
- @e2e exclude covered by tests/own-people.spec.mjs 'without the portal tokens the people block keeps its plain look' (node)
