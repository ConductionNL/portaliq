# The counted ticket line under Mijn tickets

Board conduction/PtChrome draws the Tickets dropdown of mijn.conduction.nl with the count under its first item: "Mijn tickets", and below it "3 open, waarvan 1 wacht op jou". The site draws that counted line (`residentMenu.summaries`) at the foot of the dropdown, under all items, and keeps the static description "Je meldingen, vragen en wensen volgen" under the item.

A summary may now say where it stands: `placement: "foot"` (the default, as today) or `placement: "item"`, under the summarised item in place of its description. Without counted rows there is no line, and the item keeps its description. mijn-conduction places its ticket summary under the item.

The Dutch text stays "{count} open, {waiting} wachten op jou". The board's "waarvan 1 wacht op jou" needs a singular and a plural form, which summary texts do not have yet; that is left for its own change.

Story: ConductionNL/portaliq#5223 (scenario PtChrome). Configuration over the generic menu (ADR-109, ADR-017). The portal schema and the register get a minor version bump.
