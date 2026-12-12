## Why

The boards let a client order and grow on their own: compare the packages and work out a price
before they are a client (commonground/Plans), ask for a new environment in three steps
(commonground/Start), add licences, storage, an app or a second environment from the portal
(commonground/PtOrder), and ask for an app or an extra environment with a consultant's plan
(conduction/PtRequest). Portaliq has forms and payments, but no package catalogue, no order with a
"now and after" sum, and no approval rule for orders above a limit.

## What Changes

- New capability `client-plan-order`.
- **Packages and price.** A public page shows the packages, a price calculator (users times price
  plus options, monthly or yearly), a comparison and questions. The order button carries the chosen
  package and options into the request.
- **Ask for an environment.** A three-step request (organisation, environment, administrator
  account) with a summary beside it, saved as a draft, ending in a request the operator follows up.
- **Order or extend.** A signed-in administrator changes storage, licences and options, or adds a
  second environment, sees the monthly sum now and after, and confirms on a purchase number. Above a
  limit a second administrator must approve. A quote is the other way out.
- **Ask for an app.** A request for an app, an extra environment or more room, with a start date,
  users, purpose and contact, answered by a consultant with a plan and a quote.
- Orders and requests land in the apps that own them (shillinq for orders and the subscription,
  pipelinq for requests and quotes). Carrying an order out on the environment is the operator's,
  through a ticket, until a platform API exists (Q2).

## Boards

commonground/Plans, commonground/Start, commonground/PtOrder, commonground/PtTickets ("Akkoord
geven" on an order ticket), commonground/PtInvoices ("Pakket wijzigen"), conduction/PtRequest,
conduction/PtHome ("Vraag een app aan").

## Impact

- Portaliq: a calculator block, an order page and the approval rule. The three-step request and the
  app request are portal forms (`portal-form-flow`) with a summary aside.
- shillinq: sales order and subscription change from the portal. pipelinq: request and quote.
- The package catalogue has no owner today (Q1). The calculator and the order page MUST NOT ship
  with prices written into site configuration.
