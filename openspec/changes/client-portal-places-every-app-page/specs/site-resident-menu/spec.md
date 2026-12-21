## MODIFIED Requirements

### Requirement: A portal may leave items out of the resident menu

A portal MAY declare `residentMenu.leaveOut`, a list of at most 60 item names (the normaliser keeps
the first 60, each once). The site MUST leave those
items out of the resident menu and drop a group that is then empty. `overview` MUST always stay.
Without the key the menu MUST be built as before.

#### Scenario: A school portal without "Mijn zaken en verzoeken"
- GIVEN a portal with `residentMenu.leaveOut` `["cases", "tasks", "access"]`
- WHEN a signed-in guardian opens the own area
- THEN the menu has no "Mijn zaken en verzoeken" group, and every other group is as before
- @e2e exclude covered by tests/site-look/resident-menu-leave-out.spec.mjs 'leaving its items out removes the group and nothing else' (node --test, run by check:site-look)

#### Scenario: Mijn Zuidwaard keeps the board's menu
- GIVEN mijn-zuidwaard's layout Overzicht, Mijn project, Afspraken, Facturen, Berichten, Mijn gegevens and a `leaveOut` of 28 names, among them shillinq's quotes, orders, contracts and payment pages and pipelinq's customer card and bookings
- WHEN Wilma Brands opens her own area
- THEN the menu holds those six groups only, in that order, as board zuidwaard/PtHeader draws it

#### Scenario: Mijn Conduction shows no app under its own name
- GIVEN mijn-conduction's layout Overzicht, Tickets, Documenten, Berichten, Omgeving, Team and a `leaveOut` of 42 names, among them stackiq's service checks, availability, back-ups and changes and incidents
- AND stackiq contributing six client pages, two of which the layout places under Omgeving
- WHEN Fatima opens her own area
- THEN the menu holds those six groups only, and no item named "Stackiq"
- @e2e exclude covered by tests/mijn-conduction-menu-stackiq.spec.mjs 'mijn-conduction places or leaves out every stackiq client page: no raw app tab' (node)

#### Scenario: Nothing declared
- GIVEN a portal without `residentMenu.leaveOut`
- WHEN the menu is built
- THEN it holds the "Mijn zaken en verzoeken" group as before
- @e2e exclude covered by tests/site-look/resident-menu-leave-out.spec.mjs 'without leaveOut the site builds its "Mijn zaken en verzoeken" group' (node --test, run by check:site-look)
