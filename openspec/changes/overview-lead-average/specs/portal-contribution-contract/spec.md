## ADDED Requirements

### Requirement: A lead sentence may say the mean time between two moments

A lead entry MAY instead declare `average`, an object with a `from` and a `to` field, an optional `since` of a `field` and the period `month`, and a `text` of at most 1000 characters whose only place is `{average}`, with an optional `where` as any lead's. The normaliser MUST keep it only when `from`, `to` and the `since` field are fields the collection projects (any field, when it projects none), the period is `month` and the text holds `{average}` and no other place, and MUST drop it otherwise. The site MUST show the text with `{average}` as the mean time from `from` to `to` over the matching rows (with `since`, only the rows whose `since` field falls in the current month), written as a side-column note writes a duration ("1u 40" in Dutch, "1h 40" otherwise), and MUST show nothing for that entry when no such row holds both moments.

#### Scenario: Mijn Conduction says this month's reply time
- GIVEN a lead list ending with an average sentence from `occurredAt` to `firstResponseAt` since `occurredAt` this month, "Reactietijd deze maand: {average}."
- WHEN this month two tickets were first answered after one hour and after two hours and twenty minutes, and a ticket of last month took two days
- THEN the sentence reads "Reactietijd deze maand: 1u 40."

#### Scenario: No answered ticket this month
- GIVEN the same average sentence
- WHEN no ticket of this month has been answered yet
- THEN the sentence is left out and the other sentences of the lead stand

#### Scenario: A malformed average sentence is dropped
- GIVEN an average sentence whose text names another place, whose `to` is not projected, or whose `since` names a period other than `month`
- WHEN the contribution is normalised
- THEN that sentence is dropped
