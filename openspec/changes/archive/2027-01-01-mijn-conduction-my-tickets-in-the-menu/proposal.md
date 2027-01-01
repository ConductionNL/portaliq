# Mijn tickets in the menu of mijn.conduction.nl

Board conduction/PtChrome draws the Tickets dropdown of mijn.conduction.nl with "Mijn tickets" first, then Ticket aanmaken and App of omgeving aanvragen. The site names that first item "Tickets", the name `residentMenu.labels` gives pipelinq's client requests page. The same boards call the list page and the breadcrumb "Tickets" (PtTickets, PtTicket), so renaming the page through `residentMenu.labels` would put "Mijn tickets" in the heading and the breadcrumb too.

A portal's menu layout already places a section or contributed page by its name (`pipelinq:organisationRequests`) or a plain link (`{name, names, link}`). This adds a third form: `{item, name, names}` places the named item as the plain name would, under a menu name of its own. The item keeps its key, link, count and description; it is left out when its page is, as a plain name is. The page heading and the breadcrumb keep the names they had.

mijn-conduction places pipelinq's client requests page as `{item: "pipelinq:organisationRequests", name: "Mijn tickets", names: {en: "My tickets"}}`.

The board's line under it, "3 open, waarvan 1 wacht op jou", is a counted description per item. The menu does not support that yet (`residentMenu.summaries` draws a counted line at the foot of the dropdown), so it is left for its own change.

Story: ConductionNL/portaliq#5223 (scenario PtChrome). Content stays configuration in `lib/Settings/sites/mijn-conduction.json` over the generic menu (ADR-109, ADR-017). The portal schema and the register get a minor version bump.
