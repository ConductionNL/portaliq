## ADDED Requirements

### Requirement: A collection may declare the service levels of one record

A collection MAY declare `serviceLevels: {label, provider}`: the provider method of its app that
answers how the operator did this month against the service levels of the agreement the record is
about (pipelinq's `clientOrganisation`, whose record is the client organisation itself). The
declaration MUST be held to exactly `label` and `provider`, and a declaration whose provider is not
a name portaliq may call MUST be dropped, as for `timeline` and `appointments`. A page MAY place a
`serviceLevels` block on such a collection; a block on a collection without the declaration MUST be
dropped. A `serviceLevels` block MAY declare `eachRecord: true`: it then reads every row of its own
collection, one block per row, and stays on a page whose record is another collection. A client reads
only its own organisation, so the tickets page shows that organisation's month without opening it.
Board: conduction/PtTickets ("De maand tegen de afspraken").

#### Scenario: The declaration is kept
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN pipelinq's `clientOrganisation` declares `serviceLevels` with label "De maand tegen de afspraken" and provider `clientServiceLevels`
- WHEN portaliq reads the contribution
- THEN the collection keeps exactly that label and provider

#### Scenario: A malformed declaration is dropped
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN a collection whose `serviceLevels` names the provider `__construct`, or is not an object
- WHEN portaliq reads the contribution
- THEN the collection has no `serviceLevels`, and no provider is ever called by that name

#### Scenario: A page shows the month against the targets
@e2e exclude covered by ListBlockNormaliserTest; the tickets page's e2e test lands with the block's frontend
- GIVEN a page block `{type: serviceLevels, collection: clientOrganisation}`
- WHEN the collection declares `serviceLevels`
- THEN the block is kept, and on a collection that does not declare it the block is dropped

#### Scenario: The tickets page shows the organisation's month
@e2e exclude covered by ListBlockNormaliserTest and tests/service-levels-block.spec.mjs; the tickets page's e2e test lands with pipelinq's placement of the block
- GIVEN pipelinq's tickets page, whose record is `clientRequests`, with a block `{type: serviceLevels, collection: clientOrganisation, eachRecord: true}`
- WHEN Fatima opens the tickets page
- THEN the block is kept, the page loads `clientOrganisation`, and the block reads the service levels of her organisation's row

### Requirement: One record's service levels are served to its organisation

`GET /portal/api/collections/{register}/{schema}/{id}/service-levels` MUST prove, through the same
scoped read as a timeline, that the record is one the signed-in subject may read before the
contributing app is asked. It MUST answer `{label, serviceLevels}`, each row held to
`{kind, label, month, target, average, measured, margin}`: `month` as `YYYY-MM`, `target`, `average`
and `margin` as ISO 8601 durations (`PT4H`, `PT1H40M`, `PT72H`), a margin over the target with a
leading minus (`-PT2H`), `average` and `margin` null when nothing was measured this month, and
`measured` the number of tickets measured. A row without a kind, a month or a sound target MUST be
dropped, and at most 10 rows come through. Figures that could not be read MUST be a 502, never an
empty month.

#### Scenario: The month against the targets is served
@e2e exclude covered by PortalServiceLevelsControllerTest and ServiceLevelsProviderMethodTest
- GIVEN Gemeente Zuiddrecht has a first-response target of `PT4H` and an average of `PT1H40M` this month
- WHEN Fatima, signed in for Zuiddrecht, asks for the service levels of her organisation
- THEN she gets the row with target `PT4H`, average `PT1H40M` and margin `PT2H20M`, and no field the row does not name

#### Scenario: A month with nothing measured
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN no ticket of the organisation was measured this month
- WHEN the service levels are served
- THEN each row keeps its target, with `average` and `margin` null and `measured` 0

#### Scenario: A malformed row is dropped
@e2e exclude covered by ServiceLevelsProviderMethodTest
- GIVEN the provider answers a row without a kind, a month `2026-13`, or a target `-PT4H`
- WHEN the service levels are served
- THEN that row is left out, and an average or margin that is not a duration is null

#### Scenario: Another organisation's figures are not served
@e2e exclude covered by PortalServiceLevelsControllerTest
- GIVEN Fatima is signed in for Gemeente Zuiddrecht
- WHEN she asks for the service levels of Gemeente Noorderwaard, or asks without a session
- THEN the answer is a 404 (or a 401 without a session), and pipelinq's provider is never asked

#### Scenario: Figures that could not be read
@e2e exclude covered by PortalServiceLevelsControllerTest
- GIVEN the provider cannot answer
- WHEN the service levels are asked for
- THEN the answer is a 502 `service_levels_unavailable`, not an empty month

### Requirement: A foot line may show the cost per month

A collection table's foot MAY declare `monthsLabel` (per language in `monthsLabels`), a heading in
which `{year}` names the year of the rows. The foot MUST keep it only beside a well formed `sumField`
and `yearField`. The table MUST then show, under its rows, the total of the sum field per month of
that year, from January up to the newest month with a row, a month without rows as € 0,00, as a bar
chart and as a table with the same months and amounts, so the chart is never the only way to read
them. Rows of another year and values that are not a number MUST NOT count. Without rows of the year
that have a number to add, nothing is shown. Board: commonground/PtInvoices ("Kosten per maand").

#### Scenario: The cost per month of the year
@e2e exclude covered by the node spec tests/foot-cost-per-month.spec.mjs and PortalBlockLayoutFootTest; the Playwright test lands with the chart on the invoices page
- GIVEN invoices of € 1.340,00 in January and € 2.680,00 in April 2026, and one of December 2025
- WHEN Sanne opens her invoices
- THEN she reads "Kosten per maand in 2026" with January € 1.340,00, February and March € 0,00 and April € 2.680,00, as bars and as a table

#### Scenario: A foot without a sum field shows no months
@e2e exclude covered by the node spec tests/foot-cost-per-month.spec.mjs and PortalBlockLayoutFootTest
- GIVEN a foot with `monthsLabel` and a year field but no sum field
- WHEN the layout is read
- THEN the foot keeps no `monthsLabel`, and no months are shown
