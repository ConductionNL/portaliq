## ADDED Requirements

### Requirement: A portal may draw a tasks block as a checklist
A portal's `blockLayout` entry for a `tasks` block MAY set `display: 'checklist'` and MAY carry `doneWhen` with a
`field` and a list `in` of 1 to 20 values. With the checklist display the site SHALL draw each task with a square box
before it, its line under its title and its link at the end of that line. A row whose `doneWhen.field` holds one of
`doneWhen.in` SHALL be drawn ticked, struck through and announced as done. On another block type both keys SHALL be
dropped. A tasks block without these keys SHALL draw its action rows, as before.

#### Scenario: Fenna sees what she can do now as a checklist
- GIVEN mijn-kvk's layout entry for dossiq `vragenAanU` tasks with `display: 'checklist'`
- WHEN Fenna opens HR-2026-0412 and it has open requests
- THEN "Dit kun je nu doen" lists each request with an empty square box before it

#### Scenario: A done row is ticked
- GIVEN a checklist block with `doneWhen: {field: 'state', in: ['answered']}`
- AND a row whose state is answered
- THEN that row's box is ticked and its title is struck through

#### Scenario: Another portal is unchanged
- GIVEN zuiddrecht's portal, whose layout sets neither key
- WHEN a resident opens a case
- THEN the tasks block draws its action rows, as before
