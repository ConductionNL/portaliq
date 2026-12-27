# portal-contribution-contract delta

## ADDED Requirements

### Requirement: A portal may walk an action's form in its own steps and words

A `blockLayout` entry on an `action` block MAY carry `form` with steps and field
words. The site SHALL apply it only to fields and option values the action
declares, and SHALL NOT add a field or an option value.

#### Scenario: The new-ticket form walks the board's steps

- GIVEN mijn-conduction's entry for pipelinq `createRequest` carries a form with steps Wat wil je, Details, Bevestig
- WHEN a client opens 'Nieuw ticket'
- THEN the form asks the request kind as choice cards first, then the subject and description, then shows a review

@e2e exclude covered by tests/action-form.spec.mjs::Mijn Conduction walks the new-ticket form in the board steps (node)

#### Scenario: A form naming an undeclared field changes nothing for it

- GIVEN a form whose step names a field the action does not declare
- WHEN the site lays the form over the action
- THEN that field is left out of the step and no field config is added for it

@e2e exclude covered by tests/action-form.spec.mjs::the overlay shapes only what the action declares (node)
