## ADDED Requirements

### Requirement: A portal may close the overview with a facts check and a side column
The portal SHALL accept `factsCheck` (a heading, an intro, a link and rows of a label, an account
claim and an optional change link), `organisationCard.placement: aside`, and `overviewAside` (at most
four blocks of a heading, a text, an optional in-site link and an optional `tint` tone). The overview
SHALL draw the facts check as the main card and the aside company card and the blocks in a side
column beside it. A link whose route does not start with a single slash SHALL be dropped. A portal
that sets none of these keys SHALL render its overview as before.

#### Scenario: Mijn KVK asks Fenna to check her registration
- GIVEN mijn-kvk with `factsCheck` "Klopt je inschrijving nog?" and the claim `address` filled
- WHEN Fenna opens `/mijn` signed in
- THEN the card lists "Vestiging" with her address and a link "Wijzigen" to `/verhuizing-doorgeven`
- AND a row whose claim has no value is not shown

#### Scenario: the company card stands in the side column
- GIVEN mijn-kvk's `organisationCard` with `placement: aside` and link "Bekijken"
- WHEN Fenna opens `/mijn`
- THEN "Je organisatie" stands right of the facts check, facts stacked label over value
- AND under it "Zo herken je KVK" on the tinted surface and "Hulp nodig?" as a plain card with its link

#### Scenario: a portal without the keys is unchanged
- GIVEN a portal with an `organisationCard` without `placement` and no `factsCheck` or `overviewAside`
- WHEN a resident opens `/mijn`
- THEN the company card shows under the overview as a list, as before
