## ADDED Requirements

### Requirement: A mine chip may start pressed

A table filter declared `mine: true` MAY also declare `pressed: true`. The chip then starts pressed: the table keeps the rows that name the signed-in person in the chip's field until the visitor releases it. Releasing it keeps every row again and stays released. A chip without `pressed`, and a person without a name, start unpressed.

#### Scenario: The tickets list opens on the person's own tickets

- **GIVEN** mijn-conduction's tickets list, whose "Gemeld door mij" chip declares `pressed: true`
- **WHEN** Fatima el Idrissi opens the list
- **THEN** the chip is drawn pressed and only the tickets reported by her are listed

#### Scenario: Releasing the chip lists every ticket

- **GIVEN** the pressed chip
- **WHEN** she presses it again
- **THEN** every ticket is listed and the chip stays released

### Requirement: A site's tokens may draw the tickets list's side column, search field and initials badge

A page with a side column MUST read the column's width from `--nldesign-website-page-aside-width` and keep its 2:1 columns when the site gives none. The search field MUST draw its magnifier from `--nldesign-website-search-icon` and start its text at `--nldesign-website-search-padding-inline-start`, and stay plain when unset. The initials badge of a person cell MUST read its size from `--nldesign-website-table-initials-size` and its corner from `--nldesign-website-table-initials-radius`, and stay 1.75rem and round when unset. A badge pill MAY read its face, size, weight, tracking and case per field (`--nldesign-website-table-badge-<field>-font-*`, `-letter-spacing`, `-text-transform`) and inherits them when unset.

#### Scenario: mijn-conduction draws the board's side column, magnifier and badge

- **GIVEN** mijn-conduction's tokens, which give a 340px side column, a magnifier, a 32px badge with a 6px corner and an 11px mono priority pill
- **WHEN** a visitor opens the tickets list at 1440 px
- **THEN** the side column is 340px wide, the search field shows the magnifier, and every initials badge is a 32px square with rounded corners

#### Scenario: A site without these tokens keeps the old look

- **GIVEN** a site whose tokens give none of these values
- **WHEN** a visitor opens a collection page with a side column
- **THEN** the columns stay 2:1, the search field stays plain and the initials badge stays 1.75rem and round
