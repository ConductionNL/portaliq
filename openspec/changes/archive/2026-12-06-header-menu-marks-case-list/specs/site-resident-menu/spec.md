## ADDED Requirements

### Requirement: The resident menu in the header marks the list a record was opened from
When a portal draws the resident menu in the header bar, the bar SHALL mark the same item the side menu would: on a
case opened from "Mijn zaken" that is the "Mijn zaken" item. A portal without `inHeader` SHALL be unchanged.

#### Scenario: Fenna's case page marks Mijn zaken
- GIVEN mijn-kvk with `residentMenu.inHeader: true` and a "Mijn zaken" group holding `cases`
- WHEN Fenna opens a case from Mijn zaken (route `/mijn/dossiq/mijnZaken/<id>`)
- THEN the "Mijn zaken" tab carries `aria-current="page"`
