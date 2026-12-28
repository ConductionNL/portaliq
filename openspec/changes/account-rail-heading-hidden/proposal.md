# The Instellingen menu names itself without a drawn heading

Boards conduction/PtAccount and PtTeam draw the side menu of the account and team pages as a bare card of links; its name lives only on the `nav`. Mijn Conduction drew a visible "Instellingen" heading above it, which the boards do not have.

A link list now takes `headingHidden`: the heading stays in the page for screen readers, so it still names the landmark, but it is not drawn. Mijn Conduction's account and team rails set it, in Dutch and in English. Every other link list keeps its visible heading.

Story: ConductionNL/portaliq#5229. Content stays configuration in `lib/Settings/sites/mijn-conduction.json` over the generic link list (ADR-109, ADR-017).
