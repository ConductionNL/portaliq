# Greeting heading state

## Why

Board commonground/PtStart opens with "Goedemorgen Sanne, alles werkt": the greeting itself says whether the environment works. Today a greeting can only say a state under the heading, as a status-line sentence (story ConductionNL/portaliq#5086).

## What changes

- A greeting block may declare `headingState`: one clause in the shape of a status-line clause (`source`, optional `inMonth`, `when` rules). The greeting says the state of the first rule that holds after the greeting, behind a comma.
- A state that cannot be read, or that no rule matches, says nothing, and the greeting stands alone.
- The overview keeps `headingState` only when it has a readable source and at least one rule.
- mijn-commonground's greeting says "alles werkt" from the mean availability of the client's environments, "er is een storing" below 99.5%. It also leaves out the comma between the salutation and the name (`greetingComma: false`), as on the board.
- Register 0.259.0, portal schema 0.142.0.

## Out of scope

The host, package and last check in the facts line under the greeting: that needs a clause that says one field of a row, a change of its own.
