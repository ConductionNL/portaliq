## ADDED Requirements

### Requirement: A portal may order a detail block's facts and read some as one

A `detail` entry of a portal's `blockLayout` MAY carry `fieldOrder` and `joinFacts`. `fieldOrder` is a list of at most twenty names, each a field or `<field>:<label>` naming one fact of a field of facts (`format: facts`) by the label it is stored under; the detail card MUST draw the entries it names first, in that order (a fact by its own name, else by its field), and the others after them in their own order. `joinFacts` is a list of at most five `{field, facts, label, labels?, template, templates?}`: two to four facts of a field of facts by stored label, the joined fact's label (per language in `labels`) and a template holding `{1}` (per language in `templates`) where `{1}`, `{2}` ... are the facts' texts as the card formats them. The card MUST draw the joined fact in the place of the first of them and leave the others out; a join one of whose facts is missing MUST join nothing. The layout normaliser and the site MUST drop names, joins and templates that do not hold this shape, and both keys on any other block type. Without them the card keeps the app's order with each fact on its own, as before.

#### Scenario: The ministry's Woo request reads as the board draws it
- GIVEN MijnOverheid (voorbeeld)'s 'Uw verzoek' detail entry carries `fieldOrder` [portalFacts, assignedGroupPublicName, portalFacts:Contact] and joins Periode van and Periode tot as Periode, '{1} tot {2}' (en Period, '{1} to {2}')
- AND Esther van Dam's MVZ-2026-1187 holds the facts Onderwerp, Periode van, Periode tot, Soort documenten, Ontvangen via and Contact, and Behandeld door
- WHEN Esther opens the case
- THEN 'Uw verzoek' reads Onderwerp, Periode '1 januari 2025 tot 1 november 2026', Soort documenten, Ontvangen via, Behandeld door, Contact, as board rijkshuisstijl/PtCase draws it
- AND in English Period reads '1 January 2025 to 1 November 2026'
- @e2e exclude pinned by `tests/detail-fact-list.spec.mjs` and `PortalBlockLayoutTest::testADetailEntryMayOrderAndJoinItsFacts`; not checked live
