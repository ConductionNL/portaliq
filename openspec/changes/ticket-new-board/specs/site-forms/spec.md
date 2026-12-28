# site-forms (delta)

## ADDED Requirements

### Requirement: A step does not ask a field the page presets

A form in steps MUST NOT show a field whose value the page's block presets,
in any step, the same as a one-page form.

#### Scenario: Categorie is not asked on the new-ticket form
@e2e exclude Node: tests/ticket-new-board.spec.mjs ('a step does not ask a field the page presets')
- GIVEN the new-ticket block presets `category` to Support
- AND the request action's first step lists `category`
- WHEN the client opens the first step
- THEN the step does not show Categorie

### Requirement: A step may name its forward button

A step MAY declare `nextLabel`. The forward button of that step MUST read that
label; a step without one MUST read "Next step" in the page language. The
portal MUST keep a worded `nextLabel` when it normalises a contribution's steps
and drop an empty one.

#### Scenario: Verder naar bijlagen
@e2e exclude PHP: tests/Unit/Contribution/FormStepsRunTest.php (testAStepKeepsItsForwardLabelTrimmed, testAForwardLabelWithoutWordsIsDropped); Node: tests/ticket-new-board.spec.mjs (the forward button reads the step's own label, else Next step)
- GIVEN the first step declares `nextLabel` "Verder naar bijlagen"
- WHEN the client is on that step
- THEN the forward button reads "Verder naar bijlagen"

### Requirement: A ticket form may be left with Annuleer

A contact form block MAY name a `cancelRoute`. With one, the form MUST offer
Annuleer where there is no step to go back to, and Annuleer and a saved draft
MUST lead to that route. Without one, the form MUST NOT offer Annuleer.

#### Scenario: Annuleer leads back to the tickets
@e2e exclude Node: tests/ticket-new-board.spec.mjs ('a cancel route offers Annuleer and leaves for it; without one nothing moves')
- GIVEN the new-ticket block names cancel route `/tickets`
- WHEN the client presses Annuleer
- THEN the portal opens the tickets page

### Requirement: A form in steps may show the stepper alone

A contact form block MAY ask for `progress: "stepper"`. The form MUST then show
the steps in one row at every width, without the "Stap 1 van 3" line or its
toggle, and keep the step heading for screen readers only as the focus target
at a step change.

#### Scenario: Stap 1 van 3 only in the stepper
@e2e exclude Node: tests/ticket-new-board.spec.mjs ('the stepper alone', 'a stepper form hides its step heading for the eye only', 'on a phone the new-ticket page reads head, form, then the aside'); the signed-in render at 1440 and 390 is still to be taken for portaliq#5310
- GIVEN a signed-in client on mijn-conduction
- WHEN they open Nieuw ticket
- THEN the title is "Wat wil je melden?" and the intro is "Kies eerst het soort ticket. Daarna vragen we alleen wat voor dat soort nodig is."
- AND "Stap 1 van 3" shows only in the stepper
- AND the aside shows "Wat we per soort vragen", "Wat gebeurt daarna" and, last, "Ligt alles plat?"

### Requirement: The ticket form speaks the portal's own words

A contact form block MUST word the form's strings with the portal's own `texts`
for the page language before the site's shared wording, so a portal that speaks
with "je" never shows the form's "u" sentence.

#### Scenario: A je-portal's form says "je"
@e2e exclude Node: tests/ticket-new-board.spec.mjs ('the ticket form reads the portal's own words')
- GIVEN a portal whose `texts` for nl word "A field without "optional" must be filled in." with "je"
- WHEN a client opens Nieuw ticket on that portal
- THEN the form says "Een veld zonder "niet verplicht" moet je invullen."

#### Scenario: The cancel button reads Annuleer
@e2e exclude Node: tests/ticket-new-board.spec.mjs ('a portal words the cancel button of the ticket form')
- GIVEN a contact form block with a `cancelRoute` and `wording.cancel` "Annuleer"
- WHEN the client opens Nieuw ticket
- THEN the cancel button reads "Annuleer"; without `wording.cancel` it reads "Annuleren"
