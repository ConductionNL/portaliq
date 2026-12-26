# A portal walks an action's form in its own steps and words

## Why

Board conduction/PtRequest draws the new-ticket form as three steps (Wat wil je,
Details, Bevestig) with the kind of request as choice cards, in the portal's
voice ("je"). The form comes from pipelinq's `createRequest` action, which every
portal shares: one flat form, formal words. The site already runs actions in
steps with choice cards and a review; only the portal could not say how.

## What changes

- A `blockLayout` entry on an `action` block may carry `form`: its steps and, per
  field, its question, help line, placeholder, other-choice label, the `choices`
  widget and choice-card words, each per language.
- The site lays it over the action (`src/site/lib/actionForm.js`); it only shapes
  fields and option values the action declares, so the app's server checks the
  same answers.
- The PHP projector keeps `form` (`PortalBlockLayoutForm`), the register declares it.
- Mijn Conduction and Mijn commonground.nu walk the new-ticket form in the board's
  three steps.

## Impact

Site configuration and one generic option; no app changes. The request kinds of
the board are mapped onto pipelinq's existing categories (Sales, Technisch,
Accountbeheer); its other categories stay under "Iets anders".
