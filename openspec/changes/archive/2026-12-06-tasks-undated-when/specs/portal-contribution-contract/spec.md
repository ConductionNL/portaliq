## ADDED Requirements

### Requirement: A dated rows block may show some tasks without a date
A `tasks` block with `display: rows` MAY declare `undatedWhen` with a projected `field` and a list `in` of values. A task whose `field` value is in that list SHALL show as a task without a due day, even when the row has one. A block without `undatedWhen` is unchanged.

#### Scenario: Fenna's post preference has no date
- GIVEN mijn-kvk's tasks block with `undatedWhen` `{field: "kind", in: ["verduidelijking"]}` and `badgeLater` "Geen haast"
- AND an open request "Kies hoe je post van KVK wilt ontvangen" of kind "verduidelijking" with a term 30 days out
- WHEN Fenna opens /mijn
- THEN its tile shows "–" over "Geen datum", the badge reads "Geen haast" and the meta line names no due day
- AND the request of kind "aanvulling" keeps its date

#### Scenario: An unusable undatedWhen is dropped
- GIVEN `undatedWhen` naming a field the collection does not project, or an empty `in`
- WHEN the block is normalised
- THEN the key is not kept and every task keeps its date
