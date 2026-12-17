## Who owns what

| Block (board) | Data | Owner | API Portaliq reads or writes | Exists today |
| --- | --- | --- | --- | --- |
| Packages, prices, options (commonground/Plans, Start, PtOrder) | package, price per user, limits, options and their price, what is in each | the package catalogue | contribution collection `plans` | **no** (Q1) |
| Questions on the packages page (commonground/Plans) | question and answer | portaliq site content | existing FAQ block (`site-faq-and-product-finder`) | yes |
| Ask for an environment (commonground/Start) | organisation, contact, package, users, address, data location, apps, test environment, migration wish, administrator account | pipelinq request of the prospect | `pipelinq` create action of a request, through a portal form | form yes; the request type to verify (Q3) |
| Address check (commonground/Start "Je adres") | subdomain free or taken | platform | **no** (Q2) |
| Current subscription (commonground/PtOrder "Nu per maand") | licences, storage, options, monthly sum, purchase number | shillinq subscription | `shillinq:subscriptions` | yes, fields to verify |
| An order (commonground/PtOrder) | lines, monthly sum after, start, proration, purchase number, who ordered, approvals | shillinq sales order | `shillinq:salesOrders` create action | collection yes; a create action from the portal to verify (Q4) |
| Carrying out the order (storage, licences, app on, second environment) | the change on the environment | platform | none; the order opens a ticket (`pipelinq:clientRequests`) | ticket yes; platform **no** (Q2) |
| Quote (commonground/PtOrder, Plans, conduction/PtRequest) | quote | pipelinq | `pipelinq:quotes` | yes |
| Ask for an app (conduction/PtRequest) | kind, app, start, users, purpose, contact, links | pipelinq request | `pipelinq:clientRequests` create action | yes |
| Apps already in the environment greyed out (conduction/PtRequest) | installed apps | environment inventory | `client-environment-status` | **no** (that change's Q1) |
| Consultant (conduction/PtRequest "Je consultant") | name, booking link | pipelinq, the client's account owner | to verify (`client-support-contract` Q5) | to verify |

## Decisions

- **The order is a sales order, the change is a ticket.** Confirming writes a shillinq sales order
  and opens a ticket for the operator to carry it out. "Staat binnen een uur" on the board is a
  promise about the operator, not about the portal.
- **The approval rule is configuration.** The limit (€ 500 per month extra on the board) and the
  number of approvers are set per organisation, not in code. Above it the order waits for a second
  administrator and says who can approve.
- **The calculator reads the catalogue.** Prices come from the catalogue, so the public page, the
  request and the order show the same numbers. Prices in site configuration would drift.
- **Draft and continue.** "Opslaan en later verder" and "Bewaar als concept" use the existing form
  draft of `portal-form-flow`.

## Open questions

- **Q1. Who owns the package catalogue?** Packages (Start, Gemeente, Gemeente plus), price per user,
  options and the comparison. Candidates: shillinq (products and price lists) or a register of
  the operator. Prices on the boards are marked as examples.
- **Q2. Can an order be carried out automatically?** Provisioning storage, licences, an app or a
  second environment needs a platform API (Argo for commonground.nu tenants). None is known; until
  then a person carries it out from the ticket. The address check in Start needs the same platform.
- **Q3. A prospect is not a client yet.** commonground/Start is filled in by someone without a portal
  account. Does the request land as a pipelinq lead, and is the administrator account in step 3 a
  portal account, a platform account (the board says platform.commonground.nu), or both?
- **Q4. A sales order from the portal.** Confirm that shillinq accepts a sales order created by a
  portal account for its own organisation, with the purchase number and the approvals.
- **Q5. Yearly billing.** commonground/Plans offers 10% off for a yearly payment. Is that a price in
  the catalogue or a term on the subscription?

## Decisions taken (17 Dec 2026)

- **Q1 decided: the catalogue is read through the contribution collection `plans`, owned by shillinq (products and price lists).** Prices stay out of site configuration. Until shillinq contributes `plans`, the calculator shows no price (REQ-CPO-001, "The catalogue does not answer"). Boards keep their example prices.
- **Q3 decided: a prospect's request lands as a pipelinq request of category Sales, as the interim pages already write it.** No lead is created and no account is made from the form. The administrator account of step 3 is a request answer, not a portal or platform account: the operator makes it when the ticket is carried out.
- **Q5 decided (coordinator, 17 Dec 2026): a price per term in the shillinq price list.** Each package and option carries its monthly price and, where offered, its yearly price; the discount is data in the price list, not a rule in the portal. The calculator offers the yearly term only when the catalogue has yearly prices, and says so when the choice has none (`perUserYearlyCents` / `yearlyCents` in PlanQuote, the `yearlyCents` cell in the catalogue rows).
- **Q4 decided (coordinator, 17 Dec 2026): no shillinq sales order from the portal yet.** Confirming an order writes a pipelinq ticket (category order) with the lines, the monthly sum, the start, the purchase number and the approvals; staff create the sales order from it, until shillinq ships a create action scoped to the caller's own organisation.
