## Why

The board conduction/PtTeam has a Roles block under the team table: each role, what it may and how many colleagues hold it. The team page of mijn-conduction has the table but no roles block. Ruben decided on 26 Dec 2026 (option a): a generic block from the roles the portal really has, administrator and member. The three extra roles on the board stay out until a spec defines them.

## What changes

- The own-team block shows a Roles section below the table: a heading, one sentence, and a line per role with what it may and the count of people who hold it.
- The counts come from the team the portal reads, never from made-up figures.
- Dutch, English, French and German strings for the heading and the sentence.

## Impact

Frontend only: `src/site/widgets/nlOwnTeam/` and the mijn strings. No register or schema change.
