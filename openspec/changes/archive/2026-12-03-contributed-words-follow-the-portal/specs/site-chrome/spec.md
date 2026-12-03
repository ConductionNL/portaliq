## ADDED Requirements

### Requirement: A portal's own words reach what an app writes on its pages (REQ-PTX-002)

The site MUST also apply the portal's `texts` for the page language (the full code, else its base
language) to the words an app writes on the blocks of its contributed pages: a block's `label`,
`groupHeading` and `groupLead`, keyed by the text exactly as the app sent it in that language. Text
the portal does not name, and every block of a portal without `texts`, MUST keep the app's words.
The contribution itself MUST NOT be changed.

#### Scenario: A je-portal shows the case app's overview
@e2e exclude Node tests/portal-texts.spec.mjs; checked live in the PR
- GIVEN Mijn KVK, which says "je", with `texts.nl` giving "Wat u nog moet doen" as "Wat je nog moet doen" and "Lopende zaken van uw bedrijf" as "Lopende zaken van je bedrijf"
- AND the case app's overview page whose blocks are labelled "Wat u nog moet doen" and "Lopende zaken van uw bedrijf"
- WHEN Fenna reads her overview in Dutch
- THEN the headings read "Wat je nog moet doen" and "Lopende zaken van je bedrijf"
- AND in English, where the portal names no such text, the app's own words stay
