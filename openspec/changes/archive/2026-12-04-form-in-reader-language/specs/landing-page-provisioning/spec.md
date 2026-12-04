## ADDED Requirements

### Requirement: A published form reads in the page's language

A published form's binding MAY carry `translations`, by language code, with the form's words in that language: `formName`, `confirmationText`, `intro`, `fields` by name (`label`, `description`, `placeholder`, `optionLabels`, `optionDescriptions`) and `steps` by id (`title`, `description`, `note`); the form MAY carry the same, and the binding's words win. The render SHALL carry them as text only. On a page whose language has a translation (its own code, else its primary subtag) the form block SHALL show those words, and words the translation leaves out SHALL stay as written. The form layer's own words (step progress, buttons, review, error summary, the optional suffix, the confirmation panel) SHALL be English on an English page and Dutch otherwise; a label a host passes to the block keeps its own words.

#### Scenario: The quote form on Mijn Zuidwaard in English
@e2e exclude A rendering rule; tests/form-in-reader-language.spec.mjs asserts the overlay and the word sets, tests/Unit/Service/Intake/FormTranslationsTest.php the cleaned render.

- **GIVEN** the Zuidwaard quote form's binding with `translations.en`
- **WHEN** a visitor opens /offerte-aanvragen in English
- **THEN** the form reads "Step 1 of 4: What you want", "Type of quote" with "Heat pump" first, and "Next step"
- **AND** in Dutch it reads as written
