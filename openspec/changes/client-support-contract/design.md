## Who owns what

| Block (board) | Data | Owner | API Portaliq reads or writes | Exists today |
| --- | --- | --- | --- | --- |
| Ticket list (conduction/PtTickets, commonground/PtTickets) | title, number, app, status, last update, handler | pipelinq | `pipelinq:clientRequests` | yes |
| Priority, service-level promise and progress | priority P1 to P4, target, elapsed, paused | pipelinq | fields on `clientRequests` | **no** (Q1) |
| Ticket page: conversation and reply (conduction/PtTicket, commonground/PtTickets) | messages, attachments | pipelinq | `clientRequests` detail, existing reply (`portal-inbox-reply`), file upload (`portal-form-data`) | yes |
| Timeline, followers, mark as solved | status history, followers | pipelinq | `clientRequests` detail and an action | timeline partly, followers and the action **no** (Q1) |
| New ticket, report an outage | request | pipelinq | `pipelinq:clientRequests` create action | yes |
| Service levels this month (conduction/PtTickets aside, commonground/PtTickets "Reactietijden") | targets per agreement, measured values | pipelinq (targets on the contract, values from tickets) | contribution collection `clientServiceLevels` | **no** (Q1) |
| Satisfaction score (conduction/PtTickets "Tevredenheid") | average | pipelinq | same | **no** (Q1) |
| Support hours, outage line (all boards, commonground/PtFooter) | text | portaliq site configuration | `portal.help`, footer | yes |
| Outages and maintenance (commonground/PtTickets aside) | current state, next window | see `client-environment-status` REQ-CES-003, REQ-CES-007 | | **no** |
| Contract facts (commonground/PtInvoices, conduction/PtTeam, PtHomeMkb) | package, licences, price, extras, sum, term, start, purchase number, data location | shillinq subscription; pipelinq contract | `shillinq:subscriptions`, `pipelinq:clientContracts` | collections yes, fields to verify (Q2) |
| Contract documents (commonground/PtInvoices, conduction/PtDocuments) | agreement, processing agreement, service levels, certificates, export agreement, a new version to sign | pipelinq contract documents; signing | `clientContracts` documents, `portal-document-signing` | partly (Q3) |
| Folders (conduction/PtDocuments) | folder per document | portaliq documents view | existing documents, grouped by a field | grouping **no** |
| Reports (conduction/PtDocuments "Rapportages") | monthly report | the operator | **no** source (Q4) |
| Invoices (commonground/PtInvoices, conduction/PtDocuments) | number, period, text, amount without VAT, status, due, PDF, UBL | shillinq | `shillinq:salesInvoices` | yes; UBL to verify (Q2) |
| Cost per month chart (commonground/PtInvoices) | sum per month | computed from `salesInvoices` | | yes, computed |
| Billing address (commonground/PtInvoices, conduction/PtTeam) | address, e-mail, OIN | shillinq customer billing | `shillinq:myBilling` | yes |
| Support hour budget (conduction/PtHomeMkb) | hours contracted, used, lapse date | shillinq periodic hour `RetainerPool` | `shillinq:mySupportHours` | after shillinq#4637 (Q4 resolved) |
| Your contact (conduction/PtHome, PtHomeMkb, commonground/PtStart) | name, role, how to reach | pipelinq, the client's account owner | to verify (Q5) |

## Decisions

- **pipelinq owns the ticket.** The portal never keeps its own ticket state. Priority, target and
  clock are fields pipelinq contributes, so the operator's staff and the client see the same.
- **The clock is computed by the owner.** The portal shows what pipelinq says (elapsed share,
  paused or running); it does not compute business hours.
- **Messages need nothing new.** conduction/PtMessages is the unified inbox with threads and
  attachments, which `supplier-portal` and `portal-inbox-reply` already cover.

## Open questions

- **Q1. Service levels in pipelinq.** Priority, target per priority per agreement, the paused clock,
  followers, "mark as solved" by the client and a satisfaction score are not in `clientRequests`
  today. This is a pipelinq change the portal depends on.
- **Q2. Contract facts and UBL in shillinq.** Confirm the subscription carries licences, unit price,
  extras, term, start, purchase number and data location, and that each sales invoice offers its
  UBL file to the portal.
  **Answered (1 Jan 2027), from shillinq's main:** mostly yes. The client `subscriptions` collection
  (a `RecurringInvoiceProfile`, change `client-subscription-contract-facts`) carries the package
  name, status, frequency, start, the licences (`contractedSeats`) and storage, and now also
  `purchaseOrderNumber`, `dataLocation` and `perPeriodNetAmount` (the sum of one period without VAT).
  Each invoice's UBL file reaches the portal through `invoiceDocuments` (change
  `sales-invoice-ubl-file`; task 7e here uses it). The unit price and the extras are not on the
  shillinq subscription (its `lines` also carry the revenue account and cost centre, so they are not
  exposed; ConductionNL/shillinq#4612), but the contract block does not need them from there: pipelinq's
  `clientContracts` carries them as `lineItems` (description, quantity, unit value), which Mijn
  commonground.nu's "Je contract" already shows.
- **Q3. A processing agreement to sign.** commonground/PtInvoices shows "versie 2027 klaar om te
  tekenen". Does that use `portal-document-signing` on a pipelinq contract document?
  **Decided (27 Dec 2026):** yes, the signature stays filinq's. The paper to sign is a filinq signing
  request whose signer is the client's contact, not a pipelinq contract file: pipelinq lists only
  released papers (`contractDocuments`) and has no signing state. The contract block places filinq's
  `signerSigningRequests` collection next to the contract documents, and a pending request reads as
  new with the `sign` row action. filinq contributes that collection only to the `signer` audience
  today; ConductionNL/filinq#3303 adds the `client` audience, still scoped by the admitted
  `filinq.signerEmail` claim. Task 6 waits on it.
- **Q4. Reports and the support hour budget.** No fleet app records a monthly report per client or
  hours used against a support bundle. Candidates: planninq (time) or shillinq (a bundle on the
  subscription). Resolved for the hour budget (27 Dec 2026): shillinq
  records it. A monthly support bundle is a periodic `RetainerPool` that counts in hours, with a
  monthly period and `rolloverPolicy.resetBalance` (unused hours lapse). shillinq gives it to the
  client portals as `mySupportHours` (ConductionNL/shillinq#4637), with the hours in the bundle
  (`includedHours`), the hours used (`usedHours`, from its drawdowns) and the hours left
  (`hoursLeft`), scoped like the strip cards in `myStripCards`. Unused hours lapse the day after
  `periodEnd`. The overview draws it with the existing `nlOwnBalance` widget, which gains
  `display: used` ("3 van 8 uur gebruikt") and `lapseField` ("Wat je niet gebruikt, vervalt op
  1 jan 2027"). The monthly report stays open: no app records it.
- **Q5. The client's contact person at the operator.** Where does "Joris Bakker is je aanspreekpunt"
  come from: the owner of the client in pipelinq? Resolved: the `portalTeam` list field of the client's own pipelinq
  `clientOrganisation` record, drawn by the `nlOwnPeople` widget on both overviews.
