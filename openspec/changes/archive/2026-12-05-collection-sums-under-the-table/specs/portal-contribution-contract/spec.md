## ADDED Requirements

### Requirement: A collection may close its table with sums

A collection MAY declare `sums`: at most four entries, each a `label`, a `field` holding an amount and optionally a `where` of a `field` and a list of string `values`. The normaliser MUST keep a sum only with a non-empty label of at most 200 characters and fields the collection projects (any field, when it projects none), MUST drop a sum whose `where` holds no field or no value, and MUST drop the key when none is left. Under its table the site MUST show each sum as its label and the total of the field, in euros, over the rows the table shows whose `where.field` holds one of `where.values` (every row without a `where`); it MUST show no sums without rows.

#### Scenario: Mijn Zuidwaard's invoice list says what is paid and what is still to pay
- GIVEN shillinq's salesInvoices declares sums "Paid so far" over `grossAmount` where `lifecycleState` is `paid`, and "Still to pay" where it is issued, overdue or disputed
- WHEN Wilma Brands opens Facturen with her paid down payment of € 6.560 and her open thermostat invoice of € 185
- THEN under the list she reads "Betaald tot nu toe € 6.560,00" and "Nog te betalen € 185,00", as board zuidwaard/PtInvoices closes "Al je facturen"
- @e2e exclude pinned by `tests/collection-sums.spec.mjs` and `CollectionSumsKeyTest`; checked live on Nextcloud 34 + PostgreSQL 16

