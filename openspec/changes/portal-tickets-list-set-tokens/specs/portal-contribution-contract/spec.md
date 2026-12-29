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
