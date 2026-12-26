# portal-contribution-contract delta

## ADDED Requirements

### Requirement: A stepped action form may show a summary and next-steps column

A `form` on an `action` block's `blockLayout` entry MAY carry `aside` with a `summary` (title and
the fields to list) and a `next` list (title and lines), each per language. The site SHALL show
the answers given so far for the listed fields the action declares, SHALL leave out a listed field
the action does not declare, and SHALL NOT send anything from the aside.

#### Scenario: PtRequest at desktop width

- GIVEN board conduction/PtRequest
- WHEN the signed-in request form at `/aanvragen` is opened at 1440 px in Dutch and in English
- THEN it shows the board's three steps, the order summary and the "what happens next" column, in the board's order

#### Scenario: PtRequest at phone width

- GIVEN the same page at 390 px wide
- WHEN it is compared with the Phone board where one is drawn
- THEN it matches, and nothing overflows the screen

#### Scenario: A summary naming an undeclared field shows nothing for it

- GIVEN an aside whose summary lists a field the action does not declare
- WHEN the site lays the form over the action
- THEN that field is left out of the summary
