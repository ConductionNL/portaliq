## ADDED Requirements

### Requirement: The usage widget may draw its lines side by side

The usage widget (`nlOwnUsage`) MAY take `display`. With `display: columns`
it SHALL draw its lines side by side, each with its figure beside its title,
its bar and its note under them, and SHALL NOT draw the percentage; on a
screen too narrow for two it SHALL draw them one under the other. Any other
value SHALL draw the lines as a list, as before. A line's notes MAY carry
`figure` (`figures[language]` before `figure`), filled with the line's own
`{used}`, `{contracted}`, `{left}` and `{percent}`; it SHALL replace the
line's figure. A figure text that names a figure the line does not have
SHALL NOT be drawn, and the line SHALL keep its own figure.

#### Scenario: Board conduction/PtEnvironment
@e2e exclude rendered signed in on the sandbox stack; tests/usage-line-columns.spec.mjs covers the lines and the layout
- GIVEN 612 GB of 1 TB storage and 212 of 250 licences in use
- WHEN Fatima opens the environment page in Dutch
- THEN storage and users stand side by side without a percentage
- AND users reads "212 van 250 licenties" with "Meer nodig? Vraag het aan via een ticket." under its bar

#### Scenario: No contract, no made-up number
@e2e exclude covered by tests/usage-line-columns.spec.mjs
- GIVEN an environment without a contracted number of licences
- WHEN the users line has the figure text "{used} van {contracted} licenties"
- THEN the line shows the number in use as it did before

#### Scenario: The list stays the default
@e2e exclude covered by tests/usage-line-columns.spec.mjs
- GIVEN a placement without `display`
- WHEN the widget draws its lines
- THEN they stand one under the other with the percentage beside the figure
