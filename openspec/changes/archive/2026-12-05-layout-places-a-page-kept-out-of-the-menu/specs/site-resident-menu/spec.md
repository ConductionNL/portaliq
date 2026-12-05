## ADDED Requirements

### Requirement: A portal's layout may place a page the app keeps out of the menu

A contributed page with `menu: false` MUST stay out of the site's own menu groups, and a portal's `residentMenu.groups` MAY still name it by `app:page`: the site MUST then show it where the layout names it, and nowhere else. A page the layout does not name MUST stay out of the menu, as before.

#### Scenario: Mijn Lindenmark's header names Documenten
- GIVEN dossiq contributes `documenten` with `menu: false` (every document across the resident's cases, one group per case)
- AND mijn-lindenmark's layout has a group "Documenten" naming `dossiq:documenten`
- WHEN Noor Lindqvist signs in
- THEN the header menu reads Overzicht, Mijn zaken, Berichten, Documenten, Mijn gegevens, as board frankendesk/PtHeader
- AND a portal whose layout does not name it shows no Documenten item
- @e2e exclude pinned by `tests/layout-names-hidden-page.spec.mjs`; checked live on Nextcloud 34 + PostgreSQL 16

